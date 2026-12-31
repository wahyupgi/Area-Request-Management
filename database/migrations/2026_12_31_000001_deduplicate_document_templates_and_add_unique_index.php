<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEMPLATE_TABLES = [
        'memo_templates' => 'memo_templates_type_name_unique',
        'ba_templates' => 'ba_templates_type_name_unique',
        'fp_templates' => 'fp_templates_type_name_unique',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $this->deduplicateTable('memo_templates', true);
            $this->deduplicateTable('ba_templates', false);
            $this->deduplicateTable('fp_templates', false);
        });

        foreach (self::TEMPLATE_TABLES as $tableName => $indexName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                $table->unique(['type', 'name'], $indexName);
            });
        }
    }

    public function down(): void
    {
        foreach (self::TEMPLATE_TABLES as $tableName => $indexName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                $table->dropUnique($indexName);
            });
        }
    }

    private function deduplicateTable(string $tableName, bool $reassignMemoReferences): void
    {
        if (!Schema::hasTable($tableName)) {
            return;
        }

        $memoCounts = $reassignMemoReferences && Schema::hasTable('memos')
            ? DB::table('memos')
                ->selectRaw('template_id, COUNT(*) as cnt')
                ->whereNotNull('template_id')
                ->groupBy('template_id')
                ->pluck('cnt', 'template_id')
            : collect();

        $groups = DB::table($tableName)
            ->orderBy('id')
            ->get(['id', 'type', 'name', 'is_active'])
            ->groupBy(fn ($row) => $row->type . '|' . mb_strtolower(trim((string) $row->name)));

        foreach ($groups as $rows) {
            if ($rows->count() <= 1) {
                continue;
            }

            $sorted = $rows->sort(function ($a, $b) use ($memoCounts) {
                if ((int) $a->is_active !== (int) $b->is_active) {
                    return (int) $b->is_active <=> (int) $a->is_active;
                }

                $countA = (int) ($memoCounts[$a->id] ?? 0);
                $countB = (int) ($memoCounts[$b->id] ?? 0);
                if ($countA !== $countB) {
                    return $countB <=> $countA;
                }

                return (int) $a->id <=> (int) $b->id;
            })->values();

            $canonical = $sorted->first();
            $duplicateIds = $sorted->slice(1)->pluck('id')->all();

            if ($reassignMemoReferences && Schema::hasTable('memos') && !empty($duplicateIds)) {
                DB::table('memos')
                    ->whereIn('template_id', $duplicateIds)
                    ->update(['template_id' => $canonical->id]);
            }

            DB::table($tableName)->whereIn('id', $duplicateIds)->delete();
        }
    }
};
