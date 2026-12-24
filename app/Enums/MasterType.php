<?php

namespace App\Enums;

use App\Models\ExpenseCategory;
use App\Models\Manufacturer;
use App\Models\MedicineCategory;
use App\Models\Rack;
use Illuminate\Database\Eloquent\Model;

/**
 * The simple lists on the system settings page. The value is used in the URL.
 */
enum MasterType: string
{
    case Manufacturers = 'manufacturers';
    case Categories = 'categories';
    case Racks = 'racks';
    case ExpenseCategories = 'expense-categories';

    /**
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this) {
            self::Manufacturers => Manufacturer::class,
            self::Categories => MedicineCategory::class,
            self::Racks => Rack::class,
            self::ExpenseCategories => ExpenseCategory::class,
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
            self::ExpenseCategories => ['name' => 80],
        };
    }

    public function keyField(): string
    {
        return array_key_first($this->fields());
    }

    public function label(): string
    {
        return ucfirst(str_replace('-', ' ', $this->value));
    }

    public function singular(): string
    {
        return match ($this) {
            self::Manufacturers => 'manufacturer',
            self::Categories => 'medicine category',
            self::Racks => 'rack',
            self::ExpenseCategories => 'expense category',
        };
    }

    public function permission(): PermissionCode
    {
        return $this === self::ExpenseCategories ? PermissionCode::ExpenseManage : PermissionCode::CatalogManage;
    }

    /**
     * The relation to the records that use an entry of this list.
     */
    public function usedBy(): string
    {
        return $this === self::ExpenseCategories ? 'expenses' : 'medicines';
    }

    /**
     * Deleted medicines count too: they still point to their manufacturer, category and rack.
     */
    public function isUsed(Model $item): bool
    {
        $query = $item->{$this->usedBy()}();

        return ($this === self::ExpenseCategories ? $query : $query->withTrashed())->exists();
    }
}
