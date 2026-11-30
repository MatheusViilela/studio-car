# CLAUDE.md

Regras do projeto para o Claude seguir em todo trabalho neste repositório.

## O produto

SaaS para concessionárias: transforma fotos de veículos tiradas no pátio/galpão em imagens profissionais de estúdio usando IA. Foco inicial: concessionárias de Cruzeiro/SP. Começamos pelo core e só adicionamos o que for necessário.

**Princípio inegociável: a IA trabalha em volta do carro, nunca no carro.** O veículo da foto final precisa ser fiel ao real (rodas, riscos, lataria, detalhes). Nunca proponha uma solução em que um modelo generativo redesenhe os pixels do veículo. A única mudança permitida no carro é um ajuste de tom uniforme, igual em todos os pixels, como a correção de cor de um fotógrafo (`VehicleToneGrader`: menos saturação nos reflexos, curva de contraste suave, realces comprimidos). Nunca mover, redesenhar ou retocar partes do carro.

## Stack

- Laravel (última versão estável), PHP 8.3+
- Livewire + Flux UI + Tailwind CSS + Alpine.js (o que já vem com o Livewire)
- Filas: Redis + Laravel Horizon
- Storage: S3 compatível (S3 ou Cloudflare R2), via `Storage` facade
- Pagamentos: Stripe via Laravel Cashier
- Não adicionar bibliotecas JS extras (React, Vue, jQuery, sliders prontos etc.). Interações ficam em Alpine.
- Não adicionar pacotes Composer sem perguntar antes.

## Arquitetura

Separação de responsabilidades:

| Camada | Responsabilidade | Não pode |
| --- | --- | --- |
| Livewire Component | Estado da tela, eventos, redirecionamento | Ter regra de negócio ou query complexa |
| Livewire Form (`app/Livewire/Forms`) | Dados do formulário e validação | Persistir dados |
| Service (`app/Services`) | Regra de negócio, transações, disparo de jobs | Conhecer Livewire, `request()` ou sessão |
| Job (`app/Jobs`) | Trabalho assíncrono (processamento de imagem) | Rodar na requisição HTTP |
| Contracts + Providers (`app/Services/ImageProcessing`) | Integração com APIs de IA atrás de interfaces | Vazar detalhes do fornecedor para o resto do app |

Regras:

- Componentes Livewire sempre no formato class-based (classe em `app/Livewire`, view em `resources/views/livewire`). Não usar single-file (SFC) nem multi-file (MFC). O `config/livewire.php` já define `make_command.type = class`.
- O Component recebe o Service por injeção no método (`public function save(VehicleService $service)`) e fica fino.
- O Service recebe dados simples (models, arrays, DTOs), nunca o Form ou o Component. Assim ele é reaproveitável em API, commands e testes.
- Toda escrita com múltiplas tabelas usa `DB::transaction`.
- Fornecedores de IA ficam atrás de interfaces (`Segmenter`, `ShadowGenerator` etc.) com bind no `AppServiceProvider`. Trocar de fornecedor = mudar uma linha.
- Cada interface tem uma implementação *fake* para testes e desenvolvimento local, sem gastar crédito de API.

Estrutura de referência:

```
app/
├── Livewire/
│   ├── Vehicles/ (VehicleIndex, CreateVehicle, ShowVehicle)
│   └── Forms/ (VehicleForm)
├── Services/
│   ├── VehicleService.php
│   ├── PlanLimitService.php
│   └── ImageProcessing/
│       ├── ImagePipeline.php
│       ├── Contracts/
│       └── Providers/
├── Jobs/ProcessVehiclePhoto.php
└── Models/
```

## Entidades

- `companies`: a empresa é o tenant e o Billable (trait `Billable`, `Cashier::useCustomerModel(Company::class)`). Tem `logo_path` (aplicado nas fotos processadas) e `brand_color` (hex, opcional). A cor da marca substitui a cor de destaque da interface após o login; as variações legíveis para texto e modo escuro são derivadas em `App\Services\BrandColor`. Só owner e admin editam (Configurações → Empresa).
- `users`: pertencem a uma company. Papéis (`owner`, `admin`, `member`) via spatie/laravel-permission, sem teams (cada usuário pertence a uma única empresa). Os nomes dos papéis vêm do enum `App\Enums\UserRole`; use sempre o enum (`$user->hasRole(UserRole::Owner)`), nunca a string solta. Permissions ainda não são usadas. `is_platform_admin` é outra coisa: o administrador da plataforma (convites de teste), concedido com `php artisan app:make-platform-admin {email}`, gate `access-platform-admin`; a empresa dele não tem limite de fotos. `onboarded_at` nulo mostra o tour guiado (`OnboardingService`).
- `vehicles`: `company_id`, `created_by`, dados do veículo, `status` (`draft`, `processing`, `ready`), `listing_description` (descrição de venda escrita pela IA via `ListingWriter`, bind `OpenAiListingWriter` com `OPENAI_TEXT_MODEL` ou `FakeListingWriter` sem chave, em streaming com `wire:stream`; o prompt proíbe inventar o que não está nos dados ou nas observações, e a placa nunca vai para a IA).
- `vehicle_photos`: `company_id`, `vehicle_id`, `background_id`, `kind` (`exterior` ou `interior`, marcado pelo lojista; interior mantém a cabine no lugar, recebe ajuste de luz e cor e mostra o cenário desfocado através dos vidros, usando a máscara do recorte, sem a IA de integração), `source_path` (arquivo exatamente como enviado, pode ser HEIC; nunca alterado nem apagado), `original_path` (JPEG na orientação correta, gerado do source; entrada do pipeline e imagem "antes"), `thumbnail_path`, `mask_path` (máscara do veículo, reaproveitada ao reprocessar para não pagar outro recorte), `processed_path`, `processed_thumbnail_path`, `transform` (escala e deslocamento usados para pôr o original no cenário; alinha o slider de antes e depois), `width`, `height`, `status` (`pending`, `processing`, `done`, `failed`), `position`, `error_message`, `provider`, `cost_cents`, `processed_at`. Disco definido em `config/media.php` (`MEDIA_DISK`).
- `backgrounds`: cenários. `company_id` nulo = cenário global da plataforma, visível para todas as empresas (o model tem scope próprio em vez do `BelongsToCompany`). `floor_line` é a altura (0 a 1) onde os pneus tocam o chão. Os globais são estúdios desenhados pelo `StudioBackdropRenderer` (Imagick, sem IA) e criados pelo `BackgroundSeeder`, que pode rodar de novo sem duplicar. A empresa escolhe o padrão em `companies.default_background_id`; sem escolha, vale o primeiro disponível (`BackgroundService::defaultFor`).
- `subscriptions` / `subscription_items`: tabelas do Cashier com `company_id` no lugar de `user_id`.
- `trial_invitations`: links de cadastro no ambiente de teste, criados pelo administrador da plataforma. Guarda só o hash do token (o link aparece uma vez), validade, uso e revogação. Sem escopo de empresa.
- `photo_processings`: uma linha por foto enviada ao estúdio (reprocessar também conta), base do consumo do plano e do teste.

Use enums PHP nativos (backed enums) para os status e roles, com cast no model.

## Multi-tenancy

- Banco único, `company_id` em toda tabela de dados do cliente.
- Trait `BelongsToCompany` com Global Scope filtrando pela empresa do usuário logado e preenchendo `company_id` no `creating`.
- Policies para todo acesso a veículos, fotos e cenários. Nunca confie só no scope.
- Paths de storage sempre prefixados: `companies/{company_id}/...`.
- Todo teste de feature que envolve dados de cliente deve checar que uma empresa não acessa dados de outra.

## Pipeline de imagem

Ordem fixa dentro do `ImagePipeline`:

1. **Recorte:** segmentação gera a máscara do veículo.
2. **Composição:** veículo sobre o cenário escolhido, com escala e posição no chão.
3. **IA em volta do carro:** o `SceneIntegrator` (OpenAI `gpt-image-2`, edição de imagem) recebe a foto composta e devolve sombra de contato, reflexo no piso e integração da luz. Só o chão em volta da parte de baixo do carro é aproveitado: acima disso fica a composição, porque a IA às vezes redesenha o carro maior ou mais alto e a cópia apareceria como fantasma.
4. **Overlay do original:** os pixels originais do veículo são colados de volta por cima do resultado. Este passo é obrigatório.
5. **Extras:** borrar placa e aplicar logo da concessionária, quando configurados.

Regras:

- Processamento sempre em Job na fila, nunca na requisição.
- Um Job por foto, agrupados em `Bus::batch()` por veículo, com `allowFailures()`. O callback `finally()` marca o veículo como `ready` mesmo que alguma foto falhe (a foto com falha mostra o motivo e pode ser reprocessada).
- A sombra calculada (`ShadowGenerator`, bind `ImagickShadowGenerator`) desenha no cenário antes de o carro ser colado e serve de base para a IA. O `FakeShadowGenerator` não desenha nada.
- A IA por foto é obrigatória quando configurada: se a OpenAI falhar, a foto falha e o job tenta de novo; não há reserva com a sombra calculada. Sem `OPENAI_API_KEY`, ou com `OPENAI_STUDIO_INTEGRATION=false`, o bind usa o `FakeSceneIntegrator`, que devolve a foto sem mexer. Qualidade em `OPENAI_IMAGE_QUALITY` (padrão `medium`) e custo estimado em `OPENAI_IMAGE_COST_CENTS`.
- Testes garantem que nenhum pixel opaco do carro muda com a sombra nem com a IA. Na foto, `provider` registra `recorte+integração` (ex.: `photoroom+openai`) e `cost_cents` soma os dois.
- O logo da empresa (`LogoStamper`) vai no canto superior direito de toda foto processada, quando a empresa tem logo.
- O recorte (`Segmenter`) devolve só a máscara. Sem `PHOTOROOM_API_KEY`, o bind usa o `FakeSegmenter`. Com chave sandbox (`sandbox_...`), o `PhotoroomSegmenter` remove a marca d'água da máscara e registra custo zero.
- Jobs com `tries`, `backoff` e `failed()` gravando `status = failed` e `error_message`.
- Registrar `provider` e `cost_cents` em cada foto processada.
- O original nunca é sobrescrito nem apagado.
- Verificar o limite do plano (`PlanLimitService`) antes de despachar o processamento.

### Pipeline generativa (em teste)

Com `STUDIO_PIPELINE=generative`, decisão do dono do produto para teste, a OpenAI recebe a foto do pátio e o cenário e devolve a foto pronta (`StudioComposer`, `OpenAiStudioComposer`), sem recorte da Photoroom e sem colar o original por cima. Nesse modo a IA redesenha o carro, o que vai contra o princípio inegociável: a fidelidade depende só do prompt, então toda foto deve ser conferida no comparador de antes e depois. Interior usa um prompt próprio, que mantém a cabine e troca só a vista pelos vidros. A pipeline padrão continua `composite`.

## Pagamentos

- Billing por empresa, nunca por usuário.
- Limites de plano ficam em `config/plans.php`, mapeando o `price_id` do Stripe para as fotos por mês. `php artisan app:create-stripe-plans` cria produtos e preços no Stripe e mostra os `price_id`. Não usar metered billing no MVP.
- `PlanLimitService` decide quantas fotos a empresa ainda pode processar: com assinatura ativa, as fotos do plano no mês; vinda de convite de teste, `companies.trial_photos` (3) no total e sem prazo, sem poder enviar mais fotos do que isso; cadastro normal, nenhuma até assinar.
- Assinar é pelo Stripe Checkout e gerenciar (cartão, troca de plano, cancelamento) pelo portal do Stripe (`BillingService`); só owner e admin. Ao acabar o teste ou bater no limite, abre o modal de planos (evento de navegador `open-plans`).
- Webhooks do Stripe tratados desde o início (pagamento recusado, cancelamento, fim do trial).
- Chaves e `price_id` sempre via `.env`/config, nunca no código.

## Front-end

O produto vende foto bonita: a interface é discreta e a imagem é a estrela.

- Tons neutros, bastante espaço em branco, uma única cor de destaque e modo escuro bem resolvido em todas as telas.
- Referência: entre a Linear e um showroom premium. Nada de cara de painel administrativo genérico.
- Use componentes Flux sempre que existirem. Quando faltar um componente, crie um Blade component reutilizável em `resources/views/components` no mesmo estilo.
- Mobile first: o upload acontece no celular, no pátio. Toda tela precisa funcionar bem em 375px.
- Navegação com `wire:navigate`.
- Skeletons em vez de spinners. Shimmer nas fotos em processamento.
- Estados vazios com texto amigável e uma ação clara.
- Toasts para sucesso e erro.
- `wire:poll` enquanto um veículo estiver `processing`, parando quando ficar `ready`.

Telas principais e o que cada uma precisa:

- **Upload:** área grande de arrastar e soltar; no celular, "Tirar fotos / Escolher da galeria"; miniaturas imediatas; reordenar arrastando (Alpine).
- **Processamento:** grade de fotos com shimmer que vira o resultado com transição suave.
- **Antes e depois:** slider arrastável sobre a foto (Alpine puro).
- **Cenários:** escolha por miniaturas, com o padrão da loja marcado.
- **Painel:** veículos recentes, fotos processadas no mês e barra de uso do plano.

## Idioma e convenções

- Interface, mensagens de validação e textos para o usuário em português do Brasil.
- Traduções base (validação, auth, Fortify, e-mails) vêm do pacote `lucascudo/laravel-pt-br-localization`, publicadas em `lang/pt_BR`. Não edite esses arquivos: nomes de atributos próprios vão na validação (`attributes:` / `validationAttributes()`). As chaves do projeto que o pacote não tem ficam acrescentadas em `lang/pt_BR.json`; ao republicar o pacote com `--force`, mescle de volta essas chaves.
- Código, nomes de classes, métodos, variáveis e tabelas em inglês.
- Siga as convenções do Laravel (PSR-12, Laravel Pint).
- Use Form Requests apenas em rotas fora do Livewire. No Livewire, a validação fica no Form.
- Nada de lógica em views Blade além de exibição.

## Testes

- Testes de feature para todo Service e fluxo principal (criar veículo, processar fotos, limite do plano, isolamento entre empresas).
- Use `Bus::fake()`, `Queue::fake()`, `Storage::fake()` e as implementações fake da IA. Nenhum teste chama API real.

## Como trabalhar

- Escopo de MVP: implemente o mínimo que resolve o problema. Proponha melhorias, mas não as implemente sem pedir.
- Antes de mudanças grandes (nova tabela, novo pacote, mudar o pipeline), explique o plano e espere confirmação.
- Ao criar uma tela, entregue o Component, o Form (se houver), a view Blade e os ajustes de rota juntos.
- Ao criar migrations, crie também model, factory e, quando fizer sentido, policy.