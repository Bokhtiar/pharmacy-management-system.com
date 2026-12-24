<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\MasterType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\MasterRequest;
use App\Models\Medicine;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MasterController extends Controller
{
    public function index(MasterType $type): View
    {
        return view('catalog.masters', [
            'type' => $type,
            'items' => $type->model()::withCount('medicines')->orderBy($type->keyField())->paginate(30),
        ]);
    }

    public function store(MasterRequest $request, MasterType $type): RedirectResponse
    {
        $type->model()::create($request->validated());

        return back()->with('status', 'Added.');
    }

    public function edit(MasterType $type, int $id): View
    {
        return view('catalog.master-edit', ['type' => $type, 'item' => $type->model()::findOrFail($id)]);
    }

    public function update(MasterRequest $request, MasterType $type, int $id): RedirectResponse
    {
        $type->model()::findOrFail($id)->update($request->validated());

        return redirect()->route('masters.index', $type)->with('status', 'Saved.');
    }

    public function destroy(MasterType $type, int $id): RedirectResponse
    {
        $item = $type->model()::findOrFail($id);

        // Deleted medicines still point to their manufacturer, category and rack.
        if (Medicine::withTrashed()->where($item->medicines()->getForeignKeyName(), $id)->exists()) {
            return back()->withErrors(['delete' => "{$item->{$type->keyField()}} is used by medicines and cannot be deleted."]);
        }

        $item->delete();

        return back()->with('status', 'Deleted.');
    }
}
