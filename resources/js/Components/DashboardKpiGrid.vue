<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRightOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    items: {
        type: Array,
        required: true,
    },
    columns: {
        type: Number,
        default: 0,
    },
});

const gridClass = computed(() => {
    const count = props.columns || props.items.length;
    return count >= 5 ? 'kpi-grid kpi-grid--5' : 'kpi-grid kpi-grid--4';
});

const renderedItems = computed(() =>
    props.items.map((item) => {
        const isLink = Boolean(item.href && item.href !== '#');
        const isButton = !isLink && typeof item.onClick === 'function';
        return {
            ...item,
            tag: isLink ? Link : isButton ? 'button' : 'div',
            attrs: isLink
                ? { href: item.href }
                : isButton
                    ? { type: 'button', onClick: item.onClick }
                    : {},
        };
    }),
);
</script>

<template>
    <div :class="gridClass">
        <component
            :is="item.tag"
            v-for="item in renderedItems"
            :key="item.key || item.title"
            v-bind="item.attrs"
            class="kpi-card"
            :class="{
                'kpi-card--featured': item.featured,
                'kpi-card--interactive': item.tag !== 'div',
            }"
        >
            <span
                v-if="!item.featured"
                class="kpi-card-accent"
                :style="{ backgroundColor: item.accent || '#6ee7b7' }"
                aria-hidden="true"
            />

            <div class="kpi-card-header">
                <div class="kpi-card-title-wrap">
                    <component
                        :is="item.icon"
                        class="kpi-card-icon"
                        :style="!item.featured && item.iconColor ? { color: item.iconColor } : undefined"
                    />
                    <span class="kpi-card-title">{{ item.title }}</span>
                </div>
                <span v-if="item.featured && item.badge" class="kpi-card-badge">
                    {{ item.badge }}
                </span>
            </div>

            <div class="kpi-card-body">
                <div class="kpi-card-metric">
                    <span class="kpi-card-value">{{ item.value }}</span>
                    <span v-if="item.unit" class="kpi-card-unit">{{ item.unit }}</span>
                </div>
            </div>

            <div class="kpi-card-divider" aria-hidden="true" />

            <div class="kpi-card-footer">
                <span class="kpi-card-note">{{ item.note }}</span>
                <ArrowRightOutlined class="kpi-card-arrow" />
            </div>
        </component>
    </div>
</template>
