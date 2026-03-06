<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="$emit('close')">
    <div class="bg-white rounded-xl shadow-xl max-w-sm w-full p-6">
      <h3 class="text-lg font-semibold mb-4">Add tile</h3>
      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">JIRA ticket ID *</label>
          <input
            v-model="form.jira_ticket_id"
            type="text"
            required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            placeholder="e.g. PROJ-123"
          />
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Type *</label>
          <select
            v-model="form.type"
            required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          >
            <option value="bug">Bug</option>
            <option value="tech_debt">Tech Debt</option>
            <option value="ux_ui">UX/UI</option>
            <option value="feature_request">Feature request</option>
            <option value="idp">IDP</option>
          </select>
        </div>
        <div class="flex gap-2 justify-end pt-2">
          <button type="button" class="px-4 py-2 text-slate-600 hover:bg-slate-100 rounded-lg" @click="$emit('close')">
            Cancel
          </button>
          <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">
            Add & spin wheel
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive } from 'vue';
import { boardState } from '../stores/board';

const emit = defineEmits(['close', 'saved']);

const form = reactive({
  jira_ticket_id: '',
  type: 'feature_request',
});

function submit() {
  emit('saved', {
    jira_ticket_id: form.jira_ticket_id.trim(),
    type: form.type,
  });
}
</script>
