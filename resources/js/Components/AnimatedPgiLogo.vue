<script setup>
defineProps({
    src: {
        type: String,
        required: true,
    },
    alt: {
        type: String,
        default: 'Logo Pusat Gadai Indonesia',
    },
});

const IMAGE_WIDTH = 1817;
const IMAGE_HEIGHT = 1176;

const buildInsetClip = (x0, y0, x1, y1) => {
    const top = (y0 / IMAGE_HEIGHT) * 100;
    const right = ((IMAGE_WIDTH - x1) / IMAGE_WIDTH) * 100;
    const bottom = ((IMAGE_HEIGHT - y1) / IMAGE_HEIGHT) * 100;
    const left = (x0 / IMAGE_WIDTH) * 100;
    return `inset(${top.toFixed(4)}% ${right.toFixed(4)}% ${bottom.toFixed(4)}% ${left.toFixed(4)}%)`;
};

const iconLayerStyle = {
    clipPath: 'inset(0% 0% 42.18% 0%)',
};

const rawLetters = [
    // Row 1: "Pusat Gadai"
    { char: 'P', x0: 0, x1: 197, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.0 },
    { char: 'u', x0: 198, x1: 380, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.085 },
    { char: 's', x0: 381, x1: 554, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.17 },
    { char: 'a', x0: 555, x1: 765, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.255 },
    { char: 't', x0: 766, x1: 895, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.34 },
    { char: 'G', x0: 896, x1: 1141, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.525 },
    { char: 'a', x0: 1142, x1: 1353, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.61 },
    { char: 'd', x0: 1354, x1: 1547, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.695 },
    { char: 'a', x0: 1548, x1: 1758, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.78 },
    { char: 'i', x0: 1759, x1: 1817, y0: 700, y1: 1000, cy: 850, lift: '-6px', delay: 0.865 },
    // Row 2: "Indonesia"
    { char: 'I', x0: 455, x1: 509, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.09 },
    { char: 'n', x0: 510, x1: 630, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.175 },
    { char: 'd', x0: 631, x1: 748, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.26 },
    { char: 'o', x0: 749, x1: 870, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.345 },
    { char: 'n', x0: 871, x1: 988, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.43 },
    { char: 'e', x0: 989, x1: 1102, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.515 },
    { char: 's', x0: 1103, x1: 1201, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.6 },
    { char: 'i', x0: 1202, x1: 1247, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.685 },
    { char: 'a', x0: 1248, x1: 1365, y0: 1002, y1: 1176, cy: 1102, lift: '-4px', delay: 1.77 },
];

const letterLayers = rawLetters.map((item, index) => {
    const cx = (((item.x0 + item.x1) / 2) / IMAGE_WIDTH) * 100;
    const cy = (item.cy / IMAGE_HEIGHT) * 100;

    return {
        key: `${index}-${item.char}`,
        style: {
            clipPath: buildInsetClip(item.x0, item.y0, item.x1, item.y1),
            transformOrigin: `${cx.toFixed(4)}% ${cy.toFixed(4)}%`,
            animationDelay: `${item.delay}s`,
            '--letter-lift': item.lift,
        },
    };
});
</script>

<template>
    <div class="pgi-animated-logo relative select-none" role="img" :aria-label="alt">
        <img
            :src="src"
            alt=""
            aria-hidden="true"
            draggable="false"
            class="pgi-logo-layer"
            :style="iconLayerStyle"
        />
        <img
            v-for="letter in letterLayers"
            :key="letter.key"
            :src="src"
            alt=""
            aria-hidden="true"
            draggable="false"
            class="pgi-logo-layer pgi-logo-letter"
            :style="letter.style"
        />
    </div>
</template>

<style scoped>
.pgi-animated-logo {
    aspect-ratio: 1817 / 1176;
}

.pgi-logo-layer {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
}

.pgi-logo-letter {
    will-change: transform, opacity;
    animation: pgi-letter-wave 4.2s ease-in-out infinite;
}

@keyframes pgi-letter-wave {
    0%,
    20%,
    100% {
        transform: translate3d(0, 0, 0) scale(1);
        opacity: 0.86;
    }

    7% {
        transform: translate3d(0, var(--letter-lift, -6px), 0) scale(1.07);
        opacity: 1;
    }

    14% {
        transform: translate3d(0, 1px, 0) scale(0.99);
        opacity: 0.94;
    }
}

@media (prefers-reduced-motion: reduce) {
    .pgi-logo-letter {
        animation: none;
        opacity: 1;
    }
}
</style>
