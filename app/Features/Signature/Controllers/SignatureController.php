<?php

namespace App\Features\Signature\Controllers;

use App\Features\Signature\Requests\StoreSignatureRequest;
use App\Features\Signature\Requests\UpdateSignatureSettingsRequest;
use App\Http\Controllers\Controller;
use App\Models\DigitalSignature;
use App\Models\BATemplate;
use App\Models\FPTemplate;
use App\Models\MemoTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SignatureController extends Controller
{
    /**
     * Show the current user's digital signature page.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('profile.edit');
    }

    /**
     * Upload / replace digital signature.
     */
    public function store(StoreSignatureRequest $request)
    {
        $existing = DigitalSignature::where('user_id', auth()->id())->first();

        if ($existing) {
            Storage::disk('public')->delete($existing->signature_image);
            $existing->delete();
        }

        $path = $request->file('signature_image')->store('signatures', 'public');

        DigitalSignature::create([
            'user_id'        => auth()->id(),
            'signature_image' => $path,
            'certificate_no' => $request->certificate_no,
        ]);

        return back()->with('success', 'Tanda tangan digital berhasil disimpan.');
    }

    /**
     * Delete the current user's digital signature.
     */
    public function destroy()
    {
        $signature = DigitalSignature::where('user_id', auth()->id())->first();

        if ($signature) {
            Storage::disk('public')->delete($signature->signature_image);
            $signature->delete();
        }

        return back()->with('success', 'Tanda tangan digital berhasil dihapus.');
    }

    /**
     * Show signature schema settings for AM.
     */
    public function settings()
    {
        abort_unless(auth()->user()->isAM(), 403);

        return Inertia::render('Signature/Settings', [
            'templates' => MemoTemplate::where('is_active', true)->get()
                ->concat(BATemplate::where('is_active', true)->get())
                ->concat(FPTemplate::where('is_active', true)->get())
                ->sortBy([
                    ['category', 'asc'],
                    ['name', 'asc'],
                ])
                ->values(),
        ]);
    }

    /**
     * Update signature schema for a template.
     */
    public function updateSettings(UpdateSignatureSettingsRequest $request, string $type, int $template)
    {
        abort_unless(auth()->user()->isAM(), 403);

        $templateModel = match ($type) {
            'memo' => MemoTemplate::class,
            'ba' => BATemplate::class,
            'form' => FPTemplate::class,
            default => abort(404),
        };
        $template = $templateModel::findOrFail($template);
        $validated = $request->validated();
        $additionalSlots = collect($validated['signature_schema'] ?? [])->slice(2);

        $template->update([
            'signature_schema' => collect([
                ['label' => 'Dibuat oleh,', 'role' => 'Kepala Cabang', 'location' => 'document'],
                ['label' => 'Disetujui oleh,', 'role' => 'Area Manager', 'location' => 'document'],
            ])->concat($additionalSlots)
                ->map(fn ($slot) => [
                    'name' => $slot['name'] ?? '',
                    'role' => $slot['role'],
                    'location' => $slot['location'],
                ])->values()->all(),
        ]);

        return back();
    }
}
