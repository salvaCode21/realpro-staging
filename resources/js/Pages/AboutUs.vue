<template>
  <div class="about">
    <nav class="nav">
      <div class="nav-inner">
        <div class="brand" @click="router.visit('/')">
          <img src="/images/logo.jpg" alt="WeGrowTogetherr" class="brand-logo" />
          <span class="brand-name">We<em>Grow</em>Togetherr</span>
        </div>
        <a class="back-home" @click="router.visit('/')">← Home</a>
      </div>
    </nav>

    <div class="about-inner">
      <div class="section-title">About <em>Us</em></div>

      <div class="founders-grid">
        <div class="founder-card">
          <div class="founder-photo">👤</div>
          <div class="founder-name">{{ content.founder_1_name }}</div>
          <div class="founder-bio">{{ content.founder_1_bio }}</div>
        </div>
        <div class="founder-card">
          <div class="founder-photo">👤</div>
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

    <SiteFooter />
  </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import SiteFooter from '@/Components/SiteFooter.vue'

defineProps({ content: { type: Object, default: () => ({}) } })
</script>

<style scoped>
.about { background: #0a0a0a; min-height: 100vh; color: #fff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
.nav { background: #0a0a0a; border-bottom: 1px solid #1e1e1e; }
.nav-inner { max-width: 1280px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; }
.brand { display: flex; align-items: center; gap: 10px; cursor: pointer; }
.brand-logo { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; }
.brand-name { font-size: 15px; font-weight: 900; color: #fff; }
.brand-name em { font-style: normal; color: #00f5d4; }
.back-home { font-size: 12.5px; color: #aaa; cursor: pointer; }
.back-home:hover { color: #00f5d4; }

.about-inner { max-width: 900px; margin: 0 auto; padding: 60px 20px; }
.section-title { font-size: 28px; font-weight: 900; text-align: center; margin-bottom: 48px; }
.section-title em { font-style: normal; color: #00f5d4; }

.founders-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 48px; }
.founder-card { background: #111; border: 1px solid #1e1e1e; border-radius: 16px; padding: 32px 24px; text-align: center; }
.founder-photo { width: 110px; height: 110px; border-radius: 50%; background: #1a1a1a; display: flex; align-items: center; justify-content: center; font-size: 48px; margin: 0 auto 16px; }
.founder-name { font-size: 16px; font-weight: 800; color: #00f5d4; margin-bottom: 10px; }
.founder-bio { font-size: 13px; color: #999; line-height: 1.7; }

.contact-block { text-align: center; background: #111; border: 1px solid #1e1e1e; border-radius: 16px; padding: 32px; }
.contact-heading { font-size: 18px; font-weight: 800; margin-bottom: 10px; }
.contact-sub { font-size: 13px; color: #999; margin-bottom: 20px; }
.contact-sub a { color: #00f5d4; }
.btn-home { background: #00f5d4; color: #0a0a0a; border: none; border-radius: 8px; padding: 10px 24px; font-size: 12.5px; font-weight: 800; cursor: pointer; }

@media (max-width: 640px) {
  .founders-grid { grid-template-columns: 1fr; }
}
</style>
