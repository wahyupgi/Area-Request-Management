<?php

namespace App\Features\FormPengajuan;

use App\Models\FPTemplate;

class FPTemplateDefaults
{
    public static function ensureRequiredFormDefaults(): void
    {
        $formTemplates = [
            [
                'name' => 'Form Permohonan Pinjaman (FPP)',
                'type' => 'form',
                'category' => 'HRD',
                'field_schema' => [
                    ['key' => 'full_name', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true],
                    ['key' => 'position', 'label' => 'Jabatan', 'type' => 'text', 'required' => true],
                    ['key' => 'work_location', 'label' => 'Cabang / Lokasi Kerja', 'type' => 'text', 'required' => true],
                    ['key' => 'employment_date', 'label' => 'Tanggal Masuk Kerja', 'type' => 'date', 'required' => true],
                    ['key' => 'late_months', 'label' => 'Terlambat (bulan)', 'type' => 'number', 'required' => false],
                    ['key' => 'absence_months', 'label' => 'Tidak Masuk (bulan)', 'type' => 'number', 'required' => false],
                    ['key' => 'request_number', 'label' => 'Permohonan ke-', 'type' => 'number', 'required' => false],
                    ['key' => 'salary_after_approval', 'label' => 'Gaji setelah disetujui', 'type' => 'number', 'required' => false],
                    ['key' => 'minimum_salary', 'label' => 'Gaji minimal', 'type' => 'number', 'required' => false],
                    ['key' => 'loan_amount', 'label' => 'Jumlah pinjaman yang diajukan', 'type' => 'number', 'required' => true],
                    ['key' => 'repayment_months', 'label' => 'Lama pengembalian (bulan)', 'type' => 'number', 'required' => true],
                    ['key' => 'reason', 'label' => 'Alasan Pinjaman', 'type' => 'textarea', 'required' => true],
                ],
            ],
            [
                'name' => 'Form Ijin Tidak Masuk Kerja (FITMK)',
                'type' => 'form',
                'category' => 'HRD',
                'field_schema' => [
                    ['key' => 'full_name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                    ['key' => 'leave_type', 'label' => 'Detail ijin tidak masuk kerja', 'type' => 'select', 'required' => true],
                    ['key' => 'leave_type_other', 'label' => 'Detail ijin lainnya', 'type' => 'text', 'required' => false],
                    ['key' => 'start_date', 'label' => 'Tanggal ijin tidak masuk kerja', 'type' => 'date', 'required' => true],
                    ['key' => 'duration', 'label' => 'Durasi (hari)', 'type' => 'number', 'required' => true],
                    ['key' => 'reason', 'label' => 'Alasan ijin tidak masuk kerja', 'type' => 'textarea', 'required' => true],
                    ['key' => 'handover', 'label' => 'Pekerjaan selama tidak masuk dilimpahkan ke', 'type' => 'text', 'required' => false],
                    ['key' => 'phone', 'label' => 'Kontak selama tidak masuk kerja (Telepon / HP)', 'type' => 'text', 'required' => false],
                ],
            ],
            [
                'name' => 'Form Pengajuan Lainnya',
                'type' => 'form',
                'category' => 'Umum',
                'field_schema' => [
                    ['key' => 'uraian', 'label' => 'Uraian', 'type' => 'text', 'required' => true],
                    ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea', 'required' => false],
                ],
            ],
        ];

        FPTemplate::upsertTemplateSet($formTemplates, 'form');
    }
}
