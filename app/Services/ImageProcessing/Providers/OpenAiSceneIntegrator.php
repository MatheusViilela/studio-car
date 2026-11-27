<?php

namespace App\Services\ImageProcessing\Providers;

use App\Services\ImageProcessing\Contracts\SceneIntegrator;
use App\Services\ImageProcessing\Integration;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * OpenAI image editing, asked to work only around the vehicle. The model
 * redraws the whole image, so the pipeline always pastes the original vehicle
 * back on top of the result.
 */
class OpenAiSceneIntegrator implements SceneIntegrator
{
    private const URL = 'https://api.openai.com/v1/images/edits';

    private const PROMPT = 'Professional automotive studio photograph for a car dealership listing. '
        .'The vehicle is final and must stay exactly as it is: do not change its shape, color, wheels, tires, glass, lights, badges or any detail; do not move, resize or redraw it. '
        .'Edit only the floor and the background around the vehicle: add a soft, realistic contact shadow under the tires and the lower body, darkest where the tires touch the floor and fading smoothly outward; '
        .'add subtle ambient occlusion under the car consistent with the soft overhead studio light; add a faint blurred reflection of the car on the floor; '
        .'blend the light around the vehicle edges so it sits naturally in the scene, without halos. '
        .'Keep the studio walls, ceiling light and floor exactly as they are elsewhere. '
        .'Do not add any objects, people, text or logos. Photorealistic, clean, high-end showroom look.';

    public function __construct(
        private string $apiKey,
        private string $model,
        private string $quality,
        private int $costCents,
    ) {}

    public function integrate(string $image): Integration
    {
        $response = Http::withToken($this->apiKey)
            ->timeout(120)
            ->retry(2, 3000, throw: false)
            ->attach('image', $image, 'studio.jpg', ['Content-Type' => 'image/jpeg'])
            ->post(self::URL, [
                'model' => $this->model,
                'prompt' => self::PROMPT,
                'size' => 'auto',
                'quality' => $this->quality,
            ])
            ->throw();

        $result = base64_decode((string) $response->json('data.0.b64_json'), true);

        if ($result === false || $result === '') {
            throw new RuntimeException('OpenAI returned no image.');
        }

        return new Integration($result, 'openai', $this->costCents);
    }
}
