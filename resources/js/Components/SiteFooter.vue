<template>
  <footer class="site-footer">
    <div class="footer-grid">
      <div class="footer-col">
        <div class="footer-heading">Our Products</div>
        <a v-for="item in ourProducts" :key="item.label" :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">
          {{ item.label }}
        </a>
      </div>
      <div class="footer-col">
        <div class="footer-heading">About Us</div>
        <a v-for="item in aboutUs" :key="item.label" :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">
          {{ item.label }}
        </a>
      </div>
      <div class="footer-col">
        <div class="footer-heading">Resources</div>
        <a v-for="item in resources" :key="item.label" :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">
          {{ item.label }}
        </a>
      </div>
      <div class="footer-col">
        <div class="footer-heading">Services</div>
        <a v-for="item in services" :key="item.label" :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">
          {{ item.label }}
        </a>
      </div>
    </div>
    <div class="footer-bottom">
      <span class="footer-logo">We<em>Grow</em>Togetherr</span>
      <span class="footer-copy">© {{ year }} WeGrowTogetherr · Fractional co-ownership, done right.</span>
    </div>
  </footer>
</template>

<script setup>
import { router } from '@inertiajs/vue3'

// Owner's exact 18 Oct 2026 footer nav/link map (CLAUDE.md "Front-end flow clarifications").
// Items with a real destination today route there; items the owner explicitly said to "keep
// the tab" without a build yet render as inert (no fake link to a page that doesn't exist).
const ourProducts = [
  { label: 'Buy Properties', href: '/properties' },
  { label: 'Sell Properties', href: '/sell' },
  { label: 'Lease Properties', href: null },
  { label: 'Agent and Brokers', href: '/resources/broker' },
  { label: 'Become an Affiliate', href: null },
  { label: 'Restructured Sale', href: null },
  { label: 'Divest Part of a Property', href: null },
]
const aboutUs = [
  { label: 'What We Do', href: '/dashboard' },
  { label: 'Our Team', href: null },
  { label: 'Our Partners', href: null },
]
const resources = [
  { label: 'How It Works', href: null },
  { label: 'Portfolio Investments', href: null },
  { label: 'Learning Centre', href: '/faq' },
  { label: 'Financing', href: null },
  { label: 'Bring Your Own Property', href: '/sell' },
  { label: 'Fund Partners', href: null },
  { label: 'FAQs', href: '/faq' },
]
const services = [
  { label: 'Legals', href: '/resources/legal' },
  { label: 'Property Loans', href: null },
  { label: 'Agent / Brokers', href: '/resources/broker' },
  { label: 'Lease', href: null },
  { label: 'Valuation', href: '/resources/finance' },
  { label: 'Innovative Financing', href: '/dashboard' },
]

const year = new Date().getFullYear()

function go(href) {
  if (href) router.visit(href)
}
</script>

<style scoped>
.site-footer {
  border-top: 1px solid #1a1a1a;
  margin-top: 40px;
  padding: 32px 20px 24px;
  background: #0a0a0a;
}
.footer-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 24px 16px;
  max-width: 1100px;
  margin: 0 auto;
}
@media (min-width: 720px) {
  .footer-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
.footer-col { display: flex; flex-direction: column; gap: 8px; }
.footer-heading {
  font-size: 10px;
  font-weight: 700;
  color: #00f5d4;
  letter-spacing: .08em;
  text-transform: uppercase;
  margin-bottom: 4px;
}
.footer-link {
  font-size: 12px;
  color: #aaa;
  cursor: pointer;
  width: fit-content;
}
.footer-link:hover { color: #00f5d4; }
.footer-link.inert {
  color: #444;
  cursor: default;
}
.footer-link.inert:hover { color: #444; }
.footer-bottom {
  max-width: 1100px;
  margin: 28px auto 0;
  padding-top: 16px;
  border-top: 1px solid #1a1a1a;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.footer-logo { font-size: 13px; font-weight: 900; color: #fff; }
.footer-logo em { font-style: normal; color: #00f5d4; }
.footer-copy { font-size: 10px; color: #555; }
</style>
