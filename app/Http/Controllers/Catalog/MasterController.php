<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\MasterType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\MasterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function index(Request $request, MasterType $type): View
    {
        Gate::authorize($type->permission()->value);
        $term = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;

        return view('catalog.masters', [
            'type' => $type,
            'items' => $type->model()::withCount("{$type->usedBy()} as used_count")
                ->when($term, fn ($query) => $query->whereLike($type->keyField(), "%{$term}%"))
                ->orderBy($type->keyField())->paginate(30)->withQueryString(),
        ]);
    }

    /**
     * Also answers the "+" popup next to a dropdown with JSON.
     */
    public function store(MasterRequest $request, MasterType $type): RedirectResponse|JsonResponse
    {
        $item = $type->model()::create($request->validated());
        $label = $item->{$type->keyField()};

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $item->getKey(), 'label' => $label]], 201);
        }

        return redirect()->route('masters.index', $type)->with('status', "{$label} has been added.");
    }

    public function edit(MasterType $type, int $id): View
    {
        Gate::authorize($type->permission()->value);

        return view('catalog.master-edit', ['type' => $type, 'item' => $type->model()::findOrFail($id)]);
    }

    public function update(MasterRequest $request, MasterType $type, int $id): RedirectResponse
    {
        $type->model()::findOrFail($id)->update($request->validated());

        return redirect()->route('masters.index', $type)->with('status', 'Saved.');
    }

    public function destroy(MasterType $type, int $id): RedirectResponse
    {
        Gate::authorize($type->permission()->value);
        $item = $type->model()::findOrFail($id);

        if ($type->isUsed($item)) {
            return back()->withErrors(['delete' => "{$item->{$type->keyField()}} is used by {$type->usedBy()} and cannot be deleted."]);
        }

        $item->delete();

        return back()->with('status', 'Deleted.');
    }
}
