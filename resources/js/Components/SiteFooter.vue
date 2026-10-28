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
           since these leave the app entirely. Corrected same day (ii): tappable icon tiles,
           not a text-link list -- the name is still readable via the native title tooltip. -->
      <div class="footer-col">
        <div class="footer-heading">Connect With Us</div>
        <div class="social-row">
          <a
            v-for="item in social"
            :key="item.label"
            class="social-icon"
            :href="item.href"
            :target="item.label === 'Contact Us' ? undefined : '_blank'"
            :rel="item.label === 'Contact Us' ? undefined : 'noopener'"
            :title="item.label"
            :aria-label="item.label"
            v-html="item.svg"
          ></a>
        </div>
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
  { label: 'Divest Part of a Property', href: '/divest/new' },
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
// 28 Oct 2026 -- the owner's own real social-site links, given directly, verbatim. Hand-drawn
// minimal glyphs (no external icon font/CDN -- same local-asset convention this app already
// uses, e.g. StepsToGrowDeck's own SVG illustrations), 0 0 24 24 viewBox, currentColor fill/
// stroke so they pick up .social-icon's own color/hover styling.
const social = [
  {
    label: 'Facebook', href: 'https://www.facebook.com/WeGrowTogetherr',
    svg: '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M13.5 21v-7.5h2.5l.4-3H13.5V8.5c0-.87.24-1.46 1.49-1.46H16.5V4.35C16.22 4.31 15.27 4.23 14.16 4.23c-2.32 0-3.91 1.42-3.91 4.02V10.5H7.75v3H10.25V21h3.25z"/></svg>',
  },
  {
    label: 'Instagram', href: 'https://www.instagram.com/wegrowtogetherr/?hl=en',
    svg: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor" stroke="none"/></svg>',
  },
  {
    label: 'YouTube', href: 'https://www.youtube.com/@prasingh6318',
    svg: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10.3 9.3v5.4l5-2.7z" fill="currentColor" stroke="none"/></svg>',
  },
  {
    label: 'X', href: 'https://x.com/WeGrowTogetherr',
    svg: '<svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor"><path d="M18.3 3h3l-6.6 7.6L22.5 21h-6.1l-4.8-6.3L6.1 21H3.1l7.1-8.1L2 3h6.3l4.3 5.8zM17.2 19.2h1.7L7.9 4.7H6.1z"/></svg>',
  },
  {
    label: 'Blog', href: 'https://15.252.22.135/wp-admin',
    svg: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5V4.5A1 1 0 0 1 5 3.5h14a1 1 0 0 1 1 1v15a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>',
  },
  {
    label: 'Contact Us', href: 'mailto:realpra59@gmail.com',
    svg: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5.5" width="18" height="13" rx="2.2"/><path d="M4 6.5l8 6.5 8-6.5"/></svg>',
  },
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
.social-row { display: flex; flex-wrap: wrap; gap: 10px; }
.social-icon {
  width: 36px; height: 36px; border-radius: 50%; background: #111; border: 1px solid #1e1e1e;
  color: #aaa; display: flex; align-items: center; justify-content: center; cursor: pointer;
}
.social-icon:hover { color: #00f5d4; border-color: #00f5d4; }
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
