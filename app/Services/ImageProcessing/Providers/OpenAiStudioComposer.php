<?php

namespace App\Services\ImageProcessing\Providers;

use App\Enums\PhotoKind;
use App\Services\ImageProcessing\Contracts\StudioComposer;
use App\Services\ImageProcessing\Integration;
use Illuminate\Support\Facades\Http;
use Imagick;
use RuntimeException;

/**
 * OpenAI image editing with two inputs: the yard photo (image 1), which is
 * the photo being edited, and the empty studio (image 2), used only as a
 * reference. The prompts treat the job as a background replacement: the
 * vehicle keeps its position, size, angle and light, and only the
 * surroundings become the studio.
 */
class OpenAiStudioComposer implements StudioComposer
{
    private const URL = 'https://api.openai.com/v1/images/edits';

    /** Inputs are reduced to this width: enough detail, smaller uploads. */
    private const INPUT_WIDTH = 1600;

    private const EXTERIOR_PROMPT = <<<'PROMPT'
        This is a background replacement edit of a real photograph, not the creation of a new image.

        INPUTS
        - Image 1: the photograph to edit. A real vehicle for sale, photographed outdoors in a dealership yard.
        - Image 2: reference only. An empty photography studio whose look must replace the yard.

        TASK
        Edit Image 1 so the vehicle appears to have been photographed inside the studio from Image 2. The camera did not move and the vehicle did not move: only the surroundings change.

        1. VEHICLE FIDELITY (highest priority: this is a real car being sold and buyers will compare it in person)
        - Preserve the vehicle from Image 1 exactly as photographed, as if every vehicle pixel were copied unchanged. Do not regenerate, redraw, re-render, reinterpret or "improve" the vehicle in any way.
        - Keep the vehicle at the same position, size, angle and framing it has in Image 1. Do not move, scale, rotate, mirror, stretch, re-pose or re-center it.
        - Keep the same body shape, proportions and panel gaps; the same paint color, shade, finish and the reflections and highlights already on it; the same wheels, rim design, spoke count, tires and center caps; the same grille, badges, emblems and lettering; the same headlights, taillights and fog lights; the same mirrors, antenna, roof rails, trim, moldings and window tint.
        - The license plate, plate frame and any sticker keep exactly the same characters, colors and position. Do not invent or correct any text.
        - Keep every scratch, dent, chip, dust and dirt mark and imperfection exactly where it is. Do not repair, clean, polish, restyle or beautify anything.
        - Do not relight the vehicle: no new highlights, shadows or color changes on the body, glass or wheels. If the lighting differs, adapt the studio to the vehicle, never the vehicle to the studio.
        - Do not add, remove or redesign any part, accessory or detail.

        2. REMOVE THE YARD
        - Replace everything that is not the vehicle: ground, sky, buildings, trees, poles, people and other cars, including what is seen through the vehicle windows, where the studio must show instead.

        3. STUDIO AND PERSPECTIVE
        - Recreate the studio from Image 2 around the vehicle: same wall, floor material, ceiling lights and color palette.
        - Build the room in the perspective of Image 1: the horizon height and the vanishing lines of the floor and walls must agree with the camera height and angle at which the vehicle was photographed, so it looks photographed in that room, not pasted on it.
        - The floor meets every visible tire exactly where the tire touches the ground in Image 1.

        4. INTEGRATION (only outside the vehicle)
        - Add soft contact shadows under each tire, a darker ambient-occlusion shadow on the floor under the body and a subtle reflection of the vehicle on the floor.
        - Clean, natural edges between the vehicle and the room: no halos, outlines, color fringes or leftovers of the yard.

        OUTPUT
        The edited photograph with the same framing as Image 1. Photorealistic, sharp, high-end dealership studio photo. No text, watermarks, logos, people, props or additional vehicles added.
        PROMPT;

    private const INTERIOR_PROMPT = <<<'PROMPT'
        This is an edit of a real photograph, not the creation of a new image.

        INPUTS
        - Image 1: the photograph to edit. The interior (cabin) of a real vehicle for sale, photographed in a dealership yard.
        - Image 2: reference only. An empty photography studio.

        TASK
        Edit Image 1 so the vehicle appears to have been parked inside the studio from Image 2 when the photo was taken. The camera did not move: only what is seen through the glass changes.

        1. CABIN FIDELITY (highest priority: this is a real car being sold)
        - Preserve the cabin from Image 1 exactly as photographed, as if every cabin pixel were copied unchanged. Do not regenerate, redraw, reinterpret or "improve" it.
        - Keep the same framing, camera angle and lens perspective.
        - Keep every element identical: dashboard, steering wheel, instrument cluster, screens and what they display, buttons, vents, gear lever, pedals, seats, upholstery, stitching, door panels, headliner, pillars, mirrors and trim, with their colors, materials, wear, stains and imperfections. Do not repair, clean, restyle or beautify anything.
        - Keep any sticker or text on the glass with exactly the same characters and position.

        2. THE VIEW THROUGH THE GLASS
        - Replace only what is seen through the windshield and every window (ground, sky, buildings, trees, other cars) with the studio from Image 2, seen from inside the car in a perspective that matches the camera position, slightly out of focus because the camera focuses on the cabin.

        3. LIGHT
        - Soften hard sunlight patches that come through the glass so the light matches a soft studio, without changing the colors of the materials.

        OUTPUT
        The edited photograph with the same framing as Image 1. Photorealistic and sharp. No text, watermarks, logos, people or props added.
        PROMPT;

    public function __construct(
        private string $apiKey,
        private string $model,
        private string $quality,
        private int $costCents,
    ) {}

    public function compose(string $photo, string $scene, PhotoKind $kind): Integration
    {
        $response = Http::withToken($this->apiKey)
            ->timeout(150)
            ->retry(2, 3000, throw: false)
            ->attach('image[]', $this->reduce($photo), 'vehicle.jpg', ['Content-Type' => 'image/jpeg'])
            ->attach('image[]', $this->reduce($scene), 'studio.jpg', ['Content-Type' => 'image/jpeg'])
            ->post(self::URL, [
                'model' => $this->model,
                'prompt' => $kind === PhotoKind::Interior ? self::INTERIOR_PROMPT : self::EXTERIOR_PROMPT,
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

    /**
     * A JPEG no wider than the input width.
     */
    private function reduce(string $image): string
    {
        $reduced = new Imagick;
        $reduced->readImageBlob($image);

        if ($reduced->getImageWidth() > self::INPUT_WIDTH) {
            $reduced->resizeImage(self::INPUT_WIDTH, 0, Imagick::FILTER_LANCZOS, 1);
        }

        $reduced->setImageFormat('jpeg');
        $reduced->setImageCompressionQuality(90);
        $binary = $reduced->getImageBlob();
        $reduced->clear();

        return $binary;
    }
}
