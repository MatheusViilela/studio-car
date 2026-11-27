<?php

namespace App\Services\ImageProcessing\Providers;

use App\Enums\PhotoKind;
use App\Services\ImageProcessing\Contracts\StudioComposer;
use App\Services\ImageProcessing\Integration;
use Illuminate\Support\Facades\Http;
use Imagick;
use RuntimeException;

/**
 * OpenAI image editing with two inputs: the yard photo (image 1) and the
 * empty studio (image 2). The prompts put vehicle fidelity first, then the
 * perspective and the lighting of a real studio shot.
 */
class OpenAiStudioComposer implements StudioComposer
{
    private const URL = 'https://api.openai.com/v1/images/edits';

    /** Inputs are reduced to this width: enough detail, smaller uploads. */
    private const INPUT_WIDTH = 1600;

    private const EXTERIOR_PROMPT = <<<'PROMPT'
        You are a professional automotive photographer and retoucher preparing a listing photo for a car dealership.

        INPUTS
        - Image 1: a real vehicle for sale, photographed outdoors in a dealership yard.
        - Image 2: an empty photography studio.

        TASK
        Create one photorealistic photograph of the exact vehicle from Image 1 standing inside the studio from Image 2, as if a professional had photographed it there with the same camera position and lens used in Image 1.

        1. VEHICLE FIDELITY (highest priority: this is a real car being sold, buyers will see it in person)
        - The vehicle must be identical to Image 1: same make, model, generation and trim; same body shape and proportions; same paint color, shade and finish; same wheels, rims, tires and center caps; same grille, badges and emblems; same headlights, taillights and fog lights; same mirrors, roof rails, antenna, trim and moldings; same window tint; same license plate, plate frame and any dealership plate; same stickers on the glass.
        - Keep every scratch, dent, chip, dirt mark and imperfection exactly where it is. Do not repair, clean, polish, restyle or beautify anything.
        - Keep the exact viewing angle of the vehicle: same side, same rotation, same height of view, same lens perspective. Do not rotate, mirror, stretch or re-pose it.
        - Do not add, remove or redesign any part, accessory, text or detail.

        2. REMOVE THE YARD
        - Remove everything that is not the vehicle: ground, sky, buildings, trees, poles, people and other cars, including what is visible through the vehicle windows. Through the glass, show the studio instead.

        3. SCENE AND PERSPECTIVE
        - Use the studio from Image 2: same walls, floor material, ceiling lights and color palette.
        - Re-frame the studio so its perspective matches Image 1: the horizon height and the vanishing lines of the floor and walls must agree with the camera height and angle of the vehicle photo. The vehicle must look photographed in that room, not pasted on it.
        - The vehicle stands on the studio floor, centered in the frame, with every visible tire touching the floor, at a natural scale for the room. Show the whole vehicle with comfortable empty space around it; never crop it.

        4. LIGHT AND INTEGRATION
        - The vehicle is lit by the soft studio lights of Image 2. Add soft contact shadows under each tire, a darker ambient-occlusion shadow under the body, and a subtle reflection on the floor consistent with its finish.
        - Reflections of the outdoor environment on the paint and glass may become soft studio reflections, but the paint color, finish and body lines must not change.
        - No halos, cut-out edges, color fringes or lighting mismatch between the vehicle and the room.

        OUTPUT
        One sharp, photorealistic, high-end studio photograph in landscape orientation. No text, watermarks, logos, people, props or additional vehicles.
        PROMPT;

    private const INTERIOR_PROMPT = <<<'PROMPT'
        You are a professional automotive photographer and retoucher preparing a listing photo for a car dealership.

        INPUTS
        - Image 1: the interior (cabin) of a real vehicle for sale, photographed in a dealership yard.
        - Image 2: an empty photography studio.

        TASK
        Create one photorealistic photograph of the exact cabin from Image 1, as if the vehicle were parked inside the studio from Image 2 when the photo was taken.

        1. CABIN FIDELITY (highest priority: this is a real car being sold)
        - Keep the framing, camera angle and lens perspective of Image 1 exactly.
        - Keep every element of the cabin identical: dashboard, steering wheel, instrument cluster, screens, buttons, vents, gear lever, pedals, seats, upholstery, stitching, door panels, headliner, pillars, mirrors and trim. Keep their colors, materials, wear, stains and imperfections. Do not repair, clean, restyle or beautify anything.
        - Keep any sticker or text on the glass exactly as it is.

        2. THE VIEW THROUGH THE GLASS
        - Replace everything seen through the windshield and every window (ground, sky, buildings, trees, other cars) with the studio from Image 2, seen from inside the car: matching perspective for the camera position, slightly out of focus because the camera focuses on the cabin.

        3. LIGHT
        - Adjust the light entering the cabin so it matches the soft studio lighting of Image 2: no hard sunlight patches or outdoor color casts. Do not change the colors of the materials.

        OUTPUT
        One sharp, photorealistic, high-end dealership interior photograph with the same framing as Image 1. No text, watermarks, logos, people or props added.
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
