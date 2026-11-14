<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const frame = ref(null);
const paper = ref(null);
const scale = ref(1);
const height = ref(0);
let observer;

const updateSize = () => {
    const availableWidth = frame.value.clientWidth;
    const paperWidth = paper.value.offsetWidth;
    if (!availableWidth || !paperWidth) return;

    scale.value = Math.min(1, availableWidth / paperWidth);
    height.value = Math.ceil(paper.value.offsetHeight * scale.value);
};

onMounted(() => {
    observer = new ResizeObserver(updateSize);
    observer.observe(frame.value);
    observer.observe(paper.value);
    updateSize();
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div
        ref="frame"
        class="fixed-document-preview document-preview-frame"
        :style="{ '--document-preview-scale': scale, '--document-preview-height': `${height}px` }"
    >
        <div ref="paper" class="document-preview-page document-preview-paper shadow-md bg-white">
            <slot />
        </div>
    </div>
</template>

<style scoped>
@media screen {
    .document-preview-frame {
        position: relative;
        width: 100%;
        height: var(--document-preview-height);
        overflow: hidden;
    }

    .document-preview-page {
        position: absolute;
        top: 0;
        left: 50%;
        width: 210mm;
        transform: translateX(-50%) scale(var(--document-preview-scale));
        transform-origin: top center;
    }
}
</style>
