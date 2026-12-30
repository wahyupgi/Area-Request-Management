<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { PlusOutlined, EditOutlined, CheckCircleOutlined, CloseCircleOutlined } from '@ant-design/icons-vue';

const props = defineProps({ templates: Array });

const page = usePage();
const requestedTab = new URLSearchParams(page.url.split('?')[1] || '').get('tab');
const activeTab = ref(['memo', 'ba', 'form'].includes(requestedTab) ? requestedTab : 'memo');

watch(activeTab, (tab) => {
    if (typeof window === 'undefined') return;
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState(window.history.state, '', url.toString());
});

const templatesMemo = computed(() => props.templates.filter(t => t.type === 'memo' || !t.type));
const templatesBA = computed(() => props.templates.filter(t => t.type === 'ba'));
const templatesForm = computed(() => props.templates.filter(t => t.type === 'form'));
const expandedTemplateId = ref(null);
const templateKey = (template) => `${template.type}-${template.id}`;

const toggleActive = (template) => {
    router.post(route('admin.templates.toggle', { type: template.type, template: template.id }));
};

const toggleExpanded = (template) => {
    const key = templateKey(template);
    expandedTemplateId.value = expandedTemplateId.value === key ? null : key;
};
</script>

<template>
    <Head title="Kelola Template" />
    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-bold text-white">Kelola Template Dokumen</h1>
        </template>

        <div class="admin-master-page admin-template-page max-w-6xl">
            <a-card :bordered="false" class="bg-slate-800/50 border border-white/5">
                <template #title>
                    <span class="text-white font-medium">Daftar Template ({{ templates.length }})</span>
                </template>
                <template #extra>
                    <Link :href="route('admin.templates.create')">
                        <a-button type="primary">
                            <template #icon><PlusOutlined /></template>
                            Buat Template
                        </a-button>
                    </Link>
                </template>

                <a-tabs v-model:activeKey="activeTab" class="custom-dark-tabs px-6">
                    <a-tab-pane key="memo" :tab="`Memo (${templatesMemo.length})`">
                        <a-list
                            :data-source="templatesMemo"
                            :pagination="{ pageSize: 8, showSizeChanger: false, hideOnSinglePage: true }"
                            item-layout="vertical"
                            class="custom-dark-list"
                        >
                            <template #renderItem="{ item }">
                                <a-list-item class="border-b border-white/5 last:border-0 py-4">
                                    <a-list-item-meta>
                                        <template #title>
                                            <button
                                                type="button"
                                                class="text-white font-semibold text-base text-left"
                                                :aria-expanded="expandedTemplateId === templateKey(item)"
                                                @click="toggleExpanded(item)"
                                            >
                                                {{ item.name }}
                                            </button>
                                        </template>
                                        <template #description>
                                            <div v-if="expandedTemplateId === templateKey(item)" class="mt-2">
                                                <div class="flex flex-wrap items-center gap-2 mb-3">
                                                    <a-tag v-if="item.category" color="blue">{{ item.category }}</a-tag>
                                                    <a-tag :color="item.is_active ? 'success' : 'error'">
                                                        {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </a-tag>
                                                    <span class="text-slate-400">{{ item.field_schema?.length || 0 }} field · Dibuat oleh {{ item.creator?.name }}</span>
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <a-tag v-for="field in item.field_schema" :key="field.key" color="default" class="bg-slate-700/50 border-slate-600 text-slate-300">
                                                        {{ field.label }} <span class="text-slate-500">({{ field.type }})</span>
                                                        <span v-if="field.required" class="text-red-400 ml-1">*</span>
                                                    </a-tag>
                                                </div>
                                                <div class="flex flex-wrap gap-2 mt-4">
                                                    <a-button type="link" class="admin-action-button" :class="item.is_active ? 'admin-action-delete' : 'admin-action-success'" @click="toggleActive(item)">
                                                        <template #icon>
                                                            <CloseCircleOutlined v-if="item.is_active" />
                                                            <CheckCircleOutlined v-else />
                                                        </template>
                                                        {{ item.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </a-button>
                                                    <Link :href="route('admin.templates.edit', { type: item.type, template: item.id })">
                                                        <a-button type="link" class="admin-action-button admin-action-edit">
                                                            <template #icon><EditOutlined /></template>
                                                            Edit
                                                        </a-button>
                                                    </Link>
                                                </div>
                                            </div>
                                        </template>
                                    </a-list-item-meta>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-tab-pane>

                    <a-tab-pane key="ba" :tab="`Berita Acara (${templatesBA.length})`">
                        <a-list
                            :data-source="templatesBA"
                            :pagination="{ pageSize: 8, showSizeChanger: false, hideOnSinglePage: true }"
                            item-layout="vertical"
                            class="custom-dark-list"
                        >
                            <template #renderItem="{ item }">
                                <a-list-item class="border-b border-white/5 last:border-0 py-4">
                                    <a-list-item-meta>
                                        <template #title>
                                            <button
                                                type="button"
                                                class="text-white font-semibold text-base text-left"
                                                :aria-expanded="expandedTemplateId === templateKey(item)"
                                                @click="toggleExpanded(item)"
                                            >
                                                {{ item.name }}
                                            </button>
                                        </template>
                                        <template #description>
                                            <div v-if="expandedTemplateId === templateKey(item)" class="mt-2">
                                                <div class="flex flex-wrap items-center gap-2 mb-3">
                                                    <a-tag v-if="item.category" color="blue">{{ item.category }}</a-tag>
                                                    <a-tag :color="item.is_active ? 'success' : 'error'">
                                                        {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </a-tag>
                                                    <span class="text-slate-400">{{ item.field_schema?.length || 0 }} field · Dibuat oleh {{ item.creator?.name }}</span>
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <a-tag v-for="field in item.field_schema" :key="field.key" color="default" class="bg-slate-700/50 border-slate-600 text-slate-300">
                                                        {{ field.label }} <span class="text-slate-500">({{ field.type }})</span>
                                                        <span v-if="field.required" class="text-red-400 ml-1">*</span>
                                                    </a-tag>
                                                </div>
                                                <div class="flex flex-wrap gap-2 mt-4">
                                                    <a-button type="link" class="admin-action-button" :class="item.is_active ? 'admin-action-delete' : 'admin-action-success'" @click="toggleActive(item)">
                                                        <template #icon>
                                                            <CloseCircleOutlined v-if="item.is_active" />
                                                            <CheckCircleOutlined v-else />
                                                        </template>
                                                        {{ item.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </a-button>
                                                    <Link :href="route('admin.templates.edit', { type: item.type, template: item.id })">
                                                        <a-button type="link" class="admin-action-button admin-action-edit">
                                                            <template #icon><EditOutlined /></template>
                                                            Edit
                                                        </a-button>
                                                    </Link>
                                                </div>
                                            </div>
                                        </template>
                                    </a-list-item-meta>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-tab-pane>

                    <a-tab-pane key="form" :tab="`Form Pengajuan (${templatesForm.length})`">
                        <a-list
                            :data-source="templatesForm"
                            :pagination="{ pageSize: 8, showSizeChanger: false, hideOnSinglePage: true }"
                            item-layout="vertical"
                            class="custom-dark-list"
                        >
                            <template #renderItem="{ item }">
                                <a-list-item class="border-b border-white/5 last:border-0 py-4">
                                    <a-list-item-meta>
                                        <template #title>
                                            <button
                                                type="button"
                                                class="text-white font-semibold text-base text-left"
                                                :aria-expanded="expandedTemplateId === templateKey(item)"
                                                @click="toggleExpanded(item)"
                                            >
                                                {{ item.name }}
                                            </button>
                                        </template>
                                        <template #description>
                                            <div v-if="expandedTemplateId === templateKey(item)" class="mt-2">
                                                <div class="flex flex-wrap items-center gap-2 mb-3">
                                                    <a-tag v-if="item.category" color="blue">{{ item.category }}</a-tag>
                                                    <a-tag :color="item.is_active ? 'success' : 'error'">
                                                        {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </a-tag>
                                                    <span class="text-slate-400">{{ item.field_schema?.length || 0 }} field · Dibuat oleh {{ item.creator?.name }}</span>
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <a-tag v-for="field in item.field_schema" :key="field.key" color="default" class="bg-slate-700/50 border-slate-600 text-slate-300">
                                                        {{ field.label }} <span class="text-slate-500">({{ field.type }})</span>
                                                        <span v-if="field.required" class="text-red-400 ml-1">*</span>
                                                    </a-tag>
                                                </div>
                                                <div class="flex flex-wrap gap-2 mt-4">
                                                    <a-button type="link" class="admin-action-button" :class="item.is_active ? 'admin-action-delete' : 'admin-action-success'" @click="toggleActive(item)">
                                                        <template #icon>
                                                            <CloseCircleOutlined v-if="item.is_active" />
                                                            <CheckCircleOutlined v-else />
                                                        </template>
                                                        {{ item.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </a-button>
                                                    <Link :href="route('admin.templates.edit', { type: item.type, template: item.id })">
                                                        <a-button type="link" class="admin-action-button admin-action-edit">
                                                            <template #icon><EditOutlined /></template>
                                                            Edit
                                                        </a-button>
                                                    </Link>
                                                </div>
                                            </div>
                                        </template>
                                    </a-list-item-meta>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-tab-pane>
                </a-tabs>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.custom-dark-list .ant-list-item-meta-title) {
    margin-bottom: 4px;
}
</style>
