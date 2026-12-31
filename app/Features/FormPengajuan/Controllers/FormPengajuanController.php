<?php

namespace App\Features\FormPengajuan\Controllers;

use App\Http\Controllers\Controller;
use App\Features\FormPengajuan\FPTemplateDefaults;
use App\Models\Branch;
use App\Models\FormPengajuan;
use App\Models\FormPengajuanAttachment;
use App\Models\FPTemplate;
use App\Mail\DocumentSubmitted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FormPengajuanController extends Controller
{
    public function create()
    {
        FPTemplateDefaults::ensureRequiredFormDefaults();

        return Inertia::render('FormPengajuan/Create', [
            'signature' => auth()->user()->digitalSignature,
            'branches' => auth()->user()
                ->availableBranchesForDocuments()
                ->with('area:id,name')
                ->orderBy('name')
                ->get(['branches.id', 'branches.name', 'branches.area_id']),
            'templates' => FPTemplate::activeUniqueByName('form'),
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $branchIds = $user->availableBranchesForDocuments()->pluck('branches.id')->all();
        $template = $request->input('template');
        $template = match ($template) {
            'Form Permohonan Pinjaman (FPP)' => 'form_permohonan_pinjaman',
            'Form Ijin Tidak Masuk Kerja (FITMK)' => 'form_ijin_tidak_masuk_kerja',
            'Form Pengajuan Lainnya' => 'form_pengajuan_lainnya',
            default => $template,
        };
        if (empty($request->input('title')) && $template === 'form_pengajuan_lainnya') {
            $request->merge(['title' => 'Form Pengajuan Lainnya']);
        }
        $request->merge(['template' => $template]);
        $isSubmit = $request->boolean('submit');
        $isOtherTemplate = $template === 'form_pengajuan_lainnya';
        $required = Rule::requiredIf($isSubmit && !$isOtherTemplate);
        $requiredForLoan = Rule::requiredIf($isSubmit && $template === 'form_permohonan_pinjaman');
        $requiredForLeave = Rule::requiredIf($isSubmit && $template === 'form_ijin_tidak_masuk_kerja');
        $requiredForOtherLeave = Rule::requiredIf(
            $isSubmit
            && $template === 'form_ijin_tidak_masuk_kerja'
            && $request->input('meta.request_data.leave_type') === 'lainnya'
        );
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->whereIn('id', $branchIds)],
            'template' => ['required', 'string', Rule::in(FormPengajuan::TEMPLATES)],
            'meta.request_data' => 'nullable|array:full_name,position,work_location,employment_date,late_months,absence_months,request_number,salary_after_approval,minimum_salary,loan_amount,repayment_months,salary_deduction,loan_type,leave_type,leave_type_other,start_date,duration,reason,handover,substitute,substitute_position,phone',
            'meta.request_data.full_name' => [$required, 'nullable', 'string', 'max:255'],
            'meta.request_data.position' => 'nullable|string|max:255',
            'meta.request_data.work_location' => 'nullable|string|max:255',
            'meta.request_data.employment_date' => 'nullable|date',
            'meta.request_data.late_months' => 'nullable|integer|min:0|max:1200',
            'meta.request_data.absence_months' => 'nullable|integer|min:0|max:1200',
            'meta.request_data.request_number' => 'nullable|string|max:100',
            'meta.request_data.salary_after_approval' => 'nullable|string|max:100',
            'meta.request_data.minimum_salary' => 'nullable|string|max:100',
            'meta.request_data.loan_amount' => [$requiredForLoan, 'nullable', 'string', 'max:100'],
            'meta.request_data.repayment_months' => [$requiredForLoan, 'nullable', 'integer', 'min:1', 'max:1200'],
            'meta.request_data.salary_deduction' => [$requiredForLoan, 'nullable', 'in:Bersedia,Tidak bersedia'],
            'meta.request_data.loan_type' => [$requiredForLoan, 'nullable', 'in:pinjaman_uang,pembelian_barang'],
            'meta.request_data.leave_type' => [$requiredForLeave, 'nullable', 'in:cuti_tahunan,ijin,cuti_melahirkan,cuti_khusus,sakit,lainnya'],
            'meta.request_data.leave_type_other' => [$requiredForOtherLeave, 'nullable', 'string', 'max:255'],
            'meta.request_data.start_date' => [$requiredForLeave, 'nullable', 'date'],
            'meta.request_data.duration' => [$requiredForLeave, 'nullable', 'integer', 'min:1', 'max:365'],
            'meta.request_data.reason' => [$required, 'nullable', 'string', 'max:5000'],
            'meta.request_data.handover' => 'nullable|string|max:255',
            'meta.request_data.substitute' => 'nullable|string|max:255',
            'meta.request_data.substitute_position' => 'nullable|string|max:255',
            'meta.request_data.phone' => 'nullable|string|max:100',
            'attachments' => [
                $isOtherTemplate ? 'required' : 'nullable',
                'array',
                $isOtherTemplate ? 'min:1' : 'nullable',
                'max:3',
            ],
            'attachments.*' => 'file|mimes:pdf|max:10240',
            'signature_image' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'submit' => 'required|boolean',
            'title' => 'required|string|max:500',
        ], [
            'attachments.required' => 'Lampiran berkas Form Pengajuan (PDF) wajib diunggah.',
            'attachments.min' => 'Lampiran berkas Form Pengajuan (PDF) wajib diunggah minimal 1 berkas.',
            'attachments.max' => 'Maksimal 3 lampiran berkas.',
            'attachments.*.file' => 'File lampiran tidak valid.',
            'attachments.*.mimes' => 'Format file lampiran harus berupa PDF.',
            'attachments.*.max' => 'Ukuran masing-masing file lampiran maksimal 10 MB.',
        ]);

        if ($isSubmit && !$user->digitalSignature) {
            return back()->withErrors([
                'signature' => 'Tanda tangan digital KC wajib diisi sebelum Form Pengajuan dikirim ke Area Manager.',
            ]);
        }

        $branch = Branch::findOrFail($validated['branch_id']);
        $storedPaths = [];

        try {
            $form = DB::transaction(function () use ($validated, $user, $branch, $request, &$storedPaths) {
                $form = FormPengajuan::create([
                    'template' => $validated['template'],
                    'title' => $validated['title'],
                    'data' => $validated['meta']['request_data'] ?? [],
                    'branch_id' => $branch->id,
                    'created_by' => $user->id,
                    'area_manager_id' => $user->areaManagerForBranch($branch)?->id,
                    'status' => $validated['submit'] ? FormPengajuan::STATUS_SUBMITTED : FormPengajuan::STATUS_DRAFT,
                    'submitted_at' => $validated['submit'] ? now() : null,
                ]);

                foreach ($request->file('attachments', []) as $file) {
                    $path = $file->store('form-pengajuan-attachments/' . $form->id, 'public');
                    if (!$path) {
                        throw new \RuntimeException('Lampiran Form Pengajuan gagal disimpan.');
                    }

                    $storedPaths[] = $path;
                    $form->attachments()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                    ]);
                }

                return $form;
            });
        } catch (\Throwable $exception) {
            if ($storedPaths && !Storage::disk('public')->delete($storedPaths)) {
                \Log::warning('Gagal membersihkan lampiran Form Pengajuan setelah penyimpanan gagal.', [
                    'paths' => $storedPaths,
                ]);
            }

            throw $exception;
        }

        $routeParameters = ['formPengajuan' => $form->id];
        if ($request->boolean('submit_after_save')) {
            $routeParameters['submit'] = 1;
        }

        // Kirim langsung dari server bila TTD sudah ada, tanpa singgah di halaman edit.
        if ($request->boolean('submit_after_save') && ($user->digitalSignature || $request->hasFile('signature_image'))) {
            $response = $this->submit($request, $form);

            if ($form->fresh()->status === FormPengajuan::STATUS_SUBMITTED) {
                return $response;
            }
        }

        $redirect = redirect()->route('form-pengajuan.edit', $routeParameters);

        // Saat langsung kirim, toast cukup dari proses submit agar tidak dobel.
        return $request->boolean('submit_after_save')
            ? $redirect
            : $redirect->with('success', 'Draft Form Pengajuan berhasil disimpan.');
    }

    /**
     * Halaman edit Form Pengajuan (hanya draft/rejected).
     */
    public function edit(Request $request, FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless($formPengajuan->created_by === $user->id, 403);

        FPTemplateDefaults::ensureRequiredFormDefaults();

        if (!in_array($formPengajuan->status, [FormPengajuan::STATUS_DRAFT, FormPengajuan::STATUS_REJECTED])) {
            return redirect()->route('form-pengajuan.show', $formPengajuan->id)
                ->with('error', 'Form Pengajuan tidak bisa diedit.');
        }

        $formPengajuan->load(['attachments', 'creator.digitalSignature']);

        return Inertia::render('FormPengajuan/Edit', [
            'formPengajuan' => $formPengajuan,
            'openSubmit'    => $request->boolean('submit'),
            'signature'     => $user->digitalSignature,
            'branches'      => $user->availableBranchesForDocuments()
                ->with('area:id,name')
                ->orderBy('name')
                ->get(['branches.id', 'branches.name', 'branches.area_id']),
            'templates'     => FPTemplate::where('is_active', true)
                ->get(),
        ]);
    }

    /**
     * Simpan perubahan draft Form Pengajuan.
     */
    public function update(Request $request, FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless($formPengajuan->created_by === $user->id, 403);

        if (!in_array($formPengajuan->status, [FormPengajuan::STATUS_DRAFT, FormPengajuan::STATUS_REJECTED])) {
            return back()->withErrors(['status' => 'Form Pengajuan tidak bisa diedit.']);
        }

        $validated = $request->validate([
            'meta.request_data' => 'nullable|array:full_name,position,work_location,employment_date,late_months,absence_months,request_number,salary_after_approval,minimum_salary,loan_amount,repayment_months,salary_deduction,loan_type,leave_type,leave_type_other,start_date,duration,reason,handover,substitute,substitute_position,phone',
            'meta.request_data.full_name' => ['nullable', 'string', 'max:255'],
            'meta.request_data.position' => 'nullable|string|max:255',
            'meta.request_data.work_location' => 'nullable|string|max:255',
            'meta.request_data.employment_date' => 'nullable|date',
            'meta.request_data.late_months' => 'nullable|integer|min:0|max:1200',
            'meta.request_data.absence_months' => 'nullable|integer|min:0|max:1200',
            'meta.request_data.request_number' => 'nullable|string|max:100',
            'meta.request_data.salary_after_approval' => 'nullable|string|max:100',
            'meta.request_data.minimum_salary' => 'nullable|string|max:100',
            'meta.request_data.loan_amount' => ['nullable', 'string', 'max:100'],
            'meta.request_data.repayment_months' => ['nullable', 'integer', 'min:1', 'max:1200'],
            'meta.request_data.salary_deduction' => ['nullable', 'in:Bersedia,Tidak bersedia'],
            'meta.request_data.loan_type' => ['nullable', 'in:pinjaman_uang,pembelian_barang'],
            'meta.request_data.leave_type' => ['nullable', 'in:cuti_tahunan,ijin,cuti_melahirkan,cuti_khusus,sakit,lainnya'],
            'meta.request_data.leave_type_other' => ['nullable', 'string', 'max:255'],
            'meta.request_data.start_date' => ['nullable', 'date'],
            'meta.request_data.duration' => ['nullable', 'integer', 'min:1', 'max:365'],
            'meta.request_data.reason' => ['nullable', 'string', 'max:5000'],
            'meta.request_data.handover' => 'nullable|string|max:255',
            'meta.request_data.substitute' => 'nullable|string|max:255',
            'meta.request_data.substitute_position' => 'nullable|string|max:255',
            'meta.request_data.phone' => 'nullable|string|max:100',
            'title'             => 'required|string|max:500',
        ]);

        $formPengajuan->update([
            'title' => $validated['title'],
            'data'  => $validated['meta']['request_data'] ?? $formPengajuan->data,
        ]);

        // Toast ditampilkan oleh frontend (Edit.vue) agar tidak dobel saat simpan + kirim.
        return redirect()->route('form-pengajuan.edit', $formPengajuan->id);
    }

    /**
     * Kirim Form Pengajuan ke Area Manager.
     */
    public function submit(Request $request, FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless($formPengajuan->created_by === $user->id, 403);

        if (!in_array($formPengajuan->status, [FormPengajuan::STATUS_DRAFT, FormPengajuan::STATUS_REJECTED])) {
            return back()->withErrors(['status' => 'Form Pengajuan tidak bisa disubmit.']);
        }

        // Validasi / simpan TTD KC
        $signature = $user->digitalSignature;
        if (!$signature && $request->hasFile('signature_image')) {
            $request->validate([
                'signature_image' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            ]);
            $encodedImage = \App\Models\DigitalSignature::encodeUploadedImage($request->file('signature_image'));
            $user->digitalSignature()->updateOrCreate([], ['signature_image' => $encodedImage]);
            $signature = $user->fresh()->digitalSignature;
        }

        if (!$signature) {
            return back()->withErrors(['signature' => 'Tanda tangan digital KC wajib diunggah sebelum Form Pengajuan dikirim ke Area Manager.']);
        }

        if (!$formPengajuan->area_manager_id && $formPengajuan->branch) {
            $formPengajuan->update(['area_manager_id' => $user->areaManagerForBranch($formPengajuan->branch)?->id]);
        }

        if (!$formPengajuan->area_manager_id) {
            return back()->withErrors(['area_manager' => 'Area Manager belum tersedia untuk area ini.']);
        }

        $formPengajuan->update([
            'status'       => FormPengajuan::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->notifyAreaManager($formPengajuan);

        return redirect()->route('form-pengajuan.show', $formPengajuan->id)
            ->with('success', 'Form Pengajuan berhasil dikirim ke Area Manager.');
    }

    public function show(FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless(
            $user->isAdmin()
                || ($user->isKC() && $formPengajuan->created_by === $user->id)
                || ($user->isAM() && $formPengajuan->area_manager_id === $user->id),
            403
        );

        $formPengajuan->load(['branch.area', 'creator.digitalSignature', 'areaManager.digitalSignature', 'approver.digitalSignature', 'attachments']);

        return Inertia::render('FormPengajuan/Show', [
            'formPengajuan' => $formPengajuan,
        ]);
    }

    public function index()
    {
        $items = FormPengajuan::with(['branch:id,name', 'creator:id,name', 'areaManager:id,name'])
            ->where('created_by', auth()->id())
            ->orderByDesc('updated_at')
            ->get();

        return Inertia::render('FormPengajuan/Index', ['items' => $items]);
    }

    public function history(FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless(
            $user->isAdmin()
                || ($user->isKC() && $formPengajuan->created_by === $user->id)
                || ($user->isAM() && $formPengajuan->area_manager_id === $user->id),
            403
        );

        $formPengajuan->load(['branch.area', 'creator.area', 'creator.digitalSignature', 'areaManager.area', 'areaManager.digitalSignature', 'approver.digitalSignature', 'attachments']);

        return Inertia::render('FormPengajuan/Show', ['formPengajuan' => $formPengajuan]);
    }

    public function review(FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless($formPengajuan->area_manager_id === $user->id, 403);
        $formPengajuan->load(['branch.area', 'creator.area', 'creator.digitalSignature', 'areaManager.area', 'areaManager.digitalSignature', 'attachments']);

        return Inertia::render('Approval/ReviewFormPengajuan', [
            'formPengajuan' => $formPengajuan,
            'signature' => $user->digitalSignature,
        ]);
    }

    public function approve(FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless($formPengajuan->area_manager_id === $user->id, 403);
        abort_unless($formPengajuan->status === FormPengajuan::STATUS_SUBMITTED, 422, 'Form Pengajuan ini tidak sedang menunggu persetujuan.');
        if (!$user->digitalSignature) {
            return back()->withErrors(['signature' => 'Tanda tangan digital belum terdaftar. Silakan upload terlebih dahulu.']);
        }

        $formPengajuan->update([
            'status' => FormPengajuan::STATUS_APPROVED,
            'approved_by' => $user->id,
            'rejection_notes' => null,
        ]);

        return redirect()->route('approvals.pending')->with('success', 'Form Pengajuan berhasil disetujui.');
    }

    public function reject(Request $request, FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless($formPengajuan->area_manager_id === $user->id, 403);
        abort_unless($formPengajuan->status === FormPengajuan::STATUS_SUBMITTED, 422, 'Form Pengajuan ini tidak sedang menunggu persetujuan.');
        $validated = $request->validate(['notes' => 'required|string|max:1000']);
        $formPengajuan->update([
            'status' => FormPengajuan::STATUS_REJECTED,
            'rejection_notes' => $validated['notes'],
        ]);

        return redirect()->route('approvals.pending')->with('success', 'Form Pengajuan berhasil ditolak.');
    }

    public function uploadAttachment(Request $request, FormPengajuan $formPengajuan)
    {
        $user = auth()->user();
        abort_unless($formPengajuan->created_by === $user->id, 403);

        if (!in_array($formPengajuan->status, [FormPengajuan::STATUS_DRAFT, FormPengajuan::STATUS_REJECTED])) {
            return back()->withErrors(['status' => 'Tidak bisa menambah lampiran pada Form Pengajuan yang sudah dikirim.']);
        }

        if ($formPengajuan->attachments()->count() >= 3) {
            return back()->withErrors(['file' => 'Form Pengajuan maksimal memiliki 3 lampiran.']);
        }

        $request->validate(['file' => 'required|file|mimes:pdf|max:10240']);
        $file = $request->file('file');
        $path = $file->store('form-pengajuan-attachments/' . $formPengajuan->id, 'public');

        $formPengajuan->attachments()->create([
            'file_path'     => $path,
            'original_name' => $file->getClientOriginalName(),
        ]);

        return back()->with('success', 'Lampiran berhasil diupload.');
    }

    public function deleteAttachment(FormPengajuan $formPengajuan, FormPengajuanAttachment $attachment)
    {
        abort_unless($attachment->form_pengajuan_id === $formPengajuan->id, 404);
        abort_unless($formPengajuan->created_by === auth()->id(), 403);
        abort_unless(in_array($formPengajuan->status, [FormPengajuan::STATUS_DRAFT, FormPengajuan::STATUS_REJECTED]), 403);

        Storage::disk('public')->delete($attachment->file_path);
        $attachment->delete();

        return back()->with('success', 'Lampiran Form Pengajuan berhasil dihapus.');
    }

    public function destroy(FormPengajuan $formPengajuan)
    {
        $user = auth()->user();

        if ($user->isKC()) {
            abort_unless($formPengajuan->created_by === $user->id, 403);

            if ($formPengajuan->status !== FormPengajuan::STATUS_DRAFT) {
                return back()->withErrors(['status' => 'Hanya Form Pengajuan draft yang bisa dihapus.']);
            }
        } elseif ($user->isAM()) {
            abort_unless($formPengajuan->area_manager_id === $user->id, 403);

            if ($formPengajuan->status !== FormPengajuan::STATUS_SUBMITTED) {
                return back()->withErrors(['status' => 'Hanya Form Pengajuan yang sedang diajukan yang bisa dihapus oleh Area Manager.']);
            }
        } elseif ($user->isAdmin()) {
            if ($formPengajuan->status !== FormPengajuan::STATUS_APPROVED) {
                return back()->withErrors(['status' => 'Hanya Form Pengajuan yang sudah disetujui yang bisa dihapus oleh Admin.']);
            }
        } else {
            abort(403);
        }

        $formPengajuan->loadMissing('attachments');
        foreach ($formPengajuan->attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
        }
        if ($formPengajuan->attachment_path) {
            Storage::disk('public')->delete($formPengajuan->attachment_path);
        }

        $formPengajuan->delete();

        $redirectRoute = match (true) {
            $user->isAdmin() => 'dashboard',
            $user->isAM() => 'approvals.pending',
            default => 'form-pengajuan.index',
        };

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Form Pengajuan berhasil dihapus.');
    }

    /**
     * Kirim email ke Area Manager (diantrekan, kegagalan tidak membatalkan pengiriman).
     */
    private function notifyAreaManager(FormPengajuan $doc): void
    {
        $doc->loadMissing(['creator', 'areaManager', 'branch']);

        if (!$doc->areaManager?->email || !$doc->creator) {
            return;
        }

        \App\Support\AsyncMail::send(
            $doc->areaManager->email,
            new DocumentSubmitted(
                'Form Pengajuan',
                $doc->title,
                $doc->code,
                $doc->branch?->name,
                $doc->creator,
                $doc->areaManager,
                route('approvals.form-pengajuan.review', $doc->id),
                $doc->submitted_at,
            ),
            'Form Pengajuan'
        );
    }}
