<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $baIds = DB::table('memo_templates')->where('type', 'ba')->pluck('id');
        $formIds = DB::table('memo_templates')->where('type', 'form')->pluck('id');
        $legacyIds = $baIds->merge($formIds);

        if ($legacyIds->isNotEmpty() && DB::table('memos')->whereIn('template_id', $legacyIds)->exists()) {
            throw new RuntimeException('Cannot split template tables because memo records reference a BA or Form template.');
        }

        foreach (['ba_templates', 'fp_templates'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('type');
                $table->string('category')->nullable();
                $table->json('field_schema');
                $table->json('document_defaults')->nullable();
                $table->json('signature_schema')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->index('is_active');
            });
        }

        foreach ([
            'ba' => 'ba_templates',
            'form' => 'fp_templates',
        ] as $type => $tableName) {
            DB::table('memo_templates')
                ->where('type', $type)
                ->orderBy('id')
                ->chunk(100, function ($templates) use ($tableName) {
                    foreach ($templates as $template) {
                        DB::table($tableName)->insert((array) $template);
                    }
                });
        }

        DB::table('memo_templates')->whereIn('type', ['ba', 'form'])->delete();
    }

    public function down(): void
    {
        foreach ([
            'ba_templates' => 'ba',
            'fp_templates' => 'form',
        ] as $tableName => $type) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            DB::table($tableName)
                ->orderBy('id')
                ->chunk(100, function ($templates) use ($type) {
                    foreach ($templates as $template) {
                        $row = (array) $template;
                        unset($row['id']);
                        $row['type'] = $type;
                        DB::table('memo_templates')->insert($row);
                    }
                });
        }

        Schema::dropIfExists('fp_templates');
        Schema::dropIfExists('ba_templates');
    }
};
