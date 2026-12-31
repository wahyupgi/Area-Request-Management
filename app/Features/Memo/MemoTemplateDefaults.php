<?php

namespace App\Features\Memo;

use App\Models\MemoTemplate;
use App\Models\User;

class MemoTemplateDefaults
{
    public static function ensureRequiredMemoDefaults(): void
    {
        $admin = User::query()->where('role', 'ADMIN')->first();

        if (!$admin) {
            return;
        }

        MemoTemplate::ensureOtherMemoTemplate();

        $keringananClosing = 'Demikianlah internal memo ini dibuat agar dapat dipergunakan dengan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.';

        $templates = [
            [
                'name' => 'Pengajuan Inventaris Cabang',
                'category' => 'GA',
                'field_schema' => [
                    ['key' => 'nama_barang', 'label' => 'Nama Barang / Permintaan', 'type' => 'text', 'required' => true],
                    ['key' => 'jumlah', 'label' => 'Jumlah / Qty', 'type' => 'text', 'required' => true],
                    ['key' => 'keterangan', 'label' => 'Keterangan / Keperluan', 'type' => 'textarea', 'required' => true],
                ],
            ],
            [
                'name' => 'Pengajuan ATK',
                'category' => 'GA',
                'field_schema' => [
                    ['key' => 'nama_barang', 'label' => 'Nama ATK', 'type' => 'text', 'required' => true],
                    ['key' => 'jumlah', 'label' => 'Jumlah / Qty', 'type' => 'number', 'required' => true],
                    ['key' => 'keterangan', 'label' => 'Keterangan / Keperluan', 'type' => 'textarea', 'required' => true],
                ],
            ],
            [
                'name' => 'Pengajuan Inventori/Kipas',
                'category' => 'GA',
                'field_schema' => [
                    ['key' => 'cabang', 'label' => 'Kode / Nama Cabang', 'type' => 'text', 'required' => true],
                    ['key' => 'permintaan', 'label' => 'Permintaan', 'type' => 'text', 'required' => true],
                    ['key' => 'tujuan', 'label' => 'Tujuan', 'type' => 'text', 'required' => true],
                    [
                        'key' => 'area_penempatan',
                        'label' => 'Area Penempatan',
                        'type' => 'table',
                        'required' => true,
                        'columns' => [
                            ['key' => 'area', 'label' => 'Area', 'type' => 'text'],
                            ['key' => 'qty', 'label' => 'Qty (yang ada)', 'type' => 'number'],
                        ],
                    ],
                    ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea', 'required' => true],
                ],
            ],
            [
                'name' => 'FIN - Pembayaran Biaya Operasional / Iuran',
                'category' => 'Ma-Link',
                'field_schema' => [
                    ['key' => 'nama_barang', 'label' => 'Nama Keperluan / Pembayaran', 'type' => 'text', 'required' => true],
                    ['key' => 'jumlah', 'label' => 'Nominal Pembayaran (Rp)', 'type' => 'number', 'required' => true],
                    ['key' => 'keterangan', 'label' => 'Keterangan / Periode', 'type' => 'textarea', 'required' => true],
                ],
            ],
            [
                'name' => 'FIN - Pemberitahuan Kas Keluar',
                'category' => 'Ma-Link',
                'field_schema' => [
                    ['key' => 'nominal_kas_keluar', 'label' => 'Nominal Kas Keluar', 'type' => 'number', 'required' => true],
                    ['key' => 'cabang', 'label' => 'Kode / Nama Cabang', 'type' => 'text', 'required' => true],
                    ['key' => 'alasan', 'label' => 'Alasan Pengeluaran Kas', 'type' => 'textarea', 'required' => true],
                ],
            ],
            [
                'name' => 'FIN - Refund Dana',
                'category' => 'Ma-Link',
                'field_schema' => [
                    ['key' => 'nama_nasabah', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                    ['key' => 'no_faktur', 'label' => 'No. Faktur', 'type' => 'text', 'required' => true],
                    ['key' => 'no_hp', 'label' => 'No. HP', 'type' => 'text', 'required' => true],
                    ['key' => 'barang', 'label' => 'Barang', 'type' => 'text', 'required' => true],
                    ['key' => 'nominal_pinjaman', 'label' => 'Nominal Pinjaman', 'type' => 'number', 'required' => true],
                    ['key' => 'nominal_refund', 'label' => 'Nominal Refund', 'type' => 'number', 'required' => true],
                    ['key' => 'no_rekening', 'label' => 'No. Rekening', 'type' => 'text', 'required' => true],
                ],
                'document_defaults' => [
                    'direktorat' => 'Operasional',
                    'divisi' => 'Support',
                    'perihal' => 'Refund Dana',
                    'kepada' => 'Ibu. Dewi',
                    'kepada_jabatan' => 'Finance PGI',
                    'lampiran' => '-',
                    'pengantar' => 'Sehubungan dengan adanya kesalahan pembayaran nasabah, bersama ini kami mengajukan permohonan Refund Dana ke rekening nasabah dengan data sebagai berikut:',
                    'penutup' => 'Demikian Internal Memo ini dibuat agar dapat dipergunakan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.',
                ],
                'signature_schema' => [
                    ['label' => 'Dibuat oleh,', 'role' => 'Kepala Cabang'],
                    ['label' => 'Disetujui oleh,', 'role' => 'Area Manager'],
                    ['label' => 'Disetujui oleh,', 'name' => 'Bpk. Nugroho Samudra Sujatmiko, Ko', 'role' => 'Senior Executive Vice President Bisnis dan Operasional'],
                ],
            ],
            [
                'name' => 'HRD - Permohonan Permintaan SDM',
                'category' => 'Ma-Link',
                'field_schema' => [
                    [
                        'key' => 'rincian_sdm',
                        'label' => 'Data Permintaan SDM',
                        'type' => 'table',
                        'required' => true,
                        'columns' => [
                            ['key' => 'cabang', 'label' => 'Cabang', 'type' => 'text'],
                            ['key' => 'sdm', 'label' => 'SDM', 'type' => 'number'],
                            ['key' => 'proposional', 'label' => 'Proposional', 'type' => 'number'],
                            ['key' => 'kebutuhan', 'label' => 'Kebutuhan', 'type' => 'number'],
                            ['key' => 'alasan', 'label' => 'Alasan', 'type' => 'text'],
                            ['key' => 'kualifikasi', 'label' => 'Kualifikasi', 'type' => 'text'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Permohonan Keringanan Jasa PBKB',
                'category' => 'Keringanan Jasa',
                'field_schema' => [
                    ['key' => 'cabang', 'label' => 'Cabang', 'type' => 'text', 'required' => true],
                    ['key' => 'no_faktur', 'label' => 'No. Faktur', 'type' => 'text', 'required' => true],
                    ['key' => 'nama_nasabah', 'label' => 'Nama Nasabah', 'type' => 'text', 'required' => true],
                    ['key' => 'no_telepon', 'label' => 'No. Telepon', 'type' => 'text', 'required' => false],
                    [
                        'key' => 'rincian_jasa',
                        'label' => 'Rincian Keringanan Jasa',
                        'type' => 'table',
                        'required' => true,
                        'columns' => [
                            ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                            ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'text'],
                            ['key' => 'nominal', 'label' => 'Nominal', 'type' => 'number'],
                        ],
                    ],
                    ['key' => 'rincian', 'label' => 'Uraian Permohonan', 'type' => 'textarea', 'required' => false],
                ],
                'document_defaults' => [
                    'direktorat' => 'Regional Branch Office',
                    'divisi' => 'Branch Leader',
                    'perihal' => 'Permohonan Keringanan Jasa PBKB',
                    'kepada' => 'Bpk. Nugroho Samudra Sujatmiko, Ko',
                    'kepada_jabatan' => 'Senior Executive Vice President Bisnis dan Operasional',
                    'lampiran' => '-',
                    'pengantar' => 'Sehubungan dengan adanya berita acara dari cabang terkait permohonan keringanan jasa, bersama ini kami sampaikan data nasabah dan rincian sebagai berikut:',
                    'penutup' => $keringananClosing,
                ],
                'signature_schema' => [
                    ['label' => 'Dibuat oleh,', 'role' => 'Kepala Cabang'],
                    ['label' => 'Disetujui oleh,', 'role' => 'Area Manager'],
                    ['label' => 'Disetujui oleh,', 'name' => 'Ibu. Harum', 'role' => 'COE'],
                    ['label' => 'Disetujui oleh,', 'name' => 'Bpk. Nugroho Samudra Sujatmiko, Ko', 'role' => 'Senior Executive Vice President Bisnis dan Operasional'],
                ],
            ],
            [
                'name' => 'Pengajuan Keringanan Pelunasan Nasabah Meninggal Dunia',
                'category' => 'Keringanan Jasa',
                'field_schema' => [
                    ['key' => 'nama_nasabah', 'label' => 'Nama Nasabah', 'type' => 'text', 'required' => true],
                    ['key' => 'cabang', 'label' => 'Cabang', 'type' => 'text', 'required' => true],
                    ['key' => 'no_faktur', 'label' => 'No. Faktur', 'type' => 'text', 'required' => true],
                    ['key' => 'jenis_barang', 'label' => 'Jenis Barang', 'type' => 'text', 'required' => true],
                    ['key' => 'no_hp', 'label' => 'No. HP', 'type' => 'text', 'required' => true],
                    ['key' => 'jatuh_tempo', 'label' => 'Tanggal Jatuh Tempo', 'type' => 'date', 'required' => true],
                    ['key' => 'nominal_pinjaman', 'label' => 'Nominal Pinjaman', 'type' => 'number', 'required' => true],
                    ['key' => 'nominal_pelunasan', 'label' => 'Nominal Pelunasan', 'type' => 'number', 'required' => true],
                    ['key' => 'nominal_keringanan', 'label' => 'Nominal Keringanan', 'type' => 'number', 'required' => true],
                ],
                'document_defaults' => [
                    'direktorat' => 'Regional Branch Office',
                    'divisi' => 'Branch Leader',
                    'perihal' => 'Pengajuan Keringanan Pelunasan Nasabah yang Meninggal Dunia',
                    'lampiran' => '-',
                    'pengantar' => 'Sehubungan dengan adanya berita acara dari cabang perihal pengajuan keringanan pelunasan nasabah yang meninggal dunia, bersama ini kami mengajukan permohonan berdasarkan data berikut:',
                    'penutup' => $keringananClosing,
                ],
                'signature_schema' => [
                    ['label' => 'Dibuat oleh,', 'role' => 'Kepala Cabang'],
                    ['label' => 'Disetujui oleh,', 'role' => 'Area Manager'],
                    ['label' => 'Disetujui oleh,', 'name' => 'Bpk. Nugroho Samudra Sujatmiko, Ko', 'role' => 'Senior Executive Vice President Bisnis dan Operasional'],
                ],
            ],
            [
                'name' => 'Permohonan Keringanan Denda Reclaim',
                'category' => 'Keringanan Jasa',
                'field_schema' => [
                    [
                        'key' => 'rincian_reclaim',
                        'label' => 'Data Nasabah dan Barang',
                        'type' => 'table',
                        'required' => true,
                        'columns' => [
                            ['key' => 'nama_nasabah', 'label' => 'Nama Nasabah', 'type' => 'text'],
                            ['key' => 'tanggal_jatuh_tempo', 'label' => 'Tgl jatuh Tempo', 'type' => 'date'],
                            ['key' => 'tanggal_pembayaran', 'label' => 'Tgl Pembayaran', 'type' => 'date'],
                            ['key' => 'pinjaman_pokok', 'label' => 'Pinjaman Pokok', 'type' => 'number'],
                            ['key' => 'no_faktur', 'label' => 'No Faktur', 'type' => 'text'],
                            ['key' => 'jenis_barang', 'label' => 'Jenis Barang', 'type' => 'text'],
                            ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea'],
                        ],
                    ],
                    ['key' => 'permohonan', 'label' => 'Uraian Permohonan', 'type' => 'textarea', 'required' => false],
                ],
                'document_defaults' => [
                    'direktorat' => 'Operasional',
                    'divisi' => 'Support',
                    'perihal' => 'Keringanan denda reclaim',
                    'lampiran' => '-',
                    'pengantar' => 'Sehubungan dengan adanya reclaim yang menyebabkan perubahan jumlah pembayaran, bersama ini kami mengajukan permohonan keringanan atau penghapusan denda jasa reclaim berdasarkan data berikut:',
                    'penutup' => $keringananClosing,
                ],
                'signature_schema' => [
                    ['label' => 'Dibuat oleh,', 'role' => 'Kepala Cabang'],
                    ['label' => 'Disetujui oleh,', 'role' => 'Area Manager'],
                    ['label' => 'Disetujui oleh,', 'name' => 'Bpk. Nugroho Samudra Sujatmiko, Ko', 'role' => 'Senior Executive Vice President Bisnis dan Operasional'],
                ],
            ],
        ];

        MemoTemplate::upsertTemplateSet($templates, 'memo');
    }
}
