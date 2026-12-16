<template>
  <div>
    <div class="field-wrap">
      <label class="label" :for="id + '-pw'">{{ label }}</label>
      <div class="field pw-field">
        <input :id="id + '-pw'" :type="show ? 'text' : 'password'" :value="password" autocomplete="new-password"
               placeholder="At least 8 characters" @input="$emit('update:password', $event.target.value)" />
        <button type="button" class="pw-toggle" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</button>
      </div>
      <div class="hint">Use at least 8 characters with letters and numbers.</div>
    </div>
    <div class="field-wrap">
      <label class="label" :for="id + '-pw2'">Confirm password</label>
      <div class="field pw-field">
        <input :id="id + '-pw2'" :type="show ? 'text' : 'password'" :value="confirmation" autocomplete="new-password"
               placeholder="Type it again" @input="$emit('update:confirmation', $event.target.value)" />
      </div>
      <div v-if="mismatch" class="err">Passwords don't match.</div>
      <div v-else-if="error" class="err">{{ error }}</div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  password: { type: String, default: '' },
  confirmation: { type: String, default: '' },
  error: { type: String, default: '' },
  label: { type: String, default: 'Create password' },
  id: { type: String, default: 'new' },
})
defineEmits(['update:password', 'update:confirmation'])

const show = ref(false)
const mismatch = computed(() => props.confirmation.length > 0 && props.confirmation !== props.password)
</script>
