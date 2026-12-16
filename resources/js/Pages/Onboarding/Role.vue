<template>
  <AuthShell :backHome="false" wide>
    <div class="title">How will you use<br><em>WeGrowTogetherr?</em></div>
    <div class="sub">Pick your main role. We'll tailor your dashboard to it.</div>

    <form @submit.prevent="submit">
      <RolePicker v-model="role" :groups="roleGroups" />
      <div v-if="error" class="err">{{ error }}</div>
      <button type="submit" class="btn" :disabled="busy || !role">{{ busy ? 'Saving...' : 'CONTINUE →' }}</button>
    </form>
  </AuthShell>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthShell from '@/Components/Auth/AuthShell.vue'
import RolePicker from '@/Components/Auth/RolePicker.vue'

defineProps({
  roleGroups: { type: Array, default: () => [] },
})

const role = ref('')
const busy = ref(false)
const error = ref('')

function submit() {
  busy.value = true
  error.value = ''
  router.post('/onboarding/role', { role: role.value }, {
    onError: (e) => { error.value = e.role || Object.values(e)[0] },
    onFinish: () => { busy.value = false },
  })
}
</script>
