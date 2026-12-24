<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffService
{
    private const AUDITED_FIELDS = ['full_name', 'email', 'phone', 'role_id', 'is_active'];

    public function __construct(private readonly AuditService $auditService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, ?string $ipAddress): User
    {
        return DB::transaction(function () use ($data, $actor, $ipAddress): User {
            $staff = User::create([
                ...Arr::only($data, self::AUDITED_FIELDS),
                'password_hash' => $data['password'],
            ]);

            $this->auditService->logAudit($actor->id, 'USER_CREATED', 'users', $staff->id, null, $staff->only(self::AUDITED_FIELDS), $ipAddress);

            return $staff;
        });
    }

    /**
     * An empty password leaves the current one unchanged.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $staff, array $data, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($staff, $data, $actor, $ipAddress): void {
            $before = $staff->only(self::AUDITED_FIELDS);
            $staff->fill(Arr::only($data, self::AUDITED_FIELDS));
            $passwordChanged = filled($data['password'] ?? null);

            if ($passwordChanged) {
                $staff->password_hash = $data['password'];
                $staff->setRememberToken(Str::random(60));
            }

            $changed = array_values(array_intersect(self::AUDITED_FIELDS, array_keys($staff->getDirty())));

            if ($changed === [] && ! $passwordChanged) {
                return;
            }

            $staff->save();
            $newValues = $staff->only($changed);

            if ($passwordChanged) {
                $newValues['password_changed'] = true;
            }

            $this->auditService->logAudit($actor->id, 'USER_UPDATED', 'users', $staff->id, Arr::only($before, $changed), $newValues, $ipAddress);
        });
    }

    public function delete(User $staff, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($staff, $actor, $ipAddress): void {
            $staff->delete();
            $this->auditService->logAudit($actor->id, 'USER_DELETED', 'users', $staff->id, $staff->only(self::AUDITED_FIELDS), null, $ipAddress);
        });
    }
}
