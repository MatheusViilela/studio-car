<?php

namespace App\Services\Listing\Providers;

use App\Services\Listing\Contracts\ListingWriter;
use Closure;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * OpenAI chat completions with streaming: the text reaches the page while it
 * is written. The prompt forbids inventing anything that is not in the facts,
 * since the buyer will see the real car.
 */
class OpenAiListingWriter implements ListingWriter
{
    private const URL = 'https://api.openai.com/v1/chat/completions';

    private const INSTRUCTIONS = <<<'PROMPT'
        Você é redator de anúncios de veículos seminovos de uma concessionária brasileira. Escreva a descrição de venda que o lojista vai colar em portais como Webmotors, OLX, Mercado Livre e Instagram.

        REGRA MAIS IMPORTANTE: use somente os dados fornecidos.
        - Nunca invente opcionais, itens de série, revisões, garantia, laudo, único dono, histórico, estado de conservação, consumo, potência, condições de pagamento, financiamento ou troca.
        - Itens de série típicos da versão também não: se não estiver escrito, não existe para você.
        - As observações do lojista podem trazer opcionais e condições; use exatamente o que estiver escrito lá, sem exagerar.
        - Também não atribua qualidades que não estejam nos dados: acabamento, conforto, economia, espaço, desempenho, segurança, conservação, "marca reconhecida", "modelo atual", "ideal para viagens". Frases factuais e convidativas valem mais que elogios genéricos.
        - Se um dado não foi informado, não o mencione nem diga que falta.
        - Nunca inclua a placa, telefone, endereço ou links.

        TOM
        - Português do Brasil, profissional e acolhedor, como um bom vendedor que respeita o cliente.
        - Destaque os pontos fortes reais dos dados (ano, quilometragem, câmbio, versão, cor, opcionais das observações) sem superlativos vazios como "imperdível", "oportunidade única" ou "o melhor do mercado".
        - Escreva para o comprador: nunca fale do anúncio, do cadastro, dos "dados", das "informações", dos "itens informados" ou do lojista.
        - Exemplo de abertura boa: "Polo Highline automático, com 38.500 km, teto solar e revisões feitas na concessionária. Uma opção completa para quem quer um hatch com conforto na cidade e na estrada." Exemplo ruim: "Traz os itens informados para quem busca praticidade." 
        - Sem emojis, sem caixa alta para ênfase, sem markdown (nada de asteriscos, # ou negrito): o texto será colado em campos de texto simples.

        FORMATO
        Siga exatamente esta estrutura, com uma linha em branco entre os blocos:

        <título: marca, modelo, versão e ano, até 60 caracteres>

        <abertura: 2 a 3 frases apresentando o carro e o que ele oferece no dia a dia, sem repetir o título palavra por palavra>

        Destaques:
        • <dado ou opcional>
        • <dado ou opcional>
        (de 2 a 8 itens, só com dados fornecidos; não repita marca e modelo como itens; junte dados curtos no mesmo item quando fizer sentido, como "Câmbio automático e motor flex")

        Preço: <valor exatamente como recebido; omita esta linha se o preço não foi informado>

        <fechamento: 1 a 2 frases convidando para conhecer o carro e fazer um test drive, citando o nome da loja>

        Entre 80 e 160 palavras no total. Com poucos dados, escreva menos em vez de encher o texto.
        PROMPT;

    public function __construct(
        private string $apiKey,
        private string $model,
    ) {}

    public function write(array $facts, string $store, Closure $onChunk): string
    {
        $data = collect($facts)->map(fn (string $value, string $label): string => "- {$label}: {$value}")->implode("\n");

        $response = Http::withToken($this->apiKey)
            ->timeout(90)
            ->withOptions(['stream' => true])
            ->post(self::URL, [
                'model' => $this->model,
                'stream' => true,
                'reasoning_effort' => 'low',
                'messages' => [
                    ['role' => 'developer', 'content' => self::INSTRUCTIONS],
                    ['role' => 'user', 'content' => "Loja: {$store}\n\nDados do veículo:\n{$data}"],
                ],
            ])
            ->throw();

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';
        $text = '';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            // Server-sent events: one "data: {json}" line per piece of text.
            while (($end = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $end));
                $buffer = substr($buffer, $end + 1);

                if (! str_starts_with($line, 'data:')) {
                    continue;
                }

                $payload = trim(substr($line, 5));

                if ($payload === '[DONE]') {
                    break 2;
                }

                $chunk = json_decode($payload, true)['choices'][0]['delta']['content'] ?? null;

                if (is_string($chunk) && $chunk !== '') {
                    $text .= $chunk;
                    $onChunk($chunk);
                }
            }
        }

        if (trim($text) === '') {
            throw new RuntimeException('OpenAI returned no description.');
        }

        return trim($text);
    }
}
