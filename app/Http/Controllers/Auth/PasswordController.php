<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request, AuthService $authService): RedirectResponse
    {
        $authService->changePassword($request->user(), $request->validated('password'));

        return redirect()->route('password.edit')->with('status', 'Your password has been changed.');
    }
}
