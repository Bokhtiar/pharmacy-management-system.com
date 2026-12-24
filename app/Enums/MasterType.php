<?php

namespace App\Enums;

use App\Models\Manufacturer;
use App\Models\MedicineCategory;
use App\Models\Rack;
use Illuminate\Database\Eloquent\Model;

/**
 * The simple lists on the catalog setup page. The value is used in the URL.
 */
enum MasterType: string
{
    case Manufacturers = 'manufacturers';
    case Categories = 'categories';
    case Racks = 'racks';

    /**
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this) {
            self::Manufacturers => Manufacturer::class,
            self::Categories => MedicineCategory::class,
            self::Racks => Rack::class,
        };
    }

    /**
     * Editable fields with their maximum lengths. The first one is required and unique.
     *
     * @return array<string, int>
     */
    public function fields(): array
    {
        return match ($this) {
            self::Manufacturers => ['name' => 150, 'country' => 80],
            self::Categories => ['name' => 100],
            self::Racks => ['code' => 40, 'description' => 255],
        };
    }

    public function keyField(): string
    {
        return array_key_first($this->fields());
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
