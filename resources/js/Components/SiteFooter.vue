<template>
  <footer class="site-footer">
    <!-- photo band that fades into the footer -->
    <div class="footer-photo" aria-hidden="true">
      <img src="/images/home/mumbai.webp" alt="" loading="lazy" />
    </div>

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

    <Transition name="totop">
      <button v-if="showTop" class="to-top" aria-label="Back to top" title="Back to top" @click="toTop">
        <i class="bi bi-chevron-up"></i>
      </button>
    </Transition>
  </footer>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { router } from '@inertiajs/vue3'

// Round "back to top" button, shown once the visitor has scrolled down a bit.
const showTop = ref(false)
const onScroll = () => { showTop.value = window.scrollY > 600 }
onMounted(() => { window.addEventListener('scroll', onScroll, { passive: true }); onScroll() })
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
function toTop() {
  const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches
  window.scrollTo({ top: 0, behavior: smooth ? 'smooth' : 'auto' })
}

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
/* 20 Dec 2026 restyle: original navy footer under a photo band that blends in from the page
   at the top and into the navy at the bottom (all text, links and social accounts unchanged). */
.site-footer {
  --ft-bg: var(--brand-navy); --ft-ink: #ffffff; --ft-muted: #cbd5e1; --ft-line: rgba(255, 255, 255, .12);
  position: relative; margin-top: 64px; background: var(--ft-bg); color: var(--ft-muted);
}

.footer-photo { position: relative; height: clamp(200px, 28vw, 380px); overflow: hidden; background: var(--bg); }
.footer-photo img { width: 100%; height: 100%; object-fit: cover; object-position: center 60%; display: block; }
.footer-photo::after {
  content: ''; position: absolute; inset: 0;
  background:
    linear-gradient(to bottom, var(--bg) 0%, rgba(246,248,251,.6) 14%, rgba(246,248,251,0) 34%),
    linear-gradient(to bottom, rgba(11,31,51,0) 50%, rgba(11,31,51,.55) 76%, var(--ft-bg) 100%);
}

.footer-inner {
  max-width: 1280px; margin: 0 auto; padding: 24px 32px 40px;
  display: grid; grid-template-columns: 1.7fr repeat(4, minmax(0, 1fr)); gap: 36px;
}

.fb-logo { display: flex; flex-direction: column; align-items: flex-start; gap: 10px; }
.fb-logo img { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; background: #fff; box-shadow: 0 0 0 3px rgba(255,255,255,.14); }
.fb-logo span { font-family: var(--font-serif); font-size: 22px; font-weight: 700; color: var(--ft-ink); letter-spacing: -.01em; }
.fb-logo em { font-style: normal; color: #2dd4bf; }
.fb-tag { color: var(--ft-muted); font-size: 16px; line-height: 1.7; margin: 16px 0 22px; max-width: 360px; }

/* outline circles that fill with each brand's colour on hover */
.social-row { display: flex; flex-wrap: wrap; gap: 8px; }
.social-icon {
  --brand: var(--ft-ink);
  width: 38px; height: 38px; border-radius: 50%;
  border: 1.5px solid var(--ft-ink); color: var(--ft-ink); background: transparent;
  display: inline-flex; align-items: center; justify-content: center; font-size: 16px;
  text-decoration: none !important;
  transition: background .25s ease, border-color .25s ease, color .25s ease, transform .25s ease, box-shadow .25s ease;
}
.social-icon:hover {
  background: var(--brand); border-color: var(--brand); color: #fff; transform: translateY(-3px);
  box-shadow: 0 8px 18px -6px color-mix(in srgb, var(--brand) 60%, transparent);
}
.social-icon.facebook { --brand: #1877f2; }
.social-icon.instagram { --brand: #d62976; }
.social-icon.instagram:hover { background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285aeb 90%); }
.social-icon.youtube { --brand: #ff0000; }
.social-icon.x { --brand: #000000; }
.social-icon.blog { --brand: #21759b; }
.social-icon.email { --brand: #ea4335; }

.footer-col { display: flex; flex-direction: column; gap: 14px; }
.footer-heading {
  font-family: var(--font-serif); font-size: 22px; font-weight: 700;
  color: var(--ft-ink); letter-spacing: -.01em; margin-bottom: 6px;
}
.footer-link {
  font-size: 16px; color: var(--ft-muted); cursor: pointer; width: fit-content; text-decoration: none !important;
  background: linear-gradient(currentColor, currentColor) left 100% / 0 1px no-repeat;
  transition: color .2s ease, background-size .3s ease;
}
.footer-link:hover { color: var(--ft-ink); background-size: 100% 1px; }
.footer-link .bi { font-size: 10px; margin-left: 3px; display: inline-block; transition: transform .2s ease; }
.footer-dropdown:hover .footer-link .bi { transform: rotate(180deg); }
.footer-link.inert { color: #64748b; cursor: default; background: none; }

.footer-dropdown { position: relative; width: fit-content; }
@media (min-width: 761px) { .footer-dropdown .footer-link { white-space: nowrap; } }
.footer-dropdown-menu {
  display: none; position: absolute; bottom: 100%; left: 0; z-index: 10;
  flex-direction: column; min-width: 200px; padding: 6px; margin-bottom: 8px;
  background: #fff; border: 1px solid var(--border); border-radius: 14px; box-shadow: 0 18px 40px -16px rgba(0,0,0,.45);
}
.footer-dropdown:hover .footer-dropdown-menu { display: flex; }
.footer-dropdown-menu a { font-size: 14px; color: var(--brand-navy); padding: 9px 12px; border-radius: 10px; cursor: pointer; white-space: nowrap; text-decoration: none !important; }
.footer-dropdown-menu a:hover { background: var(--surface-2); color: var(--primary-text); }

.footer-bottom {
  max-width: 1280px; margin: 0 auto; padding: 20px 32px 30px;
  border-top: 1px solid var(--ft-line);
  display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap;
  font-size: 14px; color: var(--ft-muted);
}
.fb-links { display: flex; gap: 22px; }
.fb-links a { color: var(--ft-muted); cursor: pointer; text-decoration: none !important; transition: color .2s; }
.fb-links a:hover { color: var(--ft-ink); }

/* round back-to-top button */
.to-top {
  position: fixed; right: 28px; bottom: 28px; z-index: 40;
  width: 54px; height: 54px; border-radius: 50%; border: none; cursor: pointer;
  background: var(--primary); color: #fff; font-size: 18px;
  display: inline-flex; align-items: center; justify-content: center;
  box-shadow: 0 12px 28px -10px rgba(11,31,51,.55); transition: transform .25s ease, background .25s ease;
}
.to-top:hover { background: #0d5f58; transform: translateY(-3px); }
.to-top .bi { transition: transform .25s ease; }
.to-top:hover .bi { transform: translateY(-2px); }
.totop-enter-active, .totop-leave-active { transition: opacity .25s ease, transform .25s ease; }
.totop-enter-from, .totop-leave-to { opacity: 0; transform: translateY(12px) scale(.9); }

@media (max-width: 1100px) {
  .footer-inner { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .footer-brand { grid-column: 1 / -1; }
}
@media (max-width: 760px) {
  .footer-inner { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 16px 20px 28px; gap: 32px 20px; }
  .footer-heading { font-size: 19px; }
  .footer-link { font-size: 15px; }
  .footer-bottom { padding: 18px 20px 26px; }
  .to-top { right: 16px; bottom: 16px; width: 46px; height: 46px; }
}
@media (prefers-reduced-motion: reduce) {
  .social-icon, .footer-link, .to-top, .to-top .bi { transition: none; }
}
</style>
