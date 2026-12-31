<script setup>
import { computed } from 'vue';
import { managerDisplayName, signatureColumnFractions, signatureSrc } from '@/composables/signatureLayout';

const props = defineProps({
    memo: { type: Object, required: true },
    values: { type: Object, required: true },
    signatureSlots: { type: Array, default: () => [] },
    approverName: { type: String, default: '' },
});

const cashOutFields = computed(() => props.memo.template?.field_schema || []);
const isCurrencyField = (field) => /nominal|biaya|anggaran|harga|rupiah|\brp\b/i
    .test(`${field.key || ''} ${field.label || ''}`);
const formatFieldValue = (field) => {
    const value = props.values[field.key];
    if (value === undefined || value === null || value === '') return '-';

    if (field.type === 'number' && isCurrencyField(field)) {
        const amount = Number(String(value).replace(/[^\d-]/g, ''));
        return Number.isFinite(amount) ? `Rp. ${amount.toLocaleString('id-ID')}` : String(value);
    }

    return String(value);
};

const areaManagerRole = computed(() => props.memo.area_manager?.jabatan?.trim() || 'Area Manager');

const signatureColumns = computed(() => {
    const configured = props.signatureSlots || [];
    const schemaAdditional = props.memo.template?.signature_schema?.slice(2, 4) || [];
    const hasConfiguredAdditional = configured.length > 2 || schemaAdditional.length > 0;
    const maxDocumentSlot = Math.max(2, ...configured.map((slot, index) => (
        (slot.location || 'document') === 'document' ? Number(slot.slotNumber || index + 1) : 0
    )));
    const additionalColumns = [];

    for (let slotIndex = 2; slotIndex < maxDocumentSlot; slotIndex += 1) {
        const slot = configured[slotIndex];
        additionalColumns.push(slot && (slot.location || 'document') === 'document'
            ? {
                label: slot.label || 'Disetujui oleh,',
                name: slot.name || slot.user?.name || '',
                role: slot.role || '',
                signature: slot.user?.digital_signature?.signature_image || '',
            }
            : { label: 'Disetujui oleh,', name: '', role: '', signature: '' });
    }

    if (additionalColumns.length === 0 && !hasConfiguredAdditional) {
        additionalColumns.push({
            label: 'Disetujui oleh,',
            name: props.approverName || props.values.penyetuju_akhir || props.memo.template?.document_defaults?.penyetuju_akhir || 'Bpk. Nugroho Samudra Sujatmiko, Ko',
            role: 'Senior Executive Vice President Bisnis dan Operasional',
            signature: '',
        });
    }

    const columns = [
        {
            label: 'Dibuat oleh,',
            name: props.memo.creator?.name || '',
            role: 'Kepala Cabang',
            signature: props.memo.creator?.digital_signature?.signature_image || '',
        },
        {
            label: 'Disetujui oleh,',
            name: props.memo.area_manager?.name || '',
            role: areaManagerRole.value,
            signature: props.memo.status === 'approved' ? props.memo.area_manager?.digital_signature?.signature_image || '' : '',
        },
        ...additionalColumns,
    ];

    return columns.map((slot, index) => (index === 1
        ? { ...slot, name: managerDisplayName(slot.name, columns.length) }
        : slot));
});

const signatureGridStyle = computed(() => {
    const fractions = signatureColumnFractions(signatureColumns.value);
    return {
        gridTemplateColumns: fractions
            ? fractions.map((fraction) => `${fraction}fr`).join(' ')
            : `repeat(${signatureColumns.value.length}, minmax(0, 1fr))`,
    };
});

const handleImgError = (event) => {
    event.target.style.display = 'none';
};
</script>

<template>
    <table class="w-full table-fixed border-collapse border border-black text-xs mb-5">
        <thead>
            <tr class="bg-[#1f497d] text-white">
                <th class="border border-black px-3 py-2 text-left font-bold w-[40%] !text-white">Uraian</th>
                <th class="border border-black px-3 py-2 text-left font-bold w-[60%] !text-white">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="field in cashOutFields" :key="field.key">
                <td class="border border-black px-3 py-2 font-bold">{{ field.label }}</td>
                <td class="border border-black px-3 py-2 whitespace-pre-wrap">{{ formatFieldValue(field) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="mt-2 text-[11px] leading-[1.5] text-black" style="font-family: Tahoma, sans-serif;">
        <p v-if="memo.field_values?.penutup" class="m-0 whitespace-pre-wrap">{{ memo.field_values.penutup }}</p>
        <template v-else>
            <p class="m-0">Demikianlah Internal Memo ini dibuat agar dapat dipergunakan dengan sebagaimana mestinya.</p>
            <p class="mt-1 m-0">Terima kasih atas perhatiannya.</p>
        </template>
    </div>

    <div class="mt-4 grid gap-3 items-start text-xs w-full max-w-3xl mx-auto px-1 mb-4" :style="signatureGridStyle">
        <div v-for="(slot, index) in signatureColumns" :key="`cash-out-signature-${index}`" class="flex min-w-0 flex-col items-center text-center">
            <p class="mb-1">{{ slot.label }}</p>
            <div class="h-16 w-full flex items-end justify-center relative">
                <img v-if="slot.signature" :src="signatureSrc(slot.signature)" :alt="slot.label" @error="handleImgError" class="h-14 object-contain absolute bottom-0" />
            </div>
            <p class="w-full whitespace-nowrap mt-2 mb-0 text-black leading-tight">{{ slot.name }}</p>
            <p class="w-full whitespace-normal break-words [overflow-wrap:anywhere] font-bold text-gray-800 leading-tight mt-0.5 mb-0">{{ slot.role }}</p>
        </div>
    </div>

    
</template>
