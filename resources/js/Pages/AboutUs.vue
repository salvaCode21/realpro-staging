<template>
  <AppLayout>
  <div class="about">

    <div class="about-inner">
      <div class="section-title">About <em>Us</em></div>

      <div class="founders-grid">
        <div class="founder-card">
          <div class="founder-photo"><i class="bi bi-person"></i></div>
          <div class="founder-name">{{ content.founder_1_name }}</div>
          <div class="founder-bio">{{ content.founder_1_bio }}</div>
        </div>
        <div class="founder-card">
          <div class="founder-photo"><i class="bi bi-person"></i></div>
          <div class="founder-name">{{ content.founder_2_name }}</div>
          <div class="founder-bio">{{ content.founder_2_bio }}</div>
        </div>
      </div>

      <div class="contact-block">
        <div class="contact-heading">{{ content.contact_heading }}</div>
        <div class="contact-sub">Reach us at <a :href="`mailto:${content.contact_email}`">{{ content.contact_email }}</a></div>
        <button class="btn-home" @click="router.visit('/')">Home</button>
      </div>
    </div>

  </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ content: { type: Object, default: () => ({}) } })
</script>

<style scoped>
.about { background: var(--bg); min-height: 100vh; color: var(--text); font-family: var(--font); }
.nav { background: var(--bg); border-bottom: 1px solid var(--border); }
.nav-inner { max-width: 1280px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; }
.brand { display: flex; align-items: center; gap: 10px; cursor: pointer; }
.brand-logo { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; }
.brand-name { font-size: 15px; font-weight: 700; color: var(--text); }
.brand-name em { font-style: normal; color: var(--primary-text); }
.back-home { font-size: 14px; color: var(--text-2); cursor: pointer; }
.back-home:hover { color: var(--primary-text); }

.about-inner { max-width: 900px; margin: 0 auto; padding: 60px 20px; }
.section-title { font-size: 28px; font-weight: 700; text-align: center; margin-bottom: 48px; }
.section-title em { font-style: normal; color: var(--primary-text); }

.founders-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 48px; }
.founder-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 32px 24px; text-align: center; }
.founder-photo { width: 110px; height: 110px; border-radius: 50%; background: var(--surface); display: flex; align-items: center; justify-content: center; font-size: 48px; margin: 0 auto 16px; }
.founder-name { font-size: 16px; font-weight: 700; color: var(--primary-text); margin-bottom: 10px; }
.founder-bio { font-size: 14px; color: var(--text-2); line-height: 1.7; }

.contact-block { text-align: center; background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 32px; }
.contact-heading { font-size: 18px; font-weight: 700; margin-bottom: 10px; }
.contact-sub { font-size: 14px; color: var(--text-2); margin-bottom: 20px; }
.contact-sub a { color: var(--primary-text); }
.btn-home { background: var(--primary); color: #fff; border: none; border-radius: 8px; padding: 10px 24px; font-size: 14px; font-weight: 700; cursor: pointer; }

@media (max-width: 640px) {
  .founders-grid { grid-template-columns: 1fr; }
}
</style>
