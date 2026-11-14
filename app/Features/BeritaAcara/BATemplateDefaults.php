<?php

namespace App\Features\BeritaAcara;

use App\Models\BATemplate;

class BATemplateDefaults
{
    public static function ensureRequiredBaDefaults(): void
    {
        $baTemplates = [
            [
                'name' => 'Pengembalian Dana',
                'type' => 'ba',
                'category' => 'Keuangan',
                'field_schema' => [
                    ['key' => 'cabang', 'label' => 'Cabang', 'type' => 'text', 'required' => true],
                    ['key' => 'faktur', 'label' => 'Faktur', 'type' => 'text', 'required' => true],
                    ['key' => 'tujuan', 'label' => 'Tujuan', 'type' => 'text', 'required' => true],
                    ['key' => 'nominal', 'label' => 'Nominal', 'type' => 'number', 'required' => true],
                ],
                'document_defaults' => [
                    'direktorat' => 'Operasional',
                    'divisi' => 'Support',
                    'perihal' => 'Pemberitahuan Pengembalian Dana',
                    'lampiran' => '-',
                    'pengantar' => 'Sehubungan dengan adanya Transaksi disbursement T +1 dana berhasil cair maka saya selaku kepala cabang ingin menginformasikan nasabah melakukan pengembalian dana dengan data sebagai berikut :',
                    'penutup' => 'Demikianlah internal memo ini dibuat agar dapat dipergunakan dengan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.',
                ],
            ],
            [
                'name' => 'Permohonan Biaya Kost',
                'type' => 'ba',
                'category' => 'GA',
                'field_schema' => [
                    ['key' => 'nama', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                    ['key' => 'nik', 'label' => 'NIK', 'type' => 'text', 'required' => true],
                    ['key' => 'nama_pemilik', 'label' => 'Nama Pemilik', 'type' => 'text', 'required' => true],
                    ['key' => 'nama_kost', 'label' => 'Nama Kost', 'type' => 'text', 'required' => true],
                    ['key' => 'no_tlp', 'label' => 'No. Tlp', 'type' => 'text', 'required' => false],
                    ['key' => 'alamat_kost', 'label' => 'Alamat Kost', 'type' => 'text', 'required' => true],
                    ['key' => 'biaya_kost', 'label' => 'Biaya Kost', 'type' => 'number', 'required' => true],
                ],
                'document_defaults' => [
                    'direktorat' => 'Regional Branch Office',
                    'divisi' => 'Branch Leader',
                    'perihal' => 'Permohonan Biaya Kost',
                    'kepada' => 'Bpk. Nugroho Samudra Sujatmiko, Ko',
                    'kepada_jabatan' => 'Senior Executive Vice President Bisnis dan Operasional',
                    'pengantar' => 'Sehubungan dengan kondisi yang mengharuskan saya untuk tinggal di luar kota, maka dengan ini saya mengajukan permohonan biaya kost dengan data sebagai berikut:',
                    'penutup' => 'Demikian internal memo ini dibuat agar dapat dipergunakan sebagaimana mestinya. Mohon dibantu pembayaran melalui rekening yang tertera. Terima kasih atas perhatian dan kerjasamanya.',
                ],
            ],
            [
                'name' => 'Permintaan Revisi Absensi',
                'type' => 'ba',
                'category' => 'HRD',
                'field_schema' => [
                    ['key' => 'nama', 'label' => 'Nama', 'type' => 'text', 'required' => true],
                    ['key' => 'nik', 'label' => 'NIK', 'type' => 'text', 'required' => true],
                    ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'required' => true],
                    ['key' => 'absensi_in', 'label' => 'Absensi IN', 'type' => 'text', 'required' => true],
                    ['key' => 'absensi_out', 'label' => 'Absensi Out', 'type' => 'text', 'required' => true],
                    ['key' => 'ket', 'label' => 'Keterangan', 'type' => 'text', 'required' => false],
                ],
                'document_defaults' => [
                    'divisi' => 'HRD',
                    'kepada' => 'Kepala Cabang',
                    'kepada_jabatan' => 'HRD',
                    'pengantar' => 'Sehubungan dengan adanya kendala absensi, dengan ini kami mengajukan permohonan revisi absensi dengan data sebagai berikut:',
                    'penutup' => 'Demikian berita acara ini saya buat dengan sebenarnya. Terima kasih atas perhatian dan kerjasamanya, saya berharap dapat dibantu memakluminya.',
                ],
            ],
            [
                'name' => 'Penghapusan Barang Sitaan',
                'type' => 'ba',
                'category' => 'Operasional',
                'field_schema' => [
                    ['key' => 'cabang', 'label' => 'Cabang', 'type' => 'text', 'required' => true],
                    ['key' => 'nama_nasabah', 'label' => 'Nama Nasabah', 'type' => 'text', 'required' => true],
                    ['key' => 'no_faktur', 'label' => 'No. Faktur', 'type' => 'text', 'required' => true],
                    ['key' => 'barang', 'label' => 'Barang', 'type' => 'text', 'required' => true],
                    ['key' => 'nominal_pinjaman', 'label' => 'Nominal Pinjaman', 'type' => 'number', 'required' => true],
                ],
                'document_defaults' => [
                    'direktorat' => 'Regional Branch Office',
                    'divisi' => 'Branch Leader',
                    'kepada' => 'Bpk. Nugroho Samudra Sujatmiko, Ko',
                    'kepada_jabatan' => 'Senior Executive Vice President Bisnis dan Operasional',
                    'pengantar' => 'Sehubungan dengan adanya penyitaan barang gadai, bersama ini kami sampaikan data barang sebagai berikut:',
                    'penutup' => 'Demikian berita acara ini dibuat agar dapat dipergunakan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.',
                ],
            ],
            [
                'name' => 'Pergantian Rekening Ewallet',
                'type' => 'ba',
                'category' => 'Operasional',
                'field_schema' => [
                    ['key' => 'cabang', 'label' => 'Cabang', 'type' => 'text', 'required' => true],
                    ['key' => 'nama_karyawan', 'label' => 'Nama Karyawan', 'type' => 'text', 'required' => true],
                    ['key' => 'rekening_sebelumnya', 'label' => 'No. Rekening Sebelumnya', 'type' => 'text', 'required' => true],
                    ['key' => 'rekening_setelahnya', 'label' => 'No. Rekening Setelahnya', 'type' => 'text', 'required' => true],
                    ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea', 'required' => true],
                ],
                'document_defaults' => [
                    'direktorat' => 'Operasional',
                    'divisi' => 'Support',
                    'perihal' => 'Pergantian Rekening Ewallet',
                    'lampiran' => 'BA',
                    'kepada' => 'Bpk. Samudra',
                    'kepada_jabatan' => 'Senior Executive Vice President Bisnis dan Operasional',
                    'pengantar' => 'Sehubungan dengan adanya permasalahan penipuan yang merugikan tim cabang, saya selaku Kepala Cabang mengajukan perubahan nomor rekening pada aplikasi Absensi tim saya dengan data sebagai berikut:',
                    'penutup' => 'Demikianlah berita acara ini dibuat agar dapat dipergunakan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.',
                ],
            ],
            [
                'name' => 'Berita Acara Lainnya',
                'type' => 'ba',
                'category' => 'Umum',
                'field_schema' => [
                    ['key' => 'uraian', 'label' => 'Uraian', 'type' => 'text', 'required' => true],
                    ['key' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea', 'required' => false],
                ],
            ],
        ];

        BATemplate::upsertTemplateSet($baTemplates, 'ba');
    }
}
