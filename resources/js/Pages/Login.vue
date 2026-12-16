<template>
  <AuthShell>
    <div class="title">Welcome<br><em>back</em></div>
    <div class="sub">Log in with your mobile number and password</div>

    <div v-if="errors.form" class="err err-block">{{ errors.form }}</div>

    <!-- Accounts created before passwords existed -->
    <div v-if="errors.needs_password" class="err-block info">
      {{ errors.needs_password }}
      <a :href="`/forgot-password?phone=${phone}`" class="btn" style="display:block;text-align:center;text-decoration:none;margin-top:10px">Verify mobile &amp; set password →</a>
    </div>

    <form @submit.prevent="submit">
      <div class="field-wrap">
        <label class="label" for="login-phone">Mobile number</label>
        <div class="field phone-field">
          <span class="prefix">+91</span>
          <input id="login-phone" v-model="phone" type="tel" inputmode="numeric" maxlength="10" placeholder="10-digit mobile"
                 autocomplete="username" @input="phone = phone.replace(/\D/g, '')" />
        </div>
        <div v-if="errors.phone" class="err">{{ errors.phone }} <a v-if="errors.phone.startsWith('No account')" href="/register" class="link-btn">Create one →</a></div>
      </div>

      <div class="field-wrap">
        <label class="label" for="login-pw">Password</label>
        <div class="field pw-field">
          <input id="login-pw" v-model="password" :type="show ? 'text' : 'password'" autocomplete="current-password" placeholder="Your password" />
          <button type="button" class="pw-toggle" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</button>
        </div>
        <div v-if="errors.password" class="err">{{ errors.password }}</div>
      </div>

      <div class="row-between">
        <span></span>
        <a :href="`/forgot-password${phone.length === 10 ? '?phone=' + phone : ''}`" class="link-btn">Forgot password?</a>
      </div>

      <button type="submit" class="btn" :disabled="busy || phone.length !== 10 || !password">{{ busy ? 'Logging in...' : 'LOG IN →' }}</button>
    </form>

    <div class="footer-link">
      New to WeGrowTogetherr?<br />
      <a href="/register" class="pill-link">Create an account →</a>
    </div>
  </AuthShell>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthShell from '@/Components/Auth/AuthShell.vue'

const phone = ref('')
const password = ref('')
const show = ref(false)
const busy = ref(false)
const errors = ref({})

function submit() {
  busy.value = true
  errors.value = {}
  router.post('/login', { phone: phone.value, password: password.value }, {
    preserveState: true,
    preserveScroll: true,
    onError: (e) => { errors.value = e; password.value = '' },
    onFinish: () => { busy.value = false },
  })
}
</script>
