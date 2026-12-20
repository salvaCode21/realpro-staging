<template>
  <AuthShell>
    <div class="title">Admin<br><em>login</em></div>
    <div class="sub">Sign in with your Admin ID and password</div>

    <div v-if="errors.form" class="err err-block">{{ errors.form }}</div>

    <form @submit.prevent="submit">
      <div class="field-wrap">
        <label class="label" for="admin-id">Admin ID</label>
        <input id="admin-id" v-model="username" type="text" class="field" placeholder="Your Admin ID"
               autocomplete="username" autocapitalize="off" spellcheck="false" />
        <div v-if="errors.username" class="err">{{ errors.username }}</div>
      </div>

      <div class="field-wrap">
        <label class="label" for="admin-pw">Password</label>
        <div class="field pw-field">
          <input id="admin-pw" v-model="password" :type="show ? 'text' : 'password'" autocomplete="current-password" placeholder="Your password" />
          <button type="button" class="pw-toggle" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</button>
        </div>
        <div v-if="errors.password" class="err">{{ errors.password }}</div>
      </div>

      <button type="submit" class="btn" :disabled="busy || !username.trim() || !password">{{ busy ? 'Signing in...' : 'SIGN IN →' }}</button>
    </form>

    <div class="footer-link">
      Not an admin?<br />
      <a href="/login" class="pill-link">User login →</a>
    </div>
  </AuthShell>
</template>

<script setup>
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AuthShell from '@/Components/Auth/AuthShell.vue'

const page = usePage()
const errors = computed(() => page.props.errors || {})
const username = ref('')
const password = ref('')
const show = ref(false)
const busy = ref(false)

function submit() {
  busy.value = true
  router.post('/admin/login', { username: username.value.trim(), password: password.value }, {
    onError: () => { password.value = '' },
    onFinish: () => { busy.value = false },
  })
}
</script>
