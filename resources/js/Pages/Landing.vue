<template>
  <AppLayout :fullBleed="true">
  <div class="landing bg-white text-slate-900 antialiased">

    <!-- ============ Hero ============ -->
    <section class="relative overflow-hidden bg-gradient-to-b from-[#f3f7f6] to-white">
      <div class="mx-auto grid max-w-7xl items-center gap-12 px-6 pb-16 pt-14 lg:grid-cols-12 lg:px-8 lg:pb-24 lg:pt-20">
        <div class="lg:col-span-6" data-reveal>
          <p class="eyebrow">{{ content.hero?.right_tagline || 'Fractional property co-ownership' }}</p>
          <h1 class="mt-5 text-4xl font-semibold leading-[1.08] tracking-tight text-[#0b1f33] sm:text-5xl lg:text-[3.6rem]">
            {{ content.hero?.headline_main }}
            <span class="text-teal-700">{{ content.hero?.headline_accent }}</span>
          </h1>
          <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">
            Choose the property, choose your partners, and agree the rules before you buy.
            Own a share of real estate together, with every decision recorded.
          </p>
          <div class="mt-9 flex flex-wrap gap-3">
            <button class="btn-dark" @click="router.visit(isAuthed ? '/dashboard' : '/create-your-growth-story')">
              {{ isAuthed ? 'Go to My Dashboard' : (content.hero?.get_started_label || 'Get Started') }}
              <span aria-hidden="true">→</span>
            </button>
            <button class="btn-ghost" @click="router.visit('/properties')">Explore properties</button>
          </div>
        </div>

        <div class="relative lg:col-span-6" data-reveal style="--d: 120ms">
          <div class="relative overflow-hidden rounded-[28px] shadow-2xl shadow-slate-900/15">
            <img src="/images/home/hero.webp" alt="Modern apartment building with balconies and greenery"
                 class="h-[340px] w-full object-cover sm:h-[460px] lg:h-[540px]" fetchpriority="high" />
          </div>
          <!-- floating fact card -->
          <div class="absolute -bottom-6 left-4 w-64 rounded-2xl bg-white p-5 shadow-xl shadow-slate-900/10 ring-1 ring-slate-900/5 sm:-left-8">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Before anyone buys</p>
            <p class="mt-2 text-3xl font-semibold text-[#0b1f33]">90%</p>
            <p class="mt-1 text-sm leading-snug text-slate-600">consensus on every deal-breaker question</p>
          </div>
        </div>
      </div>

      <!-- stats row -->
      <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <dl class="grid grid-cols-2 gap-y-8 border-t border-slate-200 py-10 md:grid-cols-4">
          <div v-for="s in stats" :key="s.label" class="pr-6" data-reveal>
            <dt class="text-4xl font-semibold tracking-tight text-[#0b1f33]">{{ s.value }}</dt>
            <dd class="mt-2 text-sm leading-snug text-slate-600">{{ s.label }}</dd>
          </div>
        </dl>
      </div>
    </section>

    <!-- Right Partners block (admin-editable, interactive) -->
    <RightPartnersHero :content="content" />

    <!-- ============ Let's explore ============ -->
    <section id="explore" class="py-20 lg:py-28">
      <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="max-w-2xl" data-reveal>
          <p class="eyebrow">What we do</p>
          <h2 class="h2">Let's explore <span class="text-teal-700">WeGrowTogetherr</span></h2>
        </div>
        <div class="mt-12 grid gap-8 md:grid-cols-3">
          <article v-for="(e, i) in explore" :key="e.label"
                   class="group flex flex-col overflow-hidden rounded-3xl bg-white ring-1 ring-slate-200 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10"
                   data-reveal :style="{ '--d': i * 90 + 'ms' }">
            <div class="overflow-hidden">
              <img :src="e.img" :alt="e.alt" loading="lazy"
                   class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105" />
            </div>
            <div class="flex flex-1 flex-col p-7">
              <h3 class="text-xl font-semibold text-[#0b1f33]">{{ e.label }}</h3>
              <p class="mt-2 flex-1 text-[15px] leading-relaxed text-slate-600">{{ e.text }}</p>
              <button class="btn-link mt-6 self-start" @click="exploreClick(e.href)">{{ e.cta }} <span aria-hidden="true">→</span></button>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ============ Why invest ============ -->
    <section id="why" class="bg-[#f3f7f6] py-20 lg:py-28">
      <div class="mx-auto grid max-w-7xl gap-14 px-6 lg:grid-cols-2 lg:px-8">
        <div class="lg:sticky lg:top-28 lg:self-start" data-reveal>
          <p class="eyebrow">Why invest with us</p>
          <h2 class="h2">{{ content.why_invest?.title }}</h2>
          <div class="mt-10 overflow-hidden rounded-3xl">
            <img src="/images/home/team.webp" alt="A group of partners discussing an investment" loading="lazy"
                 class="aspect-[4/3] w-full object-cover" />
          </div>
        </div>
        <div class="divide-y divide-slate-300/70">
          <div v-for="n in 4" :key="n" class="py-8 first:pt-0" data-reveal :style="{ '--d': n * 70 + 'ms' }">
            <div class="flex gap-6">
              <span class="pt-1 text-sm font-semibold tabular-nums text-teal-700">0{{ n }}</span>
              <div>
                <h3 class="text-xl font-semibold text-[#0b1f33]">{{ content.why_invest?.[`card_${n}_title`] }}</h3>
                <p class="mt-3 text-[15px] leading-relaxed text-slate-600">{{ content.why_invest?.[`card_${n}_text`] }}</p>
                <a v-if="whyCardLinks[n - 1]" class="btn-link mt-4 inline-flex" @click="router.visit(whyCardLinks[n - 1])">
                  {{ content.why_invest?.[`card_${n}_learn_more`] || 'Learn more →' }}
                </a>
              </div>
            </div>
          </div>
          <div class="pt-8">
            <button class="btn-dark" @click="router.visit(joinCta.href)">{{ joinCta.label }}</button>
          </div>
        </div>
      </div>
    </section>

    <!-- ============ Seven steps ============ -->
    <section id="seven-steps" class="pt-20 lg:pt-28">
      <div class="mx-auto mb-12 max-w-3xl px-6 text-center lg:px-8" data-reveal>
        <p class="eyebrow">How it works</p>
        <h2 class="h2">{{ content.seven_steps?.heading }}</h2>
      </div>
      <StepsToGrowDeck :content="content" />
    </section>
    <div class="px-6 pb-20 text-center lg:pb-28">
      <button class="btn-dark" @click="router.visit(joinCta.href)">{{ joinCta.label }}</button>
    </div>

    <!-- ============ Featured properties ============ -->
    <section id="featured-properties" class="border-t border-slate-200 py-20 lg:py-28">
      <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
          <div class="max-w-2xl">
            <p class="eyebrow">Featured properties</p>
            <h2 class="h2">Properties open for co-ownership</h2>
          </div>
          <button class="btn-ghost" @click="router.visit('/properties?filter=voting_started&sort=bid_desc')">View all properties</button>
        </div>

        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          <div v-for="(v, i) in verticalsList" :key="v.key" data-reveal :style="{ '--d': i * 80 + 'ms' }">
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">{{ v.label }}</p>
            <article v-if="v.property" class="prop-card group" @click="router.visit(`/properties/${v.property.id}`)">
              <div class="relative overflow-hidden">
                <img :src="photoFor(v.property)" alt="" loading="lazy"
                     class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105" />
                <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold capitalize text-[#0b1f33]">{{ v.property.property_type }}</span>
              </div>
              <div class="p-5">
                <p class="font-semibold text-[#0b1f33]">{{ v.property.city }}</p>
                <p v-if="v.property.expected_price_lacs" class="mt-1 text-lg font-semibold text-teal-700">₹{{ v.property.expected_price_lacs }}L</p>
                <p class="mt-1 text-sm text-slate-600">{{ v.property.status_label }}</p>
                <p v-if="v.property.admin_rating" class="mt-2 text-sm font-medium text-amber-600">★ {{ v.property.admin_rating }}</p>
              </div>
            </article>
            <div v-else class="relative overflow-hidden rounded-2xl ring-1 ring-slate-200">
              <img :src="v.empty" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover opacity-40 grayscale" />
              <div class="absolute inset-0 flex items-center justify-center bg-white/40 p-6 text-center">
                <p class="text-sm font-medium text-slate-700">No {{ v.label.toLowerCase() }} listing yet</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ============ How we're different (dark) ============ -->
    <section class="bg-[#0b1f33] py-20 text-white lg:py-28">
      <div class="mx-auto grid max-w-7xl items-center gap-14 px-6 lg:grid-cols-2 lg:px-8">
        <div data-reveal>
          <p class="eyebrow !text-teal-300">How we're different</p>
          <h2 class="h2 !text-white">{{ content.how_different?.title }}</h2>
          <div class="mt-10 grid gap-x-10 gap-y-8 sm:grid-cols-2">
            <div v-for="n in 4" :key="n" class="border-t border-white/15 pt-5">
              <h3 class="text-lg font-semibold !text-white">{{ content.how_different?.[`card_${n}_title`] }}</h3>
              <p class="mt-2 text-[15px] leading-relaxed text-slate-300">{{ content.how_different?.[`card_${n}_text`] }}</p>
            </div>
          </div>
          <div class="mt-10 flex flex-wrap gap-3">
            <button class="btn-light" @click="router.visit('/properties')">{{ content.how_different?.buy_invest_label }}</button>
            <button class="btn-outline-light" @click="router.visit('/sell/new')">{{ content.how_different?.sell_label }}</button>
            <div class="group relative">
              <button class="btn-outline-light">{{ content.how_different?.service_label }} <span aria-hidden="true" class="text-xs">▾</span></button>
              <div class="menu bottom-full mb-2">
                <a v-for="s in services" :key="s.href" @click="router.visit(s.href)">{{ s.label }}</a>
              </div>
            </div>
          </div>
        </div>
        <div class="relative" data-reveal style="--d: 120ms">
          <img src="/images/home/mumbai.webp" alt="Bandra–Worli Sea Link and the Mumbai skyline" loading="lazy"
               class="aspect-[4/5] w-full rounded-3xl object-cover lg:aspect-[4/5]" />
        </div>
      </div>
    </section>

    <!-- ============ More properties ============ -->
    <section v-if="properties.length > 4" class="py-20 lg:py-28">
      <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
          <div>
            <p class="eyebrow">More listings</p>
            <h2 class="h2">More properties</h2>
          </div>
          <button class="btn-ghost" @click="router.visit('/properties')">View all properties</button>
        </div>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          <article v-for="p in properties.slice(4, 8)" :key="p.id" class="prop-card group" data-reveal @click="router.visit(`/properties/${p.id}`)">
            <div class="relative overflow-hidden">
              <img :src="photoFor(p)" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105" />
              <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold capitalize text-[#0b1f33]">{{ p.property_type }}</span>
            </div>
            <div class="p-5">
              <p class="font-semibold text-[#0b1f33]">{{ p.city }}</p>
              <p v-if="p.expected_price_lacs" class="mt-1 text-lg font-semibold text-teal-700">₹{{ p.expected_price_lacs }}L</p>
              <p class="mt-1 text-sm text-slate-600">{{ p.status_label }}</p>
              <p v-if="p.admin_rating" class="mt-2 text-sm font-medium text-amber-600">★ {{ p.admin_rating }}</p>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ============ Income / Growth / Services ============ -->
    <section class="py-20 lg:py-28" :class="{ 'bg-[#f3f7f6]': properties.length > 4 }">
      <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="max-w-2xl" data-reveal>
          <p class="eyebrow">Full lifecycle</p>
          <h2 class="h2">Support from first share to final exit</h2>
        </div>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
          <article v-for="(b, i) in igs" :key="i" class="group relative isolate flex min-h-[360px] flex-col justify-end overflow-hidden rounded-3xl p-7"
                   data-reveal :style="{ '--d': i * 90 + 'ms' }">
            <img :src="b.img" alt="" loading="lazy" class="absolute inset-0 -z-10 h-full w-full object-cover transition duration-700 group-hover:scale-105" />
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-[#0b1f33]/90 via-[#0b1f33]/40 to-transparent"></div>
            <h3 class="text-xl font-semibold text-white">{{ content.income_growth_services?.[`box_${i + 1}_title`] }}</h3>
            <div class="mt-5">
              <button v-if="b.href" class="btn-light" @click="router.visit(b.href)">{{ content.income_growth_services?.[`box_${i + 1}_cta`] }}</button>
              <div v-else class="relative inline-block">
                <button class="btn-light">{{ content.income_growth_services?.[`box_${i + 1}_cta`] }} <span aria-hidden="true" class="text-xs">▾</span></button>
                <div class="menu bottom-full mb-2">
                  <a v-for="s in services" :key="s.href" @click="router.visit(s.href)">{{ s.label }}</a>
                </div>
              </div>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ============ Testimonials ============ -->
    <section class="border-t border-slate-200 py-20 lg:py-28">
      <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="max-w-2xl" data-reveal>
          <p class="eyebrow">Member stories</p>
          <h2 class="h2">{{ content.testimonials?.heading }}</h2>
        </div>
        <div v-if="testimonials.length" class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          <figure v-for="t in testimonials" :key="t.id" class="flex flex-col rounded-3xl bg-[#f3f7f6] p-8" data-reveal>
            <div class="text-amber-500" :aria-label="`${t.rating} out of 5`">
              <span v-for="n in 5" :key="n" :class="n <= Math.round(t.rating) ? '' : 'text-slate-300'">★</span>
            </div>
            <p class="mt-4 font-semibold text-[#0b1f33]">{{ t.heading }}</p>
            <blockquote class="mt-3 flex-1 text-[15px] leading-relaxed text-slate-600" :class="{ 'line-clamp-4': !expanded[t.id] }">“{{ t.body_text }}”</blockquote>
            <a class="btn-link mt-3 self-start text-sm" @click="expanded[t.id] = !expanded[t.id]">{{ expanded[t.id] ? 'Show less' : 'Continue reading' }}</a>
            <figcaption class="mt-6 flex items-center gap-3 border-t border-slate-300/60 pt-5">
              <img v-if="t.reviewer_photo_url" :src="t.reviewer_photo_url" alt="" class="h-11 w-11 rounded-full object-cover" />
              <span v-else class="flex h-11 w-11 items-center justify-center rounded-full bg-[#0b1f33] font-semibold text-white">{{ (t.reviewer_name || '?')[0] }}</span>
              <span>
                <span class="block text-sm font-semibold text-[#0b1f33]">{{ t.reviewer_name }}</span>
                <span v-if="t.reviewer_location" class="block text-sm text-slate-500">{{ t.reviewer_location }}</span>
              </span>
            </figcaption>
          </figure>
        </div>
        <p v-else class="mt-10 max-w-xl rounded-2xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">
          Member testimonials will appear here once they are added from the admin panel.
        </p>
      </div>
    </section>

    <!-- ============ Closing CTA ============ -->
    <section class="px-6 pb-20 lg:px-8 lg:pb-28">
      <div class="relative isolate mx-auto max-w-7xl overflow-hidden rounded-[32px] px-8 py-16 sm:px-14 lg:py-24" data-reveal>
        <img src="/images/home/handshake.webp" alt="" loading="lazy" class="absolute inset-0 -z-10 h-full w-full object-cover" />
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#0b1f33] via-[#0b1f33]/85 to-[#0b1f33]/30"></div>
        <div class="max-w-xl">
          <p class="eyebrow !text-teal-300">Let's grow together</p>
          <h2 class="h2 !text-white">Find your property. Find your partners.</h2>
          <p class="mt-5 text-lg leading-relaxed text-slate-200">Talk to our team about co-owning your first property, or list a property you'd like to sell.</p>
          <div class="mt-9 flex flex-wrap gap-3">
            <button class="btn-light" @click="router.visit('/contact')">Contact us</button>
            <button class="btn-outline-light" @click="scrollToExplore">Join us</button>
          </div>
        </div>
      </div>
    </section>

    <!-- New projects by city -->
    <div v-if="cities.length" class="mx-auto max-w-7xl px-6 pb-10 text-center text-sm text-slate-500 lg:px-8">
      <span v-for="(c, i) in cities" :key="c">New Projects in {{ c }}<span v-if="i < cities.length - 1"> · </span></span>
    </div>

  </div>
  </AppLayout>
</template>

<script setup>
import { computed, reactive, onMounted, onBeforeUnmount } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import RightPartnersHero from '@/Components/RightPartnersHero.vue'
import StepsToGrowDeck from '@/Components/StepsToGrowDeck.vue'

// FIX 19 Oct 2026: auth-aware CTAs -- a signed-in visitor sees "Go to My Dashboard", not Join/Get Started.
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

// Facts about how the platform works (from the consensus engine's own rules) -- not marketing numbers.
const stats = [
  { value: '3', label: 'deal-breaker questions agreed before purchase' },
  { value: '90%', label: 'consensus needed on each deal-breaker' },
  { value: '100%', label: 'of the stake filled before the property is bought' },
  { value: '7', label: 'clear steps from sign-up to ownership' },
]

// Real photography (Unsplash License), stored locally in public/images/home.
const IMG = {
  tower: '/images/home/tower.webp', house: '/images/home/house.webp', villa: '/images/home/villa.webp',
  office: '/images/home/office.webp', lobby: '/images/home/lobby.webp', interior: '/images/home/interior.webp',
  keys: '/images/home/keys.webp', handshake: '/images/home/handshake.webp', meeting: '/images/home/meeting.webp',
}
function photoFor(p) {
  return p?.property_type === 'commercial' ? IMG.office : IMG.tower
}

// Featured Properties -- 4 verticals, per the owner's own link table.
const verticalsList = computed(() => [
  { key: 'commercial', label: 'Commercial', property: props.featuredVerticals.commercial, empty: IMG.lobby },
  { key: 'residential', label: 'Residential', property: props.featuredVerticals.residential, empty: IMG.house },
  { key: 'new', label: 'New', property: props.featuredVerticals.new, empty: IMG.villa },
  { key: 'hot', label: 'Active Co-Ownership Properties', property: props.featuredVerticals.hot, empty: IMG.interior },
])

const expanded = reactive({})

// "Let's explore" -- Buy scrolls to Featured Properties (owner's link table); Sell/Lease open Stage 1.
const explore = [
  { label: 'Invest in Properties', cta: 'Buy a Property', href: '#featured-properties', img: IMG.tower,
    alt: 'Modern residential tower', text: 'Buy a share of a verified property with partners who agree on the same rules as you.' },
  { label: 'Sell Your Property', cta: 'Sell a Property', href: '/sell/new', img: IMG.keys,
    alt: 'Hand holding house keys', text: 'List your property and reach groups of buyers ready to co-own it together.' },
  { label: 'Lease Your Property', cta: 'Lease a Property', href: '/lease/new', img: IMG.interior,
    alt: 'Bright furnished living room', text: 'Put your property on lease and let it earn a steady rental income.' },
]
function exploreClick(href) {
  if (!href) return
  if (href.startsWith('#')) document.querySelector(href)?.scrollIntoView({ behavior: 'smooth' })
  else router.visit(href)
}
function scrollToExplore() {
  document.querySelector('#explore')?.scrollIntoView({ behavior: 'smooth' })
}

const services = [
  { label: 'Brokers & Agents', href: '/resources/broker' },
  { label: 'Legal Agents', href: '/resources/legal' },
  { label: 'Finance Agent', href: '/resources/finance' },
]

// Income / Growth / Services boxes (items 14/15, 23 Oct 2026): lease filter, plain list, services menu.
const igs = [
  { img: IMG.keys, href: '/properties?more=on_lease' },
  { img: IMG.office, href: '/properties' },
  { img: IMG.meeting, href: null },
]

// Why-invest "Learn More" destinations, per the owner's 22-23 Oct 2026 link table (with ?wi= back-tab tag).
function withWi(url, slug) {
  return url + (url.includes('?') ? '&' : '?') + 'wi=' + slug
}
const whyCardLinks = computed(() => [
  withWi('/faq/finance', 'small-to-big'),
  withWi('/faq/what-is-unique', 'diversification'),
  withWi(props.faqLinks.technology || '/faq/general', 'technological-advantage'),
  withWi(props.faqLinks.guarantee || '/faq/general', 'better-exit-strategies'),
])

// Scroll-reveal: sections fade up as they enter the viewport.
let io
onMounted(() => {
  const els = document.querySelectorAll('.landing [data-reveal]')
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    els.forEach(el => el.classList.add('is-in')); return
  }
  io = new IntersectionObserver(entries => {
    entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target) } })
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' })
  els.forEach(el => io.observe(el))
})
onBeforeUnmount(() => io?.disconnect())
</script>

<style scoped>
@reference "../../css/app.css";

.landing { font-family: var(--font); }

.eyebrow { @apply text-xs font-semibold uppercase tracking-[0.18em] text-teal-700; }
.h2 { @apply mt-4 text-3xl font-semibold leading-tight tracking-tight text-[#0b1f33] sm:text-4xl lg:text-[2.75rem]; }

.btn-dark { @apply inline-flex border-0 cursor-pointer items-center gap-2 rounded-full bg-[#0b1f33] px-7 py-3.5 text-[15px] font-semibold text-white transition hover:bg-teal-800; }
.btn-ghost { @apply inline-flex border-0 cursor-pointer items-center gap-2 rounded-full bg-white px-7 py-3.5 text-[15px] font-semibold text-[#0b1f33] ring-1 ring-slate-300 transition hover:ring-[#0b1f33]; }
.btn-light { @apply inline-flex border-0 cursor-pointer items-center gap-2 rounded-full bg-white px-6 py-3 text-[15px] font-semibold text-[#0b1f33] transition hover:bg-teal-50; }
.btn-outline-light { @apply inline-flex border-0 bg-transparent cursor-pointer items-center gap-2 rounded-full px-6 py-3 text-[15px] font-semibold text-white ring-1 ring-white/40 transition hover:bg-white/10; }
.btn-link { @apply inline-flex border-0 bg-transparent p-0 text-[15px] cursor-pointer items-center gap-1 font-semibold text-teal-700 underline-offset-4 hover:underline; }

.prop-card { @apply cursor-pointer overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10; }

/* hover / focus dropdown (services) */
.menu { @apply invisible absolute left-0 z-30 flex min-w-52 flex-col rounded-2xl bg-white p-2 text-left opacity-0 shadow-xl ring-1 ring-slate-900/10 transition; }
.group:hover > .menu, .group:focus-within > .menu,
.relative:hover > .menu, .relative:focus-within > .menu { @apply visible opacity-100; }
.menu a { @apply cursor-pointer rounded-xl px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-[#0b1f33]; }

/* scroll reveal */
[data-reveal] { opacity: 0; translate: 0 24px; transition: opacity .7s ease, translate .7s cubic-bezier(.2,.7,.2,1); transition-delay: var(--d, 0ms); }
[data-reveal].is-in { opacity: 1; translate: 0 0; }
@media (prefers-reduced-motion: reduce) { [data-reveal] { opacity: 1; translate: none; transition: none; } }
</style>
