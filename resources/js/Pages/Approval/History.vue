<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MemoDocument from '@/Components/MemoDocument.vue';
import DocumentPreview from '@/Components/DocumentPreview.vue';
import MemoAttachments from '@/Components/MemoAttachments.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { escapeHtml } from '@/utils/sanitize';
import { signatureSrc } from '@/composables/signatureLayout';
import { approvalPendingUrl } from '@/composables/approvalNavigation';
import { 
    LeftOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    PrinterOutlined,
    DownloadOutlined
} from '@ant-design/icons-vue';

const props = defineProps({ memo: Object });

const isOtherTemplate = computed(() => props.memo?.template?.name === 'Lainnya');
const attachmentUrl = (attachment) => '/storage/' + attachment.file_path;
const statusConfig = {
    draft: { label: 'Draft', color: 'default' },
    submitted: { label: 'Menunggu Persetujuan', color: 'warning' },
    approved: { label: 'Disetujui Resmi', color: 'success' },
    rejected: { label: 'Ditolak / Revisi', color: 'error' },
};
const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
    });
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
        } catch {}
    });
    return clone.outerHTML;
};

const waitForAttachments = () => new Promise((resolve) => {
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

const printMemo = async () => {
    await waitForAttachments();

    const docEl = isOtherTemplate.value ? '' : printableHtml(document.querySelector('#printable-memo'));
    const attachments = printableHtml(document.querySelector('.memo-print-attachments'));
    if (!docEl && !attachments) {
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

    const originalTitle = document.title;
    const headStyles = Array.from(document.querySelectorAll('link[rel="stylesheet"], style'))
        .map(el => el.outerHTML)
        .join('\n');

    const html = `<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>${escapeHtml(originalTitle)}</title>
    ${headStyles}
    <style>
        @page { size: A4 portrait; margin: 0; }
        html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; width: 210mm !important; min-height: 0 !important; height: auto !important; }
        body * { visibility: visible !important; }
        .memo-print-page { width: 210mm !important; box-sizing: border-box !important; }
        #printable-memo { position: relative !important; width: 210mm !important; min-height: 0 !important; box-sizing: border-box !important; margin: 0 auto !important; page-break-after: avoid !important; break-after: avoid !important; }
        .memo-print-attachments { display: block !important; width: 210mm !important; margin: 0 !important; page-break-before: auto !important; break-before: auto !important; }
        .memo-print-attachment { display: block !important; width: 210mm !important; min-height: 0 !important; box-sizing: border-box !important; }
        .memo-print-attachment:first-child { page-break-before: ${isOtherTemplate.value ? 'auto' : 'always'} !important; break-before: ${isOtherTemplate.value ? 'auto' : 'page'} !important; }
        .memo-print-attachment + .memo-print-attachment { page-break-before: always !important; break-before: page !important; }
        .memo-pdf-page-list { display: flex !important; flex-direction: column !important; align-items: center !important; width: 100% !important; gap: 0 !important; }
        .memo-pdf-page { width: auto !important; height: auto !important; max-width: 100% !important; max-height: 295mm !important; margin: 0 auto !important; object-fit: contain !important; break-inside: avoid !important; page-break-inside: avoid !important; }
        .memo-pdf-page:not(:last-child) { page-break-after: always !important; break-after: page !important; }
        .memo-attachment-docx .docx-wrapper > section.docx:last-of-type { page-break-after: auto !important; break-after: auto !important; margin-bottom: 0 !important; }
        .memo-print-attachment:last-child { page-break-after: avoid !important; break-after: avoid !important; }
    </style>
</head>
<body>
    ${docEl ? `<div class="memo-print-page">${docEl}</div>` : ''}
    ${attachments}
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
    }, 250);
};
</script>

<template>
    <Head :title="'Riwayat: ' + memo.title" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between w-full">
                <div class="flex items-center gap-2.5">
                    <Link :href="approvalPendingUrl(route)" class="text-gray-400 hover:text-gray-800 dark:hover:text-white transition-colors p-1 -ml-1 flex items-center" title="Kembali ke Daftar Antrean">
                        <left-outlined class="text-base" />
                    </Link>
                    <div>
                        <h1 class="memo-page-title text-xl font-bold text-gray-800 dark:text-white mb-0">Riwayat Approval</h1>
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-slate-400">
                            <span class="font-mono font-semibold text-blue-600 dark:text-blue-400">{{ memo.code }}</span>
                            <span>•</span>
                            <span>{{ memo.branch?.name || 'Cabang' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <a-row :gutter="[24, 24]" class="max-w-7xl mx-auto">
            <!-- Left Column: Memo Document -->
            <a-col :xs="24" :lg="16" class="flex justify-center">
                <a-card :title="memo.title || 'Internal Memo'" :bordered="false" class="w-full rounded-lg shadow-sm">
                    <template #extra>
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
                    <!-- Template Lainnya: tampilkan langsung file yang diunggah tanpa format memo kosong -->
                    <template v-if="isOtherTemplate">
                        <div class="w-full flex flex-col items-center">
                            <MemoAttachments
                                v-if="memo.attachments?.length"
                                :attachments="memo.attachments"
                                :subject="memo.field_values?.meta?.perihal || memo.title"
                                :show-download="memo.attachments.length > 1"
                            />
                            <div v-else class="p-8 text-center text-gray-400 bg-white rounded-lg w-full">
                                Belum ada berkas dokumen yang diunggah.
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <div class="document-preview-scroll w-full flex flex-col items-center">
                            <DocumentPreview>
                                <MemoDocument :memo="memo" :show-am-signature="memo.status === 'approved'" />
                            </DocumentPreview>
                        </div>
                    </template>
                </a-card>
            </a-col>

            <!-- Right Column: Approval History -->
            <a-col :xs="24" :lg="8">
                <a-card :bordered="false" class="rounded-lg shadow-sm mb-6 bg-gray-50">
                    <div class="flex items-start justify-between gap-2 mb-1">
                        <h2 class="text-lg font-bold text-gray-800 mb-0">{{ memo.title }}</h2>
                        <a-tag :color="statusConfig[memo.status]?.color" class="font-semibold m-0 shrink-0">{{ statusConfig[memo.status]?.label || memo.status }}</a-tag>
                    </div>
                    <p class="text-sm text-gray-500 mb-3">{{ memo.code }} · {{ memo.template?.name }}</p>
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
                </a-card>

                <a-card title="Timeline Approval" :bordered="false" class="rounded-lg shadow-sm">
                    <a-timeline>
                        <a-timeline-item v-for="(approval, idx) in memo.approvals" :key="approval.id" :color="approval.action === 'approved' ? 'green' : 'red'">
                            <template #dot>
                                <check-circle-outlined v-if="approval.action === 'approved'" />
                                <close-circle-outlined v-else />
                            </template>
                            
                            <div class="mb-4 bg-white border border-gray-100 rounded-lg p-4 shadow-sm" :class="approval.action === 'approved' ? 'border-green-100' : 'border-red-100'">
                                <div class="flex items-center justify-between mb-2">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-800 mb-0">{{ approval.approver?.name }}</p>
                                        <p class="text-xs text-gray-500 mb-0">{{ new Date(approval.created_at).toLocaleString('id-ID') }}</p>
                                    </div>
                                    <a-tag :color="approval.action === 'approved' ? 'success' : 'error'" class="uppercase m-0">
                                        {{ approval.action === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                    </a-tag>
                                </div>
                                
                                <div v-if="approval.notes" class="text-sm text-gray-600 bg-gray-50 p-3 rounded mt-3">
                                    {{ approval.notes }}
                                </div>
                                
                                <div v-if="approval.signature" class="mt-3">
                                    <img :src="signatureSrc(approval.signature.signature_image)" alt="Signature" class="h-16 rounded border border-gray-200 bg-white p-1" />
                                </div>
                            </div>
                        </a-timeline-item>
                    </a-timeline>
                </a-card>
            </a-col>
        </a-row>
        <MemoAttachments v-if="!isOtherTemplate" :attachments="memo.attachments || []" :subject="memo.field_values?.meta?.perihal || memo.title" />
    </AuthenticatedLayout>
</template>
