<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MemoDocument from '@/Components/MemoDocument.vue';
import DocumentPreview from '@/Components/DocumentPreview.vue';
import MemoAttachments from '@/Components/MemoAttachments.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { escapeHtml } from '@/utils/sanitize';
import { signatureSrc } from '@/composables/signatureLayout';
import { approvalPendingUrl } from '@/composables/approvalNavigation';
import { documentIndexUrl } from '@/composables/documentListNavigation';
import { useSweetAlert } from '@/composables/useSweetAlert';
import {
    LeftOutlined,
    PrinterOutlined,
    DownloadOutlined,
    EditOutlined,
    DeleteOutlined,
    PaperClipOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined
} from '@ant-design/icons-vue';

const props = defineProps({ memo: Object });
const user = usePage().props.auth.user;
const { confirm } = useSweetAlert();

const deleteApprovedMemo = async () => {
    if (await confirm(
        'Hapus Memo ini?',
        `Memo yang sudah disetujui (${props.memo.code || props.memo.title || ''}) akan dihapus permanen dan tidak dapat dikembalikan.`,
        'Hapus'
    )) {
        router.delete(route('memos.destroy', props.memo.id));
    }
};

// Template "Lainnya" hanya upload file — tampilkan file langsung, bukan format dokumen
const isOtherTemplate = computed(() => props.memo?.template?.name === 'Lainnya');

const statusConfig = {
    draft: { label: 'Draft', color: 'default' },
    submitted: { label: 'Menunggu Persetujuan', color: 'warning' },
    approved: { label: 'Disetujui Resmi', color: 'success' },
    rejected: { label: 'Ditolak / Revisi', color: 'error' },
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
};

const attachmentUrl = (attachment) => '/storage/' + attachment.file_path;
const downloadDocument = () => {
    if (isOtherTemplate.value && props.memo.attachments?.length > 0) {
        const first = props.memo.attachments[0];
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
    printMemo();
};
const printFileName = () => `Internal Memo - ${[props.memo.title, props.memo.code].filter(Boolean).join(' - ') || 'Dokumen'}`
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
            image.setAttribute('aria-label', source.getAttribute('aria-label') || 'Halaman lampiran');
            canvas.replaceWith(image);
        } catch {
        }
    });

    return clone.outerHTML;
};

const printMemo = () => {
    const printWindow = window.open('', '_blank');
    if (!printWindow) return;

    const memo = isOtherTemplate.value ? '' : printableHtml(document.querySelector('#printable-memo'));
    const attachments = printableHtml(document.querySelector('.memo-print-attachments'));
    const stylesheetUrls = Array.from(document.querySelectorAll('link[rel="stylesheet"]')).map((link) => link.href);
    const activeStyles = Array.from(document.querySelectorAll('style')).map((style) => style.textContent).join('\n');

    const waitForAttachments = new Promise((resolve) => {
        const startedAt = Date.now();
        const check = () => {
            const isReady = !document.querySelector('[data-attachment-loading]');
            if (isReady || Date.now() - startedAt > 30000) {
                resolve();
                return;
            }
            window.setTimeout(check, 100);
        };
        check();
    });

    waitForAttachments.then(() => Promise.all(stylesheetUrls.map((url) => fetch(url).then((response) => response.text()).catch(() => '')))).then((styles) => {
        printWindow.document.write(`<!doctype html><html><head><title>Memo-${escapeHtml(props.memo.code || 'Dokumen')}</title><style>${styles.join('\n')}\n${activeStyles}</style><style>
            @page { size: A4 portrait; margin: 0; }
            html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; min-height: 0 !important; height: auto !important; }
            body * { visibility: visible !important; }
            .memo-print-page { width: 210mm !important; box-sizing: border-box !important; }
            #printable-memo { position: relative !important; width: 210mm !important; min-height: 0 !important; box-sizing: border-box !important; page-break-after: avoid !important; break-after: avoid !important; }
            .memo-print-attachments { display: block !important; width: 210mm !important; margin: 0 !important; page-break-before: auto !important; break-before: auto !important; }
            .memo-print-attachment { display: block !important; width: 210mm !important; min-height: 0 !important; box-sizing: border-box !important; }
            .memo-print-attachment:first-child { page-break-before: ${isOtherTemplate.value ? 'auto' : 'always'} !important; break-before: ${isOtherTemplate.value ? 'auto' : 'page'} !important; }
            .memo-print-attachment + .memo-print-attachment { page-break-before: always !important; break-before: page !important; }
            .memo-pdf-page-list { display: flex !important; flex-direction: column !important; align-items: center !important; width: 100% !important; gap: 0 !important; }
            .memo-pdf-page { width: auto !important; height: auto !important; max-width: 100% !important; max-height: 295mm !important; margin: 0 auto !important; object-fit: contain !important; break-inside: avoid !important; page-break-inside: avoid !important; }
            .memo-pdf-page:not(:last-child) { page-break-after: always !important; break-after: page !important; }
            .memo-attachment-docx .docx-wrapper > section.docx:last-of-type { page-break-after: auto !important; break-after: auto !important; margin-bottom: 0 !important; }
            .memo-print-attachment:last-child { page-break-after: avoid !important; break-after: avoid !important; }
        </style></head><body>${memo ? `<div class="memo-print-page">${memo}</div>` : ''}${attachments}</body></html>`);
        printWindow.onload = () => {
            printWindow.document.title = printFileName();
            printWindow.onafterprint = () => printWindow.close();
            printWindow.focus();
            printWindow.print();
        };
        printWindow.document.close();
    });
};
</script>

<template>
    <Head :title="'Detail Memo: ' + memo.code" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-2.5">
                <Link :href="user.role === 'AM' ? approvalPendingUrl(route) : user.role === 'ADMIN' ? route('dashboard') : documentIndexUrl(route, 'memos')" class="text-gray-400 hover:text-gray-800 dark:hover:text-white transition-colors p-1 -ml-1 flex items-center">
                    <left-outlined class="text-base" />
                </Link>
                <div>
                    <h1 class="memo-page-title text-xl font-bold text-gray-800 dark:text-white mb-0">
                        {{ user?.role === 'AM' && ['approved', 'rejected'].includes(memo.status) ? 'Riwayat Approval' : 'Detail Dokumen Memo' }}
                    </h1>
                    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-slate-400">
                        <span class="font-mono font-semibold text-blue-600 dark:text-blue-400">{{ memo.code }}</span>
                        <span>•</span>
                        <span>{{ memo.branch?.name || 'Kantor Cabang' }}</span>
                    </div>
                </div>
            </div>
        </template>

        <div :class="['memo-print-root max-w-7xl mx-auto py-2 print:p-0 print:m-0 print:max-w-none print:w-full', { 'has-memo-attachments': memo.attachments?.length }]">
            <a-row :gutter="[24, 24]" class="print:block print:w-full print:m-0 print:p-0">
                
                <!-- Left: Document Preview Stage -->
                <a-col :xs="24" :lg="16" class="flex justify-center print:block print:w-full print:m-0 print:p-0">
                    <a-card :title="memo.title || 'Internal Memo'" :bordered="false" class="w-full rounded-lg shadow-sm">
                        <template #extra v-if="user?.role !== 'KC'">
                            <div class="flex items-center gap-1.5">
                                <a-tooltip title="Cetak Dokumen">
                                    <a-button size="small" @click="printMemo" class="flex items-center justify-center">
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
                        <!-- Template Lainnya: tampilkan file yang diupload langsung -->
                        <template v-if="isOtherTemplate">
                            <div class="w-full flex flex-col items-center">
                                <MemoAttachments
                                    v-if="memo.attachments?.length"
                                    :attachments="memo.attachments"
                                    :subject="memo.field_values?.meta?.perihal || memo.title"
                                    :show-download="user?.role === 'KC' || memo.attachments.length > 1"
                                />
                                <div v-else class="p-8 text-center text-gray-400 bg-white rounded-lg w-full">
                                    Belum ada berkas dokumen yang diunggah.
                                </div>
                            </div>
                        </template>
                        <!-- Template normal: tampilkan format dokumen memo -->
                        <template v-else>
                            <div class="document-preview-scroll print:overflow-visible w-full flex flex-col items-center">
                                <DocumentPreview>
                                    <MemoDocument :memo="memo" :show-am-signature="memo.status === 'approved'" />
                                </DocumentPreview>
                            </div>
                        </template>
                    </a-card>
                </a-col>

                <!-- Right: Information & History Sidebar -->
                <a-col :xs="24" :lg="8" class="print:hidden">
                    
                    <!-- Card 1: Ringkasan Dokumen -->
                    <a-card :bordered="false" class="rounded-lg shadow-sm mb-6 bg-gray-50">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <h2 class="text-lg font-bold text-gray-800 mb-0">{{ memo.title }}</h2>
                            <a-tag :color="statusConfig[memo.status]?.color" class="font-semibold m-0 shrink-0">{{ statusConfig[memo.status]?.label }}</a-tag>
                        </div>
                        <p class="text-sm text-gray-500 mb-3">{{ memo.code }} · {{ memo.template?.name || 'Memo' }}</p>

                        <div class="space-y-1.5 text-xs text-gray-600 pt-2 border-t border-gray-200">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Pembuat</span>
                                <span class="font-medium text-gray-800">{{ memo.creator?.name || '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Cabang</span>
                                <span class="font-medium text-gray-800">{{ memo.branch?.name || '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Tgl Pengajuan</span>
                                <span class="font-medium text-gray-800">{{ formatDate(memo.submitted_at || memo.created_at) }}</span>
                            </div>
                        </div>

                        <!-- Action if editable -->
                        <div v-if="user.role === 'KC' && ['draft','rejected'].includes(memo.status)" class="mt-4 pt-3 border-t border-gray-200">
                            <Link :href="route('memos.edit', memo.id)">
                                <a-button type="primary" block>
                                    <template #icon><edit-outlined /></template>
                                    Edit & Perbaiki Memo
                                </a-button>
                            </Link>
                        </div>

                        <!-- Action delete approved for Admin -->
                        <div v-if="user?.role === 'ADMIN' && memo.status === 'approved'" class="mt-4 pt-3 border-t border-gray-200">
                            <a-button danger block @click="deleteApprovedMemo">
                                <template #icon><delete-outlined /></template>
                                Hapus Memo Disetujui
                            </a-button>
                        </div>
                    </a-card>

                    <!-- Card 2: Timeline Approval -->
                    <a-card v-if="memo.approvals?.length > 0" title="Timeline Approval" :bordered="false" class="rounded-lg shadow-sm mb-6">
                        <a-timeline>
                            <a-timeline-item v-for="a in memo.approvals" :key="a.id" :color="a.action === 'approved' ? 'green' : 'red'">
                                <template #dot>
                                    <check-circle-outlined v-if="a.action === 'approved'" />
                                    <close-circle-outlined v-else />
                                </template>
                                <div class="mb-4 bg-white border border-gray-100 rounded-lg p-4 shadow-sm" :class="a.action === 'approved' ? 'border-green-100' : 'border-red-100'">
                                    <div class="flex items-center justify-between mb-2">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800 mb-0">{{ a.approver?.name || '-' }}</p>
                                            <p class="text-xs text-gray-500 mb-0">{{ new Date(a.created_at).toLocaleString('id-ID') }}</p>
                                        </div>
                                        <a-tag :color="a.action === 'approved' ? 'success' : 'error'" class="uppercase m-0">
                                            {{ a.action === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                        </a-tag>
                                    </div>
                                    <div v-if="a.notes" class="text-sm text-gray-600 bg-gray-50 p-3 rounded mt-3">
                                        {{ a.notes }}
                                    </div>
                                    <div v-if="a.signature?.signature_image" class="mt-3">
                                        <img :src="signatureSrc(a.signature.signature_image)" alt="Signature" class="h-16 rounded border border-gray-200 bg-white p-1" />
                                    </div>
                                </div>
                            </a-timeline-item>
                        </a-timeline>
                    </a-card>

                    <!-- Card 3: Attachments (untuk template selain Lainnya) -->
                    <a-card v-if="!isOtherTemplate && memo.attachments?.length > 0" :title="'Lampiran (' + memo.attachments.length + ')'" :bordered="false" class="rounded-lg shadow-sm" size="small">
                        <a-list item-layout="horizontal" :data-source="memo.attachments" size="small">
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
            <!-- Lampiran tambahan hanya ditampilkan jika bukan template Lainnya (template Lainnya sudah tampil di area utama) -->
            <MemoAttachments v-if="!isOtherTemplate" :attachments="memo.attachments" :subject="memo.field_values?.meta?.perihal || memo.title" />
        </div>
    </AuthenticatedLayout>
</template>
