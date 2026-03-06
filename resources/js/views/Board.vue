<template>
  <div class="max-w-[1600px] mx-auto">
    <RulesPanel class="mb-6" />
    <div class="bg-white rounded-xl shadow-sm border border-slate-300 p-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-medium">Board</h2>
        <button
          v-if="user"
          type="button"
          class="flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700"
          @click="openAddTile"
        >
          <span class="text-lg leading-none">+</span>
          Add tile
        </button>
      </div>
      <div v-if="boardState.loading" class="text-slate-500 py-8 text-center">Loading…</div>
      <div v-else class="overflow-auto rounded-lg border border-slate-300">
        <div
          class="board-grid inline-grid gap-px bg-slate-300 overflow-hidden border border-slate-300 w-max"
          :style="gridStyle"
        >
        <template v-for="(slot, index) in gridSlots" :key="slot?.id ?? `empty-${index}`">
          <TileCell
            v-if="slot"
            :tile="slot"
            :can-delete="user?.is_admin"
            class="min-w-0"
            @delete="deleteTile(slot.id)"
          />
          <div v-else class="bg-slate-100 aspect-square min-w-0" aria-hidden />
        </template>
        </div>
      </div>
    </div>

    <AddTileModal
      v-if="showAddModal"
      @close="showAddModal = false"
      @saved="onTileSaved"
    />
    <SpinWheelModal
      v-if="showWheelModal"
      :jira-ticket-id="pendingJiraId"
      :tile-type="pendingType"
      @close="showWheelModal = false"
      @done="onWheelDone"
    />
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { boardState } from '../stores/board';
import RulesPanel from '../components/RulesPanel.vue';
import TileCell from '../components/TileCell.vue';
import AddTileModal from '../components/AddTileModal.vue';
import SpinWheelModal from '../components/SpinWheelModal.vue';

const COLS = 40;
const ROWS = 6;
/** Cell size in px; doubled from ~40 to 80. */
const TILE_SIZE_PX = 80;

const user = computed(() => boardState.user);

/** Tiles arranged in a 40×6 grid, filling top-to-bottom then left-to-right (column-major). */
const gridSlots = computed(() => {
  const tiles = boardState.tiles || [];
  const slots = [];
  for (let row = 0; row < ROWS; row++) {
    for (let col = 0; col < COLS; col++) {
      const index = col * ROWS + row;
      slots.push(tiles[index] ?? null);
    }
  }
  return slots;
});

const gridStyle = computed(() => ({
  gridTemplateColumns: `repeat(${COLS}, ${TILE_SIZE_PX}px)`,
  gridTemplateRows: `repeat(${ROWS}, ${TILE_SIZE_PX}px)`,
}));
const showAddModal = ref(false);
const showWheelModal = ref(false);
const pendingJiraId = ref('');
const pendingType = ref('');

function openAddTile() {
  showAddModal.value = true;
}

function onTileSaved({ jira_ticket_id, type }) {
  showAddModal.value = false;
  pendingJiraId.value = jira_ticket_id;
  pendingType.value = type;
  showWheelModal.value = true;
}

function onWheelDone() {
  showWheelModal.value = false;
}

async function deleteTile(id) {
  if (!confirm('Remove this tile?')) return;
  await boardState.deleteTile(id);
}
</script>
