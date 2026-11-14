<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $adminId = DB::table('users')->where('role', 'ADMIN')->value('id');

        if (!$adminId || DB::table('memo_templates')->where('name', 'Pergantian Rekening Ewallet')->exists()) {
            return;
        }

        DB::table('memo_templates')->insert([
            'name' => 'Pergantian Rekening Ewallet',
            'type' => 'ba',
            'category' => 'Operasional',
            'field_schema' => json_encode([
                ['key' => 'cabang', 'label' => 'Cabang', 'type' => 'text', 'required' => true],
                ['key' => 'nama_karyawan', 'label' => 'Nama Karyawan', 'type' => 'text', 'required' => true],
                ['key' => 'rekening_sebelumnya', 'label' => 'No. Rekening Sebelumnya', 'type' => 'text', 'required' => true],
                ['key' => 'rekening_setelahnya', 'label' => 'No. Rekening Setelahnya', 'type' => 'text', 'required' => true],
                ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea', 'required' => true],
            ]),
            'document_defaults' => json_encode([
                'direktorat' => 'Operasional',
                'divisi' => 'Support',
                'perihal' => 'Pergantian Rekening Ewallet',
                'lampiran' => 'BA',
                'pengantar' => 'Sehubungan dengan adanya permasalahan penipuan yang merugikan tim cabang, saya selaku Kepala Cabang mengajukan perubahan nomor rekening pada aplikasi Absensi tim saya dengan data sebagai berikut:',
                'penutup' => 'Demikianlah berita acara ini dibuat agar dapat dipergunakan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.',
            ]),
            'is_active' => true,
            'created_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('memo_templates')->where('name', 'Pergantian Rekening Ewallet')->delete();
    }
};
