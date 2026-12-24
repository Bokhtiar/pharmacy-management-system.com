<?php

namespace App\Services;

use App\Models\Prescription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PrescriptionService
{
    /**
     * Prescriptions are private: they are stored outside the public folder and
     * only served to logged-in staff.
     */
    public const DISK = 'local';

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, UploadedFile $file, User $actor): Prescription
    {
        $path = $file->store('prescriptions', self::DISK);

        if ($path === false) {
            throw new RuntimeException('The prescription could not be stored.');
        }

        try {
            return Prescription::create([...Arr::except($data, 'file'), 'file_url' => $path, 'uploaded_by' => $actor->id]);
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }
    }
}
