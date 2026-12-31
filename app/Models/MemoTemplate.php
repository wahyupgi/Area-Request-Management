<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MemoTemplate extends DocumentTemplate
{
    use HasFactory;

    public static function ensureOtherMemoTemplate(): void
    {
        $admin = User::query()->where('role', 'ADMIN')->first();

        if (!$admin) {
            return;
        }

        Cache::lock('document_template_defaults:other_memo', 10)->block(5, function () use ($admin) {
            DB::transaction(function () use ($admin) {
                $existing = static::query()
                    ->where('type', 'memo')
                    ->whereRaw('LOWER(TRIM(name)) = ?', ['lainnya'])
                    ->first();

                if ($existing) {
                    return;
                }

                static::query()->create([
                    'name' => 'Lainnya',
                    'type' => 'memo',
                    'category' => 'Lainnya',
                    'field_schema' => [
                        ['key' => 'uraian', 'label' => 'Uraian', 'type' => 'text', 'required' => true],
                        ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text', 'required' => false],
                    ],
                    'document_defaults' => [],
                    'is_active' => true,
                    'created_by' => $admin->id,
                ]);

                Cache::forget('active_memo_templates');
            });
        });
    }

    public function memos()
    {
        return $this->hasMany(Memo::class, 'template_id');
    }
}
