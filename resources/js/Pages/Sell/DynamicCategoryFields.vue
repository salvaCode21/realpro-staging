<template>
  <div v-if="categories.length">
    <div class="section-label">CATEGORY-SPECIFIC DETAILS</div>
    <div v-for="cat in categories" :key="cat" class="cat-block">
      <div v-if="CATEGORY_FIELDS[cat]" class="cat-name">{{ cat }}</div>
      <div v-if="CATEGORY_FIELDS[cat]" class="cat-grid">
        <div v-for="f in CATEGORY_FIELDS[cat]" :key="f.key" class="cat-field">
          <label v-if="f.type === 'boolean'" class="check">
            <input type="checkbox" v-model="data[cat][f.key]" @change="emitUpdate" /> {{ f.label }}
          </label>
          <select v-else-if="f.type === 'select'" v-model="data[cat][f.key]" class="input" @change="emitUpdate">
            <option value="">{{ f.label }}</option>
            <option v-for="o in f.options" :key="o" :value="o">{{ o }}</option>
          </select>
          <input v-else v-model="data[cat][f.key]" :type="f.type === 'number' ? 'number' : 'text'"
            class="input" :placeholder="f.label" @input="emitUpdate" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue'
import { CATEGORY_FIELDS } from '@/categoryFields.js'

const props = defineProps({
  categories: { type: Array, default: () => [] },
  modelValue: { type: Object, default: () => ({}) },
})
const emit = defineEmits(['update:modelValue'])

const data = reactive({ ...props.modelValue })
for (const cat of props.categories) {
  if (!data[cat]) data[cat] = {}
}

watch(() => props.categories, (cats) => {
  for (const cat of cats) {
    if (!data[cat]) data[cat] = {}
  }
}, { immediate: true })

function emitUpdate() {
  emit('update:modelValue', { ...data })
}
</script>

<style scoped>
.section-label { font-size:12px; font-weight:700; color:var(--subtle); letter-spacing:.1em; margin:18px 0 8px; }
.cat-block { background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:12px; margin-bottom:10px; }
.cat-name { font-size:13px; font-weight:700; color:var(--primary-text); margin-bottom:8px; }
.cat-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:8px; }
.cat-field { display:flex; align-items:center; }
.input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:9px 11px; font-size:13px; outline:none; box-sizing:border-box; font-family: var(--font); }
.input:focus { border-color:var(--primary); }
.check { font-size:13px; color:var(--text-2); display:flex; align-items:center; gap:6px; }
</style>
