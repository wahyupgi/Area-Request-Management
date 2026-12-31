<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

abstract class DocumentTemplate extends Model
{
    protected $fillable = ['name', 'type', 'category', 'field_schema', 'document_defaults', 'signature_schema', 'is_active', 'created_by'];

    protected $casts = [
        'field_schema' => 'array',
        'document_defaults' => 'array',
        'signature_schema' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Resolve the table name for a given document template type.
     */
    public static function tableForType(string $type): ?string
    {
        return match ($type) {
            'memo' => 'memo_templates',
            'ba' => 'ba_templates',
            'form' => 'fp_templates',
            default => null,
        };
    }

    /**
     * Return active templates for a document type, deduplicated by normalized name.
     */
    public static function activeUniqueByName(?string $type = null): Collection
    {
        $query = static::query()
            ->where('is_active', true)
            ->orderBy('id');

        if ($type !== null) {
            $query->where('type', $type);
        }

        return $query->get()
            ->unique(fn (self $template) => mb_strtolower(trim((string) $template->name)))
            ->values();
    }

    public static function upsertTemplateSet(array $templates, ?string $type = null): void
    {
        $admin = User::query()->where('role', 'ADMIN')->first();

        if (!$admin) {
            return;
        }

        $lockKey = 'document_template_defaults:' . str_replace('\\', '_', static::class);

        Cache::lock($lockKey, 10)->block(5, function () use ($templates, $type, $admin) {
            DB::transaction(function () use ($templates, $type, $admin) {
                foreach ($templates as $template) {
                    $template['type'] = $template['type'] ?? $type ?? 'memo';
                    $template['document_defaults'] = $template['document_defaults'] ?? [];
                    $template['document_defaults']['kepada'] = $template['document_defaults']['kepada'] ?? 'Bpk Nugroho Samudra Sujatmiko,Ko';
                    $template['document_defaults']['kepada_jabatan'] = $template['document_defaults']['kepada_jabatan'] ?? 'Senior Executive Vice President Bisnis dan Operasional';

                    $normalizedName = mb_strtolower(trim((string) $template['name']));
                    $existing = static::query()
                        ->where('type', $template['type'])
                        ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
                        ->first();

                    if ($existing) {
                        continue;
                    }

                    static::query()->create(array_merge([
                        'name' => $template['name'],
                        'type' => $template['type'],
                        'category' => $template['category'],
                        'field_schema' => $template['field_schema'],
                        'is_active' => true,
                        'created_by' => $admin->id,
                    ], array_intersect_key($template, array_flip(['document_defaults', 'signature_schema']))));
                }
            });
        });

        Cache::forget('active_memo_templates');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
