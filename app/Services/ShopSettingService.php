<?php

namespace App\Services;

use App\Models\ShopSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ShopSettingService
{
    private const LOGO_URL_PREFIX = '/storage/';

    public function __construct(private readonly AuditService $auditService) {}

    public function get(): ShopSetting
    {
        return ShopSetting::findOrFail(ShopSetting::SINGLETON_ID);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, ?UploadedFile $logo, User $actor, ?string $ipAddress): void
    {
        $newLogo = $logo === null ? null : $this->storeLogo($logo);

        try {
            $oldLogoUrl = DB::transaction(function () use ($data, $newLogo, $actor, $ipAddress): ?string {
                $settings = ShopSetting::lockForUpdate()->findOrFail(ShopSetting::SINGLETON_ID);
                $oldLogoUrl = $settings->logo_url;
                $before = $settings->attributesToArray();

                $settings->fill(Arr::except($data, 'logo'));

                if ($newLogo !== null) {
                    $settings->logo_url = self::LOGO_URL_PREFIX.$newLogo;
                }

                $changed = array_keys($settings->getDirty());

                if ($changed !== []) {
                    $settings->save();
                    $this->auditService->logAudit(
                        $actor->id, 'SETTINGS_UPDATED', 'shop_settings', $settings->id,
                        Arr::only($before, $changed), $settings->only($changed), $ipAddress,
                    );
                }

                return $oldLogoUrl;
            });
        } catch (Throwable $exception) {
            if ($newLogo !== null) {
                Storage::disk('public')->delete($newLogo);
            }

            throw $exception;
        }

        if ($newLogo !== null && $oldLogoUrl !== null) {
            Storage::disk('public')->delete(Str::after($oldLogoUrl, self::LOGO_URL_PREFIX));
        }
    }

    private function storeLogo(UploadedFile $logo): string
    {
        $path = $logo->store('logos', 'public');

        if ($path === false) {
            throw new RuntimeException('The logo could not be stored.');
        }

        return $path;
    }
}
