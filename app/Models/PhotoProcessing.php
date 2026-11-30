<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\PhotoProcessingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One photo sent to the studio, counted against the plan or the test
 * allowance. Kept even when the photo is processed again or deleted.
 *
 * @property int $id
 * @property int|null $vehicle_photo_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'vehicle_photo_id'])]
class PhotoProcessing extends Model
{
    /** @use HasFactory<PhotoProcessingFactory> */
    use BelongsToCompany, HasFactory;
}
