<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    /**
     * Only fills an empty list, so categories deleted by the user stay deleted.
     */
    public function run(): void
    {
        if (ExpenseCategory::exists()) {
            return;
        }

        foreach (['Rent', 'Electricity', 'Salary', 'Transport', 'Misc'] as $name) {
            ExpenseCategory::create(['name' => $name]);
        }
    }
}
