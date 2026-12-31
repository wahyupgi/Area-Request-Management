<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import FormPengajuanDocument from '@/Components/FormPengajuanDocument.vue';
import DocumentPreview from '@/Components/DocumentPreview.vue';
import MemoAttachments from '@/Components/MemoAttachments.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { escapeHtml } from '@/utils/sanitize';
import { signatureSrc } from '@/composables/signatureLayout';
import { approvalPendingUrl } from '@/composables/approvalNavigation';
import { documentIndexUrl } from '@/composables/documentListNavigation';
import { useSweetAlert } from '@/composables/useSweetAlert';
import { computed } from 'vue';
import {
    LeftOutlined,
    PrinterOutlined,
    DownloadOutlined,
    EditOutlined,
    DeleteOutlined,
    PaperClipOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
} from '@ant-design/icons-vue';

const props = defineProps({ formPengajuan: Object });
const user = usePage().props.auth.user;
const { confirm } = useSweetAlert();

const deleteApprovedForm = async () => {
    if (await confirm(
        'Hapus Form Pengajuan ini?',
        `Form Pengajuan yang sudah disetujui (${props.formPengajuan.code || props.formPengajuan.title || ''}) akan dihapus permanen dan tidak dapat dikembalikan.`,
        'Hapus'
    )) {
        router.delete(route('form-pengajuan.destroy', props.formPengajuan.id));
    }
};

const isOtherTemplate = computed(() => props.formPengajuan?.template === 'form_pengajuan_lainnya');

const backRoute = computed(() => {
    if (user?.role === 'AM') return approvalPendingUrl(route);
    if (user?.role === 'ADMIN') return route('dashboard');
    return documentIndexUrl(route, 'form-pengajuan');
});

const templateLabels = {
    form_permohonan_pinjaman:    'Form Permohonan Pinjaman (FPP)',
    form_ijin_tidak_masuk_kerja: 'Form Ijin Tidak Masuk Kerja (FITMK)',
    form_pengajuan_lainnya:      'Form Pengajuan Lainnya',
};

const statusConfig = {
    draft:     { label: 'Draft',                color: 'default' },
    submitted: { label: 'Menunggu Persetujuan', color: 'warning' },
    approved:  { label: 'Disetujui Resmi',      color: 'success' },
    rejected:  { label: 'Ditolak / Revisi',     color: 'error'   },
};

// Normalize agar sesuai struktur yang diperlukan FormPengajuanDocument
const document = {
    ...props.formPengajuan,
    meta: {
        document_kind: 'form_pengajuan',
        template: props.formPengajuan.template,
        request_data: props.formPengajuan.data,
    },
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
    });
};

const attachmentUrl = (attachment) => '/storage/' + attachment.file_path;

const printFileName = () =>
    `Form Pengajuan - ${[props.formPengajuan.title, props.formPengajuan.code].filter(Boolean).join(' - ') || 'Dokumen'}`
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

const waitForAttachments = () => new Promise((resolve) => {
    const startedAt = Date.now();
    const check = () => {
        const isReady = !window.document.querySelector('[data-attachment-loading]');
        if (isReady || Date.now() - startedAt > 6000) {
            resolve();
            return;
        }
        window.setTimeout(check, 100);
    };
    check();
});

const downloadDocument = () => {
    if (isOtherTemplate.value && attachments.length > 0) {
        const first = attachments[0];
        const url = first.preview_path ? ('/storage/' + first.preview_path) : attachmentUrl(first);
        const link = window.document.createElement('a');
        link.href = url;
        link.download = first.original_name || `${printFileName()}.${first.file_path?.split('.').pop() || 'pdf'}`;
        link.target = '_blank';
        window.document.body.appendChild(link);
        link.click();
        link.remove();
        return;
    }
    printDocument();
};

const printDocument = async () => {
    await waitForAttachments();

    const docEl    = isOtherTemplate.value ? '' : printableHtml(window.document.querySelector('#printable-fp'));
    const attachEl = printableHtml(window.document.querySelector('.memo-print-attachments'));
    if (!docEl && !attachEl) {
        window.print();
        return;
    }

    const printWindow = window.open('', '_blank');
    if (!printWindow) return;

    const stylesheetUrls = Array.from(window.document.querySelectorAll('link[rel="stylesheet"]')).map(l => l.href);
    const activeStyles   = Array.from(window.document.querySelectorAll('style')).map(s => s.textContent).join('\n');

    Promise.all(stylesheetUrls.map(url => fetch(url).then(r => r.text()).catch(() => ''))).then(styles => {
        printWindow.document.write(`<!doctype html><html><head><title>${escapeHtml(printFileName())}</title><style>${styles.join('\n')}\n${activeStyles}</style><style>
            @page { size: A4 portrait; margin: 0; }
            html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; }
            #printable-fp { width: 210mm !important; box-sizing: border-box !important; }
            .memo-print-attachments { display: block !important; width: 210mm !important; }
            .memo-print-attachment:first-child { page-break-before: ${isOtherTemplate.value ? 'auto' : 'always'} !important; break-before: ${isOtherTemplate.value ? 'auto' : 'page'} !important; }
            .memo-print-attachment + .memo-print-attachment { page-break-before: always !important; break-before: page !important; }
        </style></head><body>${docEl}${attachEl}</body></html>`);
        printWindow.onload = () => {
            printWindow.document.title = printFileName();
            printWindow.onafterprint = () => printWindow.close();
            printWindow.focus();
            printWindow.print();
        };
        printWindow.document.close();
    });
};

const attachments = [
    ...(props.formPengajuan.attachments || []),
    ...(props.formPengajuan.attachment_path ? [{
        id: `legacy-form-${props.formPengajuan.id}`,
        legacy: true,
        file_path: props.formPengajuan.attachment_path,
        original_name: props.formPengajuan.attachment_name,
    }] : []),
];

const approvalTimeline = computed(() => {
    if (props.formPengajuan.approvals?.length) return props.formPengajuan.approvals;
    if (!['approved', 'rejected'].includes(props.formPengajuan.status)) return [];
    const approver = props.formPengajuan.approver || props.formPengajuan.area_manager || props.formPengajuan.areaManager;
    return [{
        id: `fp-${props.formPengajuan.id}`,
        action: props.formPengajuan.status,
        approver,
        created_at: props.formPengajuan.updated_at,
        notes: props.formPengajuan.rejection_notes || null,
        signature: props.formPengajuan.status === 'approved' ? approver?.digital_signature : null,
    }];
});
</script>

<template>
    <Head :title="'Detail Form Pengajuan: ' + (formPengajuan.code || formPengajuan.title)" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-2.5">
                <Link :href="backRoute" class="text-gray-400 hover:text-gray-800 dark:hover:text-white transition-colors p-1 -ml-1 flex items-center">
                    <left-outlined class="text-base" />
                </Link>
                <div>
                    <h1 class="memo-page-title text-xl font-bold text-gray-800 dark:text-white mb-0">
                        {{ user?.role === 'AM' && ['approved', 'rejected'].includes(formPengajuan.status) ? 'Riwayat Approval' : 'Detail Form Pengajuan' }}
                    </h1>
                    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-slate-400">
                        <span class="font-mono font-semibold text-blue-600 dark:text-blue-400">{{ formPengajuan.code || 'Belum ada kode' }}</span>
                        <span>•</span>
                        <span>{{ formPengajuan.branch?.name || 'Kantor Cabang' }}</span>
                    </div>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-2 print:p-0 print:m-0 print:max-w-none print:w-full">
            <a-row :gutter="[24, 24]" class="print:block print:w-full print:m-0 print:p-0">

                <!-- Kiri: Preview Dokumen -->
                <a-col :xs="24" :lg="16" class="flex justify-center print:block print:w-full print:m-0 print:p-0">
                    <a-card :title="formPengajuan.title || templateLabels[formPengajuan.template] || 'Form Pengajuan'" :bordered="false" class="w-full rounded-lg shadow-sm">
                        <template #extra v-if="user?.role !== 'KC'">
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
                        <div class="document-preview-scroll print:overflow-visible w-full flex flex-col items-center">
                            <div v-if="isOtherTemplate" class="w-full flex flex-col items-center">
                                <MemoAttachments
                                    v-if="attachments.length > 0"
                                    :attachments="attachments"
                                    :subject="formPengajuan.title"
                                    :show-download="user?.role === 'KC' || attachments.length > 1"
                                />
                                <div v-else class="p-8 text-center text-gray-400 bg-white rounded-lg w-full">
                                    Belum ada berkas dokumen yang diunggah.
                                </div>
                            </div>
                            <DocumentPreview v-else>
                                <div id="printable-fp">
                                    <FormPengajuanDocument :berita-acara="document" />
                                </div>
                            </DocumentPreview>
                        </div>
                    </a-card>
                </a-col>

                <!-- Kanan: Sidebar Info & Timeline Approval -->
                <a-col :xs="24" :lg="8" class="print:hidden">

                    <!-- Card 1: Ringkasan Dokumen -->
                    <a-card :bordered="false" class="rounded-lg shadow-sm mb-6 bg-gray-50">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <h2 class="text-lg font-bold text-gray-800 mb-0">{{ formPengajuan.title }}</h2>
                            <a-tag :color="statusConfig[formPengajuan.status]?.color" class="font-semibold m-0 shrink-0">
                                {{ statusConfig[formPengajuan.status]?.label }}
                            </a-tag>
                        </div>
                        <p class="text-sm text-gray-500 mb-3">{{ formPengajuan.code || '-' }} · {{ templateLabels[formPengajuan.template] || formPengajuan.template || '-' }}</p>

                        <div class="space-y-1.5 text-xs text-gray-600 pt-2 border-t border-gray-200">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Pemohon</span>
                                <span class="font-medium text-gray-800">{{ formPengajuan.creator?.name || '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Cabang</span>
                                <span class="font-medium text-gray-800">{{ formPengajuan.branch?.name || '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Tgl Pengajuan</span>
                                <span class="font-medium text-gray-800">{{ formatDate(formPengajuan.submitted_at || formPengajuan.created_at) }}</span>
                            </div>
                        </div>

                        <!-- Edit jika masih draft/rejected -->
                        <div v-if="user.role === 'KC' && ['draft', 'rejected'].includes(formPengajuan.status)" class="mt-4 pt-3 border-t border-gray-200">
                            <Link :href="route('form-pengajuan.edit', formPengajuan.id)">
                                <a-button type="primary" block>
                                    <template #icon><edit-outlined /></template>
                                    Edit & Perbaiki Form
                                </a-button>
                            </Link>
                        </div>

                        <!-- Hapus jika sudah disetujui (Admin) -->
                        <div v-if="user?.role === 'ADMIN' && formPengajuan.status === 'approved'" class="mt-4 pt-3 border-t border-gray-200">
                            <a-button danger block @click="deleteApprovedForm">
                                <template #icon><delete-outlined /></template>
                                Hapus Form Disetujui
                            </a-button>
                        </div>
                    </a-card>

                    <!-- Card 2: Timeline Approval -->
                    <a-card v-if="approvalTimeline.length > 0" title="Timeline Approval" :bordered="false" class="rounded-lg shadow-sm mb-6">
                        <a-timeline>
                            <a-timeline-item
                                v-for="approval in approvalTimeline"
                                :key="approval.id"
                                :color="approval.action === 'approved' ? 'green' : 'red'"
                            >
                                <template #dot>
                                    <check-circle-outlined v-if="approval.action === 'approved'" />
                                    <close-circle-outlined v-else />
                                </template>

                                <div class="mb-4 bg-white border border-gray-100 rounded-lg p-4 shadow-sm" :class="approval.action === 'approved' ? 'border-green-100' : 'border-red-100'">
                                    <div class="flex items-center justify-between mb-2">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800 mb-0">{{ approval.approver?.name || '-' }}</p>
                                            <p class="text-xs text-gray-500 mb-0">{{ new Date(approval.created_at).toLocaleString('id-ID') }}</p>
                                        </div>
                                        <a-tag :color="approval.action === 'approved' ? 'success' : 'error'" class="uppercase m-0">
                                            {{ approval.action === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                        </a-tag>
                                    </div>

                                    <div v-if="approval.notes" class="text-sm text-gray-600 bg-gray-50 p-3 rounded mt-3">
                                        {{ approval.notes }}
                                    </div>

                                    <div v-if="approval.signature?.signature_image" class="mt-3">
                                        <img :src="signatureSrc(approval.signature.signature_image)" alt="Signature" class="h-16 rounded border border-gray-200 bg-white p-1" />
                                    </div>
                                </div>
                            </a-timeline-item>
                        </a-timeline>
                    </a-card>

                    <!-- Card 3: Lampiran (untuk template selain Lainnya) -->
                    <a-card
                        v-if="!isOtherTemplate && attachments.length > 0"
                        :title="'Lampiran (' + attachments.length + ')'"
                        :bordered="false"
                        class="rounded-lg shadow-sm"
                        size="small"
                    >
                        <a-list item-layout="horizontal" :data-source="attachments" size="small">
                            <template #renderItem="{ item }">
                                <a-list-item>
                                    <a-list-item-meta>
                                        <template #title>
                                            <a :href="attachmentUrl(item)" target="_blank" class="text-blue-600 hover:underline text-sm truncate block max-w-[200px]">
                                                {{ item.original_name || item.file_path }}
                                            </a>
                                        </template>
                                        <template #avatar><paper-clip-outlined class="text-gray-400" /></template>
                                    </a-list-item-meta>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-card>

                </a-col>
            </a-row>

            <MemoAttachments v-if="!isOtherTemplate" :attachments="attachments" :subject="formPengajuan.title" />
        </div>
    </AuthenticatedLayout>
</template>
