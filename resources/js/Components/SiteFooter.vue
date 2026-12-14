<template>
  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-brand">
        <div class="fb-logo">
          <img src="/images/logo.jpg" alt="" />
          <span>We<em>Grow</em>Togetherr</span>
        </div>
        <p class="fb-tag">Fractional property co-ownership for India. Choose the property, choose your partners, agree the rules before you buy.</p>
        <div class="social-row">
          <a
            v-for="item in social"
            :key="item.label"
            :class="['social-icon', item.key]"
            :href="item.href"
            :target="item.label === 'Contact Us' ? undefined : '_blank'"
            :rel="item.label === 'Contact Us' ? undefined : 'noopener'"
            :title="item.label"
            :aria-label="item.label"
          ><i :class="['bi', item.icon]"></i></a>
        </div>
      </div>

      <div v-for="col in columns" :key="col.heading" class="footer-col">
        <div class="footer-heading">{{ col.heading }}</div>
        <template v-for="item in col.items" :key="item.label">
          <div v-if="item.dropdown" class="footer-dropdown">
            <a class="footer-link">{{ item.label }} <i class="bi bi-chevron-up"></i></a>
            <div class="footer-dropdown-menu">
              <a v-for="d in item.dropdown" :key="d.label" @click="go(d.href)">{{ d.label }}</a>
            </div>
          </div>
          <a v-else :class="['footer-link', { inert: !item.href }]" @click="go(item.href)">{{ item.label }}</a>
        </template>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; {{ year }} WeGrowTogetherr. All rights reserved.</span>
      <span class="fb-links">
        <a @click="go('/about-us')">About</a>
        <a @click="go('/faq')">FAQ</a>
        <a @click="go('/contact')">Contact</a>
      </span>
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
  { label: 'What We Do', href: '/faq/general' },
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
// 9 Dec 2026 -- icons now come from the Bootstrap Icons font (bundled locally via npm).
const social = [
  {
    key: 'facebook', label: 'Facebook', href: 'https://www.facebook.com/WeGrowTogetherr',
    icon: 'bi-facebook',
  },
  {
    key: 'instagram', label: 'Instagram', href: 'https://www.instagram.com/wegrowtogetherr/?hl=en',
    icon: 'bi-instagram',
  },
  {
    key: 'youtube', label: 'YouTube', href: 'https://www.youtube.com/@prasingh6318',
    icon: 'bi-youtube',
  },
  {
    key: 'x', label: 'X', href: 'https://x.com/WeGrowTogetherr',
    icon: 'bi-twitter-x',
  },
  {
    key: 'blog', label: 'Blog', href: 'https://15.252.22.135/wp-admin',
    icon: 'bi-journal-text',
  },
  {
    key: 'email', label: 'Contact Us', href: 'mailto:ContactUs@WeGrowTogetherr.com',
    icon: 'bi-envelope',
  },
]

const columns = [
  { heading: 'Our Products', items: ourProducts },
  { heading: 'About Us', items: aboutUs },
  { heading: 'Resources', items: resources },
  { heading: 'Services', items: services },
]

const year = new Date().getFullYear()

function go(href) {
  if (href) router.visit(href)
}
</script>

<style scoped>
.site-footer { background: var(--brand-navy); color: #cbd5e1; margin-top: 64px; }
.footer-inner {
  max-width: 1280px; margin: 0 auto; padding: 48px 24px 32px;
  display: grid; grid-template-columns: 1.4fr repeat(4, minmax(0, 1fr)); gap: 32px;
}
.fb-logo { display: flex; align-items: center; gap: 10px; }
.fb-logo img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
.fb-logo span { font-size: 17px; font-weight: 700; color: #fff; letter-spacing: -.02em; }
.fb-logo em { font-style: normal; color: #5eead4; }
.fb-tag { color: #94a3b8; font-size: 14px; line-height: 1.6; margin: 14px 0 18px; max-width: 300px; }
.social-row { display: flex; flex-wrap: wrap; gap: 10px; }
/* Each icon sits on its own brand colour; hover lifts it with a matching glow. */
.social-icon {
  --brand: #475569;
  width: 38px; height: 38px; border-radius: 50%;
  background: var(--brand); color: #fff;
  display: inline-flex; align-items: center; justify-content: center; font-size: 17px;
  text-decoration: none !important;
  transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
}
.social-icon:hover { color: #fff; transform: translateY(-3px) scale(1.08); box-shadow: 0 6px 16px color-mix(in srgb, var(--brand) 55%, transparent); filter: brightness(1.08); }
.social-icon.facebook { --brand: #1877f2; }
.social-icon.instagram { --brand: #d62976; background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285aeb 90%); }
.social-icon.youtube { --brand: #ff0000; }
/* X's brand colour is black; a thin ring keeps it visible on the navy footer. */
.social-icon.x { --brand: #000000; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .25); }
.social-icon.x:hover { box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .4), 0 6px 16px rgba(0, 0, 0, .5); }
.social-icon.blog { --brand: #21759b; } /* WordPress blue -- the blog runs on WordPress */
.social-icon.email { --brand: #ea4335; } /* Gmail red -- the contact address is Gmail */

.footer-col { display: flex; flex-direction: column; gap: 10px; }
.footer-heading { font-size: 13px; font-weight: 600; color: #fff; margin-bottom: 4px; }
.footer-link { font-size: 14px; color: #94a3b8; cursor: pointer; width: fit-content; text-decoration: none !important; }
.footer-link:hover { color: #fff; }
.footer-link .bi { font-size: 10px; margin-left: 2px; }
.footer-link.inert { color: #475569; cursor: default; }

.footer-dropdown { position: relative; width: fit-content; }
.footer-dropdown-menu {
  display: none; position: absolute; bottom: 100%; left: 0; z-index: 10;
  flex-direction: column; min-width: 190px; padding: 6px; margin-bottom: 6px;
  background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-lg);
}
.footer-dropdown:hover .footer-dropdown-menu { display: flex; }
.footer-dropdown-menu a { font-size: 14px; color: var(--text); padding: 8px 10px; border-radius: var(--radius-sm); cursor: pointer; white-space: nowrap; text-decoration: none !important; }
.footer-dropdown-menu a:hover { background: var(--surface-2); color: var(--primary-text); }

.footer-bottom {
  max-width: 1280px; margin: 0 auto; padding: 18px 24px 28px;
  border-top: 1px solid rgba(255, 255, 255, .1);
  display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap;
  font-size: 13px; color: #64748b;
}
.fb-links { display: flex; gap: 20px; }
.fb-links a { color: #94a3b8; cursor: pointer; }
.fb-links a:hover { color: #fff; text-decoration: none; }

@media (max-width: 1000px) { .footer-inner { grid-template-columns: repeat(3, minmax(0, 1fr)); } .footer-brand { grid-column: 1 / -1; } }
@media (max-width: 620px) { .footer-inner { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 36px 16px 24px; } }
</style>
