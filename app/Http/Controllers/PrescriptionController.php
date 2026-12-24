<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customers\PrescriptionRequest;
use App\Models\Prescription;
use App\Services\PrescriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrescriptionController extends Controller
{
    public function store(PrescriptionRequest $request, PrescriptionService $prescriptionService): RedirectResponse|JsonResponse
    {
        $prescription = $prescriptionService->store($request->validated(), $request->file('file'), $request->user());

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $prescription->id, 'url' => route('prescriptions.file', $prescription)]], 201);
        }

        return back()->with('status', 'Prescription has been uploaded.');
    }

    public function file(Prescription $prescription): StreamedResponse
    {
        abort_unless(Storage::disk(PrescriptionService::DISK)->exists($prescription->file_url), 404);

        return Storage::disk(PrescriptionService::DISK)->response($prescription->file_url, headers: [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
