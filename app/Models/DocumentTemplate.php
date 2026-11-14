<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

abstract class DocumentTemplate extends Model
{
    protected $fillable = ['name', 'type', 'category', 'field_schema', 'document_defaults', 'signature_schema', 'is_active', 'created_by'];

    protected $casts = [
        'field_schema' => 'array',
        'document_defaults' => 'array',
        'signature_schema' => 'array',
        'is_active' => 'boolean',
    ];

    public static function upsertTemplateSet(array $templates, ?string $type = null): void
    {
        $admin = User::query()->where('role', 'ADMIN')->first();

        if (!$admin) {
            return;
        }

        foreach ($templates as $template) {
            $template['type'] = $template['type'] ?? $type ?? 'memo';
            $template['document_defaults'] = $template['document_defaults'] ?? [];
            $template['document_defaults']['kepada'] = $template['document_defaults']['kepada'] ?? 'Bpk Nugroho Samudra Sujatmiko,Ko';
            $template['document_defaults']['kepada_jabatan'] = $template['document_defaults']['kepada_jabatan'] ?? 'Senior Executive Vice President Bisnis dan Operasional';

            $existing = static::query()
                ->where('name', $template['name'])
                ->where('type', $template['type'])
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

        Cache::forget('active_memo_templates');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
