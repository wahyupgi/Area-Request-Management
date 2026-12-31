<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useSweetAlert } from '@/composables/useSweetAlert';
import { getDocumentStatusFromUrl, saveDocumentStatus } from '@/composables/documentListNavigation';
import { PlusOutlined, EditOutlined, FileTextOutlined, DeleteOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    items: Array,
});

const { confirm } = useSweetAlert();

const statusFilter = ref(getDocumentStatusFromUrl() ?? '');
saveDocumentStatus('berita-acara', statusFilter.value, { syncUrl: true });
watch(statusFilter, (status) => saveDocumentStatus('berita-acara', status, { syncUrl: true }));

const filteredItems = computed(() => {
    if (!statusFilter.value) return props.items || [];
    return (props.items || []).filter((item) => item.status === statusFilter.value);
});

const statusColors = { draft: 'default', submitted: 'processing', approved: 'success', rejected: 'error' };
const statusLabels = { draft: 'Draft', submitted: 'Diajukan', approved: 'Disetujui', rejected: 'Ditolak' };
const templateLabels = {
    pengembalian_dana: 'Pengembalian Dana',
    permohonan_biaya_kost: 'Permohonan Biaya Kost',
    revisi_absensi: 'Permintaan Revisi Absensi',
    penghapusan_barang_sitaan: 'Penghapusan Barang Sitaan',
    lainnya: 'Lainnya',
};
const onFilterChange = (event) => {
    statusFilter.value = event.target.value || '';
};
const deleteDraftBa = async (record) => {
    if (await confirm('Hapus Berita Acara ini?', 'Draft Berita Acara yang dihapus tidak dapat dikembalikan.', 'Hapus')) {
        router.delete(route('berita-acara.destroy', record.id), { preserveScroll: true });
    }
};
const columns = [
    { title: 'Kode', dataIndex: 'code', key: 'code', width: 160 },
    { title: 'Perihal', key: 'template' },
    { title: 'Cabang', key: 'branch', width: 170 },
    { title: 'Status', dataIndex: 'status', key: 'status', width: 130 },
    { title: 'Tanggal', dataIndex: 'created_at', key: 'created_at', width: 130 },
    { title: 'Aksi', key: 'action', align: 'center', width: 112 },
];
</script>

<template>
    <Head title="Daftar Berita Acara" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="memo-page-title text-xl font-bold mb-0">Daftar Berita Acara</h1>
        </template>

        <a-card :bordered="false" class="memo-index-card rounded-lg shadow-sm">
            <div class="memo-index-toolbar flex items-center justify-between mb-4">
                <a-radio-group class="memo-status-filter" :value="statusFilter" @change="onFilterChange" button-style="solid">
                    <a-radio-button value="">Semua</a-radio-button>
                    <a-radio-button value="draft">Draft</a-radio-button>
                    <a-radio-button value="submitted">Diajukan</a-radio-button>
                    <a-radio-button value="approved">Disetujui</a-radio-button>
                    <a-radio-button value="rejected">Ditolak</a-radio-button>
                </a-radio-group>
                <a-button class="memo-create-button" type="primary" @click="router.visit(route('berita-acara.create'))">
                    <template #icon><plus-outlined /></template>
                    Buat Baru
                </a-button>
            </div>

            <a-table
                class="memo-table-pgi mb-4"
                :dataSource="filteredItems"
                :columns="columns"
                rowKey="id"
                size="small"
                :pagination="false"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'branch'">
                        {{ record.branch?.name || '-' }}
                    </template>
                    <template v-else-if="column.key === 'template'">
                        {{ record.meta?.perihal || record.title || templateLabels[record.meta?.template] || '-' }}
                    </template>
                    <template v-else-if="column.key === 'status'">
                        <a-tag :color="statusColors[record.status]">{{ statusLabels[record.status] || record.status }}</a-tag>
                    </template>
                    <template v-else-if="column.key === 'created_at'">
                        {{ new Date(record.created_at).toLocaleDateString('id-ID') }}
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <div class="flex items-center justify-center gap-1">
                            <a-tooltip v-if="['draft', 'rejected'].includes(record.status)" title="Edit Dokumen" placement="top">
                                <Link :href="route('berita-acara.edit', record.id)">
                                    <button 
                                        type="button" 
                                        class="table-btn-action table-btn-edit" 
                                        aria-label="Edit Dokumen"
                                    >
                                        <EditOutlined />
                                    </button>
                                </Link>
                            </a-tooltip>
                            <a-tooltip title="Lihat Detail" placement="top">
                                <Link :href="route('berita-acara.show', record.id)">
                                    <button 
                                        type="button" 
                                        class="table-btn-action table-btn-detail" 
                                        aria-label="Lihat Detail Dokumen"
                                    >
                                        <FileTextOutlined />
                                    </button>
                                </Link>
                            </a-tooltip>
                            <a-tooltip v-if="record.status === 'draft'" title="Hapus Draft" placement="top">
                                <button
                                    type="button"
                                    class="table-btn-action text-red-500 hover:text-red-600"
                                    aria-label="Hapus Draft"
                                    @click="deleteDraftBa(record)"
                                >
                                    <DeleteOutlined />
                                </button>
                            </a-tooltip>
                        </div>
                    </template>
                </template>

                <template #emptyText>
                    <a-empty description="Belum ada pengajuan." />
                </template>
            </a-table>
        </a-card>
    </AuthenticatedLayout>
</template>
