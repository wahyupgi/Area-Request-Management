<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BeritaAcaraDocument from '@/Components/BeritaAcaraDocument.vue';
import DocumentPreview from '@/Components/DocumentPreview.vue';
import MemoAttachments from '@/Components/MemoAttachments.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useSweetAlert } from '@/composables/useSweetAlert';
import { escapeHtml } from '@/utils/sanitize';
import { signatureSrc } from '@/composables/signatureLayout';
import { approvalPendingUrl } from '@/composables/approvalNavigation';
import {
    LeftOutlined,
    EditOutlined,
    SafetyCertificateOutlined,
    PrinterOutlined,
    DownloadOutlined,
    DeleteOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
    beritaAcara: Object,
    signature: { type: Object, default: null },
});

const isOtherTemplate = computed(() => ['lainnya', 'Berita Acara Lainnya'].includes(props.beritaAcara.meta?.template));

const showRejectModal = ref(false);
const showApproveConfirm = ref(false);
const { success, confirm } = useSweetAlert();
const showDocumentModal = ref(false);
const showSignersModal = ref(false);

const defaultSigners = () => {
    const creator = props.beritaAcara.creator;
    const manager = props.beritaAcara.area_manager || props.beritaAcara.areaManager;
    const template = props.beritaAcara.meta?.template;
    const isSeizedGoods = template === 'penghapusan_barang_sitaan';
    const isCostRequest = template === 'permohonan_biaya_kost' || template === 'template_1';
    const executive = {
        name: props.beritaAcara.meta?.penyetuju_akhir || 'Bpk. Nugroho Samudra Sujatmiko, Ko',
        role: 'Senior Executive Vice President Bisnis dan Operasional',
    };
    const signers = [
        { name: creator?.name || '', role: 'Kepala Cabang' },
        { name: manager?.name || '', role: manager?.jabatan || 'Area Manager' },
    ];

    if (isSeizedGoods) {
        signers.push({ name: 'Bpk. Yudha', role: 'Legal' }, executive);
    } else {
        signers.push(executive);
        if (!isCostRequest) signers.push({ name: 'Ibu Ella Safitri', role: 'SPV HC Payroll' });
    }

    return signers;
};

const createSignerSettings = () => {
    const defaults = defaultSigners();
    const saved = props.beritaAcara.meta?.signature_signers || [];
    const isSeizedGoods = props.beritaAcara.meta?.template === 'penghapusan_barang_sitaan';

    return {
        signers: Array.from({ length: 4 }, (_, index) => ({
            ...(saved[index] || defaults[index] || { name: '', role: '' }),
        })),
        slot3_enabled: saved[2]?.enabled ?? defaults.length > 2,
        slot4_enabled: saved[3]?.enabled ?? defaults.length > 3,
        footer_box_count: Number(props.beritaAcara.meta?.footer_box_count ?? (isSeizedGoods ? 1 : 2)),
    };
};

const signatureForm = useForm(createSignerSettings());
const visibleSigners = computed(() => signatureForm.signers.filter((_, index) =>
    index < 2 || (index === 2 && signatureForm.slot3_enabled) || (index === 3 && signatureForm.slot4_enabled)
));

const approveForm = useForm({});
const documentForm = useForm({
    code: props.beritaAcara.code || '',
    title: props.beritaAcara.title || '',
    meta: {
        direktorat: props.beritaAcara.meta?.direktorat || '',
        divisi: props.beritaAcara.meta?.divisi || '',
        perihal: props.beritaAcara.meta?.perihal || '',
        kepada_nama: props.beritaAcara.meta?.kepada_nama || '',
        kepada_jabatan: props.beritaAcara.meta?.kepada_jabatan || '',
        penyetuju_akhir: props.beritaAcara.meta?.penyetuju_akhir || '',
        lampiran: props.beritaAcara.meta?.lampiran || '',
    },
});
const rejectForm = useForm({
    notes: '',
});

const saveDocumentInfo = () => {
    documentForm.post(route('approvals.ba.updateCode', props.beritaAcara.id), {
        preserveScroll: true,
        onSuccess: () => { showDocumentModal.value = false; },
    });
};

const saveSigners = () => {
    signatureForm.transform((data) => ({
        signers: data.signers.map((signer, index) => ({
            ...signer,
            enabled: index < 2 || (index === 2 ? data.slot3_enabled : data.slot4_enabled),
        })),
        footer_box_count: data.footer_box_count,
    })).post(route('approvals.ba.updateSigners', props.beritaAcara.id), {
        preserveScroll: true,
        onSuccess: () => { showSignersModal.value = false; },
    });
};

const cancelSignerEdits = () => {
    Object.assign(signatureForm, createSignerSettings());
    showSignersModal.value = false;
};

const handleApprove = () => {
    approveForm.post(route('approvals.ba.approve', props.beritaAcara.id), {
        onSuccess: () => {
            showApproveConfirm.value = false;
            success('Berita Acara berhasil disetujui.');
        },
    });
};

const requestApprove = () => {
    showApproveConfirm.value = true;
};

const handleReject = () => {
    rejectForm.post(route('approvals.ba.reject', props.beritaAcara.id), {
        onSuccess: () => { showRejectModal.value = false; },
    });
};

const handleDeleteSubmitted = async () => {
    if (await confirm('Hapus Berita Acara yang diajukan?', 'Berita Acara yang terlanjur dikirim ke AM akan dihapus permanen.', 'Hapus')) {
        router.delete(route('berita-acara.destroy', props.beritaAcara.id));
    }
};

const printAttachments = computed(() => [
    ...(props.beritaAcara.attachments || []),
    ...(props.beritaAcara.attachment_path ? [{
        id: `legacy-ba-${props.beritaAcara.id}`,
        legacy: true,
        file_path: props.beritaAcara.attachment_path,
        original_name: props.beritaAcara.attachment_name,
    }] : []),
]);

const printFileName = () => `Berita Acara - ${[props.beritaAcara.title, props.beritaAcara.code].filter(Boolean).join(' - ') || 'Dokumen'}`
    .replace(/[<>:"|?*]/g, '-')
    .replaceAll('/', '-')
    .replaceAll('\\', '-')
    .replace(/[\u0000-\u001F]/g, '')
    .replace(/\s+/g, ' ')
    .trim();

const printableHtml = (element) => {
    if (!element) return '';
    const clone = element.cloneNode(true);
    const sourceCanvases = element.querySelectorAll('canvas');
    clone.querySelectorAll('canvas').forEach((canvas, index) => {
        const source = sourceCanvases[index];
        if (!source) return;
        try {
            const image = document.createElement('img');
            image.src = source.toDataURL('image/png');
            image.className = source.className;
            image.style.cssText = source.style.cssText;
            canvas.replaceWith(image);
        } catch {}
    });
    return clone.outerHTML;
};

const attachmentUrl = (attachment) => '/storage/' + attachment.file_path;

const waitForAttachments = () => new Promise((resolve) => {
    const startedAt = Date.now();
    const check = () => {
        const isReady = !document.querySelector('[data-attachment-loading]');
        if (isReady || Date.now() - startedAt > 6000) {
            resolve();
            return;
        }
        window.setTimeout(check, 100);
    };
    check();
});

const downloadDocument = () => {
    if (isOtherTemplate.value && printAttachments.value?.length > 0) {
        const first = printAttachments.value[0];
        const url = first.preview_path ? ('/storage/' + first.preview_path) : attachmentUrl(first);
        const link = document.createElement('a');
        link.href = url;
        link.download = first.original_name || `${printFileName()}.${first.file_path?.split('.').pop() || 'pdf'}`;
        link.target = '_blank';
        document.body.appendChild(link);
        link.click();
        link.remove();
        return;
    }
    printDocument();
};

const printDocument = async () => {
    await waitForAttachments();

    const docEl = isOtherTemplate.value ? '' : printableHtml(document.querySelector('#printable-ba'));
    const attachEl = printableHtml(document.querySelector('.memo-print-attachments'));
    if (!docEl && !attachEl) {
        window.print();
        return;
    }

    const oldIframe = document.getElementById('print-iframe');
    if (oldIframe) {
        oldIframe.remove();
    }

    const iframe = document.createElement('iframe');
    iframe.id = 'print-iframe';
    iframe.style.position = 'fixed';
    iframe.style.top = '-9999px';
    iframe.style.left = '-9999px';
    iframe.style.width = '210mm';
    iframe.style.height = '297mm';
    iframe.style.border = '0';
    iframe.style.opacity = '0';
    iframe.style.zIndex = '-9999';
    iframe.style.pointerEvents = 'none';
    document.body.appendChild(iframe);

    const headStyles = Array.from(document.querySelectorAll('link[rel="stylesheet"], style'))
        .map(el => el.outerHTML)
        .join('\n');

    const fileName = printFileName();

    const html = `<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>${escapeHtml(fileName)}</title>
    ${headStyles}
    <style>
        @page { size: A4 portrait; margin: 0; }
        html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; width: 210mm !important; }
        body * { visibility: visible !important; }
        .ba-print-page, .ba-print-page * { visibility: visible !important; }
        #printable-ba, #printable-ba * { visibility: visible !important; }
        .memo-print-attachments, .memo-print-attachments * { visibility: visible !important; }
        .memo-print-attachment, .memo-print-attachment * { visibility: visible !important; }
        .memo-pdf-pages, .memo-pdf-pages * { visibility: visible !important; }
        .memo-pdf-page { visibility: visible !important; opacity: 1 !important; }
        .ba-print-page { width: 210mm !important; box-sizing: border-box !important; margin: 0 auto !important; }
        #printable-ba { position: relative !important; width: 210mm !important; box-sizing: border-box !important; margin: 0 auto !important; }
        .memo-print-attachments { display: block !important; width: 210mm !important; margin: 0 auto !important; }
        .memo-print-attachment { display: block !important; width: 210mm !important; box-sizing: border-box !important; }
        .memo-print-attachment:first-child { page-break-before: ${isOtherTemplate.value ? 'auto' : 'always'} !important; break-before: ${isOtherTemplate.value ? 'auto' : 'page'} !important; }
        .memo-print-attachment + .memo-print-attachment { page-break-before: always !important; break-before: page !important; }
        .memo-pdf-page-list { display: flex !important; flex-direction: column !important; align-items: center !important; width: 100% !important; gap: 0 !important; }
        .memo-pdf-page { width: auto !important; height: auto !important; max-width: 100% !important; max-height: 295mm !important; margin: 0 auto !important; object-fit: contain !important; break-inside: avoid !important; page-break-inside: avoid !important; }
        .memo-pdf-page:not(:last-child) { page-break-after: always !important; break-after: page !important; }
    </style>
</head>
<body>
    <div class="ba-print-page">${isOtherTemplate.value ? attachEl : `${docEl}${attachEl}`}</div>
</body>
</html>`;

    const doc = iframe.contentDocument || iframe.contentWindow.document;
    doc.open();
    doc.write(html);
    doc.close();

    setTimeout(() => {
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (err) {
            console.error('Print iframe failed, fallback to window.print', err);
            window.print();
        }
    }, 400);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>

<template>
    <Head :title="`Review Berita Acara: ${beritaAcara.code}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between w-full">
                <div class="flex items-center gap-2.5">
                    <Link :href="approvalPendingUrl(route)" class="text-gray-400 hover:text-gray-800 dark:hover:text-white transition-colors p-1 -ml-1 flex items-center" title="Kembali ke Daftar Antrean">
                        <left-outlined class="text-base" />
                    </Link>
                    <div>
                        <h1 class="memo-page-title text-base font-bold text-gray-800 dark:text-white mb-0 tracking-tight">Review Berita Acara</h1>
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-slate-400">
                            <span class="font-mono font-semibold text-blue-600 dark:text-blue-400">{{ beritaAcara.code || 'BA Baru' }}</span>
                            <span>•</span>
                            <span>{{ beritaAcara.branch?.name || 'Cabang' }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </template>

        <div class="max-w-7xl mx-auto py-2 px-4">
            <a-row :gutter="[24, 24]">
                <a-col :xs="24" :lg="16" class="flex flex-col items-center justify-start">
                    <a-card :title="beritaAcara.title || 'Berita Acara'" :bordered="false" class="w-full rounded-lg shadow-sm">
                        <template #extra>
                            <div class="flex items-center gap-1.5">
                                <a-tooltip title="Cetak Dokumen">
                                    <a-button size="small" @click="printDocument" class="flex items-center justify-center">
                                        <template #icon><printer-outlined /></template>
                                    </a-button>
                                </a-tooltip>
                                <a-tooltip title="Unduh PDF">
                                    <a-button type="primary" size="small" @click="downloadDocument" class="flex items-center justify-center">
                                        <template #icon><download-outlined /></template>
                                    </a-button>
                                </a-tooltip>
                            </div>
                        </template>
                        <div class="document-preview-scroll w-full flex flex-col items-center">
                            <div v-if="isOtherTemplate" id="printable-ba" class="w-full flex flex-col items-center">
                                <MemoAttachments
                                    v-if="printAttachments.length > 0"
                                    :attachments="printAttachments"
                                    :subject="beritaAcara.meta?.perihal || beritaAcara.title"
                                    :show-download="printAttachments.length > 1"
                                />
                                <div v-else class="p-8 text-center text-gray-400 bg-white rounded-lg shadow-sm w-full">
                                    Belum ada berkas dokumen yang diunggah.
                                </div>
                            </div>
                            <DocumentPreview v-else>
                                <BeritaAcaraDocument :berita-acara="beritaAcara" />
                            </DocumentPreview>
                        </div>
                    </a-card>
                    <MemoAttachments v-if="!isOtherTemplate" :attachments="printAttachments" :subject="beritaAcara.meta?.perihal || beritaAcara.title" />
                </a-col>

                <a-col :xs="24" :lg="8">
                    <!-- Status Card -->
                    <a-card title="Keputusan Persetujuan" :bordered="false" class="rounded-lg shadow-sm mb-6" size="small">
                        <template #extra>
                            <a-tag v-if="beritaAcara.status === 'approved'" color="success">Sudah Disetujui</a-tag>
                            <a-tag v-else-if="beritaAcara.status === 'rejected'" color="error">Ditolak</a-tag>
                            <a-tag v-else color="warning">Perlu Keputusan</a-tag>
                        </template>

                        <div v-if="beritaAcara.status === 'approved'" class="space-y-4">
                            <a-alert type="success" show-icon message="Berita Acara ini telah resmi disetujui dan tanda tangan digital telah dibubuhkan pada dokumen." />
                            <Link :href="approvalPendingUrl(route)">
                                <a-button block>&larr; Kembali ke Daftar Antrean</a-button>
                            </Link>
                        </div>
                        <div v-else-if="beritaAcara.status === 'rejected'" class="space-y-4">
                            <a-alert type="error" show-icon message="Berita Acara ini telah ditolak untuk revisi cabang." />
                            <Link :href="approvalPendingUrl(route)">
                                <a-button block>&larr; Kembali ke Daftar Antrean</a-button>
                            </Link>
                        </div>
                        <div v-else class="space-y-3">
                            <p class="text-sm text-gray-500 mb-4">
                                {{ isOtherTemplate
                                    ? 'Periksa dokumen lampiran yang diunggah cabang. Keputusan persetujuan Anda akan tercatat pada riwayat sistem.'
                                    : 'Periksa kelayakan rincian Berita Acara. Keputusan Anda akan dibubuhkan tanda tangan digital dan tercatat pada riwayat sistem.' }}
                            </p>

                            <a-button type="primary" block size="large" class="bg-green-600 hover:bg-green-500 border-green-600" @click="requestApprove">
                                {{ isOtherTemplate ? 'Setujui Berita Acara' : 'Setujui & Tanda Tangani Berita Acara' }}
                            </a-button>

                            <a-button danger block size="large" @click="showRejectModal = true">
                                Tolak / Minta Revisi Cabang
                            </a-button>

                            <div class="pt-3 mt-1 border-t border-gray-100 dark:border-slate-700/60">
                                <div class="delete-memo-wrapper">
                                    <a-button
                                        danger
                                        type="text"
                                        block
                                        size="middle"
                                        class="!flex !items-center !justify-center !gap-1.5"
                                        @click="handleDeleteSubmitted"
                                    >
                                        <template #icon><delete-outlined /></template>
                                        Hapus Surat Terkirim
                                    </a-button>
                                </div>
                            </div>
                        </div>
                    </a-card>

                    <a-card title="Tanda Tangan Digital Anda" :bordered="false" class="rounded-lg shadow-sm mb-6" size="small">
                        <template #extra>
                            <Link :href="route('profile.edit')" class="text-blue-500 text-xs hover:underline">Ubah</Link>
                        </template>
                        <div v-if="signature" class="flex items-center gap-4">
                            <div class="h-16 w-28 rounded-lg bg-gray-50 border border-gray-200 flex items-center justify-center p-2">
                                <img :src="signatureSrc(signature.signature_image)" alt="TTD Anda" class="max-h-full object-contain" />
                            </div>
                            <div>
                                <div class="flex items-center gap-1 text-green-600 text-sm font-semibold mb-1">
                                    <safety-certificate-outlined /> Siap Dibubuhkan
                                </div>
                                <p class="text-xs text-gray-400 m-0">Sertifikat: {{ signature.certificate_no || 'PGI-DS-AUTO' }}</p>
                            </div>
                        </div>
                        <a-alert v-else type="warning" show-icon class="mt-2">
                            <template #message><span class="font-semibold">Tanda Tangan Belum Didaftarkan</span></template>
                            <template #description>Daftarkan tanda tangan melalui menu Profil sebelum menyetujui dokumen.</template>
                        </a-alert>
                    </a-card>

                    <!-- Signatories -->
                    <a-card v-if="!isOtherTemplate" title="Penandatangan Berita Acara" :bordered="false" class="rounded-lg shadow-sm mb-6" size="small">
                        <template #extra>
                            <a-button v-if="beritaAcara.status === 'submitted'" type="link" size="small" @click="showSignersModal = true">
                                <template #icon><edit-outlined /></template> Edit
                            </a-button>
                        </template>
                        <a-list item-layout="horizontal" size="small">
                            <a-list-item v-for="(signer, index) in visibleSigners" :key="index">
                                <a-list-item-meta :title="signer.name || '(Belum diisi)'" :description="signer.role || '-'" />
                            </a-list-item>
                        </a-list>
                    </a-card>

                    <!-- Meta Data -->
                    <a-card v-if="!isOtherTemplate" title="Informasi Dokumen" :bordered="false" class="rounded-lg shadow-sm" size="small">
                        <template #extra>
                            <a-button v-if="beritaAcara.status === 'submitted'" type="link" size="small" @click="showDocumentModal = true">
                                <template #icon><edit-outlined /></template> Edit
                            </a-button>
                        </template>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between"><span class="text-gray-500">Direktorat</span><span class="font-medium truncate max-w-[150px]">{{ beritaAcara.meta?.direktorat || '(default)' }}</span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Divisi</span><span class="font-medium truncate max-w-[150px]">{{ beritaAcara.meta?.divisi || '(default)' }}</span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Perihal</span><span class="font-medium truncate max-w-[150px]">{{ beritaAcara.meta?.perihal || beritaAcara.title }}</span></div>
                            <div class="flex justify-between"><span class="text-gray-500">Lampiran</span><span class="font-medium truncate max-w-[150px]">{{ beritaAcara.meta?.lampiran || '(default)' }}</span></div>
                        </div>
                    </a-card>

                    <a-card title="Informasi Permohonan" :bordered="false" class="rounded-lg shadow-sm mt-6" size="small">
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><span class="text-gray-500">Pemohon</span><span class="font-medium text-right">{{ beritaAcara.creator?.name || '-' }}</span></div>
                            <div class="flex justify-between gap-3"><span class="text-gray-500">Unit Cabang</span><span class="font-medium text-right">{{ beritaAcara.branch?.name || '-' }}</span></div>
                            <div class="flex justify-between gap-3"><span class="text-gray-500">Diajukan</span><span class="text-right">{{ formatDate(beritaAcara.submitted_at || beritaAcara.created_at) }}</span></div>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <a-modal
            v-model:open="showDocumentModal"
            title="Edit Informasi Dokumen"
            :confirmLoading="documentForm.processing"
            @ok="saveDocumentInfo"
            okText="Simpan Perubahan"
            cancelText="Batal"
            centered
        >
            <p class="text-sm text-gray-500 mb-4">Perubahan ini akan tampil di header dokumen BA.</p>
            <a-form layout="vertical">
                <a-form-item label="Nomor BA" :help="documentForm.errors.code" :validateStatus="documentForm.errors.code ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.code" placeholder="Masukkan nomor BA..." />
                </a-form-item>
                <a-form-item label="Judul" :help="documentForm.errors.title" :validateStatus="documentForm.errors.title ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.title" placeholder="Masukkan judul BA..." />
                </a-form-item>
                <a-form-item label="Direktorat" :help="documentForm.errors['meta.direktorat']" :validateStatus="documentForm.errors['meta.direktorat'] ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.meta.direktorat" placeholder="Contoh: Regional Branch Office" />
                </a-form-item>
                <a-form-item label="Divisi" :help="documentForm.errors['meta.divisi']" :validateStatus="documentForm.errors['meta.divisi'] ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.meta.divisi" placeholder="Contoh: Branch Leader / HRD" />
                </a-form-item>
                <a-form-item label="Perihal" :help="documentForm.errors['meta.perihal']" :validateStatus="documentForm.errors['meta.perihal'] ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.meta.perihal" :placeholder="documentForm.title" />
                </a-form-item>
                <a-form-item label="Kepada (Yth.)" :help="documentForm.errors['meta.kepada_nama']" :validateStatus="documentForm.errors['meta.kepada_nama'] ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.meta.kepada_nama" placeholder="Nama penerima" />
                </a-form-item>
                <a-form-item label="Jabatan Penerima" :help="documentForm.errors['meta.kepada_jabatan']" :validateStatus="documentForm.errors['meta.kepada_jabatan'] ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.meta.kepada_jabatan" placeholder="Jabatan penerima" />
                </a-form-item>
                <a-form-item label="Penyetuju Akhir" :help="documentForm.errors['meta.penyetuju_akhir']" :validateStatus="documentForm.errors['meta.penyetuju_akhir'] ? 'error' : ''" class="mb-3">
                    <a-input v-model:value="documentForm.meta.penyetuju_akhir" placeholder="Nama penyetuju akhir" />
                </a-form-item>
                <a-form-item label="Lampiran" :help="documentForm.errors['meta.lampiran']" :validateStatus="documentForm.errors['meta.lampiran'] ? 'error' : ''" class="mb-0">
                    <a-input v-model:value="documentForm.meta.lampiran" placeholder="Contoh: 1 Lembar, 3 Berkas" />
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal
            v-model:open="showSignersModal"
            title="Sesuaikan Penandatangan Berita Acara"
            :confirmLoading="signatureForm.processing"
            @ok="saveSigners"
            @cancel="cancelSignerEdits"
            okText="Simpan Penandatangan"
            cancelText="Batal"
            centered
        >
            <p class="text-sm text-gray-500 mb-4">Atur nama dan jabatan yang tampil pada setiap kolom tanda tangan dokumen BA ini.</p>
            <a-form layout="vertical">
                <a-form-item label="Jumlah kotak persegi di footer">
                    <a-select v-model:value="signatureForm.footer_box_count">
                        <a-select-option :value="1">1 kotak</a-select-option>
                        <a-select-option :value="2">2 kotak</a-select-option>
                    </a-select>
                </a-form-item>

                <a-card v-for="(signer, index) in signatureForm.signers" :key="index" :title="`Penandatangan ${index + 1}`" size="small" class="mb-3 bg-gray-50">
                    <template v-if="index >= 2" #extra>
                        <a-switch v-model:checked="signatureForm[index === 2 ? 'slot3_enabled' : 'slot4_enabled']" size="small" />
                    </template>
                    <template v-if="index < 2 || signatureForm[index === 2 ? 'slot3_enabled' : 'slot4_enabled']">
                    <a-form-item label="Nama Lengkap" class="mb-2">
                        <a-input v-model:value="signer.name" placeholder="Nama penandatangan" />
                    </a-form-item>
                    <a-form-item label="Jabatan" class="mb-0">
                        <a-input v-model:value="signer.role" placeholder="Jabatan penandatangan" />
                    </a-form-item>
                    </template>
                </a-card>
            </a-form>
        </a-modal>

        <!-- Approve Modal -->
        <a-modal
            v-model:open="showApproveConfirm"
            title="Konfirmasi Persetujuan Berita Acara"
            :confirmLoading="approveForm.processing"
            @ok="handleApprove"
            okText="Ya, Setujui"
            cancelText="Batal"
            okType="primary"
            :okButtonProps="{ class: 'bg-green-600 hover:bg-green-500 border-green-600' }"
            centered
        >
            <p class="text-gray-600">
                {{ isOtherTemplate
                    ? 'Berita Acara ini akan disetujui dan status persetujuan Anda akan tercatat pada riwayat sistem.'
                    : 'Apakah Anda yakin ingin menyetujui pengajuan ini?' }}
            </p>
            <a-alert
                v-if="approveForm.errors.signature"
                class="mt-3"
                type="error"
                show-icon
                :message="approveForm.errors.signature"
            />
        </a-modal>

        <!-- Reject Modal -->
        <a-modal
            v-model:open="showRejectModal"
            title="Tolak Berita Acara"
            :confirmLoading="rejectForm.processing"
            @ok="handleReject"
            okText="Ya, Tolak"
            cancelText="Batal"
            okType="danger"
            centered
        >
            <p class="text-sm text-gray-500 mb-4">Berikan alasan penolakan.</p>
            <a-form layout="vertical">
                <a-form-item label="Alasan Penolakan" required :help="rejectForm.errors.notes" :validateStatus="rejectForm.errors.notes ? 'error' : ''">
                    <a-textarea v-model:value="rejectForm.notes" :rows="4" placeholder="Tuliskan alasan penolakan secara jelas..." />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>
