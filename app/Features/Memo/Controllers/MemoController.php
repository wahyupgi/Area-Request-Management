<?php

namespace App\Features\Memo\Controllers;

use App\Features\Memo\Repositories\MemoRepository;
use App\Features\Memo\Requests\StoreMemoRequest;
use App\Features\Memo\Requests\SubmitMemoRequest;
use App\Features\Memo\Requests\UpdateMemoRequest;
use App\Features\Memo\Requests\UploadAttachmentRequest;
use App\Features\Memo\Services\MemoService;
use App\Http\Controllers\Controller;
use App\Features\Memo\MemoTemplateDefaults;
use App\Models\Memo;
use App\Models\MemoAttachment;
use App\Models\MemoTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MemoController extends Controller
{
    public function __construct(
        protected MemoService $service,
        protected MemoRepository $memoRepository,
    ) {}

    /**
     * List memos for KC user.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $memos = $this->memoRepository->listForUser(
            $user,
            $request->input('status'),
            $perPage,
        );

        return Inertia::render('Memo/Index', [
            'memos' => $memos,
            'filters' => $request->only('status'),
        ]);
    }

    /**
     * Show create memo form.
     */
    public function create()
    {
        MemoTemplateDefaults::ensureRequiredMemoDefaults();
        $templates = MemoTemplate::activeUniqueByName('memo');

        return Inertia::render('Memo/Create', [
            'signature' => auth()->user()->digitalSignature,
            'templates' => $templates,
            'branches' => auth()->user()
                ->availableBranchesForDocuments()
                ->with('area:id,name')
                ->orderBy('name')
                ->get(['branches.id', 'branches.name', 'branches.area_id']),
        ]);
    }

    /**
     * Store a new memo (as draft).
     */
    public function store(StoreMemoRequest $request)
    {
        $memo = $this->service->createDraft($request);

        // Kirim langsung dari server bila TTD sudah ada / diunggah, tanpa singgah di halaman edit.
        $user = auth()->user();
        if ($request->boolean('submit_after_save') && ($user->digitalSignature || $request->hasFile('signature_image'))) {
            $response = $this->performSubmit($request, $memo);

            if ($memo->fresh()->status === 'submitted') {
                return $response;
            }
        }

        $routeParameters = ['memo' => $memo->id];
        if ($request->boolean('submit_after_save')) {
            $routeParameters['submit'] = 1;
        }

        // Toast "draft tersimpan" ditampilkan oleh frontend (Create.vue) agar tidak dobel.
        return redirect()->route('memos.edit', $routeParameters);
    }

    /**
     * Show memo detail.
     */
    public function show(Memo $memo)
    {
        $this->service->authorizeAccess($memo);

        $this->service->markNotificationsRead($memo);

        $memo->load(['template', 'branch.area', 'creator.digitalSignature', 'areaManager.digitalSignature', 'attachments', 'approvals.approver', 'approvals.signature']);
        $this->service->loadConfiguredSigners($memo);

        return Inertia::render('Memo/Show', [
            'memo' => $memo,
        ]);
    }

    /**
     * Show edit form (only for draft/rejected memos).
     */
    public function edit(Request $request, Memo $memo)
    {
        $user = auth()->user();

        if ($memo->created_by !== $user->id) {
            abort(403);
        }

        if (!in_array($memo->status, ['draft', 'rejected'])) {
            return redirect()->route('memos.show', $memo->id)
                ->with('error', 'Memo tidak bisa diedit.');
        }

        MemoTemplateDefaults::ensureRequiredMemoDefaults();

        $memo->load(['template', 'attachments', 'approvals.approver', 'creator.digitalSignature']);
        $templates = MemoTemplate::activeUniqueByName('memo');

        return Inertia::render('Memo/Edit', [
            'memo' => $memo,
            'templates' => $templates,
            'signature' => $user->digitalSignature,
            'openSignature' => $request->boolean('submit'),
        ]);
    }

    /**
     * Update memo (only draft/rejected).
     */
    public function update(UpdateMemoRequest $request, Memo $memo)
    {
        $user = auth()->user();

        if ($memo->created_by !== $user->id) {
            abort(403);
        }

        if (!in_array($memo->status, ['draft', 'rejected'])) {
            return back()->withErrors(['status' => 'Memo tidak bisa diedit.']);
        }

        $memo->update([
            'code' => $memo->code,
            'title' => $request->title,
            'field_values' => $request->field_values ?? [],
            'status' => 'draft',
        ]);

        // Toast ditampilkan oleh frontend (Edit.vue) agar tidak dobel saat simpan + kirim.
        return redirect()->route('memos.edit', $memo->id);
    }

    /**
     * Submit memo to AM.
     */
    public function submit(SubmitMemoRequest $request, Memo $memo)
    {
        return $this->performSubmit($request, $memo);
    }

    /**
     * Proses kirim memo ke AM (dipakai oleh submit() dan store() untuk kirim langsung).
     */
    private function performSubmit(Request $request, Memo $memo)
    {
        $user = auth()->user();

        if ($memo->created_by !== $user->id) {
            abort(403);
        }

        if (!in_array($memo->status, ['draft', 'rejected'])) {
            return back()->withErrors(['status' => 'Memo tidak bisa disubmit.']);
        }

        $errors = $this->service->validateRequiredFields($memo);
        if (!empty($errors)) {
            return back()->withErrors($errors);
        }

        if (!$memo->area_manager_id && $memo->branch) {
            $memo->update(['area_manager_id' => $user->areaManagerForBranch($memo->branch)?->id]);
        }

        if (!$memo->area_manager_id) {
            return back()->withErrors(['area_manager' => 'Area Manager belum tersedia untuk area ini.']);
        }

        $signature = $this->service->resolveSignature($request, $user);

        if (!$signature) {
            return back()->withErrors(['signature' => 'Tanda tangan digital KC wajib diunggah sebelum memo dikirim ke Area Manager.']);
        }

        $this->service->submitMemo($memo);

        return redirect()->route('memos.show', $memo->id)
            ->with('success', 'Internal Memo berhasil dikirim ke Area Manager.');
    }

    /**
     * Upload attachment to memo.
     */
    public function uploadAttachment(UploadAttachmentRequest $request, Memo $memo)
    {
        $user = auth()->user();

        if ($memo->created_by !== $user->id) {
            abort(403);
        }

        if (!in_array($memo->status, ['draft', 'rejected'])) {
            return back()->withErrors(['status' => 'Tidak bisa menambah lampiran pada memo yang sudah dikirim.']);
        }

        if ($memo->attachments()->count() >= 3) {
            return back()->withErrors(['file' => 'Memo maksimal memiliki 3 lampiran.']);
        }

        $file = $request->file('file');
        $this->service->storeAttachment($memo, $file);

        return back()->with('success', 'Lampiran berhasil diupload.');
    }

    /**
     * Delete attachment.
     */
    public function deleteAttachment(Memo $memo, MemoAttachment $attachment)
    {
        $user = auth()->user();

        if ($memo->created_by !== $user->id) {
            abort(403);
        }

        if ($attachment->memo_id !== $memo->id) {
            abort(404);
        }

        if (!in_array($memo->status, ['draft', 'rejected'])) {
            return back()->withErrors(['status' => 'Tidak bisa menghapus lampiran.']);
        }

        $this->service->deleteAttachment($attachment);

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    /**
     * Delete memo (KC: draft only, AM: submitted only, ADMIN: approved only).
     */
    public function destroy(Memo $memo)
    {
        $user = auth()->user();

        if ($user->isKC()) {
            if ($memo->created_by !== $user->id) {
                abort(403);
            }

            if ($memo->status !== 'draft') {
                return back()->withErrors(['status' => 'Hanya memo draft yang bisa dihapus.']);
            }
        } elseif ($user->isAM()) {
            if ($memo->area_manager_id !== $user->id) {
                abort(403);
            }

            if ($memo->status !== 'submitted') {
                return back()->withErrors(['status' => 'Hanya memo yang sedang diajukan yang bisa dihapus oleh Area Manager.']);
            }
        } elseif ($user->isAdmin()) {
            if ($memo->status !== Memo::STATUS_APPROVED) {
                return back()->withErrors(['status' => 'Hanya memo yang sudah disetujui yang bisa dihapus oleh Admin.']);
            }
        } else {
            abort(403);
        }

        $this->service->deleteMemo($memo);

        $redirectRoute = match (true) {
            $user->isAdmin() => 'dashboard',
            $user->isAM() => 'approvals.pending',
            default => 'memos.index',
        };

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Memo berhasil dihapus.');
    }
    /**
     * Download exported CSV.
     */
    public function exportCsv()
    {
        abort_unless(auth()->user()->isAdmin(), 403, 'Akses khusus Administrator.');

        $path = storage_path('app/exports/rekap_memo.csv');

        if (!file_exists($path)) {
            return back()->with('error', 'File CSV belum tersedia. Silakan tunggu beberapa saat atau buat memo baru.');
        }

        return response()->download($path);
    }

    /**
     * Download exported CSV (Publicly accessible with token).
     */
    public function exportCsvPublic(Request $request)
    {
        $token = $request->query('token');
        $secret = config('services.csv_export_token');

        if (empty($secret) || !is_string($token) || !hash_equals((string) $secret, (string) $token)) {
            abort(403, 'Unauthorized access.');
        }

        $path = storage_path('app/exports/rekap_memo.csv');

        if (!file_exists($path)) {
            abort(404, 'File CSV belum tersedia.');
        }

        return response()->download($path);
    }
}
