<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="$emit('close')">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 text-center relative">
      <h3 class="text-lg font-semibold mb-2">Spin the wheel</h3>
      <p class="text-sm text-slate-600 mb-4">You earned one spin. Click to spin.</p>
      <div class="flex justify-center">
        <SpinWheel :outcome="outcome" :size="220" />
      </div>
      <button
        v-if="outcome === null && !spinning"
        type="button"
        class="mt-4 px-6 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 text-sm font-medium"
        @click="doSpin"
      >
        Spin
      </button>
      <!-- Result and Done only after wheel has stopped (showResultRevealed set in setTimeout after 4s) -->
      <template v-if="showResultRevealed">
        <p class="mt-4 text-sm font-medium" :class="outcome === 'donuts' ? 'text-amber-600' : 'text-emerald-600'">
          {{ outcome === 'donuts' ? 'Donuts!' : outcome + ' bonus tile(s) added!' }}
        </p>
        <button
          type="button"
          class="mt-4 px-4 py-2 bg-slate-200 hover:bg-slate-300 rounded-lg text-sm"
          @click="closeModal"
        >
          Done
        </button>
      </template>
      <p v-if="spinning" class="mt-2 text-sm text-slate-500">Adding tile…</p>
    </div>

    <!-- Full-page donuts celebration (after wheel stops) - covers entire viewport -->
    <Teleport to="body">
      <Transition name="celebrate">
        <div
          v-if="outcome === 'donuts' && showResultRevealed && !celebrationDismissed"
          class="donuts-celebration fixed inset-0 flex flex-col items-center justify-center bg-amber-500"
          style="z-index: 9999;"
          role="dialog"
          aria-label="Donuts celebration"
          @click="celebrationDismissed = true"
        >
          <div class="absolute inset-0 overflow-hidden pointer-events-none" aria-hidden>
            <span
              v-for="i in 40"
              :key="i"
              class="confetti-piece"
              :style="confettiStyle(i)"
            />
          </div>
          <p class="text-5xl md:text-8xl font-black text-white drop-shadow-2xl text-center px-4 animate-bounce-slow relative z-10">
            🍩 Donuts! 🍩
          </p>
          <p class="mt-6 text-2xl text-white font-medium relative z-10">Click anywhere to continue</p>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { boardState } from '../stores/board';
import SpinWheel from './SpinWheel.vue';

const props = defineProps({
  jiraTicketId: { type: String, required: true },
  tileType: { type: String, required: true },
});
const emit = defineEmits(['close', 'done']);

const outcome = ref(null);
const spinning = ref(false);
/** Only true after the wheel animation has finished (set in setTimeout). Use this to show result text. */
const showResultRevealed = ref(false);
/** When true, the full-page donuts overlay is hidden (user clicked to dismiss). */
const celebrationDismissed = ref(false);

const WHEEL_ANIMATION_MS = 4000;

function closeModal() {
  celebrationDismissed.value = true;
  emit('close');
  emit('done');
}

function confettiStyle(i) {
  const colors = ['#fff', '#fef3c7', '#fde68a', '#fcd34d', '#f59e0b', '#fbbf24'];
  const left = Math.random() * 100;
  const delay = Math.random() * 2;
  const duration = 2.5 + Math.random() * 2;
  const size = 6 + Math.floor(Math.random() * 8);
  const color = colors[i % colors.length];
  return {
    left: `${left}%`,
    animationDelay: `${delay}s`,
    animationDuration: `${duration}s`,
    width: `${size}px`,
    height: `${size}px`,
    backgroundColor: color,
  };
}

async function doSpin() {
  spinning.value = true;
  showResultRevealed.value = false;
  celebrationDismissed.value = true; // hide any previous celebration until we know outcome
  try {
    const data = await boardState.spinWheel({
      jira_ticket_id: props.jiraTicketId,
      type: props.tileType,
    });
    outcome.value = data.outcome;
    // Reveal result text and add tiles only after the wheel animation finishes
    setTimeout(() => {
      boardState.applySpinResult(data.tiles, data.outcome);
      showResultRevealed.value = true;
      if (data.outcome === 'donuts') celebrationDismissed.value = false;
    }, WHEEL_ANIMATION_MS);
  } catch (e) {
    alert(e.response?.data?.message || 'Spin failed');
  } finally {
    spinning.value = false;
  }
}
</script>

<style scoped>
.celebrate-enter-active,
.celebrate-leave-active {
  transition: opacity 0.3s ease;
}
.celebrate-enter-from,
.celebrate-leave-to {
  opacity: 0;
}
@keyframes bounce-slow {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.05); }
}
.animate-bounce-slow {
  animation: bounce-slow 1s ease-in-out infinite;
}
.confetti-piece {
  position: absolute;
  top: -10px;
  border-radius: 2px;
  animation: confetti-fall linear forwards;
}
</style>
<style>
@keyframes confetti-fall {
  to {
    transform: translateY(100vh) rotate(720deg);
    opacity: 0;
  }
}
</style>
