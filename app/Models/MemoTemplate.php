<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;

class MemoTemplate extends DocumentTemplate
{
    use HasFactory;

    public static function ensureOtherMemoTemplate(): void
    {
        $admin = User::query()->where('role', 'ADMIN')->first();

        if (!$admin) {
            return;
        }

        $template = static::query()->firstOrCreate(
            ['name' => 'Lainnya', 'type' => 'memo'],
            [
                'category' => 'Lainnya',
                'field_schema' => [
                    ['key' => 'uraian', 'label' => 'Uraian', 'type' => 'text', 'required' => true],
                    ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text', 'required' => false],
                ],
                'document_defaults' => [],
                'is_active' => true,
                'created_by' => $admin->id,
            ]
        );

        if ($template->wasRecentlyCreated) {
            Cache::forget('active_memo_templates');
        }
    }

    public function memos()
    {
        return $this->hasMany(Memo::class, 'template_id');
    }
}
