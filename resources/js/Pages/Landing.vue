<template>
  <div class="landing">
    <!-- Nav -->
    <nav class="nav">
      <div class="nav-inner">
        <div class="brand" @click="router.visit('/')">
          <img src="/images/logo.jpg" alt="WeGrowTogetherr" class="brand-logo" />
          <span class="brand-name">We<em>Grow</em>Togetherr</span>
        </div>
        <div class="nav-links">
          <!-- 25 Oct 2026: Invest/Sell/Lease retired as separate top-row tabs -- replaced by
               one consolidated entry point, the "Create Your Growth Story" product chooser,
               which lists all the ways to use the platform (including these three) as cards.
               Styled as a filled pill (not a plain nav-link) since it's replacing what were
               effectively the site's primary CTAs -- reuses the existing .btn-nav-cta class,
               same prominent treatment "Get Started"/"My Dashboard" already use. -->
          <a class="btn-nav-cta" @click="router.visit('/create-your-growth-story')">Create Your Growth Story</a>
          <div class="nav-dropdown">
            <a class="nav-link">Services ▾</a>
            <div class="nav-dropdown-menu">
              <a @click="router.visit('/resources/broker')">Brokers & Agents</a>
              <a @click="router.visit('/resources/legal')">Legal Agents</a>
              <a @click="router.visit('/resources/finance')">Finance Agent</a>
            </div>
          </div>
          <!-- "More ▾" -- 4 new provider types, built the same format as Services above. -->
          <div class="nav-dropdown">
            <a class="nav-link">More ▾</a>
            <div class="nav-dropdown-menu">
              <a @click="router.visit('/resources/developer')">Developers</a>
              <a @click="router.visit('/resources/channel-partner')">Channel Partners</a>
              <a @click="router.visit('/resources/financial-fund')">Financial Funds</a>
              <a @click="router.visit('/resources/financial-institution')">Financial Institutions</a>
            </div>
          </div>
        </div>
        <div class="nav-links right">
          <a class="nav-link" @click="router.visit('/about-us')">About Us</a>
          <a class="nav-link" @click="router.visit('/faq/what-is-unique')">What Is Unique</a>
          <a class="nav-link" @click="router.visit('/faq')">FAQ</a>
        </div>
        <div class="nav-actions">
          <template v-if="isAuthed">
            <button class="btn-nav-cta" @click="router.visit('/dashboard')">My Dashboard →</button>
          </template>
          <template v-else>
            <a class="nav-link" @click="router.visit('/login')">Login</a>
            <!-- "Get Started" TAB -- corrected 23 Oct 2026 (owner's item 3): the real Sorting
                 Properties page, not an in-page scroll. That page itself links back to this
                 page's own "Why Invest" section (Browse.vue's own back-link). -->
            <a class="btn-nav-cta" @click="router.visit('/properties')">Get Started</a>
          </template>
        </div>
      </div>
    </nav>

    <!-- Hero -->
    <section class="hero" :style="{ backgroundImage: `url(/images/hero-banner.webp)` }">
      <div class="hero-scrim"></div>
      <div class="hero-inner">
        <div class="hero-text">
          <div class="hero-headline">{{ content.hero?.headline_main }} <em>{{ content.hero?.headline_accent }}</em></div>
        </div>
        <div class="hero-right">
          <div class="hero-tagline">{{ content.hero?.right_tagline }}</div>
          <div class="hero-right-ctas">
            <button class="btn-hero-primary" @click="router.visit(isAuthed ? '/dashboard' : '/create-your-growth-story')">{{ isAuthed ? 'Go to My Dashboard' : content.hero?.get_started_label }}</button>
            <button class="btn-hero-invest" @click="router.visit('/properties')">{{ content.hero?.invest_label }}</button>
          </div>
        </div>
      </div>
    </section>

    <!-- Right Partners Hero -- inserted 27 Oct 2026, just below the banner photo and before
         "Why invest through WeGrowTogetherr", per the owner's own content/layout review. The
         hero's own left-side "Learn More About Co-Investing" button (above) was removed --
         it now lives inside this block instead. -->
    <RightPartnersHero :content="content" />

    <!-- Why section -->
    <section id="why" class="why">
      <div class="why-inner">
        <div class="why-title">{{ content.why_invest?.title }}</div>
        <div class="why-grid">
          <div v-for="n in 4" :key="n" class="why-card">
            <div class="why-icon">{{ content.why_invest?.[`card_${n}_icon`] }}</div>
            <div class="why-card-title">{{ content.why_invest?.[`card_${n}_title`] }}</div>
            <div class="why-card-text">{{ content.why_invest?.[`card_${n}_text`] }}</div>
            <a :class="['why-learn-more', { inert: !whyCardLinks[n - 1] }]" @click="whyCardLinks[n - 1] && router.visit(whyCardLinks[n - 1])">{{ content.why_invest?.[`card_${n}_learn_more`] || 'Learn More →' }}</a>
          </div>
        </div>
        <button class="btn-join" @click="router.visit(joinCta.href)">{{ joinCta.label }}</button>
      </div>
    </section>

    <!-- Let's explore -->
    <section id="explore" class="explore">
      <div class="explore-inner">
        <div class="section-title">Let's explore <em>WeGrowTogetherr</em></div>
        <div class="explore-grid">
          <div v-for="e in explore" :key="e.label" class="explore-item">
            <div class="explore-circle" :class="{ inert: !e.href }">
              <span>{{ e.label }}</span>
            </div>
            <button :class="['btn-explore', { inert: !e.href }]" @click="exploreClick(e.href)">{{ e.cta }}</button>
          </div>
        </div>
      </div>
    </section>

    <!-- Seven steps carousel -->
    <section id="seven-steps" class="steps-section">
      <div class="props-inner">
        <div class="section-title">{{ content.seven_steps?.heading }}</div>
        <div class="steps-carousel">
          <button class="step-arrow" @click="prevStep">‹</button>
          <div class="step-left">
            <div class="step-num">Step {{ stepIndex }}</div>
            <div class="step-sub">{{ content.seven_steps?.[`step_${stepIndex}_sub`] }}</div>
          </div>
          <div class="step-photo">🧗</div>
          <div class="step-right">{{ content.seven_steps?.[`step_${stepIndex}_caption`] }}</div>
          <button class="step-arrow" @click="nextStep">›</button>
        </div>
        <div class="step-dots">
          <span v-for="n in 7" :key="n" :class="['dot', { active: n === stepIndex }]" @click="stepIndex = n"></span>
        </div>
        <button class="btn-join" @click="router.visit(joinCta.href)">{{ joinCta.label }}</button>
      </div>
    </section>

    <!-- Featured Properties -- restructured 22 Oct 2026 per the owner's own link table: one
         row heading, 4 verticals (Commercial/Residential/New/Hot Properties), one real
         property shown below each. "View all properties" -> the sorted/filtered list. -->
    <section id="featured-properties" class="props-section">
      <div class="props-inner">
        <div class="section-title">Featured Properties</div>
        <div class="verticals-row">
          <div v-for="v in verticalsList" :key="v.key" class="vertical-col">
            <div class="vertical-heading">{{ v.label }}</div>
            <div v-if="v.property" class="prop-card" @click="router.visit(`/properties/${v.property.id}`)">
              <div class="prop-photo">
                <span>{{ v.property.property_type === 'commercial' ? '🏢' : '🏠' }}</span>
                <div class="prop-badge">{{ v.property.property_type }}</div>
              </div>
              <div class="prop-body">
                <div class="prop-loc">{{ v.property.city }}</div>
                <div class="prop-price" v-if="v.property.expected_price_lacs">₹{{ v.property.expected_price_lacs }}L</div>
                <div class="prop-status">{{ v.property.status_label }}</div>
                <div class="prop-rating" v-if="v.property.admin_rating">★ {{ v.property.admin_rating }}</div>
              </div>
            </div>
            <div v-else class="prop-card-empty">No {{ v.label.toLowerCase() }} listing yet</div>
          </div>
        </div>
        <button class="btn-view-all" @click="router.visit('/properties?filter=voting_started&sort=bid_desc')">View All Properties</button>
      </div>
    </section>

    <!-- How we're different -->
    <section class="different">
      <div class="different-inner">
        <div class="section-title">{{ content.how_different?.title }}</div>
        <div class="different-grid">
          <div v-for="n in 4" :key="n" class="why-card">
            <div class="why-icon">{{ content.how_different?.[`card_${n}_icon`] }}</div>
            <div class="why-card-title">{{ content.how_different?.[`card_${n}_title`] }}</div>
            <div class="why-card-text">{{ content.how_different?.[`card_${n}_text`] }}</div>
          </div>
        </div>
        <div class="different-ctas">
          <!-- Item 11, 23 Oct 2026: the real Sorting Properties page, not a pre-filtered view. -->
          <button class="btn-explore" @click="router.visit('/properties')">{{ content.how_different?.buy_invest_label }}</button>
          <button class="btn-explore" @click="router.visit('/sell/new')">{{ content.how_different?.sell_label }}</button>
          <!-- Item 13, 23 Oct 2026: made live -- same Services dropdown as the top nav. -->
          <div class="nav-dropdown center">
            <button class="btn-explore">{{ content.how_different?.service_label }} ▾</button>
            <div class="nav-dropdown-menu">
              <a @click="router.visit('/resources/broker')">Brokers & Agents</a>
              <a @click="router.visit('/resources/legal')">Legal Agents</a>
              <a @click="router.visit('/resources/finance')">Finance Agent</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Residential Properties (2nd row, reusing the same real data) -->
    <section v-if="properties.length > 4" class="props-section alt">
      <div class="props-inner">
        <div class="section-title">More Properties</div>
        <div class="props-row">
          <div v-for="p in properties.slice(4, 8)" :key="p.id" class="prop-card" @click="router.visit(`/properties/${p.id}`)">
            <div class="prop-photo">
              <span>{{ p.property_type === 'commercial' ? '🏢' : '🏠' }}</span>
              <div class="prop-badge">{{ p.property_type }}</div>
            </div>
            <div class="prop-body">
              <div class="prop-loc">{{ p.city }}</div>
              <div class="prop-price" v-if="p.expected_price_lacs">₹{{ p.expected_price_lacs }}L</div>
              <div class="prop-status">{{ p.status_label }}</div>
              <div class="prop-rating" v-if="p.admin_rating">★ {{ p.admin_rating }}</div>
            </div>
          </div>
        </div>
        <button class="btn-view-all" @click="router.visit('/properties')">View All Properties</button>
      </div>
    </section>

    <!-- Income / Growth / Services 3-box row -->
    <section class="igs-section">
      <div class="igs-grid">
        <div class="igs-box">
          <div class="igs-title">{{ content.income_growth_services?.box_1_title }}</div>
          <!-- Item 14, 23 Oct 2026: lands on the real Sorting page with its own "More: On
               Lease" quick-filter applied (not the landing page's separate filter param). -->
          <button class="btn-explore" @click="router.visit('/properties?more=on_lease')">{{ content.income_growth_services?.box_1_cta }}</button>
        </div>
        <div class="igs-box">
          <div class="igs-title">{{ content.income_growth_services?.box_2_title }}</div>
          <!-- Item 15, 23 Oct 2026: owner's literal spec is Location all / Price all / More
               "all" -- i.e. the plain unfiltered Sorting page, not the previous near_possession
               filter. -->
          <button class="btn-explore" @click="router.visit('/properties')">{{ content.income_growth_services?.box_2_cta }}</button>
        </div>
        <div class="igs-box">
          <div class="igs-title">{{ content.income_growth_services?.box_3_title }}</div>
          <div class="nav-dropdown center">
            <button class="btn-explore">{{ content.income_growth_services?.box_3_cta }} ▾</button>
            <div class="nav-dropdown-menu">
              <a @click="router.visit('/resources/broker')">Brokers & Agents</a>
              <a @click="router.visit('/resources/legal')">Legal Agents</a>
              <a @click="router.visit('/resources/finance')">Finance Agent</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Testimonials -->
    <section class="testimonials">
      <div class="props-inner">
        <div class="section-title">{{ content.testimonials?.heading }}</div>
        <div v-if="testimonials.length" class="testimonial-grid">
          <div v-for="t in testimonials" :key="t.id" class="testimonial-card">
            <div class="t-row t-identity">
              <div class="t-avatar">{{ (t.reviewer_name || '?')[0] }}</div>
              <div>
                <div class="t-name">{{ t.reviewer_name }}</div>
                <div class="t-loc" v-if="t.reviewer_location">{{ t.reviewer_location }}</div>
              </div>
            </div>
            <div class="t-row t-stars">{{ '★'.repeat(t.rating) }}{{ '☆'.repeat(5 - t.rating) }}</div>
            <div class="t-row t-heading">{{ t.heading }}</div>
            <div class="t-row t-text" :class="{ expanded: expanded[t.id] }">{{ t.body_text }}</div>
            <a class="t-continue" @click="expanded[t.id] = !expanded[t.id]">{{ expanded[t.id] ? 'Show Less' : 'Continue Reading' }}</a>
          </div>
        </div>
        <div v-else class="testimonial-placeholder">
          Real member testimonials will appear here once added by admin.
          Not faked with placeholder names/quotes — flagged for the owner rather than invented.
        </div>
        <!-- Item 15 (Client Testimonials), 23 Oct 2026: this one Join Us scrolls back to
             "Let's Explore WeGrowTogetherr" instead of the register/dashboard destination
             every other Join Us button uses. -->
        <button class="btn-join" @click="scrollToExplore">Join Us</button>
      </div>
    </section>

    <!-- New projects by city -->
    <div v-if="cities.length" class="cities-strip">
      <span v-for="(c, i) in cities" :key="c">New Projects in {{ c }}<span v-if="i < cities.length - 1"> | </span></span>
    </div>

    <SiteFooter />
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import SiteFooter from '@/Components/SiteFooter.vue'
import RightPartnersHero from '@/Components/RightPartnersHero.vue'

// FIX 19 Oct 2026: this page had zero auth-awareness -- a logged-in visitor (reachable once
// AppLayout.vue's "Website Home" nav button was fixed to actually point here) would have seen
// "Login"/"Get Started"/"Join Us" everywhere, none of which make sense once already signed in.
// `auth.user` is already globally shared by HandleInertiaRequests -- just wasn't read here.
const page = usePage()
const isAuthed = computed(() => !!page.props.auth?.user)
const joinCta = computed(() => isAuthed.value
  ? { label: 'Go to My Dashboard →', href: '/dashboard' }
  : { label: 'Join Us', href: '/register' })

const props = defineProps({
  properties: { type: Array, default: () => [] },
  cities: { type: Array, default: () => [] },
  content: { type: Object, default: () => ({}) },
  testimonials: { type: Array, default: () => [] },
  faqLinks: { type: Object, default: () => ({}) },
  featuredVerticals: { type: Object, default: () => ({}) },
})

// Featured Properties -- 4 verticals, per the owner's own link table.
const verticalsList = computed(() => [
  { key: 'commercial', label: 'Commercial', property: props.featuredVerticals.commercial },
  { key: 'residential', label: 'Residential', property: props.featuredVerticals.residential },
  { key: 'new', label: 'New', property: props.featuredVerticals.new },
  { key: 'hot', label: 'Active Co-Ownership Properties', property: props.featuredVerticals.hot },
])

const stepIndex = ref(1)
function nextStep() { stepIndex.value = stepIndex.value >= 7 ? 1 : stepIndex.value + 1 }
function prevStep() { stepIndex.value = stepIndex.value <= 1 ? 7 : stepIndex.value - 1 }

const expanded = reactive({})

// "Let's explore" -- reference had Invest/Sell/Lease. Lease isn't a built feature yet (same
// honest-placeholder convention as SiteFooter.vue's own "keep the tab, no build yet" items) --
// shown dimmed/inert rather than a fake link. 22 Oct 2026: "Buy a Property" now scrolls to this
// same page's Featured Properties section (owner's own link table), not a /properties nav.
const explore = [
  { label: 'Invest in Properties', cta: 'Buy a Property', href: '#featured-properties' },
  { label: 'Sell Your Property', cta: 'Sell a Property', href: '/sell/new' },
  // Item 9/10, 23 Oct 2026: made live -- same real Stage 1, Lease variant.
  { label: 'Lease Your Property', cta: 'Lease a Property', href: '/lease/new' },
]
function exploreClick(href) {
  if (!href) return
  if (href.startsWith('#')) document.querySelector(href)?.scrollIntoView({ behavior: 'smooth' })
  else router.visit(href)
}
function scrollToExplore() {
  document.querySelector('#explore')?.scrollIntoView({ behavior: 'smooth' })
}

// Why-invest "Learn More" destinations, per the owner's own 22 Oct 2026 link-mapping table:
// card 1 (Small to Big) -> FAQ > Finance; card 2 (Diversification) -> FAQ > "Why
// WeGrowTogetherr"; cards 3/4 deep-link to a specific real FAQ question (computed server-side
// in LandingController, since faq_questions.id is a generated UUID).
// 23 Oct 2026, items 4/5: each link also carries `?wi=<card-slug>` so the FAQ pages on the
// other end know to show an extra "back to Why Invest WeGrowTogetherr ({card})" tab -- only
// shown on a page reached via one of these 4 deep links, never on normal FAQ browsing.
function withWi(url, slug) {
  return url + (url.includes('?') ? '&' : '?') + 'wi=' + slug
}
const whyCardLinks = computed(() => [
  withWi('/faq/finance', 'small-to-big'),
  withWi('/faq/what-is-unique', 'diversification'),
  withWi(props.faqLinks.technology || '/faq/general', 'technological-advantage'),
  withWi(props.faqLinks.guarantee || '/faq/general', 'better-exit-strategies'),
])
</script>

<style scoped>
.landing { background: #0a0a0a; min-height: 100vh; color: #fff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }

/* Nav */
.nav { background: #0a0a0a; border-bottom: 1px solid #1e1e1e; position: sticky; top: 0; z-index: 20; }
.nav-inner { max-width: 1280px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 20px; }
.brand { display: flex; align-items: center; gap: 10px; cursor: pointer; flex-shrink: 0; }
.brand-logo { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; }
.brand-name { font-size: 15px; font-weight: 900; color: #fff; white-space: nowrap; }
.brand-name em { font-style: normal; color: #00f5d4; }
.nav-links { display: flex; align-items: center; gap: 18px; }
.nav-links.right { flex: 1; justify-content: flex-end; }
.nav-link { font-size: 12.5px; color: #aaa; cursor: pointer; white-space: nowrap; }
.nav-link:hover { color: #00f5d4; }
.nav-link.inert { color: #444; cursor: default; }
.nav-link.inert:hover { color: #444; }
.nav-dropdown { position: relative; }
.nav-dropdown.center { display: flex; justify-content: center; }
.nav-dropdown-menu { display: none; position: absolute; top: 100%; left: 0; background: #111; border: 1px solid #1e1e1e; border-radius: 8px; padding: 6px; min-width: 150px; flex-direction: column; z-index: 10; }
.nav-dropdown:hover .nav-dropdown-menu { display: flex; }
.nav-dropdown-menu a { font-size: 12px; color: #aaa; padding: 7px 10px; border-radius: 6px; cursor: pointer; }
.nav-dropdown-menu a:hover { background: #1a1a1a; color: #00f5d4; }
.nav-actions { display: flex; align-items: center; gap: 14px; flex-shrink: 0; }
.btn-nav-cta { background: #00f5d4; color: #0a0a0a; border: none; border-radius: 8px; padding: 9px 16px; font-size: 12px; font-weight: 800; cursor: pointer; white-space: nowrap; text-decoration: none; display: inline-block; }

/* Hero */
.hero { position: relative; background-size: cover; background-position: center; min-height: 420px; display: flex; align-items: center; }
.hero-scrim { position: absolute; inset: 0; background: linear-gradient(90deg, rgba(10,10,10,.92) 10%, rgba(10,10,10,.45) 50%, rgba(10,10,10,.8) 100%); }
.hero-inner { position: relative; max-width: 1280px; margin: 0 auto; padding: 60px 20px; width: 100%; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap; }
.hero-text { max-width: 480px; }
/* Item 1, 23 Oct 2026: reduced so "Grow Togetherr in Real Estate" fits one line at desktop
   widths instead of wrapping to two -- a wider text column (not forced nowrap, so it still
   wraps gracefully rather than overflowing at narrow/mobile widths) plus a smaller size. */
.hero-headline { font-size: 30px; font-weight: 900; line-height: 1.15; letter-spacing: -.02em; margin-bottom: 24px; }
.hero-text { max-width: 620px; }
.hero-headline em { font-style: normal; color: #00f5d4; }
.hero-right { text-align: right; max-width: 480px; }
.hero-tagline { font-size: 14px; font-weight: 700; color: #fff; margin-bottom: 16px; text-transform: uppercase; letter-spacing: .03em; }
.hero-right-ctas { display: flex; justify-content: flex-end; gap: 12px; flex-wrap: wrap; }
.btn-hero-primary { background: #00f5d4; color: #0a0a0a; border: none; border-radius: 20px; padding: 12px 24px; font-size: 13px; font-weight: 900; cursor: pointer; }
.btn-hero-invest { background: #fff; color: #0a0a0a; border: none; border-radius: 20px; padding: 12px 24px; font-size: 13px; font-weight: 900; cursor: pointer; }

/* Shared section title */
.section-title { font-size: 26px; font-weight: 900; margin-bottom: 36px; text-align: center; }
.section-title em { font-style: normal; color: #00f5d4; }

/* Why section */
.why { padding: 70px 20px; }
.why-inner { max-width: 1100px; margin: 0 auto; text-align: center; }
.why-title { font-size: 26px; font-weight: 900; margin-bottom: 36px; }
.why-title em { font-style: normal; color: #00f5d4; }
.why-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 36px; }
.why-card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 24px 18px; text-align: left; display: flex; flex-direction: column; }
.why-icon { font-size: 30px; margin-bottom: 14px; }
.why-card-title { font-size: 15px; font-weight: 800; color: #fff; margin-bottom: 8px; }
.why-card-text { font-size: 12.5px; color: #999; line-height: 1.6; flex: 1; }
.why-learn-more { display: inline-block; margin-top: 14px; font-size: 11.5px; font-weight: 700; color: #00f5d4; cursor: pointer; }
.why-learn-more:hover { text-decoration: underline; }
.why-learn-more.inert { color: #444; cursor: default; }
.why-learn-more.inert:hover { text-decoration: none; }
.btn-join { background: transparent; border: 1px solid #00f5d4; color: #00f5d4; border-radius: 10px; padding: 12px 32px; font-size: 14px; font-weight: 800; cursor: pointer; display: block; margin: 0 auto; }

/* Explore */
.explore { padding: 60px 20px; background: #0d0d0d; }
.explore-inner { max-width: 1000px; margin: 0 auto; text-align: center; }
.explore-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; }
.explore-item { display: flex; flex-direction: column; align-items: center; gap: 16px; }
.explore-circle { width: 160px; height: 160px; border-radius: 50%; background: radial-gradient(circle at 30% 30%, #113330, #0a0a0a); border: 2px solid #00f5d4; display: flex; align-items: center; justify-content: center; text-align: center; padding: 16px; font-size: 13px; font-weight: 700; color: #fff; }
.explore-circle.inert { border-color: #333; color: #555; }
.btn-explore { background: #00f5d4; color: #0a0a0a; border: none; border-radius: 8px; padding: 10px 20px; font-size: 12px; font-weight: 800; cursor: pointer; }
.btn-explore.inert { background: #1a1a1a; color: #555; cursor: default; }

/* Seven steps */
.steps-section { padding: 60px 20px; }
.props-inner { max-width: 1200px; margin: 0 auto; text-align: center; }
.steps-carousel { display: flex; align-items: center; justify-content: center; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; }
.step-arrow { background: #111; border: 1px solid #1e1e1e; color: #00f5d4; width: 40px; height: 40px; border-radius: 50%; font-size: 20px; cursor: pointer; flex-shrink: 0; }
.step-arrow:hover { border-color: #00f5d4; }
.step-left, .step-right { width: 220px; text-align: left; }
.step-right { text-align: left; font-size: 13px; color: #ccc; font-weight: 600; }
.step-num { font-size: 11px; color: #00f5d4; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 6px; }
.step-sub { font-size: 14px; color: #fff; font-weight: 700; line-height: 1.4; }
.step-photo { width: 120px; height: 120px; border-radius: 16px; background: #111; border: 1px solid #1e1e1e; display: flex; align-items: center; justify-content: center; font-size: 48px; flex-shrink: 0; }
.step-dots { display: flex; justify-content: center; gap: 8px; margin-bottom: 24px; }
.dot { width: 8px; height: 8px; border-radius: 50%; background: #333; cursor: pointer; }
.dot.active { background: #00f5d4; }

/* Property cards */
.props-section { padding: 60px 20px; }
.props-section.alt { background: #0d0d0d; }
.props-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
/* Featured Properties -- 4 verticals, one real property per column (22 Oct 2026). */
.verticals-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
.vertical-col { display: flex; flex-direction: column; }
.vertical-heading { font-size: 13px; font-weight: 800; color: #00f5d4; text-align: center; margin-bottom: 12px; text-transform: uppercase; letter-spacing: .04em; }
.prop-card-empty { background: #111; border: 1px dashed #333; border-radius: 14px; padding: 40px 14px; text-align: center; font-size: 11.5px; color: #555; }
.prop-card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; overflow: hidden; cursor: pointer; transition: border-color .15s; }
.prop-card:hover { border-color: #00f5d4; }
.prop-photo { position: relative; height: 180px; background: #1a1a1a; display: flex; align-items: center; justify-content: center; font-size: 56px; }
.prop-badge { position: absolute; top: 10px; left: 10px; background: rgba(0,245,212,.15); color: #00f5d4; font-size: 10px; font-weight: 700; padding: 3px 10px; border-radius: 10px; text-transform: capitalize; }
.prop-body { padding: 12px 14px 14px; }
.prop-loc { font-size: 13px; font-weight: 700; color: #fff; }
.prop-price { font-size: 14px; font-weight: 800; color: #00f5d4; margin-top: 4px; }
.prop-status { font-size: 11px; color: #999; margin-top: 4px; }
.prop-rating { font-size: 11px; color: #f59e0b; margin-top: 4px; }
.btn-view-all { display: block; margin: 0 auto; background: transparent; border: 1px solid #00f5d4; color: #00f5d4; border-radius: 8px; padding: 10px 24px; font-size: 12px; font-weight: 700; cursor: pointer; }

/* Different section */
.different { padding: 60px 20px; }
.different-inner { max-width: 1100px; margin: 0 auto; text-align: center; }
.different-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 28px; }
.different-ctas { display: flex; justify-content: center; gap: 14px; flex-wrap: wrap; }

/* Income/Growth/Services row */
.igs-section { padding: 50px 20px; background: #0d0d0d; }
.igs-grid { max-width: 1000px; margin: 0 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.igs-box { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 24px 18px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 14px; justify-content: space-between; }
.igs-title { font-size: 14px; font-weight: 800; color: #fff; }

/* Testimonials */
.testimonials { padding: 60px 20px; background: #0a0a0a; text-align: center; }
.testimonial-placeholder { max-width: 560px; margin: 0 auto 28px; font-size: 13px; color: #777; line-height: 1.7; text-align: center; border: 1px dashed #333; border-radius: 12px; padding: 22px; }
.testimonial-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 18px; margin-bottom: 28px; text-align: left; }
.testimonial-card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; padding: 18px; width: 340px; flex: 0 0 340px; }
.t-row { margin-bottom: 10px; }
.t-identity { display: flex; align-items: center; gap: 10px; }
.t-avatar { width: 38px; height: 38px; border-radius: 50%; background: rgba(0,245,212,.12); color: #00f5d4; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 15px; flex-shrink: 0; }
.t-name { font-size: 13px; font-weight: 700; color: #fff; }
.t-loc { font-size: 11px; color: #777; }
.t-stars { color: #f59e0b; font-size: 13px; }
.t-heading { font-size: 13px; font-weight: 800; color: #00f5d4; }
.t-text { font-size: 12px; color: #999; line-height: 1.6; max-height: 60px; overflow: hidden; }
.t-text.expanded { max-height: none; }
.t-continue { font-size: 11px; color: #00f5d4; cursor: pointer; font-weight: 700; }

/* Cities strip */
.cities-strip { max-width: 1200px; margin: 0 auto; padding: 20px 20px 0; font-size: 12px; color: #666; text-align: center; }

@media (max-width: 860px) {
  .why-grid, .different-grid { grid-template-columns: repeat(2, 1fr); }
  .props-row, .igs-grid, .verticals-row { grid-template-columns: repeat(2, 1fr); }
  .explore-grid { grid-template-columns: 1fr; gap: 20px; }
  .hero-inner { justify-content: center; text-align: center; }
  .hero-right { text-align: center; margin: 0 auto; }
  .hero-right-ctas { justify-content: center; }
}
@media (max-width: 720px) {
  /* Found 27 Oct 2026, owner's own report: the nav's tabs (Create Your Growth
     Story/Services/More/About Us/What Is Unique/FAQ) were hidden entirely at phone
     widths (display:none) -- only the logo and Login/Get Started remained, so most
     of the nav was simply unreachable on mobile. Fixed: instead of hiding, each
     nav-links group becomes its own horizontally swipeable strip (same hidden-
     scrollbar pattern already used for the admin nav bars elsewhere in this app). */
  .nav-inner { flex-wrap: wrap; row-gap: 10px; }
  .nav-links, .nav-links.right {
    display: flex;
    flex: 1 1 100%;
    justify-content: flex-start;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
  }
  .nav-links::-webkit-scrollbar, .nav-links.right::-webkit-scrollbar { display: none; }
  .nav-links .btn-nav-cta, .nav-links .nav-link, .nav-links .nav-dropdown { flex-shrink: 0; }
  .hero-headline { font-size: 28px; }
  .hero { min-height: 360px; }
  .step-left, .step-right { width: 140px; font-size: 12px; }
}
@media (max-width: 480px) {
  .why-grid, .different-grid, .props-row, .igs-grid, .verticals-row { grid-template-columns: 1fr; }
  .testimonial-card { width: 100%; flex-basis: 100%; }
  .brand-name { font-size: 13px; }
  .steps-carousel { flex-direction: column; }
}
</style>
