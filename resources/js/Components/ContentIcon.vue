<template>
  <!-- Admin-editable icon: a Bootstrap Icons class ("bi-buildings") renders as a font icon;
       anything else is shown as plain text so older content still displays. -->
  <i v-if="isFontIcon" :class="['bi', name]" aria-hidden="true"></i>
  <span v-else-if="name">{{ name }}</span>
  <i v-else :class="['bi', fallback]" aria-hidden="true"></i>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  name: { type: String, default: '' },
  fallback: { type: String, default: 'bi-circle' },
})
const isFontIcon = computed(() => /^bi-[a-z0-9-]+$/.test((props.name || '').trim()))
</script>
