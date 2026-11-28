<script setup>
import { computed } from 'vue';
import { managerDisplayName, signatureColumnFractions } from '@/composables/signatureLayout';

const props = defineProps({
    memo: { type: Object, required: true },
    items: { type: Array, required: true },
    isItemBased: { type: Boolean, default: false },
    documentSignatures: { type: Array, default: () => [] },
    showAmSignature: { type: Boolean, default: false },
});

const isKeringananJasa = computed(() => props.memo.template?.category === 'Keringanan Jasa');
const isPhoneDeathReliefMemo = computed(() => props.memo.template?.name === 'Pengajuan Keringanan Pelunasan Nasabah Meninggal Dunia');
const isReclaimMemo = computed(() => {
    return props.memo.template?.name === 'Permohonan Keringanan Denda Reclaim'
        || props.memo.title?.toLowerCase().includes('denda reclaim')
        || (props.memo.template?.category === 'Keringanan Jasa' && props.memo.template?.field_schema?.some((f) => f.key === 'rincian_reclaim'))
        || props.items.some((item) => Array.isArray(item?.rincian_reclaim));
});
const isSdmRequest = computed(() => props.memo.template?.name === 'HRD - Permohonan Permintaan SDM');
const sdmField = computed(() => props.memo.template?.field_schema?.find((field) => field.type === 'table'));

const reclaimTableColumns = [
    { key: 'nama_nasabah', label: 'Nama\nNasabah', width: '13%' },
    { key: 'tanggal_jatuh_tempo', label: 'Tgl Jatuh\nTempo', type: 'date', nowrap: true, width: '13.5%' },
    { key: 'tanggal_pembayaran', label: 'Tgl\nPembayaran', type: 'date', nowrap: true, width: '14.5%' },
    { key: 'pinjaman_pokok', label: 'Pinjaman\nPokok', type: 'number', nowrap: true, width: '14%' },
    { key: 'no_faktur', label: 'No Faktur', nowrap: true, width: '15%' },
    { key: 'jenis_barang', label: 'Jenis\nBarang', width: '11%' },
    { key: 'keterangan', label: 'Keterangan', align: 'left', width: '19%' },
];

const getTableColumns = (field) => {
    if (field.key === 'rincian_reclaim' || isReclaimMemo.value) {
        return reclaimTableColumns;
    }
    return field.columns || [];
};

const getReclaimPermohonan = (item) => {
    return item?.permohonan
        || item?.rincian_reclaim?.find((r) => r?.permohonan)?.permohonan
        || props.memo.field_values?.permohonan
        || item?.rincian
        || props.memo.field_values?.rincian
        || '';
};

const formatFieldValue = (field, value) => {
    if (value === undefined || value === null || value === '') return '-';
    if (field.type === 'date') {
        const rawDate = String(value).trim();
        const isoDate = rawDate.match(/^(\d{4})-(\d{2})-(\d{2})/);
        const localDate = rawDate.match(/^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/);
        const parts = isoDate
            ? [Number(isoDate[1]), Number(isoDate[2]), Number(isoDate[3])]
            : localDate
                ? [Number(localDate[3]), Number(localDate[2]), Number(localDate[1])]
                : null;
        const date = parts
            ? new Date(parts[0], parts[1] - 1, parts[2])
            : new Date(rawDate);

        if (Number.isNaN(date.getTime())) return rawDate;
        if (parts && (date.getFullYear() !== parts[0] || date.getMonth() !== parts[1] - 1 || date.getDate() !== parts[2])) {
            return rawDate;
        }

        return date.toLocaleDateString('id-ID', {
            day: '2-digit', month: 'short', year: 'numeric',
        });
    }
    if (field.key.includes('persentase')) return `${value}%`;
    const isCurrency = /nominal|biaya|anggaran|harga|pinjaman|pelunasan|pokok|rupiah|\brp\b/i
        .test(`${field.key || ''} ${field.label || ''}`);
    if ((field.type === 'number' || !isNaN(value)) && isCurrency) {
        return 'Rp ' + Number(value).toLocaleString('id-ID');
    }
    return String(value);
};

const cleanLabel = (label) => {
    return String(label || '')
        .replace(/\s*\((?:Rp|%)\)/gi, '')
        .trim();
};

const formatValue = (value) => {
    if (value === undefined || value === null || value === '') return '-';
    if (!isNaN(value) && String(value).length >= 4 && !isNaN(Number(value))) {
        return 'Rp ' + Number(value).toLocaleString('id-ID');
    }
    return String(value);
};

const hasNominalColumn = (columns) => {
    return Array.isArray(columns) && columns.some((col) => col.key === 'nominal' || /nominal|biaya|jumlah/i.test(col.key || ''));
};

const calculateNominalTotal = (rows) => {
    if (!Array.isArray(rows) || !rows.length) return 'Rp 0';
    const sum = rows.reduce((total, row) => {
        const val = Number(row?.nominal || 0);
        return total + (isNaN(val) ? 0 : val);
    }, 0);
    return 'Rp ' + sum.toLocaleString('id-ID');
};

const getApprovedSignature = () => {
    const approval = props.memo.approvals?.find((item) => item.action === 'approved' && item.signature);
    return approval?.signature ?? null;
};

const handleImgError = (event) => {
    event.target.style.display = 'none';
};

const roleLines = (role) => {
    const value = String(role || '').trim();
    const suffix = /bisnis\s*(?:dan|&)\s*operasional/i;
    const match = value.match(suffix);
    const suffixIndex = match ? match.index : -1;

    if (suffixIndex > 0) {
        return [value.slice(0, suffixIndex).trim(), value.slice(suffixIndex).trim()];
    }

    return [value];
};

const areaManagerRole = computed(() => props.memo.area_manager?.jabatan?.trim() || 'Area Manager');

const isManagerSlot = (slot) => ['Area Manager', 'Manager', areaManagerRole.value].includes(String(slot.role || '').trim());

const displayName = (slot) => {
    const name = slot.name || slot.user?.name || (isManagerSlot(slot) ? props.memo.area_manager?.name || '' : '');
    return isManagerSlot(slot) ? managerDisplayName(name, props.documentSignatures.length) : name;
};

const signatureGridStyle = computed(() => {
    const count = props.documentSignatures.length;
    const fractions = signatureColumnFractions(props.documentSignatures, displayName);
    return {
        gridTemplateColumns: fractions
            ? fractions.map((fraction) => `${fraction}fr`).join(' ')
            : count > 3
                ? '17fr 21fr 21fr 41fr'
                : `repeat(${Math.max(count, 1)}, minmax(0, 1fr))`,
    };
});
</script>

<template>
    <table v-if="isSdmRequest && sdmField" class="w-full text-xs border-collapse border border-black mb-5">
        <thead>
            <tr class="bg-[#1f497d] text-white">
                <th v-for="column in sdmField.columns" :key="column.key" class="border border-black px-2 py-3 text-center font-bold !text-white">{{ column.label }}</th>
            </tr>
        </thead>
        <tbody>
            <template v-for="(item, itemIndex) in items" :key="'sdm-' + itemIndex">
                <tr v-for="(row, rowIndex) in item?.[sdmField.key] || []" :key="'sdm-' + itemIndex + '-' + rowIndex" class="h-12">
                    <td
                        v-for="column in sdmField.columns"
                        :key="column.key"
                        :class="['border border-black px-2 py-1.5 whitespace-pre-wrap', column.key === 'alasan' ? 'text-left italic' : 'text-center']"
                    >{{ row?.[column.key] ?? '' }}</td>
                </tr>
            </template>
        </tbody>
    </table>

    <template v-else-if="isKeringananJasa">
        <template v-if="memo.template?.field_schema?.some((f) => f.type === 'table')">
            <template v-for="(item, itemIndex) in items" :key="'keringanan-' + itemIndex">
                <div v-if="memo.template?.field_schema?.some((f) => f.type !== 'table' && !['rincian', 'permohonan'].includes(f.key))" class="mb-3 text-xs font-sans">
                    <table class="text-xs border-collapse border-none" style="border: none !important;">
                        <tbody>
                            <tr
                                v-for="field in memo.template?.field_schema?.filter((f) => f.type !== 'table' && !['rincian', 'permohonan'].includes(f.key))"
                                :key="field.key"
                                class="border-none"
                                style="border: none !important;"
                            >
                                <td class="border-none py-0.5 pr-2 font-bold whitespace-nowrap text-gray-900" style="border: none !important; width: 140px;">
                                    {{ cleanLabel(field.label) }}
                                </td>
                                <td class="border-none py-0.5 px-2 font-bold text-gray-900" style="border: none !important; width: 15px;">:</td>
                                <td class="border-none py-0.5 pl-1 text-gray-900 whitespace-pre-wrap" style="border: none !important;">
                                    {{ formatFieldValue(field, item?.[field.key]) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Tabel Item (Rincian Jasa): tabel bergaris dengan header tanpa baris Total -->
                <template v-for="field in memo.template?.field_schema?.filter((f) => f.type === 'table')" :key="'tbl-' + field.key">
                    <table :class="['w-full border-collapse border border-black mb-4', isReclaimMemo ? 'text-[10.5px] table-fixed' : 'text-xs']">
                        <thead>
                            <tr class="bg-[#1f497d] text-white">
                                <th v-if="!isReclaimMemo" class="border border-black px-2.5 py-1.5 w-10 text-center font-bold !text-white">No.</th>
                                <th
                                    v-for="column in getTableColumns(field)"
                                    :key="column.key"
                                    :style="column.width ? { width: column.width } : undefined"
                                    :class="[
                                        'border border-black py-1.5 font-bold !text-white text-center align-middle leading-tight',
                                        isReclaimMemo ? 'px-1 whitespace-pre-line' : 'px-2',
                                    ]"
                                >
                                    {{ cleanLabel(column.label) }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, rowIndex) in item?.[field.key] || []" :key="field.key + '-' + rowIndex">
                                <td v-if="!isReclaimMemo" class="border border-black px-2.5 py-1.5 text-center font-medium">{{ rowIndex + 1 }}.</td>
                                <td
                                    v-for="column in getTableColumns(field)"
                                    :key="column.key"
                                    :style="column.width ? { width: column.width } : undefined"
                                    :class="[
                                        'border border-black py-1.5 align-middle leading-snug',
                                        isReclaimMemo ? 'px-1.5' : 'px-2',
                                        column.nowrap ? 'whitespace-nowrap' : 'whitespace-pre-wrap break-words',
                                        column.align === 'left' ? 'text-left' : 'text-center',
                                        column.key === 'pinjaman_pokok' ? 'font-medium' : '',
                                    ]"
                                >
                                    {{ formatFieldValue(column, row?.[column.key]) }}
                                </td>
                            </tr>
                            <tr v-if="!(item?.[field.key]?.length)">
                                <td :colspan="isReclaimMemo ? getTableColumns(field).length : ((getTableColumns(field)?.length || 0) + 1)" class="border border-black px-3 py-2 text-center text-gray-500 italic">
                                    - Tidak ada rincian data -
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </template>

                <!-- Rincian di bawah/di luar tabel sebelum kalimat penutup -->
                <div v-if="isReclaimMemo && getReclaimPermohonan(item)" class="mb-4 text-xs font-sans text-gray-900 leading-normal text-justify">
                    <div class="whitespace-pre-wrap">{{ getReclaimPermohonan(item) }}</div>
                </div>
                <div v-else-if="item?.rincian || memo.field_values?.rincian" class="mb-4 text-xs font-sans text-gray-900 leading-normal text-justify">
                    <p v-if="!/^\s*rincian\s*:/i.test(item?.rincian || memo.field_values?.rincian || '')" class="font-bold mb-1">Uraian Permohonan :</p>
                    <div class="whitespace-pre-wrap">{{ item?.rincian || memo.field_values?.rincian }}</div>
                </div>
            </template>
        </template>

        <!-- Jika tidak ada field table (seperti Pengajuan Keringanan Pelunasan Nasabah Meninggal Dunia): tetap tampilkan tabel ringkasan informasi nasabah -->
        <table v-else class="w-full text-xs border-collapse border border-black mb-2.5">
            <thead>
                <tr class="bg-[#1f497d] text-white">
                    <th class="border border-black px-3 py-1 text-left font-bold whitespace-nowrap w-[32%] !text-white">Informasi Nasabah</th>
                    <th class="border border-black px-3 py-1 text-left font-bold !text-white">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="(item, itemIndex) in items" :key="'customer-' + itemIndex">
                    <tr v-for="field in memo.template?.field_schema" :key="field.key">
                        <td class="border border-black px-3 py-1 font-bold whitespace-nowrap">{{ cleanLabel(field.label) }}</td>
                        <td class="border border-black px-3 py-1 whitespace-pre-wrap">{{ formatFieldValue(field, item?.[field.key]) }}</td>
                    </tr>
                </template>
            </tbody>
        </table>
    </template>

    <table v-else class="w-full text-xs border-collapse border border-black mb-5">
        <thead>
            <tr class="bg-[#1f497d] text-white">
                <th v-if="!isKeringananJasa" class="border border-black px-2.5 py-1.5 w-10 text-center font-bold !text-white">No.</th>
                <th class="border border-black px-3 py-1.5 text-left font-bold !text-white">
                    {{ isKeringananJasa ? 'Informasi Nasabah' : (isItemBased ? (memo.field_values?.items?.[0]?.nama_barang || memo.field_values?.nama_barang ? 'Nama Barang' : 'Permintaan') : 'Permintaan') }}
                </th>
                <th v-if="isItemBased" class="border border-black px-2.5 py-1.5 text-center font-bold w-32 min-w-[8rem] whitespace-nowrap !text-white">Jumlah</th>
                <th class="border border-black px-3 py-1.5 text-left font-bold !text-white">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <template v-if="isItemBased">
                <tr v-for="(item, index) in items" :key="'item-' + index">
                    <td v-if="!isKeringananJasa" class="border border-black px-2.5 py-1.5 text-center font-medium">{{ index + 1 }}.</td>
                    <td class="border border-black px-3 py-1.5 font-medium">{{ item?.nama_barang || item?.permintaan || memo.title }}</td>
                    <td class="border border-black px-2.5 py-1.5 text-center font-medium w-32 min-w-[8rem] whitespace-nowrap">{{ formatValue(item?.jumlah || item?.nominal) }}</td>
                    <td class="border border-black px-3 py-1.5 whitespace-pre-wrap">{{ item?.keterangan || item?.deskripsi || '-' }}</td>
                </tr>
            </template>
            <template v-else-if="!memo.template?.field_schema?.some((field) => field.type === 'table')">
                <template v-for="(item, itemIndex) in items" :key="itemIndex">
                    <tr>
                        <td v-if="!isKeringananJasa" class="border border-black px-2.5 py-1.5 text-center font-medium" :rowspan="memo.template?.field_schema?.length">{{ itemIndex + 1 }}.</td>
                        <td class="border border-black px-3 py-1.5 font-bold whitespace-nowrap">{{ cleanLabel(memo.template?.field_schema?.[0]?.label) }}</td>
                        <td class="border border-black px-3 py-1.5 whitespace-pre-wrap">{{ formatFieldValue(memo.template?.field_schema?.[0], item?.[memo.template?.field_schema?.[0]?.key]) }}</td>
                    </tr>
                    <tr v-for="field in memo.template?.field_schema?.slice(1)" :key="itemIndex + '-' + field.key">
                        <td class="border border-black px-3 py-1.5 font-bold whitespace-nowrap">{{ cleanLabel(field.label) }}</td>
                        <td class="border border-black px-3 py-1.5 whitespace-pre-wrap">{{ formatFieldValue(field, item?.[field.key]) }}</td>
                    </tr>
                </template>
            </template>
            <template v-else>
                <template v-for="(item, itemIndex) in items" :key="'structured-' + itemIndex">
                    <template v-for="(field, fieldIndex) in memo.template?.field_schema" :key="field.key">
                        <tr v-if="field.display === 'paragraph'">
                            <td :colspan="isKeringananJasa ? 2 : 3" class="border-0 px-1 py-2 whitespace-pre-wrap text-justify">{{ formatFieldValue(field, item?.[field.key]) }}</td>
                        </tr>
                        <tr v-else-if="field.type !== 'table'">
                            <td v-if="!isKeringananJasa" class="border border-black px-2.5 py-1.5 text-center font-medium">{{ fieldIndex === 0 ? `${itemIndex + 1}.` : '' }}</td>
                            <td class="border border-black px-3 py-1.5 font-bold whitespace-nowrap">{{ cleanLabel(field.label) }}</td>
                            <td class="border border-black px-3 py-1.5 whitespace-pre-wrap">{{ formatFieldValue(field, item?.[field.key]) }}</td>
                        </tr>
                        <tr v-else>
                            <td v-if="!isKeringananJasa" class="border border-black px-2.5 py-1.5 text-center font-medium">{{ fieldIndex === 0 ? `${itemIndex + 1}.` : '' }}</td>
                            <td colspan="2" :class="isKeringananJasa ? 'border-0 px-0 py-2' : 'border border-black p-0'">
                                <div v-if="!isKeringananJasa" class="px-3 py-1.5 font-bold">{{ cleanLabel(field.label) }}</div>
                                <table :class="['w-full border-collapse', isKeringananJasa ? 'mt-2' : '']">
                                    <thead>
                                        <tr class="bg-[#1f497d] text-white">
                                            <th v-for="column in field.columns" :key="column.key" class="border border-black px-2 py-1.5 text-center font-bold !text-white">
                                                {{ cleanLabel(column.label) }}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(row, rowIndex) in item?.[field.key] || []" :key="field.key + '-' + rowIndex">
                                            <td v-for="column in field.columns" :key="column.key" class="border border-black px-2 py-1.5 text-center whitespace-pre-wrap">
                                                {{ formatFieldValue(column, row?.[column.key]) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </template>
                </template>
            </template>
        </tbody>
    </table>

    <div class="mt-2 text-[11px] leading-[1.5] text-black" style="font-family: Tahoma, sans-serif;">
        <p v-if="memo.field_values?.penutup" class="m-0 whitespace-pre-wrap">{{ memo.field_values.penutup }}</p>
        <template v-else>
            <p class="m-0">Demikianlah Internal Memo ini dibuat agar dapat dipergunakan dengan sebagaimana mestinya.</p>
            <p class="mt-1 m-0">Terima kasih atas perhatiannya.</p>
        </template>
    </div>

    <div v-if="documentSignatures.length" class="relative -left-1 mt-2 grid justify-start gap-6 items-start text-xs w-full max-w-none mx-0 px-0 mb-1 [break-inside:avoid]" :style="signatureGridStyle">
        <div
            v-for="(slot, index) in documentSignatures"
            :key="slot.name + slot.role"
            class="flex min-w-0 flex-col items-center text-center"
            :style="isPhoneDeathReliefMemo && documentSignatures.length === 3 && index > 0 ? { transform: `translateX(-${index * 8}px)` } : undefined"
        >
            <p class="mb-0.5">{{ slot.label || (slot.location === 'bottom_right' ? 'Paraf' : 'Disetujui Oleh,') }}</p>
            <div class="h-14 w-full flex items-end justify-center relative">
                <img v-if="slot.user?.digital_signature?.signature_image" :src="'/storage/' + slot.user.digital_signature.signature_image" :alt="slot.label" @error="handleImgError" class="h-12 object-contain absolute bottom-0" />
            </div>
            <p class="relative top-2 w-full whitespace-nowrap text-[10px] mt-1 text-black leading-none">{{ displayName(slot) }}</p>
            <p class="relative -top-1 w-full font-bold text-gray-800 leading-tight">
                <span v-for="(line, roleIndex) in roleLines(slot.role === 'Manager' ? areaManagerRole : slot.role)" :key="roleIndex" class="block whitespace-nowrap">{{ line }}</span>
            </p>
        </div>
    </div>

    <div v-else class="grid grid-cols-2 gap-6 items-start text-xs w-full max-w-lg mx-auto px-4 mb-4">
        <div class="flex min-w-0 flex-col items-center text-center">
            <p class="mb-1">Dibuat Oleh,</p>
            <div class="h-16 w-full flex items-end justify-center relative">
                <img v-if="memo.creator?.digital_signature?.signature_image" :src="'/storage/' + memo.creator.digital_signature.signature_image" alt="Tanda Tangan KC" @error="handleImgError" class="h-14 object-contain absolute bottom-0" />
            </div>
            <p class="relative top-2 w-full whitespace-nowrap mt-2 text-black leading-none">{{ memo.creator?.name }}</p>
            <p class="relative -top-1 w-full whitespace-normal break-words [overflow-wrap:anywhere] font-bold text-gray-800 leading-tight">Kepala Cabang</p>
        </div>
        <div class="flex min-w-0 flex-col items-center text-center">
            <p class="mb-1">Disetujui Oleh,</p>
            <div class="h-16 w-full flex items-end justify-center relative">
                <template v-if="showAmSignature">
                    <img v-if="getApprovedSignature()" :src="'/storage/' + getApprovedSignature().signature_image" alt="Tanda Tangan AM" @error="handleImgError" class="h-14 object-contain absolute bottom-0" />
                    <img v-else-if="memo.area_manager?.digital_signature?.signature_image" :src="'/storage/' + memo.area_manager.digital_signature.signature_image" alt="Tanda Tangan AM" @error="handleImgError" class="h-14 object-contain absolute bottom-0" />
                </template>
            </div>
            <p class="relative top-2 w-full whitespace-nowrap mt-2 text-black leading-none">{{ memo.area_manager?.name || areaManagerRole }}</p>
            <p class="relative -top-1 w-full whitespace-normal break-words [overflow-wrap:anywhere] font-bold text-gray-800 leading-tight">{{ areaManagerRole }}</p>
        </div>
    </div>
</template>
