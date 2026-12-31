<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import { useSweetAlert } from '@/composables/useSweetAlert';
import { preventNonDigitPaste, restrictToDigits } from '@/composables/numericInput';
import { clearValidMemoErrors, isMemoFieldValid, isMemoValueValid } from '@/composables/memoFieldValidation';
import { documentIndexUrl } from '@/composables/documentListNavigation';
import { 
    PlusOutlined, 
    DeleteOutlined, 
    SaveOutlined, 
    SendOutlined,
    LeftOutlined,
    UploadOutlined,
    FilePdfOutlined,
    FileWordOutlined,
    FileOutlined,
    CloseCircleOutlined,
} from '@ant-design/icons-vue';

const props = defineProps({ templates: Array, branches: Array, signature: { type: Object, default: null } });

const defaultClosing = 'Demikian Internal Memo ini dibuat agar dapat dipergunakan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.';

const form = useForm({
    code: null,
    branch_id: undefined,
    template_id: undefined,
    title: '',
    field_values: {
        pengantar: '',
        penutup: '',
        body: '',
        items: [{}],
        meta: { direktorat: '', divisi: '', perihal: '', kepada: '', kepada_jabatan: '', lampiran: '' },
    },
    submit_after_save: false,
});

const selectedTemplate = ref(null);
const attachment = ref(null);
const autoPerihal = ref('');
const { success, error: showError } = useSweetAlert();

const defaultDocumentMeta = {
    direktorat: 'Regional Branch Office',
    divisi: 'Branch Leader',
    perihal: '',
    kepada: '',
    kepada_jabatan: '',
    lampiran: '',
};

const isOtherTemplate = computed(() => selectedTemplate.value?.name === 'Lainnya');
const attachmentRequiredError = ref('');
const columnsForOtherMemo = () => [];
const emptyRowForColumns = (columns) => Object.fromEntries(columns.map((column) => [column.key, '']));

const groupedTemplates = computed(() => {
    const groups = {};
    const seenNames = new Set();
    (props.templates || []).forEach(t => {
        const category = String(t.category || '').trim();
        const templateName = String(t.name || '').trim();
        const normalizedKey = templateName.toLowerCase();
        if (!normalizedKey || seenNames.has(normalizedKey)) return;
        seenNames.add(normalizedKey);

        const normalizedCategory = category.toLowerCase();
        let cat = category || 'Lainnya';

        if (normalizedCategory === 'ma-link' || /^(fin|hrd)\s*-/i.test(templateName)) {
            cat = /^fin\s*-/i.test(templateName) ? 'Ma-Link - FIN' : 'Ma-Link - HRD';
        }

        if (!groups[cat]) groups[cat] = [];
        groups[cat].push(t);
    });
    return Object.keys(groups).map(key => ({
        label: key === 'GA' ? 'Divisi GA' : key,
        options: groups[key].map(t => ({
            value: t.id,
            label: String(t.category || '').trim().toLowerCase() === 'lainnya'
                ? String(t.name || '')
                : `[${/^(fin|hrd)\s*-/i.test(String(t.name || '').trim()) ? (String(t.name).trim().toUpperCase().startsWith('FIN') ? 'FIN' : 'HRD') : String(t.category || '').trim()}] ${String(t.name || '').replace(/^(FIN|HRD)\s*-\s*/i, '')}`
        }))
    }));
});

watch(() => form.branch_id, (val) => {
    if (val && form.errors.branch_id) {
        form.clearErrors('branch_id');
    }
});

watch(() => form.template_id, (val) => {
    if (val && form.errors.template_id) {
        form.clearErrors('template_id');
    }
    selectedTemplate.value = (props.templates || []).find(t => t.id == val) || null;
    form.title = selectedTemplate.value ? selectedTemplate.value.name : '';
    if (form.errors.title) {
        form.clearErrors('title');
    }
    fieldErrors.value = {};
    attachmentRequiredError.value = '';
    const documentDefaults = selectedTemplate.value?.document_defaults || {};
    const tableColumns = columnsForOtherMemo(selectedTemplate.value);
    form.field_values = {
        pengantar: documentDefaults.pengantar || (selectedTemplate.value
            ? `Sehubungan dengan pengajuan ${selectedTemplate.value.name}, saya ingin mengajukan permintaan dengan rincian sebagai berikut:`
            : ''),
        penutup: documentDefaults.penutup || defaultClosing,
        body: '',
        items: [emptyRowForColumns(tableColumns)],
        table_columns: tableColumns,
        meta: {
            ...defaultDocumentMeta,
            ...Object.fromEntries(Object.entries(documentDefaults).filter(([key]) => !['pengantar', 'penutup'].includes(key))),
            perihal: documentDefaults.perihal || form.title,
        },
    };
    autoPerihal.value = form.title;
});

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
        schema: selectedTemplate.value?.field_schema,
        fieldErrors,
    });
}, { deep: true });

const addItem = () => {
    form.field_values.items.push({});
};

const removeItem = (index) => {
    if (form.field_values.items.length > 1) {
        form.field_values.items.splice(index, 1);
        const remaining = {};
        Object.entries(fieldErrors.value).forEach(([key, msg]) => {
            const [errItemIdx, ...rest] = key.split('.');
            const idxNum = Number(errItemIdx);
            if (idxNum < index) {
                remaining[key] = msg;
            } else if (idxNum > index) {
                remaining[`${idxNum - 1}.${rest.join('.')}`] = msg;
            }
        });
        fieldErrors.value = remaining;
    }
};

const addTableRow = (item, fieldKey, columns) => {
    if (!Array.isArray(item[fieldKey])) {
        item[fieldKey] = [];
    }
    const emptyRow = {};
    columns.forEach(col => { emptyRow[col.key] = ''; });
    item[fieldKey].push(emptyRow);
};

const removeTableRow = (item, fieldKey, rowIndex, itemIndex) => {
    if (Array.isArray(item[fieldKey]) && item[fieldKey].length > 1) {
        item[fieldKey].splice(rowIndex, 1);
        const prefix = `${itemIndex}.${fieldKey}.`;
        const remaining = {};
        Object.entries(fieldErrors.value).forEach(([key, msg]) => {
            if (!key.startsWith(prefix)) {
                remaining[key] = msg;
                return;
            }
            const parts = key.slice(prefix.length).split('.');
            const errRowIdx = Number(parts[0]);
            if (errRowIdx < rowIndex) {
                remaining[key] = msg;
            } else if (errRowIdx > rowIndex) {
                remaining[`${prefix}${errRowIdx - 1}.${parts.slice(1).join('.')}`] = msg;
            }
        });
        fieldErrors.value = remaining;
    }
};

const ensureTableRows = (item, fieldKey, columns) => {
    if (!Array.isArray(item[fieldKey]) || item[fieldKey].length === 0) {
        const emptyRow = {};
        columns.forEach(col => { emptyRow[col.key] = ''; });
        item[fieldKey] = [emptyRow];
    }
    return item[fieldKey];
};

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

// ── Client-side validation ────────────────────────────────────────────────
const fieldErrors = ref({});

const validateForm = () => {
    form.clearErrors();
    if (!form.branch_id) {
        form.setError('branch_id', 'Silakan pilih cabang terlebih dahulu.');
        showError('Data Belum Lengkap', 'Silakan pilih cabang terlebih dahulu.');
        return false;
    }

    if (!form.template_id) {
        form.setError('template_id', 'Silakan pilih jenis memo terlebih dahulu.');
        showError('Data Belum Lengkap', 'Silakan pilih jenis memo terlebih dahulu.');
        return false;
    }

    if (!selectedTemplate.value || isOtherTemplate.value) return true;

    if (!String(form.title || '').trim()) {
        form.setError('title', 'Judul memo wajib diisi.');
        showError('Judul memo wajib diisi.');
        return false;
    }

    const errors = {};
    form.field_values.items.forEach((item, itemIndex) => {
        selectedTemplate.value.field_schema?.forEach((field) => {
            if (field.type === 'table') {
                const rows = item[field.key] || [];
                rows.forEach((row, rowIndex) => {
                    field.columns?.forEach((col) => {
                        const val = row[col.key];
                        if (!isMemoValueValid(val, col.type)) {
                            const key = `${itemIndex}.${field.key}.${rowIndex}.${col.key}`;
                            errors[key] = `${col.label} wajib diisi`;
                        }
                    });
                });
            } else if (field.required) {
                const val = item[field.key];
                if (!isMemoValueValid(val, field.type)) {
                    const key = `${itemIndex}.${field.key}`;
                    errors[key] = `${field.label} wajib diisi`;
                }
            }
        });
    });

    fieldErrors.value = errors;
    if (Object.keys(errors).length > 0) {
        showError('Data Belum Lengkap', 'Mohon lengkapi semua field yang wajib diisi sebelum mengirim.');
        return false;
    }
    return true;
};

const fileInputRef = ref(null);
const triggerFileInput = () => fileInputRef.value?.click();
const removeAttachment = () => {
    attachment.value = null;
    if (fileInputRef.value) fileInputRef.value.value = '';
};
const isPdf = (fileName) => /\.pdf$/i.test(fileName || '');
const isWord = (fileName) => /\.(docx?|doc)$/i.test(fileName || '');
const formatFileSize = (bytes) => {
    if (!bytes && bytes !== 0) return '';
    if (bytes < 1024) return bytes + ' B';
    const kb = bytes / 1024;
    if (kb < 1024) return kb.toFixed(1) + ' KB';
    return (kb / (1024 * 1024)).toFixed(1) + ' MB';
};

const selectAttachment = (event) => {
    const file = event.target.files[0] || null;
    if (file && !isPdf(file.name) && file.type !== 'application/pdf') {
        attachment.value = null;
        event.target.value = '';
        showError('Format Tidak Sesuai', 'File lampiran hanya boleh berupa PDF (.pdf).');
        return;
    }
    attachment.value = file;
    if (attachment.value) {
        attachmentRequiredError.value = '';
        if (form.errors.attachment) form.clearErrors('attachment');
    }
};

const requireAttachmentForOther = () => {
    if (isOtherTemplate.value && !attachment.value) {
        attachmentRequiredError.value = 'Lampiran file PDF wajib diunggah.';
        showError('Data Belum Lengkap', 'Lampiran file PDF wajib diunggah.');
        return false;
    }
    return true;
};

const submit = () => {
    if (!validateForm() || !requireAttachmentForOther()) return;
    form.submit_after_save = false;
    form.transform((data) => ({
        ...data,
        attachment: attachment.value,
    })).post(route('memos.store'), {
        forceFormData: true,
        onSuccess: () => success('Draft memo berhasil disimpan.'),
    });
};

const showSignatureDialog = ref(false);
const signatureFile = ref(null);
const signaturePreview = ref(null);
const signatureError = ref('');
const sendingWithSignature = ref(false);

const sendNow = (signatureToUpload = null) => {
    form.submit_after_save = true;
    form.transform((data) => ({
        ...data,
        attachment: attachment.value,
        ...(signatureToUpload ? { signature_image: signatureToUpload } : {}),
    })).post(route('memos.store'), {
        forceFormData: true,
        onSuccess: () => { showSignatureDialog.value = false; },
        onFinish: () => { sendingWithSignature.value = false; },
    });
};

const submitAndSign = () => {
    if (!validateForm() || !requireAttachmentForOther()) return;

    // TTD belum ada: minta TTD dulu lewat dialog, tanpa pindah halaman.
    if (!props.signature?.signature_image) {
        showSignatureDialog.value = true;
        return;
    }

    sendNow();
};

const selectSignature = (event) => {
    const file = event.target.files?.[0];
    signatureError.value = '';
    signatureFile.value = file || null;
    signaturePreview.value = null;
    if (!file) return;
    if (!['image/png', 'image/jpeg'].includes(file.type)) {
        signatureError.value = 'Tanda tangan harus berupa file PNG atau JPG.';
        signatureFile.value = null; event.target.value = ''; return;
    }
    if (file.size > 2 * 1024 * 1024) {
        signatureError.value = 'Ukuran tanda tangan maksimal 2MB.';
        signatureFile.value = null; event.target.value = ''; return;
    }
    const reader = new FileReader();
    reader.onload = (e) => { signaturePreview.value = e.target.result; };
    reader.readAsDataURL(file);
};

const confirmSignature = () => {
    if (!signatureFile.value) return;
    sendingWithSignature.value = true;
    sendNow(signatureFile.value);
};
</script>

<template>
    <Head title="Buat Memo Baru" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-2.5">
                <Link :href="documentIndexUrl(route, 'memos')" class="text-gray-400 hover:text-gray-800 dark:hover:text-white transition-colors p-1 -ml-1 flex items-center">
                    <left-outlined class="text-base" />
                </Link>
                <h1 class="memo-page-title text-xl font-bold mb-0">Buat Memo Baru</h1>
            </div>
        </template>

        <a-form layout="vertical" @finish="submit" class="memo-create-page">
            <!-- Template Selection -->
            <a-card :bordered="false" class="mb-6 rounded-lg shadow-sm">
                <h2 class="text-lg font-semibold mb-2">Pilih Cabang dan Jenis Memo</h2>
                <p class="text-gray-500 text-sm mb-4">Pilih kategori dan template memo sesuai kebutuhan pengajuan cabang.</p>
                <a-form-item
                    label="Cabang"
                    :validateStatus="form.errors.branch_id ? 'error' : ''"
                    :help="form.errors.branch_id"
                >
                    <a-select
                        v-model:value="form.branch_id"
                        placeholder="Pilih cabang"
                        :options="(branches || []).map(branch => ({ value: branch.id, label: branch.area?.name ? `${branch.name} — ${branch.area.name}` : branch.name }))"
                        size="large"
                    />
                </a-form-item>
                <a-form-item 
                    label="Jenis Memo"
                    :validateStatus="form.errors.template_id ? 'error' : ''" 
                    :help="form.errors.template_id"
                >
                    <a-select
                        v-model:value="form.template_id"
                        placeholder="-- Pilih Kategori & Template Memo --"
                        :options="groupedTemplates"
                        :listHeight="420"
                        placement="bottomLeft"
                        :dropdownAlign="{ points: ['tl', 'bl'], overflow: { adjustX: false, adjustY: false } }"
                        popup-class-name="memo-template-dropdown"
                        style="width: 100%"
                        size="large"
                    />
                </a-form-item>
            </a-card>

            <!-- Khusus Template Lainnya: Hanya 1 Field Upload File PDF & Tombol Kirim -->
            <a-card v-if="isOtherTemplate" :bordered="false" class="mb-6 rounded-lg shadow-sm">
                <h2 class="text-base font-semibold mb-1">Upload Berkas Memo</h2>
                <p class="text-xs text-gray-500 mb-4">Unggah dokumen Memo Anda dalam format file PDF (maksimal 10 MB).</p>

                <a-form-item
                    label="File Dokumen (PDF)"
                    :validateStatus="(form.errors.attachment || attachmentRequiredError) ? 'error' : ''"
                    :help="form.errors.attachment || attachmentRequiredError"
                    class="mb-4"
                >
                    <input
                        ref="fileInputRef"
                        type="file"
                        @change="selectAttachment"
                        accept=".pdf,application/pdf"
                        style="display: none !important;"
                    />

                    <div class="flex flex-wrap items-center gap-3 p-3 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 min-h-[56px]">
                        <a-button 
                            type="primary" 
                            ghost
                            class="!flex !items-center !gap-1.5"
                            @click="triggerFileInput"
                        >
                            <template #icon><upload-outlined /></template>
                            <span>{{ attachment ? 'Ganti Berkas' : 'Choose File' }}</span>
                        </a-button>

                        <span v-if="!attachment" class="text-sm text-gray-400">
                            No file chosen
                        </span>

                        <div v-else class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-xs font-medium border bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 shadow-sm">
                            <file-pdf-outlined v-if="isPdf(attachment.name)" class="text-red-500 text-base" />
                            <file-word-outlined v-else-if="isWord(attachment.name)" class="text-blue-500 text-base" />
                            <file-outlined v-else class="text-gray-400 text-base" />
                            
                            <span class="max-w-[280px] truncate font-medium text-slate-800 dark:text-slate-100" :title="attachment.name">{{ attachment.name }}</span>
                            <span class="text-gray-400 text-[11px]">({{ formatFileSize(attachment.size) }})</span>
                            
                            <button
                                type="button"
                                class="ml-1 text-gray-400 hover:text-red-500 transition-colors cursor-pointer flex items-center p-0.5 rounded"
                                title="Hapus file"
                                aria-label="Hapus file"
                                @click.stop="removeAttachment"
                            >
                                <close-circle-outlined class="text-sm" />
                            </button>
                        </div>
                    </div>
                </a-form-item>

                <div class="mt-6 pt-4 border-t flex flex-col sm:flex-row justify-end gap-3">
                    <a-button size="large" type="default" class="memo-save-draft-button" @click="submit" :loading="form.processing && !form.submit_after_save">
                        <template #icon><save-outlined /></template>
                        Simpan Draft
                    </a-button>
                    <a-button size="large" type="primary" @click="submitAndSign" :loading="form.processing && form.submit_after_save" class="memo-submit-button bg-green-600 hover:bg-green-500 border-green-600">
                        <template #icon><send-outlined /></template>
                        Tanda Tangani &amp; Kirim ke AM
                    </a-button>
                </div>
            </a-card>

            <a-row :gutter="24" v-else-if="selectedTemplate">
                <a-col :xs="24" :lg="10" class="mb-6">
                    <div class="flex flex-col gap-6">
                        <!-- Informasi Memo -->
                        <a-card :bordered="false" class="memo-compact-field-card rounded-lg shadow-sm">
                            <h2 class="text-sm font-semibold mb-4">Informasi Memo</h2>
                            <a-form-item 
                                label="Nomor Memo" 
                                extra="Nomor memo otomatis dikelola oleh Area Manager (AM)."
                                :validateStatus="form.errors.code ? 'error' : ''" 
                                :help="form.errors.code"
                                class="mb-3"
                            >
                                <a-input v-model:value="form.code" placeholder="Diatur otomatis oleh AM" size="large" />
                            </a-form-item>
                            <a-form-item 
                                label="Judul Memo" 
                                :validateStatus="form.errors.title ? 'error' : ''" 
                                :help="form.errors.title"
                                class="mb-3"
                            >
                                <a-input v-model:value="form.title" placeholder="Masukkan judul memo..." size="large" />
                            </a-form-item>
                            <a-form-item 
                                label="Isi Memo" 
                                class="mb-3"
                                extra="Teks ini akan tampil pada bagian “Sehubungan dengan” dan dapat diubah sesuai kebutuhan pengajuan."
                            >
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
                                <a-input v-model:value="form.field_values.meta.divisi" :placeholder="selectedTemplate?.category || 'contoh: GA / Ma-Link'" />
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
                            <h2 class="text-sm font-semibold mb-2">Lampiran Dokumen</h2>
                            <input
                                type="file"
                                @change="selectAttachment"
                                accept=".pdf,application/pdf"
                                class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                            />
                            <p class="text-xs text-gray-400 mt-2">Format: .pdf (maksimal 10MB).</p>
                        </a-card>
                    </div>
                </a-col>

                <a-col :xs="24" :lg="14">
                    <!-- Dynamic Fields -->
                    <a-card :bordered="false" class="rounded-lg shadow-sm">
                        <div v-for="(item, itemIndex) in form.field_values.items" :key="itemIndex" class="border border-gray-200 rounded-lg p-5 mb-4 relative">
                            <div class="flex justify-between items-center border-b pb-2 mb-4">
                                <h3 class="font-semibold">Item {{ itemIndex + 1 }}</h3>
                                <a-button v-if="form.field_values.items.length > 1" type="text" danger size="small" @click="removeItem(itemIndex)">
                                    <template #icon><delete-outlined /></template>
                                    Hapus
                                </a-button>
                            </div>

                            <div v-for="field in selectedTemplate.field_schema" :key="field.key" class="mb-4">
                                <a-form-item 
                                    :label="field.label" 
                                    :required="field.required && !isMemoFieldValid(item, field)"
                                    :validateStatus="fieldErrors[`${itemIndex}.${field.key}`] || form.errors['field_values.items.' + itemIndex + '.' + field.key] ? 'error' : ''"
                                    :help="fieldErrors[`${itemIndex}.${field.key}`] || form.errors['field_values.items.' + itemIndex + '.' + field.key]"
                                    class="mb-0"
                                >
                                    <a-input v-if="field.type === 'text'" v-model:value="item[field.key]" />
                                    <a-input-number v-else-if="field.type === 'number'" v-model:value="item[field.key]" :precision="0" :formatter="value => formatNumberInput(value, isCurrencyField(field))" :parser="parseIntegerInput" @keydown="restrictToDigits" @paste="preventNonDigitPaste" class="w-full" />
                                    <a-input v-else-if="field.type === 'date'" type="date" v-model:value="item[field.key]" />
                                    <a-textarea v-else-if="field.type === 'textarea'" v-model:value="item[field.key]" :rows="4" />
                                    
                                    <!-- Table field: multiple sub-rows (e.g. area + qty) -->
                                    <div v-else-if="field.type === 'table'" class="mt-2 space-y-3">
                                        <div v-for="(subRow, subIndex) in ensureTableRows(item, field.key, field.columns)" :key="'sub-' + subIndex" class="flex gap-2 items-start bg-gray-50 dark:bg-gray-800 p-3 rounded border border-gray-200 dark:border-gray-600">
                                            <a-row :gutter="12" align="bottom" class="flex-1">
                                                <a-col :span="col.type === 'textarea' ? 24 : 24 / Math.min(field.columns.length, 3)" v-for="col in field.columns" :key="col.key" class="mb-3 flex flex-col">
                                                    <div class="text-sm text-gray-600 dark:text-gray-300 mb-1 flex-1">{{ col.label }}</div>
                                                    <a-input-number
                                                        v-if="col.type === 'number'"
                                                        v-model:value="subRow[col.key]"
                                                        :precision="0"
                                                        :formatter="value => formatNumberInput(value, isCurrencyField(col))"
                                                        :parser="parseIntegerInput"
                                                        :status="fieldErrors[`${itemIndex}.${field.key}.${subIndex}.${col.key}`] ? 'error' : ''"
                                                        @keydown="restrictToDigits"
                                                        @paste="preventNonDigitPaste"
                                                        class="w-full"
                                                    />
                                                    <a-input
                                                        v-else-if="col.type === 'date'"
                                                        v-model:value="subRow[col.key]"
                                                        type="date"
                                                        :status="fieldErrors[`${itemIndex}.${field.key}.${subIndex}.${col.key}`] ? 'error' : ''"
                                                    />
                                                    <a-textarea
                                                        v-else-if="col.type === 'textarea'"
                                                        v-model:value="subRow[col.key]"
                                                        :rows="3"
                                                        :status="fieldErrors[`${itemIndex}.${field.key}.${subIndex}.${col.key}`] ? 'error' : ''"
                                                    />
                                                    <a-input
                                                        v-else
                                                        v-model:value="subRow[col.key]"
                                                        :status="fieldErrors[`${itemIndex}.${field.key}.${subIndex}.${col.key}`] ? 'error' : ''"
                                                    />
                                                    <div v-if="fieldErrors[`${itemIndex}.${field.key}.${subIndex}.${col.key}`]" class="text-red-500 text-xs mt-1">
                                                        {{ fieldErrors[`${itemIndex}.${field.key}.${subIndex}.${col.key}`] }}
                                                    </div>
                                                </a-col>
                                            </a-row>
                                            <a-button v-if="item[field.key].length > 1" type="text" danger class="mt-5" @click="removeTableRow(item, field.key, subIndex, itemIndex)">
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

                        <a-button v-if="selectedTemplate?.category !== 'Keringanan Jasa'" type="dashed" block class="mt-2" @click="addItem">
                            <template #icon><plus-outlined /></template>
                            Tambah Item
                        </a-button>
                        <a-form-item label="Kalimat Penutup" class="mt-5 mb-0">
                            <a-textarea v-model:value="form.field_values.penutup" :rows="3" />
                        </a-form-item>

                        <div class="mt-8 pt-4 border-t flex flex-col sm:flex-row justify-end gap-3">
                            <a-button size="large" type="default" class="memo-save-draft-button" @click="submit" :loading="form.processing && !form.submit_after_save">
                                <template #icon><save-outlined /></template>
                                Simpan Draft
                            </a-button>
                            <a-button size="large" type="primary" @click="submitAndSign" :loading="form.processing && form.submit_after_save" class="memo-submit-button bg-green-600 hover:bg-green-500 border-green-600">
                                <template #icon><send-outlined /></template>
                                Tanda Tangani &amp; Kirim ke AM
                            </a-button>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </a-form>
        <!-- Modal TTD: muncul bila TTD KC belum ada saat klik Kirim -->
        <a-modal
            v-model:open="showSignatureDialog"
            title="Tanda Tangan Digital KC"
            :confirmLoading="sendingWithSignature"
            :okButtonProps="{ disabled: sendingWithSignature || !signatureFile }"
            okText="Tanda Tangani & Kirim ke AM"
            cancelText="Batal"
            @ok="confirmSignature"
            centered
            wrapClassName="memo-signature-modal"
        >
            <p class="text-sm text-gray-500 mb-4">Masukkan tanda tangan terlebih dahulu sebelum Internal Memo dikirim ke Area Manager.</p>
            <a-form layout="vertical">
                <a-form-item label="Upload tanda tangan" extra="Format PNG/JPG, maksimal 2MB.">
                    <input type="file" @change="selectSignature" accept="image/png,image/jpeg" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
                </a-form-item>
            </a-form>
            <img v-if="signaturePreview" :src="signaturePreview" alt="Preview tanda tangan" class="h-16 mt-4 object-contain border border-gray-200 rounded-lg p-1" />
            <p v-if="signatureError" class="text-red-500 text-sm mt-2">{{ signatureError }}</p>
            <p v-if="form.errors.signature_image" class="text-red-500 text-sm mt-2">{{ form.errors.signature_image }}</p>
        </a-modal>
    </AuthenticatedLayout>
</template>
