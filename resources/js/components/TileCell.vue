<template>
  <div
    class="tile-cell aspect-square rounded flex flex-col items-center justify-center text-white font-medium text-xs relative group gap-0.5 p-1 min-w-0 w-full overflow-hidden"
    :class="!tileImageSrc || imageError ? tileBgClass : ''"
    :title="tileTitle"
  >
    <!-- Full-tile image when present -->
    <img
      v-if="tileImageSrc && !imageError"
      :src="tileImageSrc"
      :alt="tileLabel"
      class="absolute inset-0 w-full h-full object-cover rounded pointer-events-none"
      @error="imageError = true"
    />
    <!-- Content when no image: icon + label -->
    <template v-else>
      <component :is="tileIcon" class="w-10 h-10 shrink-0 opacity-95" aria-hidden />
      <span class="leading-tight truncate w-full text-center text-sm">{{ tileLabel }}</span>
    </template>
    <!-- Hover: JIRA + name bar at bottom of tile (inside tile so not clipped by grid) -->
    <div
      v-if="tileJira || tileUserName"
      class="absolute inset-x-0 bottom-0 px-1 py-1 bg-slate-900/95 text-white text-[10px] rounded-b opacity-0 group-hover:opacity-100 transition-opacity z-10 text-center truncate"
    >
      <span class="font-semibold block truncate" :title="tileJira">{{ tileJira }}</span>
      <span class="text-slate-300 block truncate" :title="tileUserName">{{ tileUserName }}</span>
    </div>
    <!-- Donuts win indicator (from API donuts_win or client donutsWin) -->
    <div
      v-if="isDonutsWin"
      class="absolute top-0 left-0 w-7 h-7 rounded-full bg-amber-400 flex items-center justify-center text-base shadow-lg ring-2 ring-amber-600 z-20"
      title="Donuts!"
      aria-label="Donuts win"
    >
      🍩
    </div>
    <button
      v-if="canDelete"
      type="button"
      class="absolute top-1 right-1 w-6 h-6 rounded bg-black/30 hover:bg-red-600 text-white text-sm leading-none hidden group-hover:block"
      aria-label="Delete"
      @click.stop="$emit('delete')"
    >
      ×
    </button>
  </div>
</template>

<script setup>
import { computed, h, ref } from 'vue';

function svgIcon(attrs, pathD) {
  return (props) => h('svg', {
    xmlns: 'http://www.w3.org/2000/svg',
    viewBox: '0 0 24 24',
    fill: 'currentColor',
    class: props?.class,
    ...attrs,
  }, [h('path', { d: pathD })]);
}

const TILE_TYPES = {
  bug: {
    label: 'Bug',
    bg: 'bg-red-600',
    icon: svgIcon({}, 'M12 2a4 4 0 0 1 4 4v.58l1.5.75 1.5-.75V6a4 4 0 0 0-8 0v.58l1.5.75 1.5-.75V6a2 2 0 0 1 4 0v2.17a6 6 0 0 0-4 5.66v4.34h2v-4.34a4 4 0 0 1 2.5-3.7l.5-.2V9.5h-2V8h2v-.5l.5.2a4 4 0 0 1 2.5 3.7v4.34h2v-4.34a6 6 0 0 0-4-5.66V6a2 2 0 0 1 4 0v.58l1.5-.75 1.5.75V6a4 4 0 0 1-8 0v.58l1.5.75 1.5-.75V6a2 2 0 0 0 4 0v2.17a6 6 0 0 0-4 5.66V18h2v-2h4v2h2v-4.34a6 6 0 0 0-4-5.66V6z'),
  },
  tech_debt: {
    label: 'Tech Debt',
    bg: 'bg-amber-600',
    icon: svgIcon({}, 'M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 1 1-1.4-1.4l-3.76 3.76-1.6-1.6a1 1 0 0 0-1.4 0l-1.6 1.6a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l.87-.87V18h2v-6.59l1.2-1.2-1.2-1.2V8h-2v2.59l-.87.87-1.6-1.6 1.6-1.6z'),
  },
  ux_ui: {
    label: 'UX/UI',
    bg: 'bg-orange-500',
    icon: svgIcon({}, 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z'),
  },
  feature_request: {
    label: 'FR',
    bg: 'bg-blue-600',
    icon: svgIcon({}, 'M9 21c0 .55.45 1 1 1h4c.55 0 1-.45 1-1v-1H9v1zm3-19C8.14 2 5 5.14 5 9c0 2.38 1.19 4.47 3 5.74V17c0 .55.45 1 1 1h6c.55 0 1-.45 1-1v-2.26c1.81-1.27 3-3.36 3-5.74 0-3.86-3.14-7-7-7zm2.85 11.1l-.85.6V16h-4v-2.3l-.85-.6A4.997 4.997 0 0 1 7 9c0-2.76 2.24-5 5-5s5 2.24 5 5c0 1.63-.8 3.16-2.15 4.1z'),
  },
  idp: {
    label: 'IDP',
    bg: 'bg-purple-600',
    icon: svgIcon({}, 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z'),
  },
  bonus: {
    label: '+',
    bg: 'bg-gradient-to-br from-amber-400 to-pink-500',
    icon: svgIcon({}, 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z'),
  },
};

const props = defineProps({
  tile: { type: Object, required: true },
  canDelete: { type: Boolean, default: false },
});
defineEmits(['delete']);

const imageError = ref(false);

/** Path to tile type image in public/images/tiles/ (e.g. bug.png). Add your images there. */
const tileImageSrc = computed(() => {
  const type = props.tile.type;
  if (!type) return null;
  return `/images/tiles/${String(type)}.png`;
});

const tileLabel = computed(() => TILE_TYPES[props.tile.type]?.label ?? props.tile.type);
const tileBgClass = computed(() => TILE_TYPES[props.tile.type]?.bg ?? 'bg-slate-500');
const tileIcon = computed(() => TILE_TYPES[props.tile.type]?.icon ?? (() => h('span')));
const tileJira = computed(() => props.tile.jira_ticket_id || null);
const tileUserName = computed(() => props.tile.user_name || null);
const isDonutsWin = computed(() => !!(props.tile.donuts_win || props.tile.donutsWin));
const tileTitle = computed(() => {
  const t = props.tile;
  const parts = [t.jira_ticket_id || '', t.user_name].filter(Boolean);
  return parts.join(' · ') || undefined;
});
</script>
