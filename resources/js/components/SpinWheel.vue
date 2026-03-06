<template>
  <div class="wheel-wrapper inline-block relative" :style="{ width: size + 'px', height: size + 'px' }">
    <div
      class="wheel rounded-full border-4 border-slate-800 overflow-hidden transition-transform duration-[4000ms] ease-out"
      :style="{
        width: size + 'px',
        height: size + 'px',
        background: segmentGradient,
        transform: `rotate(${rotation}deg)`,
      }"
    >
      <!-- SVG labels so every segment shows its prize clearly -->
      <svg
        class="absolute inset-0 w-full h-full pointer-events-none"
        viewBox="0 0 100 100"
        aria-hidden
      >
        <g v-for="(label, i) in SEGMENTS" :key="i">
          <text
            :x="labelX(i)"
            :y="labelY(i)"
            :transform="`rotate(${labelAngle(i)} ${labelX(i)} ${labelY(i)})`"
            text-anchor="middle"
            dominant-baseline="middle"
            class="fill-white font-bold drop-shadow-md"
            :style="{ fontSize: labelFontSize }"
          >
            {{ label }}
          </text>
        </g>
      </svg>
    </div>
    <div
      class="pointer absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1 w-0 h-0 border-l-[14px] border-r-[14px] border-t-[24px] border-l-transparent border-r-transparent border-t-red-600 z-10"
      aria-hidden
    />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
  outcome: { type: [String, Number], default: null },
  size: { type: Number, default: 220 },
});

// 4× +1, 3× +2, 2× +3, 2× donuts (11 segments)
const SEGMENTS = ['+1', '+1', '+2', '+1', '+3', 'donuts', '+2', '+1', '+3', 'donuts', '+2'];
const SEGMENT_COLORS = [
  '#059669', '#10b981', '#14b8a6', '#0d9488',
  '#0f766e', '#0e7490', '#0284c7',
  '#0369a1', '#2563eb',
  '#d97706', '#b45309',
];
const segmentAngle = 360 / SEGMENTS.length;
const LABEL_RADIUS = 38;

function labelAngle(i) {
  return (i + 0.5) * segmentAngle;
}

function labelX(i) {
  const rad = (labelAngle(i) - 90) * (Math.PI / 180);
  return 50 + LABEL_RADIUS * Math.cos(rad);
}

function labelY(i) {
  const rad = (labelAngle(i) - 90) * (Math.PI / 180);
  return 50 + LABEL_RADIUS * Math.sin(rad);
}

const labelFontSize = computed(() => Math.max(5, (props.size / 220) * 6));

const segmentGradient = computed(() => {
  const stops = SEGMENTS.map((_, i) => {
    const start = i * segmentAngle;
    const end = (i + 1) * segmentAngle;
    return `${SEGMENT_COLORS[i]} ${start}deg ${end}deg`;
  });
  return `conic-gradient(${stops.join(', ')})`;
});

const rotation = ref(0);

watch(() => props.outcome, (val) => {
  if (val == null) return;
  const strVal = String(val);
  const indices = SEGMENTS.map((s, i) => (String(s) === strVal ? i : -1)).filter((i) => i >= 0);
  const winningIndex = indices.length ? indices[Math.floor(Math.random() * indices.length)] : 0;
  const targetCenter = (winningIndex + 0.5) * segmentAngle;
  rotation.value = 5 * 360 + (360 - targetCenter);
}, { immediate: true });
</script>

<style scoped>
.wheel {
  position: relative;
}
text {
  font-family: system-ui, sans-serif;
}
</style>
