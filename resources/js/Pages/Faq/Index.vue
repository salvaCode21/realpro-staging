<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="home-tab" @click="router.visit('/')">🏠 Home</div>
        <div class="title">Frequently Asked <em>Questions</em></div>
      </div>

      <div class="grid">
        <div v-for="f in fields" :key="f.slug" class="tile" @click="router.visit(`/faq/${f.slug}`)">
          <div class="tile-name">{{ f.name }}</div>
          <div class="tile-count">{{ f.count }} question{{ f.count === 1 ? '' : 's' }}</div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({ fields: Array })
</script>

<style scoped>
.screen { padding: 16px 20px 80px; }
.hdr { margin-bottom: 20px; }
.title { font-size: 20px; font-weight: 900; color: #fff; }
.home-tab { font-size: 17px; color: #00f5d4; cursor: pointer; font-weight: 700; margin-bottom: 8px; }
.home-tab:hover { text-decoration: underline; }
.title em { font-style: normal; color: #00f5d4; }
.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; max-width: 760px; }
.tile {
  background: #111; border: 1px solid #1e1e1e; border-radius: 14px;
  padding: 24px 18px; cursor: pointer; transition: border-color .15s;
}
.tile:hover { border-color: #00f5d4; }
.tile-name { font-size: 21px; font-weight: 800; color: #fff; margin-bottom: 6px; }
.tile-count { font-size: 11px; color: #777; }
</style>
