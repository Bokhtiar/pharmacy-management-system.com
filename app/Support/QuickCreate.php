<?php

namespace App\Support;

use App\Enums\MasterType;
use App\Enums\PermissionCode;

/**
 * What the "+" popup next to a dropdown asks for, and where it is saved.
 */
final readonly class QuickCreate
{
    /**
     * @param  list<array{name: string, label: string, type: string, max: int|null, required: bool}>  $fields
     * @param  array<string, string>  $defaults  Sent along without being shown.
     */
    private function __construct(
        public string $title,
        public string $url,
        public PermissionCode $permission,
        public array $fields,
        public array $defaults = [],
    ) {}

    /**
     * @param  string  $key  "suppliers" or the value of a MasterType.
     */
    public static function for(string $key): self
    {
        if ($key === 'suppliers') {
            return new self('Add supplier', route('suppliers.store'), PermissionCode::PurchaseCreate, [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'max' => 150, 'required' => true],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'max' => 30, 'required' => true],
                ['name' => 'contact_person', 'label' => 'Contact person', 'type' => 'text', 'max' => 120, 'required' => false],
            ], ['opening_balance' => '0']);
        }

        $type = MasterType::from($key);
        $fields = [];

        foreach ($type->fields() as $name => $max) {
            $fields[] = ['name' => $name, 'label' => ucfirst($name), 'type' => 'text', 'max' => $max, 'required' => $name === $type->keyField()];
        }

        return new self("Add {$type->singular()}", route('masters.store', $type), $type->permission(), $fields);
    }
}
