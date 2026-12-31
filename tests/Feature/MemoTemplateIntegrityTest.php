<?php

namespace Tests\Feature;

use App\Models\MemoTemplate;
use App\Models\BATemplate;
use App\Models\FPTemplate;
use App\Models\User;
use App\Features\BeritaAcara\BATemplateDefaults;
use App\Features\FormPengajuan\FPTemplateDefaults;
use App\Features\Memo\MemoTemplateDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MemoTemplateIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_required_memo_templates_are_restored_if_missing(): void
    {
        $admin = User::create([
            'name' => 'SysAdmin',
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'ADMIN',
        ]);

        $requiredMemoTemplates = [
            'Pengajuan Inventaris Cabang',
            'Pengajuan ATK',
            'Pengajuan Inventori/Kipas',
            'FIN - Pembayaran Biaya Operasional / Iuran',
            'FIN - Pemberitahuan Kas Keluar',
            'FIN - Refund Dana',
            'HRD - Permohonan Permintaan SDM',
        ];

        foreach ($requiredMemoTemplates as $name) {
            MemoTemplate::create([
                'name' => $name,
                'category' => 'GA',
                'field_schema' => [],
                'is_active' => true,
                'created_by' => $admin->id,
            ]);
        }

        foreach ($requiredMemoTemplates as $name) {
            MemoTemplate::where('name', $name)->delete();
        }

        MemoTemplateDefaults::ensureRequiredMemoDefaults();
        BATemplateDefaults::ensureRequiredBaDefaults();
        FPTemplateDefaults::ensureRequiredFormDefaults();

        foreach ($requiredMemoTemplates as $name) {
            $this->assertDatabaseHas('memo_templates', [
                'name' => $name,
                'is_active' => true,
            ]);
        }

        $this->assertDatabaseHas('ba_templates', [
            'name' => 'Pergantian Rekening Ewallet',
            'type' => 'ba',
            'is_active' => true,
        ]);
        $this->assertDatabaseMissing('memo_templates', [
            'name' => 'Pergantian Rekening Ewallet',
        ]);
        $ewalletTemplate = BATemplate::where('name', 'Pergantian Rekening Ewallet')->firstOrFail();
        $this->assertSame(
            ['cabang', 'nama_karyawan', 'rekening_sebelumnya', 'rekening_setelahnya', 'keterangan'],
            array_column($ewalletTemplate->field_schema, 'key')
        );
        $this->assertDatabaseHas('fp_templates', [
            'name' => 'Form Permohonan Pinjaman (FPP)',
            'type' => 'form',
            'is_active' => true,
        ]);
        $this->assertDatabaseMissing('memo_templates', [
            'name' => 'Form Permohonan Pinjaman (FPP)',
        ]);
    }

    public function test_admin_creates_berita_acara_and_form_templates_in_their_own_tables(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $template = [
            'name' => 'Template Terpisah',
            'category' => 'Umum',
            'field_schema' => [
                ['key' => 'uraian', 'label' => 'Uraian', 'type' => 'text', 'required' => true],
            ],
        ];

        $this->actingAs($admin)
            ->post(route('admin.templates.store'), $template + ['type' => 'ba'])
            ->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('ba_templates', ['name' => 'Template Terpisah', 'type' => 'ba']);
        $this->assertDatabaseMissing('memo_templates', ['name' => 'Template Terpisah']);

        $this->actingAs($admin)
            ->post(route('admin.templates.store'), $template + ['type' => 'form'])
            ->assertRedirect(route('admin.templates.index'));

        $this->assertDatabaseHas('fp_templates', ['name' => 'Template Terpisah', 'type' => 'form']);
        $this->assertDatabaseMissing('memo_templates', ['name' => 'Template Terpisah']);
        $baTemplate = BATemplate::where('name', 'Template Terpisah')->firstOrFail();
        $formTemplate = FPTemplate::where('name', 'Template Terpisah')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.templates.edit', ['type' => 'ba', 'template' => $baTemplate->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Templates/Edit')
                ->where('template.type', 'ba'));

        $this->actingAs($admin)
            ->get(route('admin.templates.edit', ['type' => 'form', 'template' => $formTemplate->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Templates/Edit')
                ->where('template.type', 'form'));
    }

    public function test_other_memo_template_is_listed_and_keeps_admin_changes(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->actingAs($admin)
            ->get(route('admin.templates.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Templates/Index')
                ->where('templates.0.name', 'Lainnya'));

        $template = MemoTemplate::where('name', 'Lainnya')
            ->where('type', 'memo')
            ->firstOrFail();

        $template->update([
            'is_active' => false,
            'field_schema' => [
                ['key' => 'keperluan', 'label' => 'Keperluan', 'type' => 'textarea', 'required' => true],
            ],
        ]);

        $this->get(route('admin.templates.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Templates/Index')
                ->where('templates.0.name', 'Lainnya')
                ->where('templates.0.is_active', false)
                ->where('templates.0.field_schema.0.label', 'Keperluan'));
    }

    public function test_admin_cannot_create_duplicate_template_name_for_same_type(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $payload = [
            'name' => 'Template Unik Memo',
            'type' => 'memo',
            'category' => 'Umum',
            'field_schema' => [
                ['key' => 'uraian', 'label' => 'Uraian', 'type' => 'text', 'required' => true],
            ],
        ];

        $this->actingAs($admin)
            ->post(route('admin.templates.store'), $payload)
            ->assertRedirect(route('admin.templates.index'));

        $this->actingAs($admin)
            ->post(route('admin.templates.store'), $payload)
            ->assertSessionHasErrors('name');
    }

    public function test_memo_defaults_are_idempotent_across_repeated_calls(): void
    {
        User::factory()->create(['role' => 'ADMIN']);

        MemoTemplateDefaults::ensureRequiredMemoDefaults();
        MemoTemplateDefaults::ensureRequiredMemoDefaults();

        $this->assertSame(1, MemoTemplate::where('name', 'Lainnya')->where('type', 'memo')->count());
        $this->assertSame(1, MemoTemplate::where('name', 'FIN - Refund Dana')->where('type', 'memo')->count());
        $this->assertSame(1, MemoTemplate::where('name', 'HRD - Permohonan Permintaan SDM')->where('type', 'memo')->count());
    }
}
