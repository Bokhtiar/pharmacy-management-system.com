<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        ExpenseCategory::create($this->validated($request));

        return back()->with('status', 'Category has been added.');
    }

    public function update(Request $request, ExpenseCategory $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return back()->with('status', 'Category has been renamed.');
    }

    public function destroy(ExpenseCategory $category): RedirectResponse
    {
        if ($category->expenses()->exists()) {
            return back()->withErrors(['name' => "{$category->name} is used by expenses and cannot be deleted."]);
        }

        $category->delete();

        return back()->with('status', 'Category has been deleted.');
    }

    /**
     * @return array{name: string}
     */
    private function validated(Request $request, ?ExpenseCategory $category = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('expense_categories')->ignore($category)]]);
    }
}
