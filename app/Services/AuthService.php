<?php

namespace App\Services;

use App\Enums\LoginEventType;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(private readonly StatefulGuard $guard) {}

    /**
     * Log the user in and record the attempt. Inactive users are always refused.
     */
    public function login(string $email, string $password, bool $remember, ?string $ipAddress, ?string $userAgent): bool
    {
        $loggedIn = $this->guard->attempt(['email' => $email, 'password' => $password, 'is_active' => true], $remember);

        if (! $loggedIn) {
            UserLoginLog::create([
                'user_id' => User::withTrashed()->where('email', $email)->value('id'),
                'attempted_email' => $email,
                'event_type' => LoginEventType::LoginFailed,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            return false;
        }

        /** @var User $user */
        $user = $this->guard->user();
        $user->forceFill(['last_login_at' => now()])->save();
        $this->record($user, LoginEventType::LoginSuccess, $ipAddress, $userAgent);

        return true;
    }

    public function logout(User $user, ?string $ipAddress, ?string $userAgent): void
    {
        $this->record($user, LoginEventType::Logout, $ipAddress, $userAgent);
        $this->guard->logout();
    }

    /**
     * Change the password and invalidate existing "remember me" cookies.
     */
    public function changePassword(User $user, string $newPassword): void
    {
        $user->forceFill([
            'password_hash' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();
    }

    private function record(User $user, LoginEventType $event, ?string $ipAddress, ?string $userAgent): void
    {
        $user->loginLogs()->create([
            'event_type' => $event,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}
