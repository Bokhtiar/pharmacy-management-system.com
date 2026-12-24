<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateShopSettingRequest;
use App\Services\ShopSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShopSettingController extends Controller
{
    public function __construct(private readonly ShopSettingService $shopSettingService) {}

    public function edit(): View
    {
        return view('settings.edit', ['settings' => $this->shopSettingService->get()]);
    }

    public function update(UpdateShopSettingRequest $request): RedirectResponse
    {
        $this->shopSettingService->update($request->validated(), $request->file('logo'), $request->user(), $request->ip());

        return redirect()->route('settings.edit')->with('status', 'Shop settings have been saved.');
    }
}
