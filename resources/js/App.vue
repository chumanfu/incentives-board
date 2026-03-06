<template>
  <div class="min-h-screen bg-slate-100 text-slate-900">
    <header class="bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between">
      <h1 class="text-lg font-semibold">Dev Incentives</h1>
      <div class="flex items-center gap-3">
        <template v-if="user">
          <span class="text-sm text-slate-600">{{ user.name }}</span>
          <button
            type="button"
            class="text-sm text-slate-600 hover:text-slate-900"
            @click="logout"
          >
            Log out
          </button>
        </template>
        <button
          v-else
          type="button"
          class="rounded bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700"
          @click="loginRedirect"
        >
          Log in with Google
        </button>
      </div>
    </header>
    <main class="p-4">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import { boardState } from './stores/board';

const user = computed(() => boardState.user);

onMounted(async () => {
  await boardState.fetchUser();
  await boardState.fetchTiles();
  if (new URLSearchParams(window.location.search).get('logged_in') === '1') {
    window.history.replaceState({}, '', '/');
  }
});

function loginRedirect() {
  boardState.loginRedirect();
}
function logout() {
  boardState.logout();
}
</script>
