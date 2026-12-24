<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['medicine_id', 'unit_name', 'conversion_factor', 'is_base_unit', 'is_default_sale_unit', 'is_default_purchase_unit'])]
class MedicineUnit extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'conversion_factor' => 'integer',
            'is_base_unit' => 'boolean',
            'is_default_sale_unit' => 'boolean',
            'is_default_purchase_unit' => 'boolean',
        ];
    }
}
