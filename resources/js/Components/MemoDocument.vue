<script setup>
import { computed } from 'vue';
import KipasMemo from '@/Components/MemoTemplates/KipasMemo.vue';
import CashOutMemo from '@/Components/MemoTemplates/CashOutMemo.vue';
import StandardMemo from '@/Components/MemoTemplates/StandardMemo.vue';
import { managerDisplayName, roleLines, signatureColumnFractions, signatureSrc } from '@/composables/signatureLayout';

const props = defineProps({
    memo: { type: Object, required: true },
    showAmSignature: { type: Boolean, default: false },
});

const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return `${days[date.getDay()]}, ${String(date.getDate()).padStart(2, '0')} ${months[date.getMonth()]} ${date.getFullYear()}`;
};

const memoItems = computed(() => {
    const values = props.memo.field_values || {};
    return Array.isArray(values.items) ? values.items : [values];
});

const isItemBased = computed(() => {
    const keys = props.memo.template?.field_schema?.map((field) => field.key) || [];
    return (keys.includes('nama_barang') || keys.includes('permintaan')) && (keys.includes('jumlah') || keys.includes('nominal'));
});

const isKipas = computed(() => props.memo.template?.name === 'Pengajuan Inventori/Kipas');
const isCashOut = computed(() => props.memo.template?.name === 'FIN - Pemberitahuan Kas Keluar');
const isOtherMemo = computed(() => props.memo.template?.name === 'Lainnya');
const otherMemoColumns = computed(() => {
    const customColumns = props.memo.field_values?.table_columns;
    if (Array.isArray(customColumns) && customColumns.length) return customColumns;
    return props.memo.template?.field_schema || [
        { key: 'uraian', label: 'Uraian' },
        { key: 'keterangan', label: 'Keterangan' },
    ];
});
const cashOutValues = computed(() => memoItems.value[0] || {});
const introText = computed(() => props.memo.field_values?.pengantar || `Sehubungan dengan pengajuan ${props.memo.title || 'memo ini'}, saya ingin mengajukan permintaan dengan rincian sebagai berikut:`);

// Meta: editable header fields (KC/AM customizable)
const memoMeta = computed(() => props.memo.field_values?.meta || {});

const areaManagerRole = () => props.memo.area_manager?.jabatan?.trim() || 'Area Manager';

const isAreaManagerRole = (role) => ['Area Manager', 'Manager', areaManagerRole()].includes(String(role || '').trim());

const areaManagerName = () => props.memo.area_manager?.name?.trim() || '';

const isPlaceholderSignerName = (name) => !name || name.trim().toLowerCase() === 'penandatangan';

const configuredSignatures = computed(() => {
    const custom = props.memo.field_values?.custom_signers;
    if (Array.isArray(custom) && custom.length > 0) {
        const customSlots = custom.map((slot) => {
            let user = null;
            if (slot.role === 'Kepala Cabang') user = props.memo.creator;
            else if (isAreaManagerRole(slot.role)) user = props.showAmSignature ? props.memo.area_manager : null;
            
            return {
                ...slot,
                label: slot.label || (slot.role === 'Kepala Cabang' ? 'Dibuat Oleh,' : 'Disetujui Oleh,'),
                name: slot.name || (slot.role === 'Kepala Cabang' ? props.memo.creator?.name || '' : (isAreaManagerRole(slot.role) ? areaManagerName() : '')),
                role: slot.role || '',
                location: slot.location || 'document',
                user: user,
            };
        });

        const customKc = customSlots.find((slot) => slot.role === 'Kepala Cabang') || {};
        const customAm = customSlots.find((slot) => isAreaManagerRole(slot.role)) || {};
        const templateSchema = props.memo.template?.signature_schema || [];
        const additionalSlots = [2, 3]
            .map((index) => {
                const isMemoOverride = custom[index] !== undefined && custom[index] !== null;
                const slot = custom[index] ?? templateSchema[index];
                if (!slot) return null;

                return {
                    ...slot,
                    name: slot.name || slot.user?.name || (isMemoOverride ? '' : 'Penandatangan'),
                    role: slot.role || '',
                    location: slot.location || 'document',
                    user: slot.user || props.memo.template?.signature_people?.[slot.user_id] || null,
                };
            })
            .filter(Boolean);

        return [
            {
                ...customKc,
                label: customKc.label || 'Dibuat Oleh,',
                name: customKc.name || props.memo.creator?.name || '',
                role: 'Kepala Cabang',
                location: 'document',
                user: props.memo.creator,
            },
            {
                ...customAm,
                label: 'Disetujui Oleh,',
                name: areaManagerName() || (isPlaceholderSignerName(customAm.name) ? '' : customAm.name),
                role: areaManagerRole(),
                location: 'document',
                user: props.showAmSignature ? props.memo.area_manager : null,
            },
            ...additionalSlots,
        ];
    }

    const templateSlots = (props.memo.template?.signature_schema || [])
        .map((slot) => {
            let user = slot.user || props.memo.template?.signature_people?.[slot.user_id];
            let name = slot.name || slot.user?.name || 'Penandatangan';
            
            if (slot.role === 'Kepala Cabang') {
                user = props.memo.creator;
                name = user?.name || name;
            } else if (isAreaManagerRole(slot.role)) {
                user = props.showAmSignature ? props.memo.area_manager : null;
                name = isPlaceholderSignerName(name) ? areaManagerName() : name;
            }

            return {
                ...slot,
                label: slot.label || (slot.role === 'Kepala Cabang' ? 'Dibuat Oleh,' : 'Disetujui Oleh,'),
                name: name,
                user: user,
            };
        })
        .filter((slot) => slot.name && slot.role);

    const templateKc = templateSlots.find((slot) => slot.role === 'Kepala Cabang') || {};
    const templateAm = templateSlots.find((slot) => isAreaManagerRole(slot.role)) || {};
    const additionalSlots = templateSlots.filter((slot) => slot.role !== 'Kepala Cabang' && !isAreaManagerRole(slot.role));

    return [
        {
            ...templateKc,
            label: templateKc.label || 'Dibuat Oleh,',
            name: isPlaceholderSignerName(templateKc.name) ? (props.memo.creator?.name || '') : templateKc.name,
            role: 'Kepala Cabang',
            location: 'document',
            user: props.memo.creator,
        },
        {
            ...templateAm,
            label: 'Disetujui Oleh,',
            name: areaManagerName() || (isPlaceholderSignerName(templateAm.name) ? '' : templateAm.name),
            role: areaManagerRole(),
            location: 'document',
            user: props.showAmSignature ? props.memo.area_manager : null,
        },
        ...additionalSlots,
    ];
});

const documentSignatures = computed(() => configuredSignatures.value.filter((slot) => (slot.location || 'document') === 'document'));
const parafSignatures = computed(() => configuredSignatures.value.filter((slot) => slot.location === 'bottom_right'));

const blankSlotName = (slot) => {
    const name = slot.name || slot.user?.name || '';
    return isAreaManagerRole(slot.role) ? managerDisplayName(name, documentSignatures.value.length) : name;
};
const blankSignatureGridStyle = computed(() => {
    const fractions = signatureColumnFractions(documentSignatures.value, blankSlotName);
    return {
        gridTemplateColumns: fractions
            ? fractions.map((fraction) => `${fraction}fr`).join(' ')
            : `repeat(${Math.max(documentSignatures.value.length, 1)}, minmax(0, 1fr))`,
    };
});
const footerBoxCount = computed(() => Number(props.memo.field_values?.footer_box_count) === 1 ? 1 : 2);

const handleImgError = (event) => {
    event.target.style.display = 'none';
};
</script>

<template>
    <div id="printable-memo" class="memo-document bg-white text-black pt-[3cm] pl-[2.54cm] pr-[2cm] pb-[1.5cm] print:p-0 rounded-xl print:rounded-none shadow-xl print:shadow-none font-sans w-full max-w-[210mm] mx-auto print:max-w-full print:min-h-0 text-xs leading-normal border border-slate-200 print:border-none transition-all">
        <div class="flex items-start justify-between mb-2">
            <div class="flex items-center gap-3">
                <img src="/PGI-Document-Logo.png" alt="Logo PGI" class="h-14 w-auto max-w-[8rem] object-contain" />
            </div>
            <div class="border border-black px-3 py-1 text-xs font-bold tracking-tight bg-white">
                {{ memo.creator?.name }}
            </div>
        </div>

        <div class="text-center mb-3">
            <h1 class="text-[20px] font-extrabold uppercase underline tracking-widest mb-0.5">INTERNAL MEMO</h1>
            <p class="text-[11px] tracking-wider text-gray-800">{{ memo.code }}</p>
        </div>

        <div class="text-right mb-2 text-xs text-gray-900">
            {{ formatDate(memo.submitted_at || memo.created_at) }}
        </div>

        <div class="grid grid-cols-[120px_12px_1fr] text-xs gap-y-0.5 mb-2">
            <div class="font-bold text-gray-900">Direktorat</div><div>:</div><div class="font-bold text-gray-900">{{ memoMeta.direktorat || 'Operasional' }}</div>
            <div class="text-gray-900">Divisi</div><div>:</div><div>{{ memoMeta.divisi || (memo.template?.category || 'Support') }}</div>
            <div class="text-gray-900">Perihal</div><div>:</div><div>{{ memoMeta.perihal || memo.title }}</div>
            <div class="text-gray-900">Lampiran</div><div>:</div><div>{{ memoMeta.lampiran || (memo.attachments?.length ? memo.attachments.length + ' Berkas' : '-') }}</div>
        </div>

        <hr class="border-t-2 border-black my-2" />

        <div class="text-xs mb-2.5 leading-tight">
            <p class="m-0">Kepada Yth :</p>
            <p class="m-0">{{ memoMeta.kepada || (isCashOut ? cashOutValues.penerima : memo.area_manager?.name) || 'Bpk. / Ibu.' }}</p>
            <p class="m-0 font-medium">{{ memoMeta.kepada_jabatan || (isCashOut ? cashOutValues.penerima_jabatan : areaManagerRole()) || areaManagerRole() }}</p>
            <p class="m-0 font-medium">Di tempat,</p>
        </div>

        <div class="text-xs mb-2.5 leading-normal text-justify">
            <p>{{ introText }}</p>
            <p v-if="isCashOut" class="mt-2">Dengan data sebagai berikut :</p>
        </div>

        <div class="mb-2">
            <KipasMemo v-if="isKipas" :memo="memo" :items="memoItems" :document-signatures="documentSignatures" />
            <CashOutMemo v-else-if="isCashOut" :memo="memo" :values="cashOutValues" :signature-slots="configuredSignatures" :approver-name="memoMeta.penyetuju_akhir" />
            <template v-else-if="!memo.template || isOtherMemo">
                <table v-if="memoItems.some((item) => otherMemoColumns.some((column) => item?.[column.key]))" class="w-full text-xs border-collapse border border-black mb-5">
                    <thead>
                        <tr class="bg-[#1f497d] text-white">
                            <th class="border border-black px-2.5 py-1.5 w-10 text-center font-bold !text-white">No.</th>
                            <th v-for="column in otherMemoColumns" :key="column.key" class="border border-black px-3 py-1.5 text-left font-bold !text-white">
                                {{ column.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in memoItems" :key="'other-' + index">
                            <td class="border border-black px-2.5 py-1.5 text-center">{{ index + 1 }}.</td>
                            <td v-for="column in otherMemoColumns" :key="column.key" class="border border-black px-3 py-1.5 whitespace-pre-wrap">
                                {{ item?.[column.key] || '-' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-else-if="memo.field_values?.body" class="whitespace-pre-wrap text-justify">{{ memo.field_values.body }}</div>
                <div v-else-if="isOtherMemo" class="my-3 p-3 bg-gray-50 border border-gray-300 rounded text-center text-xs text-gray-700 italic">
                    (Rincian isi Memo terlampir pada dokumen lampiran Word/PDF)
                </div>
                <p class="mt-2 whitespace-pre-wrap">{{ memo.field_values?.penutup || 'Demikian Internal Memo ini dibuat agar dapat dipergunakan sebagaimana mestinya. Terima kasih atas perhatian dan kerjasamanya.' }}</p>

                <div v-if="documentSignatures.length" class="mt-4 grid gap-3 items-start text-xs w-full mb-4 [break-inside:avoid]" :style="blankSignatureGridStyle">
                    <div v-for="(slot, index) in documentSignatures" :key="'blank-sign-' + index" class="flex min-w-0 flex-col items-center text-center">
                        <p class="mb-1">{{ slot.label || 'Disetujui Oleh,' }}</p>
                        <div class="h-16 w-full flex items-end justify-center relative">
                            <img v-if="slot.user?.digital_signature?.signature_image" :src="signatureSrc(slot.user.digital_signature.signature_image)" :alt="slot.label" @error="handleImgError" class="h-14 object-contain absolute bottom-0" />
                        </div>
                        <p class="w-full whitespace-nowrap text-[10px] mt-2 mb-0 text-black leading-tight">{{ blankSlotName(slot) }}</p>
                        <p class="w-full font-bold text-gray-800 leading-tight mt-0.5 mb-0">
                            <span v-for="(line, lineIndex) in roleLines(slot.role)" :key="lineIndex" class="block whitespace-nowrap">{{ line }}</span>
                        </p>
                    </div>
                </div>
            </template>
            <StandardMemo v-else :memo="memo" :items="memoItems" :is-item-based="isItemBased" :document-signatures="documentSignatures" :show-am-signature="showAmSignature" />
        </div>

        <div class="flex justify-end gap-2 mt-2 mb-1 [break-inside:avoid]">
            <template v-if="parafSignatures.length">
                <div v-for="slot in parafSignatures" :key="'paraf-' + slot.name + slot.role" class="w-10 h-10">
                    <div class="w-10 h-10 border border-black flex items-center justify-center">
                        <img v-if="slot.user?.digital_signature?.signature_image" :src="signatureSrc(slot.user.digital_signature.signature_image)" :alt="slot.label" @error="handleImgError" class="max-w-full max-h-full object-contain" />
                    </div>
                </div>
            </template>
            <template v-else>
                <div class="flex">
                    <div
                        v-for="box in footerBoxCount"
                        :key="'footer-box-' + box"
                        :class="['w-7 h-7 border border-black', box > 1 ? 'border-l-0' : '']"
                    ></div>
                </div>
            </template>
        </div>

        <div class="flex justify-between text-[10px] font-medium pt-1 text-gray-800 [break-inside:avoid]">
            <span>{{ memo.code }}</span>
            <span>PT. PUSAT GADAI INDONESIA</span>
        </div>
    </div>
</template>
