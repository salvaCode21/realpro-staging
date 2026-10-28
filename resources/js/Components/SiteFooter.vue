<template>
  <footer class="site-footer">
    <div class="footer-grid">
      <div class="footer-col">
        <div class="footer-heading">Our Products</div>
        <template v-for="item in ourProducts" :key="item.label">
          <div v-if="item.dropdown" class="footer-dropdown">
            <a class="footer-link">{{ item.label }} ▾</a>
            <div class="footer-dropdown-menu">
              <a v-for="d in item.dropdown" :key="d.label" @click="go(d.href)">{{ d.label }}</a>
            </div>
          </div>
          <a v-else :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">{{ item.label }}</a>
        </template>
      </div>
      <div class="footer-col">
        <div class="footer-heading">About Us</div>
        <template v-for="item in aboutUs" :key="item.label">
          <div v-if="item.dropdown" class="footer-dropdown">
            <a class="footer-link">{{ item.label }} ▾</a>
            <div class="footer-dropdown-menu">
              <a v-for="d in item.dropdown" :key="d.label" @click="go(d.href)">{{ d.label }}</a>
            </div>
          </div>
          <a v-else :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">{{ item.label }}</a>
        </template>
      </div>
      <div class="footer-col">
        <div class="footer-heading">Resources</div>
        <template v-for="item in resources" :key="item.label">
          <div v-if="item.dropdown" class="footer-dropdown">
            <a class="footer-link">{{ item.label }} ▾</a>
            <div class="footer-dropdown-menu">
              <a v-for="d in item.dropdown" :key="d.label" @click="go(d.href)">{{ d.label }}</a>
            </div>
          </div>
          <a v-else :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">{{ item.label }}</a>
        </template>
      </div>
      <div class="footer-col">
        <div class="footer-heading">Services</div>
        <a v-for="item in services" :key="item.label" :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">
          {{ item.label }}
        </a>
      </div>
      <!-- 28 Oct 2026, owner's own link list: a 5th column, right of Services, for the real
           project social links + Contact Us. External links -- real <a> tags, not router.visit,
           since these leave the app entirely. -->
      <div class="footer-col">
        <div class="footer-heading">Connect With Us</div>
        <a v-for="item in social" :key="item.label" class="footer-link" :href="item.href" target="_blank" rel="noopener">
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

// Owner's original 18 Oct 2026 footer nav/link map, fully re-wired 23 Oct 2026 per items
// 16-20 of the owner's itemized batch -- every item now live, per that exact instruction set.
// Items with a `dropdown` render as a hover menu (same pattern as the top-nav Services/More
// dropdowns), per the owner's own "shall show scroll options... when the cursor hovers over
// it" wording for several of these.
const provider4 = [
  { label: 'Developers', href: '/resources/developer' },
  { label: 'Channel Partners', href: '/resources/channel-partner' },
  { label: 'Financial Funds', href: '/resources/financial-fund' },
  { label: 'Financial Institutions', href: '/resources/financial-institution' },
]
const services3 = [
  { label: 'Legal Agents', href: '/resources/legal' },
  { label: 'Brokers & Agents', href: '/resources/broker' },
  { label: 'Finance Agent', href: '/resources/finance' },
]

const ourProducts = [
  { label: 'Buy Properties', href: '/properties' },
  { label: 'Sell Properties', href: '/sell/new' },
  { label: 'Lease Properties', href: '/lease/new' },
  { label: 'Agent and Brokers', href: '/resources/broker' },
  { label: 'Become an Affiliate', dropdown: provider4 },
  { label: 'Restructured Sale', href: '/sell/new' },
  { label: 'Divest Part of a Property', href: '/sell/new' },
]
const aboutUs = [
  { label: 'What We Do', href: '/faq/what-is-unique' },
  { label: 'Our Team', dropdown: services3 },
  { label: 'Our Partners', dropdown: provider4 },
]
const resources = [
  { label: 'How It Works', href: '/faq/general' },
  { label: 'Portfolio Investments', href: '/faq/finance' },
  { label: 'Learning Centre', href: '/faq' },
  { label: 'Financing', href: '/resources/financial-fund' },
  // Corrected 23 Oct 2026, owner's direct clarification: "Bring Your Own Property" is for two
  // purposes only -- Sell or Lease -- not a 3-way Invest/Buy/Lease split.
  { label: 'Bring Your Own Property', dropdown: [
    { label: 'Sell', href: '/sell/new' },
    { label: 'Lease', href: '/lease/new' },
  ] },
  { label: 'Fund Partners', dropdown: [
    { label: 'Financial Funds', href: '/resources/financial-fund' },
    { label: 'Financial Institutions', href: '/resources/financial-institution' },
  ] },
  { label: 'FAQs', href: '/faq' },
]
const services = [
  { label: 'Legals', href: '/resources/legal' },
  { label: 'Property Loans', href: '/resources/finance' },
  { label: 'Agent / Brokers', href: '/resources/broker' },
  { label: 'Lease', href: '/lease/new' },
  { label: 'Valuation', href: '/resources/finance' },
  { label: 'Innovative Financing', href: '/resources/finance' },
]
// 28 Oct 2026 -- the owner's own real social-site links, given directly, verbatim.
const social = [
  { label: 'Facebook', href: 'https://www.facebook.com/WeGrowTogetherr' },
  { label: 'Instagram', href: 'https://www.instagram.com/wegrowtogetherr/?hl=en' },
  { label: 'YouTube', href: 'https://www.youtube.com/@prasingh6318' },
  { label: 'X', href: 'https://x.com/WeGrowTogetherr' },
  { label: 'Blog', href: 'https://15.252.22.135/wp-admin' },
  { label: 'Contact Us', href: 'mailto:realpra59@gmail.com' },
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
  max-width: 1200px;
  margin: 0 auto;
}
@media (min-width: 720px) {
  .footer-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (min-width: 1000px) {
  .footer-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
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
.footer-dropdown { position: relative; width: fit-content; }
.footer-dropdown-menu { display: none; position: absolute; bottom: 100%; left: 0; background: #111; border: 1px solid #1e1e1e; border-radius: 8px; padding: 6px; min-width: 170px; flex-direction: column; z-index: 10; margin-bottom: 4px; }
.footer-dropdown:hover .footer-dropdown-menu { display: flex; }
.footer-dropdown-menu a { font-size: 12px; color: #aaa; padding: 7px 10px; border-radius: 6px; cursor: pointer; white-space: nowrap; }
.footer-dropdown-menu a:hover { background: #1a1a1a; color: #00f5d4; }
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
