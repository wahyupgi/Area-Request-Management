<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BeritaAcaraDocument from '@/Components/BeritaAcaraDocument.vue';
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
    CloseCircleOutlined,
} from '@ant-design/icons-vue';

const props = defineProps({ beritaAcara: Object });
const user = usePage().props.auth.user;
const { confirm } = useSweetAlert();

const deleteApprovedBa = async () => {
    if (await confirm(
        'Hapus Berita Acara ini?',
        `Berita Acara yang sudah disetujui (${props.beritaAcara.code || props.beritaAcara.title || ''}) akan dihapus permanen dan tidak dapat dikembalikan.`,
        'Hapus'
    )) {
        router.delete(route('berita-acara.destroy', props.beritaAcara.id));
    }
};

const isOtherTemplate = computed(() => ['lainnya', 'Berita Acara Lainnya'].includes(props.beritaAcara.meta?.template));

const statusConfig = {
    draft:     { label: 'Draft',                color: 'default' },
    submitted: { label: 'Menunggu Persetujuan', color: 'warning' },
    approved:  { label: 'Disetujui Resmi',      color: 'success' },
    rejected:  { label: 'Ditolak / Revisi',     color: 'error'   },
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
    });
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

const printFileName = () =>
    `Berita Acara - ${[props.beritaAcara.title, props.beritaAcara.code].filter(Boolean).join(' - ') || 'Dokumen'}`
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

const printDocument = async () => {
    await waitForAttachments();

    const docEl    = isOtherTemplate.value ? '' : printableHtml(document.querySelector('#printable-ba'));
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

const printAttachments = computed(() => [
    ...(props.beritaAcara.attachments || []),
    ...(props.beritaAcara.attachment_path ? [{
        id: `legacy-ba-${props.beritaAcara.id}`,
        legacy: true,
        file_path: props.beritaAcara.attachment_path,
        original_name: props.beritaAcara.attachment_name,
    }] : []),
]);

const approvalTimeline = computed(() => {
    if (props.beritaAcara.approvals?.length) return props.beritaAcara.approvals;
    if (!['approved', 'rejected'].includes(props.beritaAcara.status)) return [];
    const approver = props.beritaAcara.area_manager || props.beritaAcara.areaManager;
    return [{
        id: `ba-${props.beritaAcara.id}`,
        action: props.beritaAcara.status,
        approver,
        created_at: props.beritaAcara.updated_at,
        notes: props.beritaAcara.meta?.rejection_notes || props.beritaAcara.rejection_notes || null,
        signature: props.beritaAcara.status === 'approved' ? approver?.digital_signature : null,
    }];
});
</script>

<template>
    <Head :title="'Detail Berita Acara: ' + (beritaAcara.code || beritaAcara.title)" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-2.5">
                <Link :href="user?.role === 'AM' ? approvalPendingUrl(route) : user?.role === 'ADMIN' ? route('dashboard') : documentIndexUrl(route, 'berita-acara')" class="text-gray-400 hover:text-gray-800 dark:hover:text-white transition-colors p-1 -ml-1 flex items-center">
                    <left-outlined class="text-base" />
                </Link>
                <div>
                    <h1 class="memo-page-title text-xl font-bold text-gray-800 dark:text-white mb-0">
                        {{ user?.role === 'AM' && ['approved', 'rejected'].includes(beritaAcara.status) ? 'Riwayat Approval' : 'Detail Berita Acara' }}
                    </h1>
                    <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-slate-400">
                        <span class="font-mono font-semibold text-blue-600 dark:text-blue-400">{{ beritaAcara.code || 'Belum ada kode' }}</span>
                        <span>•</span>
                        <span>{{ beritaAcara.branch?.name || 'Kantor Cabang' }}</span>
                    </div>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto py-2 print:p-0 print:m-0 print:max-w-none print:w-full">
            <a-row :gutter="[24, 24]" class="print:block print:w-full print:m-0 print:p-0">

                <!-- Kiri: Preview Dokumen -->
                <a-col :xs="24" :lg="16" class="flex justify-center print:block print:w-full print:m-0 print:p-0">
                    <a-card :title="beritaAcara.title || 'Berita Acara'" :bordered="false" class="w-full rounded-lg shadow-sm">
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
                            <div v-if="isOtherTemplate" id="printable-ba" class="w-full flex flex-col items-center">
                                <MemoAttachments
                                    v-if="printAttachments.length > 0"
                                    :attachments="printAttachments"
                                    :subject="beritaAcara.meta?.perihal || beritaAcara.title"
                                    :show-download="user?.role === 'KC' || printAttachments.length > 1"
                                />
                                <div v-else class="p-8 text-center text-gray-400 bg-white rounded-lg w-full">
                                    Belum ada berkas dokumen yang diunggah.
                                </div>
                            </div>
                            <DocumentPreview v-else>
                                <BeritaAcaraDocument :berita-acara="beritaAcara" />
                            </DocumentPreview>
                        </div>
                    </a-card>
                </a-col>

                <!-- Kanan: Sidebar Info & Timeline Approval -->
                <a-col :xs="24" :lg="8" class="print:hidden">

                    <!-- Card 1: Ringkasan Dokumen -->
                    <a-card :bordered="false" class="rounded-lg shadow-sm mb-6 bg-gray-50">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <h2 class="text-lg font-bold text-gray-800 mb-0">{{ beritaAcara.title }}</h2>
                            <a-tag :color="statusConfig[beritaAcara.status]?.color" class="font-semibold m-0 shrink-0">
                                {{ statusConfig[beritaAcara.status]?.label }}
                            </a-tag>
                        </div>
                        <p class="text-sm text-gray-500 mb-3">{{ beritaAcara.code || '-' }} · {{ beritaAcara.meta?.template || '-' }}</p>

                        <div class="space-y-1.5 text-xs text-gray-600 pt-2 border-t border-gray-200">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Pembuat</span>
                                <span class="font-medium text-gray-800">{{ beritaAcara.creator?.name || '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Cabang</span>
                                <span class="font-medium text-gray-800">{{ beritaAcara.branch?.name || '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Tgl Pengajuan</span>
                                <span class="font-medium text-gray-800">{{ formatDate(beritaAcara.submitted_at || beritaAcara.created_at) }}</span>
                            </div>
                        </div>

                        <!-- Edit jika masih draft/rejected -->
                        <div v-if="user.role === 'KC' && ['draft', 'rejected'].includes(beritaAcara.status)" class="mt-4 pt-3 border-t border-gray-200">
                            <Link :href="route('berita-acara.edit', beritaAcara.id)">
                                <a-button type="primary" block>
                                    <template #icon><edit-outlined /></template>
                                    Edit & Perbaiki Berita Acara
                                </a-button>
                            </Link>
                        </div>

                        <!-- Hapus jika sudah disetujui (Admin) -->
                        <div v-if="user?.role === 'ADMIN' && beritaAcara.status === 'approved'" class="mt-4 pt-3 border-t border-gray-200">
                            <a-button danger block @click="deleteApprovedBa">
                                <template #icon><delete-outlined /></template>
                                Hapus Berita Acara Disetujui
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
                        v-if="!isOtherTemplate && printAttachments.length > 0"
                        :title="'Lampiran (' + printAttachments.length + ')'"
                        :bordered="false"
                        class="rounded-lg shadow-sm"
                        size="small"
                    >
                        <a-list item-layout="horizontal" :data-source="printAttachments" size="small">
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

            <MemoAttachments v-if="!isOtherTemplate" :attachments="printAttachments" :subject="beritaAcara.meta?.perihal || beritaAcara.title" />
        </div>
    </AuthenticatedLayout>
</template>
