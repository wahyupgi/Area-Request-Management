<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { DeleteOutlined, PlusOutlined, SaveOutlined } from '@ant-design/icons-vue';
import { useSweetAlert } from '@/composables/useSweetAlert';

const props = defineProps({
    templates: Array,
});

const { success } = useSweetAlert();
const forms = reactive({});
const visibleAdditionalSlots = reactive({});

const documentTypes = [
    { key: 'memo', label: 'Memo' },
    { key: 'ba', label: 'Berita Acara' },
    { key: 'form', label: 'Form' },
];
const activeType = ref('memo');
const templateType = (template) => template.type || 'memo';
const templateKey = (template) => `${templateType(template)}-${template.id}`;
const templatesByType = computed(() => Object.fromEntries(
    documentTypes.map((type) => [type.key, (props.templates || []).filter((template) => templateType(template) === type.key)])
));

const automaticSlots = [
    { name: '', role: 'Kepala Cabang', location: 'document' },
    { name: '', role: 'Area Manager', location: 'document' },
];

const defaultSlots = (template) => {
    const configuredSlots = (template.signature_schema || []).map((slot) => ({
        name: slot.name || '',
        role: slot.role || '',
        location: slot.location || 'document',
    }));
    const additionalSlots = configuredSlots.slice(2);

    while (additionalSlots.length < 2) {
        additionalSlots.push({ name: '', role: '', location: 'document' });
    }

    return [...automaticSlots.map((slot) => ({ ...slot })), ...additionalSlots];
};

(props.templates || []).forEach((template) => {
    const key = templateKey(template);
    visibleAdditionalSlots[key] = Math.min(2, Math.max(0, (template.signature_schema || []).length - 2));
    forms[key] = useForm({
        signature_schema: defaultSlots(template),
    });
});

const addSlot = (template) => {
    const key = templateKey(template);
    const form = forms[key];
    const nextIndex = visibleAdditionalSlots[key] + 2;
    if (nextIndex >= 4) return;

    if (!form.signature_schema[nextIndex]) {
        form.signature_schema.splice(nextIndex, 0, { name: '', role: '', location: 'document' });
    }

    visibleAdditionalSlots[key] += 1;
};

const removeSlot = (template, additionalIndex) => {
    const key = templateKey(template);
    forms[key].signature_schema.splice(additionalIndex + 2, 1);
    visibleAdditionalSlots[key] -= 1;
};

const save = (template) => {
    const form = forms[templateKey(template)];
    const signatureSchema = form.signature_schema.map((slot) => ({ ...slot }));

    while (signatureSchema.length > 2) {
        const lastSlot = signatureSchema[signatureSchema.length - 1];
        if (lastSlot.name || lastSlot.role) break;
        signatureSchema.pop();
    }

    signatureSchema[0] = { ...automaticSlots[0] };
    signatureSchema[1] = { ...automaticSlots[1] };

    form.transform(() => ({ signature_schema: signatureSchema })).put(route('signature.settings.update', {
        type: templateType(template),
        template: template.id,
    }), {
        preserveScroll: true,
        onSuccess: () => success('Pengaturan tanda tangan template berhasil disimpan.'),
    });
};
</script>

<template>
    <Head title="Pengaturan Tanda Tangan" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="signature-settings-title text-xl font-bold">Pengaturan Tanda Tangan</h1>
        </template>

        <div class="am-signature-page max-w-5xl space-y-6">

            <a-tabs v-model:activeKey="activeType">
                <a-tab-pane
                    v-for="type in documentTypes"
                    :key="type.key"
                    :tab="`${type.label} (${templatesByType[type.key].length})`"
                >
                    <a-empty v-if="!templatesByType[type.key].length" description="Belum ada template" />
            <a-card
                v-for="template in templatesByType[type.key]" 
                :key="templateKey(template)"
                :bordered="false" 
                class="bg-slate-800/50 border border-white/5 mb-6"
            >
                <template #title>
                    <div class="flex flex-col">
                        <span class="text-xs text-sky-400 uppercase tracking-wider font-semibold">{{ template.category || 'Tanpa Divisi' }}</span>
                        <span class="text-white font-medium mt-1">{{ template.name }}</span>
                    </div>
                </template>
                <template #extra>
                    <a-button
                        type="dashed"
                        size="small"
                        :disabled="visibleAdditionalSlots[templateKey(template)] >= 2"
                        @click="addSlot(template)"
                    >
                        <template #icon><PlusOutlined /></template>
                        Tambah Slot
                    </a-button>
                </template>
                <a-form layout="vertical">
                    <div
                        v-for="(slot, additionalIndex) in forms[templateKey(template)].signature_schema.slice(2, 2 + visibleAdditionalSlots[templateKey(template)])"
                        :key="additionalIndex" 
                        class="bg-slate-700/30 rounded-xl p-5 relative border border-white/5 mb-4"
                    >
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="text-slate-400 text-xs font-semibold uppercase tracking-wider m-0">Slot {{ additionalIndex + 3 }}</h4>
                            <a-button type="text" danger size="small" @click="removeSlot(template, additionalIndex)">
                                <template #icon><DeleteOutlined /></template>
                                Hapus Slot
                            </a-button>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <a-form-item label="Nama Lengkap" class="mb-0">
                                <a-input v-model:value="slot.name" placeholder="Contoh: Fathurrahman M" />
                            </a-form-item>
                            
                            <a-form-item label="Jabatan" class="mb-0">
                                <a-input v-model:value="slot.role" placeholder="Contoh: Manager GA" />
                            </a-form-item>
                            
                            <a-form-item label="Lokasi pada dokumen" class="mb-0">
                                <a-select v-model:value="slot.location">
                                    <a-select-option value="document">Kolom tanda tangan utama</a-select-option>
                                    <a-select-option value="bottom_right">Kotak paraf kanan bawah</a-select-option>
                                </a-select>
                            </a-form-item>
                        </div>
                    </div>

                    <div v-if="forms[templateKey(template)].errors.signature_schema" class="text-red-400 text-sm mb-4">
                        {{ forms[templateKey(template)].errors.signature_schema }}
                    </div>

                    <div class="mt-4 flex justify-end">
                        <a-button type="primary" :loading="forms[templateKey(template)].processing" @click="save(template)">
                            <template #icon><SaveOutlined /></template>
                            Simpan
                        </a-button>
                    </div>
                </a-form>
            </a-card>
                </a-tab-pane>
            </a-tabs>
        </div>
    </AuthenticatedLayout>
</template>

<style>
.signature-settings-title {
    color: #ffffff;
}

html.theme-light .signature-settings-title {
    color: #0f172a;
}

html:not(.theme-light) .am-signature-page .custom-dark-alert.ant-alert {
    background-color: rgba(14, 165, 233, 0.1);
    border-color: rgba(14, 165, 233, 0.2);
}

html:not(.theme-light) .am-signature-page .custom-dark-alert .ant-alert-message,
html:not(.theme-light) .am-signature-page .custom-dark-alert .ant-alert-description {
    color: #e0f2fe;
}

html:not(.theme-light) .am-signature-page .custom-dark-alert .ant-alert-icon {
    color: #38bdf8;
}

html.theme-light .am-signature-page .custom-dark-alert.ant-alert {
    background-color: #f0f9ff;
    border-color: #7dd3fc;
}

html.theme-light .am-signature-page .custom-dark-alert .ant-alert-message {
    color: #075985;
}

html.theme-light .am-signature-page .custom-dark-alert .ant-alert-description {
    color: #0c4a6e;
}

html.theme-light .am-signature-page .custom-dark-alert .ant-alert-icon {
    color: #0284c7;
}

html:not(.theme-light) .am-signature-page .ant-card-head {
    border-bottom: 1px solid #334155 !important;
    border-color: #334155 !important;
}

html:not(.theme-light) .am-signature-page .ant-tabs-nav::before,
html:not(.theme-light) .am-signature-page .ant-tabs-nav {
    border-bottom: 1px solid #334155 !important;
}

html:not(.theme-light) .am-signature-page .ant-btn-dashed {
    background-color: transparent !important;
    border-color: #475569 !important;
    color: #cbd5e1 !important;
}

html:not(.theme-light) .am-signature-page .ant-btn-dashed:hover:not(:disabled) {
    border-color: #60a5fa !important;
    color: #93c5fd !important;
}

html:not(.theme-light) .am-signature-page .ant-btn-dashed:disabled,
html:not(.theme-light) .am-signature-page .ant-btn-dashed.ant-btn-disabled {
    background-color: rgba(30, 41, 59, 0.5) !important;
    border-color: #334155 !important;
    color: #64748b !important;
}

html.theme-light .am-signature-page .ant-card-head {
    border-bottom: 1px solid #e2e8f0 !important;
    border-color: #e2e8f0 !important;
}

html.theme-light .am-signature-page .ant-tabs-nav::before,
html.theme-light .am-signature-page .ant-tabs-nav {
    border-bottom: 1px solid #e2e8f0 !important;
}

html.theme-light .am-signature-page .ant-btn-dashed {
    border-color: #cbd5e1 !important;
    color: #334155 !important;
}

html.theme-light .am-signature-page .ant-btn-dashed:hover:not(:disabled) {
    border-color: #0284c7 !important;
    color: #0284c7 !important;
}

html.theme-light .am-signature-page .ant-btn-dashed:disabled,
html.theme-light .am-signature-page .ant-btn-dashed.ant-btn-disabled {
    background-color: #f1f5f9 !important;
    border-color: #e2e8f0 !important;
    color: #94a3b8 !important;
}

html:not(.theme-light) .am-signature-page .ant-tabs-tab .ant-tabs-tab-btn {
    color: #cbd5e1 !important;
}

html:not(.theme-light) .am-signature-page .ant-tabs-tab-active .ant-tabs-tab-btn {
    color: #60a5fa !important;
}

html:not(.theme-light) .am-signature-page .ant-tabs-tab:hover .ant-tabs-tab-btn {
    color: #93c5fd !important;
}

html.theme-light .am-signature-page .ant-tabs-tab .ant-tabs-tab-btn {
    color: #475569;
}

html.theme-light .am-signature-page .ant-tabs-tab-active .ant-tabs-tab-btn {
    color: #0369a1;
}
</style>
