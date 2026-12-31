<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import { useSweetAlert } from '@/composables/useSweetAlert';
import { preventNonDigitPaste, restrictToDigits } from '@/composables/numericInput';
import { clearValidMemoErrors, isMemoFieldValid } from '@/composables/memoFieldValidation';
import { signatureSrc } from '@/composables/signatureLayout';
import { documentIndexUrl } from '@/composables/documentListNavigation';
import {
    PlusOutlined,
    DeleteOutlined,
    SaveOutlined,
    SendOutlined,
    PaperClipOutlined,
    LeftOutlined,
    UploadOutlined,
    FilePdfOutlined,
    FileWordOutlined,
    FileOutlined,
    CloseCircleOutlined,
    LoadingOutlined,
} from '@ant-design/icons-vue';

const props = defineProps({
    memo: Object,
    templates: Array,
    signature: Object,
    openSignature: Boolean,
});

const initialItems = Array.isArray(props.memo.field_values?.items)
    ? props.memo.field_values.items
    : [props.memo.field_values || {}];
const defaultOtherMemoColumns = props.memo.template?.name === 'Lainnya'
    ? (props.memo.template.field_schema || []).map(({ key, label, type, required }) => ({ key, label, type, required }))
    : [];
const defaultClosing = 'Demikian Internal Memo ini dibuat agar dapat dipergunakan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.';

const form = useForm({
    code: props.memo.code || '',
    template_id: props.memo.template_id,
    title: props.memo.title || '',
    field_values: {
        ...(props.memo.field_values || {}),
        pengantar: props.memo.field_values?.pengantar || (props.memo.template ? `Sehubungan dengan pengajuan ${props.memo.template.name}, saya ingin mengajukan permintaan dengan rincian sebagai berikut:` : ''),
        penutup: props.memo.field_values?.penutup || defaultClosing,
        body: props.memo.field_values?.body || '',
        items: props.memo.template?.name === 'Lainnya' && !initialItems.length
            ? [Object.fromEntries(defaultOtherMemoColumns.map((column) => [column.key, '']))]
            : props.memo.template ? initialItems : (initialItems.length ? initialItems : [{ uraian: '', keterangan: '' }]).map((item) => ({ uraian: '', keterangan: '', ...item })),
        table_columns: props.memo.field_values?.table_columns || defaultOtherMemoColumns,
        meta: {
            direktorat: props.memo.field_values?.meta?.direktorat || 'Regional Branch Office',
            divisi: props.memo.field_values?.meta?.divisi || 'Branch Leader',
            perihal: props.memo.field_values?.meta?.perihal || props.memo.title || '',
            kepada: props.memo.field_values?.meta?.kepada || '',
            kepada_jabatan: props.memo.field_values?.meta?.kepada_jabatan || '',
            penyetuju_akhir: props.memo.field_values?.meta?.penyetuju_akhir || '',
            lampiran: props.memo.field_values?.meta?.lampiran || '',
        },
    },
});

const fileInput = ref(null);
const uploading = ref(false);
const showSignatureDialog = ref(props.openSignature && !props.signature?.signature_image);
const signatureFile = ref(null);
const signaturePreview = ref(null);
const submittingMemo = ref(false);
const autoPerihal = ref(props.memo.field_values?.meta?.perihal || props.memo.title || '');
const { confirm, success, error: showError } = useSweetAlert();

watch(() => form.title, (title) => {
    if (String(title || '').trim() !== '' && form.errors.title) {
        form.clearErrors('title');
    }
    if (!form.field_values.meta.perihal || form.field_values.meta.perihal === autoPerihal.value) {
        form.field_values.meta.perihal = title;
        autoPerihal.value = title;
    }
});

watch(() => form.field_values.items, (items) => {
    clearValidMemoErrors({
        form,
        items,
        schema: props.memo.template?.field_schema,
    });
}, { deep: true });

const save = () => {
    form.put(route('memos.update', props.memo.id), {
        onSuccess: () => success('Draft memo berhasil disimpan.'),
    });
};

const addItem = () => { form.field_values.items.push({}); };
const removeItem = (index) => { if (form.field_values.items.length > 1) { form.field_values.items.splice(index, 1); } };
const addTableRow = (item, fieldKey, columns) => { if (!Array.isArray(item[fieldKey])) { item[fieldKey] = []; } const emptyRow = {}; columns.forEach(col => { emptyRow[col.key] = ''; }); item[fieldKey].push(emptyRow); };
const removeTableRow = (item, fieldKey, rowIndex) => { if (Array.isArray(item[fieldKey]) && item[fieldKey].length > 1) { item[fieldKey].splice(rowIndex, 1); } };
const ensureTableRows = (item, fieldKey, columns) => { if (!Array.isArray(item[fieldKey]) || item[fieldKey].length === 0) { const emptyRow = {}; columns.forEach(col => { emptyRow[col.key] = ''; }); item[fieldKey] = [emptyRow]; } return item[fieldKey]; };

const isCurrencyField = (field) => /nominal|biaya|anggaran|harga|pinjaman|pelunasan|pokok|rupiah|\brp\b/i.test(`${field?.key || ''} ${field?.label || ''}`);
const formatNumberInput = (value, currency = false) => {
    if (value === undefined || value === null || value === '') return '';
    const formatted = Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    return currency ? `Rp ${formatted}` : formatted;
};
const parseIntegerInput = (value) => {
    const digits = String(value ?? '').replace(/\D/g, '');
    return digits ? Number(digits) : null;
};

const selectSignature = (event) => {
    const file = event.target.files[0];
    signatureFile.value = file || null;
    if (!file) { signaturePreview.value = null; return; }
    const reader = new FileReader();
    reader.onload = (event) => { signaturePreview.value = event.target.result; };
    reader.readAsDataURL(file);
};

const submitWithSignature = (signatureToUpload = signatureFile.value) => {
    if (!props.signature?.signature_image && !signatureToUpload) return;
    submittingMemo.value = true;

    const doSubmitToAm = () => {
        const formData = new FormData();
        if (signatureToUpload) formData.append('signature_image', signatureToUpload);
        router.post(route('memos.submit', props.memo.id), formData, {
            forceFormData: true,
            onSuccess: () => {
                showSignatureDialog.value = false;
                // Toast sukses ditampilkan lewat flash dari server (MemoController::submit).
                router.visit(route('memos.show', props.memo.id));
            },
            onError: (errors) => {
                submittingMemo.value = false;
                showSignatureDialog.value = false;
                showError('Gagal Mengirim Memo', Object.values(errors).join(' '));
            },
            onFinish: () => { submittingMemo.value = false; },
        });
    };

    if (props.memo.template?.name === 'Lainnya') {
        doSubmitToAm();
        return;
    }

    form.put(route('memos.update', props.memo.id), {
        preserveScroll: true,
        onSuccess: () => {
            doSubmitToAm();
        },
        onError: (errors) => {
            submittingMemo.value = false;
            showSignatureDialog.value = false;
            showError('Gagal Menyimpan Memo', Object.values(errors).join(' '));
        },
    });
};

const submitMemo = () => {
    if (props.signature?.signature_image) {
        submitWithSignature(null);
        return;
    }

    showSignatureDialog.value = true;
};

const confirmSubmit = () => submitWithSignature(signatureFile.value);

onMounted(() => {
    if (props.openSignature) {
        submitMemo();
    }
});

const triggerFileInput = () => fileInput.value?.click();
const isPdf = (fileName) => /\.pdf$/i.test(fileName || '');
const isWord = (fileName) => /\.(docx?|doc)$/i.test(fileName || '');

const uploadFile = async () => {
    const file = fileInput.value?.files[0];
    if (!file) return;
    if (!isPdf(file.name) && file.type !== 'application/pdf') {
        if (fileInput.value) fileInput.value.value = '';
        showError('Format Tidak Sesuai', 'File lampiran hanya boleh berupa PDF (.pdf).');
        return;
    }

    if (props.memo.template?.name === 'Lainnya' && props.memo.attachments?.length > 0) {
        const confirmed = await confirm('Ganti Dokumen Memo?', 'Dokumen memo yang ada saat ini akan digantikan dengan berkas baru.');
        if (!confirmed) {
            if (fileInput.value) fileInput.value.value = '';
            return;
        }
        uploading.value = true;
        const oldAttachmentId = props.memo.attachments[0].id;
        router.delete(route('memos.attachments.delete', [props.memo.id, oldAttachmentId]), {
            preserveScroll: true,
            onSuccess: () => {
                const formData = new FormData();
                formData.append('file', file);
                router.post(route('memos.attachments.upload', props.memo.id), formData, {
                    forceFormData: true,
                    preserveScroll: true,
                    onFinish: () => { 
                        uploading.value = false; 
                        if (fileInput.value) fileInput.value.value = ''; 
                    },
                });
            },
            onError: () => {
                uploading.value = false;
                if (fileInput.value) fileInput.value.value = '';
            }
        });
        return;
    }

    uploading.value = true;
    const formData = new FormData();
    formData.append('file', file);
    router.post(route('memos.attachments.upload', props.memo.id), formData, {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => { 
            uploading.value = false; 
            if (fileInput.value) fileInput.value.value = ''; 
        },
    });
};

const deleteAttachment = async (attachment) => {
    if (await confirm('Hapus lampiran ini?', 'Lampiran akan dihapus dari memo.')) {
        router.delete(route('memos.attachments.delete', [props.memo.id, attachment.id]));
    }
};

const deleteMemo = async () => {
    if (await confirm('Hapus memo ini?')) {
        router.delete(route('memos.destroy', props.memo.id));
    }
};
</script>

<template>
    <Head :title="'Edit: ' + memo.title" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-2.5">
                <Link :href="documentIndexUrl(route, 'memos')" class="text-gray-400 hover:text-gray-800 dark:hover:text-white transition-colors p-1 -ml-1 flex items-center">
                    <LeftOutlined class="text-base" />
                </Link>
                <h1 class="memo-page-title text-xl font-bold mb-0">Edit Memo</h1>
            </div>
        </template>

        <div class="memo-create-page space-y-6">
            <!-- Rejection Notes -->
            <a-alert 
                v-if="memo.status === 'rejected' && memo.approvals?.length > 0" 
                type="error" 
                show-icon 
                class="mb-6 rounded-lg"
            >
                <template #message>
                    <span class="font-semibold">Memo Ditolak</span>
                </template>
                <template #description>
                    <p class="mb-1">{{ memo.approvals[0]?.notes }}</p>
                    <p class="text-xs text-gray-500 mb-0">Oleh: {{ memo.approvals[0]?.approver?.name }}</p>
                </template>
            </a-alert>

            <a-card :bordered="false" class="rounded-lg shadow-sm">
                <div class="flex items-center justify-between gap-3 mb-2">
                    <div class="flex items-center gap-3">
                        <a-tag color="default" class="memo-code-tag font-mono">{{ memo.code }}</a-tag>
                        <a-tag :color="memo.status === 'rejected' ? 'error' : 'default'" class="memo-status-tag font-semibold uppercase">{{ memo.status === 'rejected' ? 'Ditolak' : 'Draft' }}</a-tag>
                    </div>
                    <div v-if="memo.status === 'draft'" class="delete-memo-wrapper">
                        <a-button danger type="text" size="small" @click="deleteMemo">
                            Hapus Memo
                        </a-button>
                    </div>
                </div>
                <p class="text-sm text-gray-500 mb-0">Template: <span class="font-medium text-gray-800">{{ memo.template?.name || 'Memo Kosong' }}</span></p>
            </a-card>

            <!-- Edit Form -->
            <a-form layout="vertical" @finish="save">
                <!-- Khusus Template Lainnya: Hanya 1 Field Upload File PDF & Tombol Kirim -->
                <a-card v-if="memo.template?.name === 'Lainnya'" :bordered="false" class="rounded-lg shadow-sm">
                    <h2 class="text-base font-semibold mb-1">Berkas Dokumen Memo</h2>
                    <p class="text-xs text-gray-500 mb-4">Dokumen Memo dalam format PDF (maksimal 10 MB).</p>

                    <input
                        ref="fileInput"
                        type="file"
                        @change="uploadFile"
                        accept=".pdf,application/pdf"
                        style="display: none !important;"
                    />

                    <div class="flex flex-wrap items-center gap-3 p-3 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 min-h-[56px]">
                        <a-button 
                            type="primary" 
                            ghost
                            class="!flex !items-center !gap-1.5"
                            :disabled="uploading"
                            :loading="uploading"
                            @click="triggerFileInput"
                        >
                            <template #icon><upload-outlined v-if="!uploading" /></template>
                            <span>{{ (memo.attachments?.length || 0) > 0 ? 'Ganti Berkas' : 'Choose File' }}</span>
                        </a-button>

                        <span v-if="uploading" class="text-sm text-blue-500 flex items-center gap-1.5">
                            <loading-outlined spin />
                            <span>Mengunggah berkas...</span>
                        </span>

                        <span v-else-if="!(memo.attachments?.length)" class="text-sm text-gray-400">
                            No file chosen
                        </span>

                        <div v-else class="flex flex-wrap items-center gap-2">
                            <div 
                                v-for="item in memo.attachments" 
                                :key="item.id"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-xs font-medium border bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 shadow-sm"
                            >
                                <file-pdf-outlined v-if="isPdf(item.original_name || item.file_path)" class="text-red-500 text-base" />
                                <file-word-outlined v-else-if="isWord(item.original_name || item.file_path)" class="text-blue-500 text-base" />
                                <file-outlined v-else class="text-gray-400 text-base" />
                                
                                <a 
                                    :href="'/storage/' + item.file_path" 
                                    target="_blank" 
                                    class="max-w-[280px] truncate text-slate-800 dark:text-slate-100 hover:text-blue-600 dark:hover:text-blue-400 hover:underline" 
                                    :title="item.original_name || item.file_path"
                                >
                                    {{ item.original_name || item.file_path }}
                                </a>
                                
                                <button
                                    type="button"
                                    class="ml-1 text-gray-400 hover:text-red-500 transition-colors cursor-pointer flex items-center p-0.5 rounded"
                                    title="Hapus berkas"
                                    aria-label="Hapus berkas"
                                    @click.stop="deleteAttachment(item)"
                                >
                                    <close-circle-outlined class="text-sm" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t flex justify-end gap-3">
                        <a-button size="large" type="primary" @click="submitMemo" :loading="submittingMemo" class="memo-submit-button bg-green-600 hover:bg-green-500 border-green-600">
                            <template #icon><send-outlined /></template>
                            Kirim ke AM
                        </a-button>
                    </div>
                </a-card>

                <!-- Template selain Lainnya -->
                <a-row :gutter="24" v-else>
                    <a-col :xs="24" :lg="10" class="mb-6">
                        <div class="flex flex-col gap-6">
                            <!-- Informasi Memo -->
                            <a-card :bordered="false" class="memo-compact-field-card rounded-lg shadow-sm">
                                <h2 class="text-sm font-semibold mb-4">Informasi Memo</h2>
                                <a-form-item label="Nomor Memo" extra="Nomor memo otomatis dikelola oleh Area Manager (AM)." :validateStatus="form.errors.code ? 'error' : ''" :help="form.errors.code" class="mb-3">
                                    <a-input v-model:value="form.code" placeholder="Diatur otomatis oleh AM" size="large" />
                                </a-form-item>
                                <a-form-item label="Judul Memo" :validateStatus="form.errors.title ? 'error' : ''" :help="form.errors.title" class="mb-3">
                                    <a-input v-model:value="form.title" placeholder="Masukkan judul memo..." size="large" />
                                </a-form-item>
                                <a-form-item label="Isi Memo" class="mb-0" extra="Teks ini akan tampil pada bagian “Sehubungan dengan” dan dapat diubah sesuai kebutuhan pengajuan.">
                                    <a-textarea v-model:value="form.field_values.pengantar" :rows="5" />
                                </a-form-item>
                            </a-card>

                            <!-- Informasi Dokumen -->
                            <a-card :bordered="false" class="rounded-lg shadow-sm">
                                <h2 class="text-sm font-semibold mb-1">Informasi Dokumen</h2>
                                <p class="text-xs text-gray-500 mb-4">Detail header yang tampil di dokumen cetak.</p>
                                <a-form-item label="Direktorat" class="mb-3">
                                    <a-input v-model:value="form.field_values.meta.direktorat" placeholder="contoh: Operasional" />
                                </a-form-item>
                                <a-form-item label="Divisi" class="mb-3">
                                    <a-input v-model:value="form.field_values.meta.divisi" :placeholder="memo.template?.category || 'contoh: GA / Ma-Link'" />
                                </a-form-item>
                                <a-form-item label="Perihal" extra="opsional, jika beda dari judul" class="mb-3">
                                    <a-input v-model:value="form.field_values.meta.perihal" :placeholder="form.title || 'Mengikuti judul memo'" />
                                </a-form-item>
                                <a-form-item label="Kepada (Yth.)" extra="Nama penerima memo. Kosongkan untuk memakai Area Manager." class="mb-3">
                                    <a-input v-model:value="form.field_values.meta.kepada" placeholder="Nama penerima" />
                                </a-form-item>
                                <a-form-item label="Jabatan Penerima" extra="Jabatan penerima memo." class="mb-3">
                                    <a-input v-model:value="form.field_values.meta.kepada_jabatan" placeholder="Contoh: Area Manager" />
                                </a-form-item>
                                <a-form-item label="Lampiran" extra="keterangan teks" class="mb-0">
                                    <a-input v-model:value="form.field_values.meta.lampiran" placeholder="contoh: 1 Lembar, 3 Berkas" />
                                </a-form-item>
                            </a-card>

                            <!-- Lampiran -->
                            <a-card :bordered="false" class="rounded-lg shadow-sm">
                                <h2 class="text-sm font-semibold mb-3">Lampiran Dokumen</h2>
                                <div v-if="memo.attachments?.length > 0" class="mb-4">
                                    <a-list item-layout="horizontal" :data-source="memo.attachments" size="small">
                                        <template #renderItem="{ item }">
                                            <a-list-item>
                                                <a-list-item-meta :title="item.original_name || item.file_path">
                                                    <template #avatar><paper-clip-outlined /></template>
                                                </a-list-item-meta>
                                                <template #actions>
                                                    <a-button type="link" danger size="small" @click="deleteAttachment(item)">Hapus</a-button>
                                                </template>
                                            </a-list-item>
                                        </template>
                                    </a-list>
                                </div>
                                <p class="mb-2 text-xs text-gray-400">
                                    Maksimal 3 lampiran PDF, 10 MB per file. {{ memo.attachments.length }}/3 file digunakan.
                                </p>
                                <div class="flex items-center gap-3">
                                    <input
                                        ref="fileInput"
                                        type="file"
                                        @change="uploadFile"
                                        accept=".pdf,application/pdf"
                                        :disabled="memo.attachments.length >= 3 || uploading"
                                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                    />
                                    <span v-if="uploading" class="text-sm text-gray-500">Mengupload...</span>
                                </div>
                            </a-card>
                        </div>
                    </a-col>

                    <a-col :xs="24" :lg="14">
                        <!-- Dynamic Fields -->
                        <a-card v-if="memo.template" :bordered="false" class="rounded-lg shadow-sm">
                            <div v-for="(item, itemIndex) in form.field_values.items" :key="itemIndex" class="border border-gray-200 rounded-lg p-5 mb-4">
                                <div class="flex justify-between items-center border-b pb-2 mb-4">
                                    <h3 class="font-semibold">Item {{ itemIndex + 1 }}</h3>
                                    <a-button v-if="form.field_values.items.length > 1" type="text" danger size="small" @click="removeItem(itemIndex)">
                                        <template #icon><delete-outlined /></template>
                                        Hapus
                                    </a-button>
                                </div>

                                <div v-for="field in memo.template.field_schema" :key="field.key" class="mb-4">
                                    <a-form-item 
                                        :label="field.label" 
                                        :required="field.required && !isMemoFieldValid(item, field)"
                                        :validateStatus="form.errors['field_values.items.' + itemIndex + '.' + field.key] ? 'error' : ''"
                                        :help="form.errors['field_values.items.' + itemIndex + '.' + field.key]"
                                        class="mb-0"
                                    >
                                        <a-input v-if="field.type === 'text'" v-model:value="item[field.key]" />
                                        <a-input-number v-else-if="field.type === 'number'" v-model:value="item[field.key]" :precision="0" :formatter="value => formatNumberInput(value, isCurrencyField(field))" :parser="parseIntegerInput" @keydown="restrictToDigits" @paste="preventNonDigitPaste" class="w-full" />
                                        <a-input v-else-if="field.type === 'date'" type="date" v-model:value="item[field.key]" />
                                        <a-textarea v-else-if="field.type === 'textarea'" v-model:value="item[field.key]" :rows="4" />
                                        
                                        <div v-else-if="field.type === 'table'" class="mt-2 space-y-3">
                                            <div v-for="(subRow, subIndex) in ensureTableRows(item, field.key, field.columns)" :key="'sub-' + subIndex" class="flex gap-2 items-start bg-gray-50 p-3 rounded border border-gray-200">
                                                <a-row :gutter="12" class="flex-1">
                                                    <a-col :span="col.type === 'textarea' ? 24 : 24 / Math.min(field.columns.length, 3)" v-for="col in field.columns" :key="col.key" class="mb-3">
                                                        <div class="text-sm text-gray-600 mb-1">{{ col.label }}</div>
                                                        <a-input-number v-if="col.type === 'number'" v-model:value="subRow[col.key]" :precision="0" :formatter="value => formatNumberInput(value, isCurrencyField(col))" :parser="parseIntegerInput" @keydown="restrictToDigits" @paste="preventNonDigitPaste" class="w-full" />
                                                        <a-input v-else-if="col.type === 'date'" v-model:value="subRow[col.key]" type="date" />
                                                        <a-textarea v-else-if="col.type === 'textarea'" v-model:value="subRow[col.key]" :rows="3" />
                                                        <a-input v-else v-model:value="subRow[col.key]" />
                                                    </a-col>
                                                </a-row>
                                                <a-button v-if="item[field.key].length > 1" type="text" danger class="mt-5" @click="removeTableRow(item, field.key, subIndex)">
                                                    <delete-outlined />
                                                </a-button>
                                            </div>
                                            <a-button type="dashed" block @click="addTableRow(item, field.key, field.columns)">
                                                <template #icon><plus-outlined /></template>
                                                Tambah Baris
                                            </a-button>
                                        </div>
                                    </a-form-item>
                                </div>
                            </div>
                            
                            <a-button type="dashed" block class="mt-2" @click="addItem">
                                <template #icon><plus-outlined /></template>
                                Tambah Item
                            </a-button>
                            <a-form-item label="Kalimat Penutup" class="mt-5 mb-0">
                                <a-textarea v-model:value="form.field_values.penutup" :rows="3" />
                            </a-form-item>

                            <div class="mt-8 pt-4 border-t flex flex-col sm:flex-row justify-end gap-3">
                                <a-button size="large" type="default" class="memo-save-draft-button" @click="save" :loading="form.processing && !showSignatureDialog">
                                    Simpan Perubahan
                                </a-button>
                                <a-button size="large" type="primary" @click="submitMemo" class="memo-submit-button bg-green-600 hover:bg-green-500 border-green-600">
                                    <template #icon><send-outlined /></template>
                                    Kirim ke AM
                                </a-button>
                            </div>
                        </a-card>

                        <a-card v-else :bordered="false" class="rounded-lg shadow-sm">
                            <h2 class="text-sm font-semibold mb-4">Rincian Memo</h2>
                            <div v-for="(item, itemIndex) in form.field_values.items" :key="itemIndex" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                                <a-form-item :label="`Uraian ${itemIndex + 1}`" class="mb-0">
                                    <a-input v-model:value="item.uraian" placeholder="Masukkan uraian" />
                                </a-form-item>
                                <a-form-item label="Keterangan" class="mb-0">
                                    <div class="flex gap-2">
                                        <a-input v-model:value="item.keterangan" placeholder="Masukkan keterangan" />
                                        <a-button v-if="form.field_values.items.length > 1" type="text" danger @click="removeItem(itemIndex)">
                                            <template #icon><delete-outlined /></template>
                                        </a-button>
                                    </div>
                                </a-form-item>
                            </div>
                            <a-button type="dashed" block @click="addItem">
                                <template #icon><plus-outlined /></template>
                                Tambah Baris
                            </a-button>
                            <a-form-item label="Kalimat Penutup" class="mt-5 mb-0">
                                <a-textarea v-model:value="form.field_values.penutup" :rows="3" />
                            </a-form-item>

                            <div class="mt-8 pt-4 border-t flex flex-col sm:flex-row justify-end gap-3">
                                <a-button size="large" type="default" class="memo-save-draft-button" @click="save" :loading="form.processing && !showSignatureDialog">
                                    Simpan Perubahan
                                </a-button>
                                <a-button size="large" type="primary" @click="submitMemo" class="memo-submit-button bg-green-600 hover:bg-green-500 border-green-600">
                                    <template #icon><send-outlined /></template>
                                    Tanda Tangani &amp; Kirim ke AM
                                </a-button>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>
            </a-form>

        </div>

        <!-- Digital signature confirmation before submission -->
        <a-modal
            v-model:open="showSignatureDialog"
            title="Tanda Tangan Digital KC"
            :confirmLoading="submittingMemo"
            :okButtonProps="{ disabled: submittingMemo || (!signature?.signature_image && !signatureFile) }"
            okText="Tanda Tangani & Kirim ke AM"
            cancelText="Batal"
            @ok="confirmSubmit"
            centered
            wrapClassName="memo-signature-modal"
        >
            <p class="text-sm text-gray-500 mb-4">Masukkan tanda tangan terlebih dahulu sebelum memo dikirim ke Area Manager.</p>

            <div v-if="signature && !signatureFile" class="flex items-center gap-4 mb-4 p-3 rounded-xl border border-gray-200 bg-gray-50">
                <img :src="signatureSrc(signature.signature_image)" alt="Tanda tangan digital KC" class="h-14 w-32 object-contain bg-white border border-gray-200 rounded-lg p-1" />
                <div>
                    <p class="text-sm text-blue-500 font-medium mb-1">Tanda tangan terdaftar</p>
                    <p class="text-xs text-gray-400">Tanda tangan ini akan digunakan untuk memo.</p>
                </div>
            </div>

            <a-form layout="vertical">
                <a-form-item :label="signature ? 'Ganti tanda tangan (opsional)' : 'Upload tanda tangan'" extra="Format PNG/JPG, maksimal 2MB.">
                    <input type="file" @change="selectSignature" accept="image/png,image/jpeg" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
                </a-form-item>
            </a-form>
            <img v-if="signaturePreview" :src="signaturePreview" alt="Preview tanda tangan digital KC" class="h-16 mt-4 object-contain border border-gray-200 rounded-lg p-1" />
            <p v-if="$page.props.errors?.signature" class="text-red-500 text-sm mt-2">{{ $page.props.errors.signature }}</p>
        </a-modal>

    </AuthenticatedLayout>
</template>
