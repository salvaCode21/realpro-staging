<template>
  <AppLayout>
    <div class="mk">
      <div class="ui-page-header">
        <div>
          <div class="ui-page-title">Digital marketing</div>
          <div class="ui-page-subtitle">Site traffic, SEO, Google Analytics and your Google listing in one place</div>
        </div>
        <div class="hdr-actions">
          <a :href="siteUrl + '/sitemap.xml'" target="_blank" rel="noopener" class="ui-btn ui-btn-outline ui-btn-sm"><i class="bi bi-diagram-3"></i> Sitemap</a>
          <a :href="siteUrl + '/robots.txt'" target="_blank" rel="noopener" class="ui-btn ui-btn-outline ui-btn-sm"><i class="bi bi-robot"></i> robots.txt</a>
        </div>
      </div>

      <div v-if="$page.props.flash?.status" class="ui-alert ui-alert-success mb">{{ $page.props.flash.status }}</div>
      <div v-if="!indexable" class="ui-alert ui-alert-info mb">
        <i class="bi bi-info-circle"></i>
        <span>This is not the live site, so search engines are blocked here on purpose and every page is marked "noindex". Traffic below is from this copy only.</span>
      </div>

      <div class="tabs">
        <button v-for="t in TABS" :key="t.key" :class="['tab', { on: tab === t.key }]" @click="go(t.key)">
          <i :class="['bi', t.icon]"></i> {{ t.label }}
          <span v-if="t.key === 'listing' && todoCount" class="dot">{{ todoCount }}</span>
        </button>
      </div>

      <!-- ===================== Traffic ===================== -->
      <section v-if="tab === 'traffic'">
        <div class="range">
          <span class="muted">Period</span>
          <button v-for="r in [7, 30, 90]" :key="r" :class="['chip', { on: range === r }]" @click="setRange(r)">Last {{ r }} days</button>
        </div>

        <div class="kpis">
          <div class="ui-card kpi">
            <div class="kl">Visitors</div>
            <div class="kv">{{ n(traffic.visitors) }}</div>
            <div :class="['kd', delta(traffic.visitors, traffic.prev_visitors).cls]">{{ delta(traffic.visitors, traffic.prev_visitors).text }}</div>
          </div>
          <div class="ui-card kpi">
            <div class="kl">Page views</div>
            <div class="kv">{{ n(traffic.views) }}</div>
            <div :class="['kd', delta(traffic.views, traffic.prev_views).cls]">{{ delta(traffic.views, traffic.prev_views).text }}</div>
          </div>
          <div class="ui-card kpi">
            <div class="kl">Pages per visitor</div>
            <div class="kv">{{ traffic.pages_per_visitor }}</div>
            <div class="kd muted">{{ traffic.logged_in_share }}% of views by signed-in users</div>
          </div>
          <div class="ui-card kpi">
            <div class="kl">New sign-ups</div>
            <div class="kv">{{ n(traffic.signups) }}</div>
            <div class="kd muted">{{ n(traffic.enquiries) }} contact enquiries</div>
          </div>
          <div class="ui-card kpi">
            <div class="kl">Conversion</div>
            <div class="kv">{{ traffic.conversion }}%</div>
            <div class="kd muted">sign-ups + enquiries per visitor</div>
          </div>
        </div>

        <div class="ui-card chart-card">
          <div class="cc-head">
            <div>
              <div class="cc-title">Visitors per day</div>
              <div class="muted small">Unique visitors each day, last {{ range }} days</div>
            </div>
            <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="showTable = !showTable">{{ showTable ? 'Show chart' : 'Show table' }}</button>
          </div>

          <div v-if="!showTable" class="chart" @mouseleave="hover = null">
            <svg :viewBox="`0 0 ${W} ${H}`" preserveAspectRatio="none" role="img" :aria-label="`Visitors per day, last ${range} days`">
              <g>
                <line v-for="g in grid" :key="g.v" :x1="PADL" :x2="W - PADR" :y1="g.y" :y2="g.y" class="gridline" />
              </g>
              <g>
                <path v-for="(b, i) in bars" :key="b.date" :d="b.path" :class="['bar', { dim: hover !== null && hover !== i }]" />
              </g>
              <rect v-for="(b, i) in bars" :key="'h' + b.date" :x="b.hx" :y="PADT" :width="b.hw" :height="H - PADT - PADB" fill="transparent"
                    @mouseenter="hover = i" @focus="hover = i" tabindex="0" />
            </svg>
            <div class="yaxis">
              <span v-for="g in grid" :key="g.v" :style="{ top: (g.y / H * 100) + '%' }">{{ g.v }}</span>
            </div>
            <div class="xaxis">
              <span>{{ fmtDay(traffic.series[0]?.date) }}</span>
              <span>{{ fmtDay(traffic.series[traffic.series.length - 1]?.date) }}</span>
            </div>
            <div v-if="hover !== null" class="tip" :style="{ left: (bars[hover].cx / W * 100) + '%' }">
              <div class="tip-d">{{ fmtDay(traffic.series[hover].date, true) }}</div>
              <div><b>{{ traffic.series[hover].visitors }}</b> visitors</div>
              <div class="muted">{{ traffic.series[hover].views }} page views</div>
            </div>
            <div v-if="!traffic.views" class="empty-over">No visits recorded in this period yet.</div>
          </div>

          <div v-else class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Date</th><th class="r">Visitors</th><th class="r">Page views</th></tr></thead>
              <tbody><tr v-for="d in [...traffic.series].reverse()" :key="d.date"><td>{{ fmtDay(d.date, true) }}</td><td class="r">{{ d.visitors }}</td><td class="r">{{ d.views }}</td></tr></tbody>
            </table>
          </div>
        </div>

        <div class="two">
          <div class="ui-card list-card">
            <div class="cc-title">Top pages</div>
            <RankList :rows="traffic.top_pages" :label="(r) => r.k" mono />
          </div>
          <div class="ui-card list-card">
            <div class="cc-title">Where visitors come from</div>
            <div class="muted small">First page of each visit</div>
            <RankList :rows="traffic.sources" :label="(r) => r.k || 'Direct / typed / app'" />
          </div>
          <div class="ui-card list-card">
            <div class="cc-title">Campaigns (UTM links)</div>
            <div class="muted small">Add ?utm_source=…&amp;utm_campaign=… to links in ads, WhatsApp or email</div>
            <RankList :rows="traffic.campaigns" :label="(r) => [r.source, r.medium, r.campaign].filter(Boolean).join(' / ')" empty="No campaign links used yet." />
          </div>
          <div class="ui-card list-card">
            <div class="cc-title">Devices &amp; browsers</div>
            <RankList :rows="traffic.devices" :label="(r) => cap(r.k)" />
            <div class="sep"></div>
            <RankList :rows="traffic.browsers" :label="(r) => r.k" />
          </div>
        </div>
        <div class="muted small foot">Counted by this website itself: no cookies, no IP addresses stored, bots and admin visits left out. Google Analytics, once connected, gives deeper reports in its own dashboard.</div>
      </section>

      <!-- ===================== SEO pages ===================== -->
      <section v-else-if="tab === 'seo'">
        <div class="seo-top">
          <div class="muted">How each page appears in Google search results. Property pages get their title and description automatically from the listing.</div>
          <button v-if="canEdit" class="ui-btn ui-btn-primary ui-btn-sm" @click="newPage"><i class="bi bi-plus-lg"></i> Add page</button>
        </div>

        <div class="seo-grid" :class="{ split: editing }">
          <div class="ui-card">
            <div v-for="p in pages" :key="p.id" :class="['seo-row', { sel: editing && editing.id === p.id }]" @click="canEdit && editPage(p)">
              <div class="sr-main">
                <div class="sr-top">
                  <span class="sr-label">{{ p.label }}</span>
                  <span class="sr-path">{{ p.path }}</span>
                  <span v-if="p.noindex" class="ui-badge ui-badge-warning">Hidden from Google</span>
                  <span v-else-if="!p.in_sitemap" class="ui-badge ui-badge-primary">Not in sitemap</span>
                </div>
                <div class="sr-title">{{ p.title || '—' }}</div>
                <div class="sr-desc">{{ p.description || 'No description (uses the default)' }}</div>
              </div>
              <div class="sr-score">
                <span :class="['len', lenCls(p.title, 25, 65)]" title="Title length">T {{ (p.title || '').length }}</span>
                <span :class="['len', lenCls(p.description, 70, 160)]" title="Description length">D {{ (p.description || '').length }}</span>
              </div>
            </div>
          </div>

          <div v-if="editing" class="ui-card editor">
            <div class="ed-head">
              <div class="ed-title">{{ editing.id ? 'Edit page SEO' : 'Add page SEO' }}</div>
              <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="editing = null" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>

            <div class="serp">
              <div class="serp-url">{{ siteHost }}{{ pageForm.path === '/' ? '' : ' › ' + pageForm.path.replace(/^\//, '').split('/').join(' › ') }}</div>
              <div class="serp-title">{{ trim(pageForm.title, 60) || 'Page title' }}</div>
              <div class="serp-desc">{{ trim(pageForm.description, 158) || 'The description Google may show under the title.' }}</div>
            </div>

            <form @submit.prevent="savePage">
              <div class="row2">
                <div>
                  <label class="ui-form-label">Page name</label>
                  <input v-model="pageForm.label" class="ui-form-control" placeholder="About us" />
                </div>
                <div>
                  <label class="ui-form-label">Path</label>
                  <input v-model="pageForm.path" class="ui-form-control mono" placeholder="/about-us" />
                </div>
              </div>
              <div v-if="pageForm.errors.path" class="ferr">{{ pageForm.errors.path }}</div>

              <label class="ui-form-label mt">Title <span :class="['cnt', lenCls(pageForm.title, 25, 65)]">{{ (pageForm.title || '').length }} / 65</span></label>
              <input v-model="pageForm.title" class="ui-form-control" maxlength="120" />
              <div v-if="pageForm.errors.title" class="ferr">{{ pageForm.errors.title }}</div>

              <label class="ui-form-label mt">Description <span :class="['cnt', lenCls(pageForm.description, 70, 160)]">{{ (pageForm.description || '').length }} / 160</span></label>
              <textarea v-model="pageForm.description" class="ui-form-control ta" rows="3" maxlength="320"></textarea>

              <label class="ui-form-label mt">Share image (optional)</label>
              <input v-model="pageForm.og_image" class="ui-form-control" placeholder="/images/home/hero.webp or https://…" />

              <div class="row2 mt">
                <div>
                  <label class="ui-form-label">Sitemap priority</label>
                  <select v-model="pageForm.priority" class="ui-form-control">
                    <option v-for="v in ['1.0','0.9','0.8','0.7','0.6','0.5','0.4','0.3','0.2','0.1']" :key="v" :value="v">{{ v }}</option>
                  </select>
                </div>
                <div>
                  <label class="ui-form-label">Changes</label>
                  <select v-model="pageForm.changefreq" class="ui-form-control">
                    <option v-for="v in ['daily','weekly','monthly','yearly']" :key="v" :value="v">{{ cap(v) }}</option>
                  </select>
                </div>
              </div>

              <label class="switch mt"><input v-model="pageForm.in_sitemap" type="checkbox" /> <span>Include in sitemap</span></label>
              <label class="switch"><input v-model="pageForm.noindex" type="checkbox" /> <span>Hide this page from Google (noindex)</span></label>

              <div class="ed-actions">
                <button type="submit" class="ui-btn ui-btn-primary" :disabled="pageForm.processing">Save</button>
                <button v-if="editing.id" type="button" class="ui-btn ui-btn-ghost danger" @click="deletePage">Remove</button>
              </div>
            </form>
          </div>
        </div>
      </section>

      <!-- ===================== Tracking & Google ===================== -->
      <section v-else-if="tab === 'tracking'">
        <form class="settings" @submit.prevent="saveSettings">
          <div class="ui-card set-card">
            <div class="cc-title">Google &amp; tracking codes</div>
            <div class="muted small mb-s">Paste the IDs from each tool. The codes are added to every public page automatically (never to admin pages).</div>

            <Field label="Google Analytics 4 – Measurement ID" hint="Analytics › Admin › Data streams › your web stream" :err="setForm.errors.ga4_id">
              <input v-model="setForm.ga4_id" class="ui-form-control mono" placeholder="G-XXXXXXXXXX" :disabled="!canEdit" />
            </Field>
            <Field label="Google Search Console – verification code" hint="Search Console › Add property › URL prefix › HTML tag. You can paste the whole <meta> tag." :err="setForm.errors.gsc_verification">
              <input v-model="setForm.gsc_verification" class="ui-form-control mono" placeholder="abc123…" :disabled="!canEdit" />
            </Field>
            <Field label="Google Tag Manager – container ID (optional)" hint="Only if your marketing team uses Tag Manager. Don't add GA4 in both places." :err="setForm.errors.gtm_id">
              <input v-model="setForm.gtm_id" class="ui-form-control mono" placeholder="GTM-XXXXXXX" :disabled="!canEdit" />
            </Field>
            <div class="row2">
              <Field label="Bing Webmaster – verification code" :err="setForm.errors.bing_verification">
                <input v-model="setForm.bing_verification" class="ui-form-control mono" :disabled="!canEdit" />
              </Field>
              <Field label="Meta (Facebook/Instagram) Pixel ID" :err="setForm.errors.meta_pixel_id">
                <input v-model="setForm.meta_pixel_id" class="ui-form-control mono" placeholder="123456789012345" :disabled="!canEdit" />
              </Field>
            </div>
            <label class="switch"><input v-model="setForm.tracking_enabled" type="checkbox" :disabled="!canEdit" /> <span>Count visits for the built-in Traffic report</span></label>
          </div>

          <div class="ui-card set-card">
            <div class="cc-title">Defaults for search &amp; sharing</div>
            <Field label="Default description" hint="Used on pages without their own description (70-160 characters)." :err="setForm.errors.default_description">
              <textarea v-model="setForm.default_description" class="ui-form-control ta" rows="2" :disabled="!canEdit"></textarea>
            </Field>
            <Field label="Default share image" hint="Shown when a link is shared on WhatsApp, LinkedIn, etc. Best size 1200 x 630 px." :err="setForm.errors.default_og_image">
              <input v-model="setForm.default_og_image" class="ui-form-control" placeholder="/images/home/hero.webp" :disabled="!canEdit" />
            </Field>
          </div>

          <div v-if="canEdit" class="save-bar">
            <button type="submit" class="ui-btn ui-btn-primary" :disabled="setForm.processing">Save settings</button>
          </div>
        </form>

        <div class="ui-card set-card">
          <div class="cc-title">Open your tools</div>
          <div class="tools">
            <a v-for="t in tools" :key="t.label" :href="t.url" target="_blank" rel="noopener" class="tool">
              <i :class="['bi', t.icon]"></i><div><b>{{ t.label }}</b><small>{{ t.hint }}</small></div><i class="bi bi-box-arrow-up-right ext"></i>
            </a>
          </div>
        </div>
      </section>

      <!-- ===================== Google listing ===================== -->
      <section v-else>
        <div class="ui-card set-card">
          <div class="cc-title">SEO &amp; Google health</div>
          <div class="checks">
            <div v-for="h in health" :key="h.key" class="check">
              <i :class="['bi', h.ok ? 'bi-check-circle-fill ok' : 'bi-exclamation-circle-fill todo']" :aria-label="h.ok ? 'Done' : 'To do'"></i>
              <div class="ch-main"><b>{{ h.label }}</b><small>{{ h.detail }}</small></div>
              <button v-if="!h.ok && h.tab && h.tab !== 'listing'" class="ui-btn ui-btn-outline ui-btn-sm" @click="go(h.tab)">Fix</button>
            </div>
          </div>
        </div>

        <form class="ui-card set-card" @submit.prevent="saveSettings">
          <div class="cc-title">Business details for Google</div>
          <div class="muted small mb-s">Shown to Google as your organisation (structured data on the home page). Keep them the same as your Google Business Profile.</div>
          <div class="row2">
            <Field label="Business name" :err="setForm.errors.org_name"><input v-model="setForm.org_name" class="ui-form-control" :disabled="!canEdit" /></Field>
            <Field label="Phone" :err="setForm.errors.org_phone"><input v-model="setForm.org_phone" class="ui-form-control" placeholder="+91 …" :disabled="!canEdit" /></Field>
          </div>
          <div class="row2">
            <Field label="Email" :err="setForm.errors.org_email"><input v-model="setForm.org_email" class="ui-form-control" :disabled="!canEdit" /></Field>
            <Field label="City" :err="setForm.errors.org_city"><input v-model="setForm.org_city" class="ui-form-control" :disabled="!canEdit" /></Field>
          </div>
          <Field label="Address" :err="setForm.errors.org_address"><input v-model="setForm.org_address" class="ui-form-control" :disabled="!canEdit" /></Field>
          <Field label="Logo image" hint="Square logo, at least 112 x 112 px." :err="setForm.errors.org_logo"><input v-model="setForm.org_logo" class="ui-form-control" placeholder="/images/logo.jpg" :disabled="!canEdit" /></Field>
          <Field label="Google Business Profile link" hint="The share link of your profile on Google Maps." :err="setForm.errors.google_business_url"><input v-model="setForm.google_business_url" class="ui-form-control" placeholder="https://g.page/…" :disabled="!canEdit" /></Field>
          <div class="row2">
            <Field label="Facebook" :err="setForm.errors.facebook_url"><input v-model="setForm.facebook_url" class="ui-form-control" placeholder="https://facebook.com/…" :disabled="!canEdit" /></Field>
            <Field label="Instagram" :err="setForm.errors.instagram_url"><input v-model="setForm.instagram_url" class="ui-form-control" placeholder="https://instagram.com/…" :disabled="!canEdit" /></Field>
          </div>
          <div class="row2">
            <Field label="LinkedIn" :err="setForm.errors.linkedin_url"><input v-model="setForm.linkedin_url" class="ui-form-control" placeholder="https://linkedin.com/company/…" :disabled="!canEdit" /></Field>
            <Field label="YouTube" :err="setForm.errors.youtube_url"><input v-model="setForm.youtube_url" class="ui-form-control" placeholder="https://youtube.com/@…" :disabled="!canEdit" /></Field>
          </div>
          <Field label="X (Twitter)" :err="setForm.errors.x_url"><input v-model="setForm.x_url" class="ui-form-control" placeholder="https://x.com/…" :disabled="!canEdit" /></Field>
          <div v-if="canEdit" class="save-bar"><button type="submit" class="ui-btn ui-btn-primary" :disabled="setForm.processing">Save business details</button></div>
        </form>

        <div class="ui-card set-card">
          <div class="cc-title">Get listed on Google – step by step</div>
          <ol class="steps">
            <li><b>Google Business Profile.</b> Go to <a href="https://business.google.com/create" target="_blank" rel="noopener">business.google.com</a>, add "WeGrowTogetherr", category <i>Real estate agency</i> or <i>Real estate consultant</i>, your office address (or service area), phone and website. Verify by the code Google sends (video, phone or post).</li>
            <li><b>Fill the profile fully:</b> hours, description, logo, office photos, services. Paste the profile link in "Business details" above.</li>
            <li><b>Search Console.</b> Add the property <span class="mono">{{ siteUrl }}</span> at <a href="https://search.google.com/search-console" target="_blank" rel="noopener">search.google.com/search-console</a>, choose <i>HTML tag</i>, paste the code in the Tracking tab, then press Verify.</li>
            <li><b>Submit the sitemap</b> in Search Console › Sitemaps: <span class="mono">{{ siteUrl }}/sitemap.xml</span></li>
            <li><b>Google Analytics.</b> Create a GA4 property at <a href="https://analytics.google.com" target="_blank" rel="noopener">analytics.google.com</a> › Data stream › Web, and paste the Measurement ID in the Tracking tab. Link Analytics to Search Console in Analytics › Admin › Product links.</li>
            <li><b>Reviews.</b> Ask happy investors and partners for a Google review – they help you appear in Maps and local results.</li>
          </ol>
        </div>
      </section>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, defineComponent, h, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  range: Number, tab: String, traffic: Object, pages: Array, settings: Object,
  health: Array, siteUrl: String, indexable: Boolean, canEdit: Boolean,
})

const TABS = [
  { key: 'traffic', label: 'Traffic', icon: 'bi-graph-up-arrow' },
  { key: 'seo', label: 'SEO pages', icon: 'bi-search' },
  { key: 'tracking', label: 'Tracking & Google', icon: 'bi-google' },
  { key: 'listing', label: 'Google listing', icon: 'bi-geo-alt' },
]
const tab = ref(TABS.some(t => t.key === props.tab) ? props.tab : 'traffic')
const go = (t) => { tab.value = t; history.replaceState(history.state, '', `?tab=${t}&range=${props.range}`) }
const setRange = (r) => router.get('/admin/marketing', { tab: 'traffic', range: r }, { preserveScroll: true, preserveState: false })
const todoCount = computed(() => props.health.filter(h => !h.ok && h.key !== 'indexing').length)
const siteHost = computed(() => props.siteUrl.replace(/^https?:\/\//, ''))

// ---------- small helpers ----------
const n = (v) => Number(v || 0).toLocaleString('en-IN')
const cap = (s) => s ? s.charAt(0).toUpperCase() + s.slice(1) : s
const trim = (s, max) => !s ? '' : (s.length > max ? s.slice(0, max - 1) + '…' : s)
const lenCls = (s, min, max) => { const l = (s || '').length; return !l ? 'bad' : (l < min || l > max ? 'warn' : 'good') }
function delta(cur, prev) {
  if (!prev) return { text: cur ? 'New this period' : 'No data yet', cls: 'muted' }
  const p = Math.round((cur - prev) / prev * 100)
  const amount = p > 999 ? 'more than 10×' : `${Math.abs(p)}%`
  return { text: `${p >= 0 ? '▲' : '▼'} ${amount} vs previous ${props.range} days`, cls: p >= 0 ? 'up' : 'down' }
}
function fmtDay(d, long) {
  if (!d) return ''
  return new Date(d + 'T00:00:00').toLocaleDateString('en-IN', long ? { weekday: 'short', day: 'numeric', month: 'short' } : { day: 'numeric', month: 'short' })
}

// ---------- chart: one series, bars, 4px rounded tops, 2px gaps ----------
const W = 800, H = 220, PADL = 34, PADR = 6, PADT = 10, PADB = 6
const showTable = ref(false)
const hover = ref(null)
const maxV = computed(() => {
  const m = Math.max(1, ...props.traffic.series.map(d => d.visitors))
  const step = Math.pow(10, Math.floor(Math.log10(m)))
  return Math.ceil(m / step) * step
})
const yOf = (v) => PADT + (H - PADT - PADB) * (1 - v / maxV.value)
const grid = computed(() => [0, 0.5, 1].map(f => ({ v: Math.round(maxV.value * f), y: yOf(maxV.value * f) })))
const bars = computed(() => {
  const s = props.traffic.series, slot = (W - PADL - PADR) / s.length
  const gap = Math.min(2 + slot * 0.25, 8), w = Math.max(slot - gap, 1), r = Math.min(4, w / 2)
  return s.map((d, i) => {
    const x = PADL + i * slot + gap / 2, y = yOf(d.visitors), base = yOf(0)
    const hgt = base - y
    const rr = Math.min(r, hgt)
    const path = hgt <= 0 ? '' : `M${x},${base} V${y + rr} Q${x},${y} ${x + rr},${y} H${x + w - rr} Q${x + w},${y} ${x + w},${y + rr} V${base} Z`
    return { date: d.date, path, cx: x + w / 2, hx: PADL + i * slot, hw: slot }
  })
})

// ---------- ranked list component (label + count + thin bar) ----------
const RankList = defineComponent({
  props: { rows: Array, label: Function, mono: Boolean, empty: { type: String, default: 'No data yet.' } },
  setup(p) {
    return () => {
      if (!p.rows?.length) return h('div', { class: 'rl-empty' }, p.empty)
      const max = Math.max(...p.rows.map(r => Number(r.visitors) || 0), 1)
      return h('div', { class: 'rl' }, p.rows.map(r => h('div', { class: 'rl-row', title: `${r.visitors} visitors · ${r.views} views` }, [
        h('div', { class: 'rl-top' }, [
          h('span', { class: ['rl-label', p.mono && 'mono'] }, p.label(r)),
          h('span', { class: 'rl-val' }, Number(r.visitors).toLocaleString('en-IN')),
        ]),
        h('div', { class: 'rl-track' }, [h('div', { class: 'rl-fill', style: { width: (Number(r.visitors) / max * 100) + '%' } })]),
      ])))
    }
  },
})

const Field = defineComponent({
  props: { label: String, hint: String, err: String },
  setup(p, { slots }) {
    return () => h('div', { class: 'field' }, [
      h('label', { class: 'ui-form-label' }, p.label),
      slots.default?.(),
      p.hint && h('div', { class: 'hint' }, p.hint),
      p.err && h('div', { class: 'ferr' }, p.err),
    ])
  },
})

// ---------- settings ----------
const setForm = useForm({ ...props.settings, tracking_enabled: props.settings.tracking_enabled !== '0' })
const saveSettings = () => setForm.post('/admin/marketing/settings', { preserveScroll: true, preserveState: true })

const tools = computed(() => [
  { label: 'Google Analytics', hint: 'Visitors, sources, conversions', url: 'https://analytics.google.com', icon: 'bi-bar-chart-line' },
  { label: 'Search Console', hint: 'Searches, clicks, indexing, sitemap', url: 'https://search.google.com/search-console', icon: 'bi-search' },
  { label: 'Google Business Profile', hint: 'Maps listing, reviews, calls', url: 'https://business.google.com', icon: 'bi-shop' },
  { label: 'PageSpeed Insights', hint: 'Speed score for this site', url: 'https://pagespeed.web.dev/analysis?url=' + encodeURIComponent(props.siteUrl), icon: 'bi-speedometer2' },
  { label: 'Rich Results Test', hint: 'Check the business details Google reads', url: 'https://search.google.com/test/rich-results?url=' + encodeURIComponent(props.siteUrl), icon: 'bi-patch-check' },
  { label: 'Bing Webmaster Tools', hint: 'Bing & Yahoo search', url: 'https://www.bing.com/webmasters', icon: 'bi-microsoft' },
  { label: 'Meta Events Manager', hint: 'Facebook & Instagram ads pixel', url: 'https://business.facebook.com/events_manager2', icon: 'bi-meta' },
])

// ---------- SEO page editor ----------
const editing = ref(null)
const pageForm = useForm({ path: '', label: '', title: '', description: '', og_image: '', noindex: false, in_sitemap: true, priority: '0.5', changefreq: 'weekly' })
function editPage(p) {
  editing.value = p
  pageForm.clearErrors()
  Object.assign(pageForm, {
    path: p.path, label: p.label, title: p.title || '', description: p.description || '', og_image: p.og_image || '',
    noindex: !!p.noindex, in_sitemap: !!p.in_sitemap, priority: Number(p.priority).toFixed(1), changefreq: p.changefreq,
  })
}
function newPage() { editing.value = { id: null }; pageForm.reset(); pageForm.clearErrors() }
function savePage() {
  const opts = { preserveScroll: true, onSuccess: () => { editing.value = null } }
  if (editing.value.id) pageForm.post(`/admin/marketing/pages/${editing.value.id}`, opts)
  else pageForm.post('/admin/marketing/pages', opts)
}
function deletePage() {
  if (!confirm(`Remove the custom SEO for ${editing.value.path}?`)) return
  router.delete(`/admin/marketing/pages/${editing.value.id}`, { preserveScroll: true, onSuccess: () => { editing.value = null } })
}
</script>

<style scoped>
.mk { padding: 4px 0 60px; }
.hdr-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.mb { margin-bottom: 14px; } .mb-s { margin-bottom: 10px; } .mt { margin-top: 14px; }
.muted { color: var(--muted); } .small { font-size: 12px; }
.mono { font-family: ui-monospace, Menlo, Consolas, monospace; }

.tabs { display: flex; gap: 6px; flex-wrap: wrap; border-bottom: 1px solid var(--border); margin-bottom: 18px; }
.tab { background: none; border: 0; border-bottom: 2px solid transparent; padding: 10px 14px; font-size: 14px; font-weight: 600; color: var(--text-2); cursor: pointer; margin-bottom: -1px; display: inline-flex; gap: 6px; align-items: center; }
.tab.on { color: var(--primary-text); border-bottom-color: var(--primary); }
.dot { background: var(--warning); color: #fff; font-size: 11px; border-radius: 999px; padding: 0 6px; line-height: 17px; }

.range { display: flex; gap: 6px; align-items: center; margin-bottom: 14px; flex-wrap: wrap; font-size: 13px; }
.chip { border: 1px solid var(--border); background: var(--surface); border-radius: 999px; padding: 5px 12px; font-size: 13px; font-weight: 600; color: var(--text-2); cursor: pointer; }
.chip.on { background: var(--primary); border-color: var(--primary); color: var(--on-primary); }

.kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.kpi { padding: 14px 16px; }
.kl { font-size: 13px; color: var(--muted); }
.kv { font-size: 26px; font-weight: 700; color: var(--text); margin-top: 2px; letter-spacing: -.01em; }
.kd { font-size: 12px; margin-top: 2px; }
.kd.up { color: var(--success); } .kd.down { color: var(--danger); }

.chart-card { padding: 16px; margin-bottom: 16px; }
.cc-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px; }
.cc-title { font-weight: 700; color: var(--text); font-size: 15px; }
.chart { position: relative; height: 240px; }
.chart svg { width: 100%; height: 220px; display: block; overflow: visible; }
.gridline { stroke: var(--border); stroke-width: 1; vector-effect: non-scaling-stroke; }
.bar { fill: var(--primary); transition: opacity .12s; }
.bar.dim { opacity: .35; }
.yaxis { position: absolute; left: 0; top: 0; height: 220px; width: 30px; pointer-events: none; }
.yaxis span { position: absolute; right: 4px; transform: translateY(-50%); font-size: 11px; color: var(--subtle); }
.xaxis { display: flex; justify-content: space-between; padding-left: 34px; font-size: 11px; color: var(--subtle); margin-top: 4px; }
.tip { position: absolute; top: 0; transform: translateX(-50%); background: var(--brand-navy); color: #fff; font-size: 12px; padding: 7px 10px; border-radius: 8px; pointer-events: none; white-space: nowrap; box-shadow: var(--shadow); }
.tip .muted { color: #cbd5e1; }
.tip-d { font-weight: 600; margin-bottom: 2px; }
.empty-over { position: absolute; inset: 0 0 20px 34px; display: grid; place-items: center; color: var(--muted); font-size: 14px; }
.tbl-wrap { max-height: 300px; overflow: auto; }
.tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
.tbl th, .tbl td { padding: 7px 8px; border-bottom: 1px solid var(--border); text-align: left; }
.tbl th { color: var(--muted); font-weight: 600; }
.r { text-align: right !important; }

.two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.list-card { padding: 16px; }
.sep { height: 1px; background: var(--border); margin: 10px 0; }
.foot { margin-top: 14px; }
:deep(.rl) { margin-top: 10px; display: flex; flex-direction: column; gap: 9px; }
:deep(.rl-top) { display: flex; justify-content: space-between; gap: 10px; font-size: 13px; }
:deep(.rl-label) { color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
:deep(.rl-val) { color: var(--text-2); font-weight: 600; font-variant-numeric: tabular-nums; }
:deep(.rl-track) { height: 4px; background: var(--surface-2); border-radius: 4px; margin-top: 4px; }
:deep(.rl-fill) { height: 4px; background: var(--primary); border-radius: 4px; }
:deep(.rl-empty) { color: var(--muted); font-size: 13px; margin-top: 10px; }
:deep(.mono) { font-family: ui-monospace, Menlo, Consolas, monospace; }

.seo-top { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 12px; font-size: 13px; }
.seo-grid { display: grid; grid-template-columns: 1fr; gap: 16px; align-items: start; }
.seo-grid.split { grid-template-columns: minmax(0, 1fr) minmax(320px, 420px); }
.seo-row { display: flex; gap: 12px; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid var(--border); cursor: pointer; }
.seo-row:last-child { border-bottom: 0; }
.seo-row:hover { background: var(--surface-2); }
.seo-row.sel { background: var(--primary-soft); }
.sr-top { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.sr-label { font-weight: 700; color: var(--text); font-size: 14px; }
.sr-path { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12px; color: var(--muted); }
.sr-title { color: #1a0dab; font-size: 14px; margin-top: 4px; }
.sr-desc { color: var(--text-2); font-size: 13px; margin-top: 2px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.sr-score { display: flex; flex-direction: column; gap: 4px; flex: none; }
.len, .cnt { font-size: 11px; font-weight: 700; border-radius: 4px; padding: 1px 6px; font-variant-numeric: tabular-nums; }
.cnt { float: right; }
.good { background: var(--success-soft); color: var(--success); }
.warn { background: var(--warning-soft); color: var(--warning); }
.bad { background: var(--danger-soft); color: var(--danger); }

.editor { padding: 16px; position: sticky; top: 76px; }
.ed-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.ed-title { font-weight: 700; font-size: 16px; color: var(--text); }
.serp { border: 1px solid var(--border); border-radius: 10px; padding: 12px 14px; margin-bottom: 14px; background: #fff; }
.serp-url { font-size: 12px; color: #4d5156; }
.serp-title { font-size: 18px; color: #1a0dab; margin-top: 2px; line-height: 1.3; }
.serp-desc { font-size: 13px; color: #4d5156; margin-top: 3px; line-height: 1.5; }
.row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.ta { height: auto; padding-top: 8px; resize: vertical; }
.ferr { color: var(--danger); font-size: 12px; margin-top: 4px; }
.switch { display: flex; gap: 8px; align-items: center; font-size: 14px; color: var(--text); cursor: pointer; margin-top: 8px; }
.ed-actions { display: flex; justify-content: space-between; margin-top: 16px; }
.danger { color: var(--danger); }

.settings { display: flex; flex-direction: column; gap: 0; }
.set-card { padding: 18px; margin-bottom: 16px; }
:deep(.field) { margin-top: 12px; }
:deep(.hint) { font-size: 12px; color: var(--muted); margin-top: 4px; }
:deep(.ferr) { color: var(--danger); font-size: 12px; margin-top: 4px; }
.save-bar { margin: -4px 0 16px; }
.set-card .save-bar { margin: 16px 0 0; }
.tools { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px; margin-top: 12px; }
.tool { display: flex; gap: 10px; align-items: center; border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; text-decoration: none; color: var(--text); }
.tool:hover { border-color: var(--primary); }
.tool > .bi:first-child { font-size: 20px; color: var(--primary-text); }
.tool b { display: block; font-size: 14px; }
.tool small { display: block; font-size: 12px; color: var(--muted); }
.tool .ext { margin-left: auto; color: var(--subtle); font-size: 12px; }

.checks { margin-top: 8px; }
.check { display: flex; gap: 12px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--border); }
.check:last-child { border-bottom: 0; }
.check > .bi { font-size: 18px; }
.check .ok { color: var(--success); } .check .todo { color: var(--warning); }
.ch-main { flex: 1; }
.ch-main b { display: block; font-size: 14px; color: var(--text); }
.ch-main small { display: block; font-size: 12px; color: var(--muted); }
.steps { margin: 10px 0 0; padding-left: 20px; font-size: 14px; line-height: 1.65; color: var(--text-2); }
.steps li + li { margin-top: 8px; }
.steps a { color: var(--primary-text); }

@media (max-width: 1100px) { .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 900px) {
  .two, .seo-grid.split, .row2 { grid-template-columns: 1fr; }
  .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .editor { position: static; }
}
</style>
