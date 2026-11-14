<?php

namespace App\Features\Admin\Templates\Controllers;

use App\Features\Admin\Templates\Requests\StoreTemplateRequest;
use App\Features\Admin\Templates\Requests\UpdateTemplateRequest;
use App\Http\Controllers\Controller;
use App\Models\BATemplate;
use App\Models\FPTemplate;
use App\Models\MemoTemplate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class TemplateController extends Controller
{
    public function index()
    {
        MemoTemplate::ensureOtherMemoTemplate();

        $templates = MemoTemplate::with('creator')->get()
            ->concat(BATemplate::with('creator')->get())
            ->concat(FPTemplate::with('creator')->get())
            ->sortByDesc('created_at')
            ->values();

        return Inertia::render('Admin/Templates/Index', [
            'templates' => $templates,
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Templates/Create');
    }

    public function store(StoreTemplateRequest $request)
    {
        $templateModel = $this->templateModel($request->type);
        $templateModel::create([
            'name' => $request->name,
            'type' => $request->type,
            'category' => $request->category,
            'field_schema' => $request->field_schema,
            'document_defaults' => $request->document_defaults,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        Cache::forget('active_memo_templates');

        return redirect()->route('admin.templates.index');
    }

    public function edit(string $type, int $template)
    {
        return Inertia::render('Admin/Templates/Edit', [
            'template' => $this->templateModel($type)::findOrFail($template),
        ]);
    }

    public function update(UpdateTemplateRequest $request, string $type, int $template)
    {
        $template = $this->templateModel($type)::findOrFail($template);
        $template->update([
            'name' => $request->name,
            'category' => $request->category,
            'field_schema' => $request->field_schema,
            'document_defaults' => $request->document_defaults,
        ]);

        Cache::forget('active_memo_templates');

        return redirect()->route('admin.templates.index');
    }

    public function toggleActive(string $type, int $template)
    {
        $template = $this->templateModel($type)::findOrFail($template);
        $template->update(['is_active' => !$template->is_active]);

        Cache::forget('active_memo_templates');

        return back()->with('success', 'Status template berhasil diubah.');
    }

    /**
     * @return class-string<Model>
     */
    private function templateModel(string $type): string
    {
        return match ($type) {
            'memo' => MemoTemplate::class,
            'ba' => BATemplate::class,
            'form' => FPTemplate::class,
            default => abort(404),
        };
    }
}
