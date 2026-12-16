<template>
  <div class="role-picker" role="radiogroup" :aria-label="label">
    <div v-for="g in groups" :key="g.label" class="rp-group">
      <div class="rp-group-label">{{ g.label }}</div>
      <div class="rp-grid">
        <button
          v-for="(r, key) in g.roles"
          :key="key"
          type="button"
          role="radio"
          :aria-checked="modelValue === key"
          :class="['rp-card', { on: modelValue === key }]"
          @click="$emit('update:modelValue', key)"
        >
          <span class="rp-title">{{ r.label }}</span>
          <span v-if="r.description" class="rp-desc">{{ r.description }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  groups: { type: Array, required: true },
  modelValue: { type: String, default: '' },
  label: { type: String, default: 'Choose your role' },
})
defineEmits(['update:modelValue'])
</script>

<style scoped>
.rp-group { margin-bottom: 14px; }
.rp-group-label { font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--subtle); margin: 0 0 8px 2px; }
.rp-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
.rp-card {
  display: flex; flex-direction: column; gap: 2px; text-align: left; cursor: pointer;
  background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px;
  font: inherit; color: var(--text); transition: border-color .15s, background .15s;
}
.rp-card:hover { border-color: var(--primary); }
.rp-card.on { border-color: var(--primary); background: rgba(15, 118, 110, .08); box-shadow: inset 0 0 0 1px var(--primary); }
.rp-title { font-size: 14px; font-weight: 700; }
.rp-desc { font-size: 12px; color: var(--subtle); line-height: 1.35; }
@media (max-width: 380px) { .rp-grid { grid-template-columns: 1fr; } }
</style>
