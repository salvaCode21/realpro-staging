<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <!-- Item 3, 23 Oct 2026: "Get Started"/"Invest" land here from the landing page -- this
             page returns to that same page's own "Why Invest" section, not a bare home nav. -->
        <a class="back-home" href="/#why">← Back to Home</a>
        <div class="title">Browse <em>Properties</em></div>
        <div v-if="filterLabel" class="filter-chip">{{ filterLabel }}
          <a class="clear-filter" @click="router.visit('/properties')"><i class="bi bi-x-lg"></i> Clear</a>
        </div>
      </div>

      <!-- Horizontal filter bar (Location / Property Type / Filter by price / More, each a
           dropdown button) -- rebuilt 23 Oct 2026 to match the owner's own reference screenshot
           exactly, replacing the earlier vertical sidebar. Only one dropdown open at a time. -->
      <div class="filter-bar">
        <div class="filter-dd" :class="{ open: openDd === 'location' }">
          <button class="filter-btn" @click="toggleDd('location')">
            <span class="fb-label">Location</span>
            <span class="fb-value" v-if="selectedCities.length">{{ selectedCities.join(', ') }}</span>
            <span class="fb-arrow"><i class="bi bi-chevron-down"></i></span>
          </button>
          <div v-if="openDd === 'location'" class="dd-panel">
            <label class="check-row"><input type="checkbox" :checked="selectedCities.length === 0" @change="selectedCities = []" /> All Location</label>
            <label v-for="c in allCities" :key="c" class="check-row">
              <input type="checkbox" :value="c" v-model="selectedCities" /> {{ c }}
            </label>
            <div class="dd-actions">
              <a @click="selectedCities = []">Clear</a>
              <button class="btn-apply" @click="applyFilters">Apply</button>
            </div>
          </div>
        </div>

        <div class="filter-dd" :class="{ open: openDd === 'type' }">
          <button class="filter-btn" @click="toggleDd('type')">
            <span class="fb-label">Property Type</span>
            <span class="fb-arrow"><i class="bi bi-chevron-down"></i></span>
          </button>
          <div v-if="openDd === 'type'" class="dd-panel">
            <label class="check-row"><input type="checkbox" :checked="selectedTypes.length === 0" @change="selectedTypes = []" /> All</label>
            <label v-for="t in propertyTypes" :key="t" class="check-row">
              <input type="checkbox" :value="t" v-model="selectedTypes" /> {{ typeLabel(t) }}
            </label>
            <div class="dd-actions">
              <a @click="selectedTypes = []">Clear</a>
              <button class="btn-apply" @click="applyFilters">Apply</button>
            </div>
          </div>
        </div>

        <div class="filter-dd" :class="{ open: openDd === 'price' }">
          <button class="filter-btn" @click="toggleDd('price')">
            <span class="fb-label">Filter by price</span>
            <span class="fb-arrow"><i class="bi bi-chevron-down"></i></span>
          </button>
          <div v-if="openDd === 'price'" class="dd-panel price-panel">
            <div class="price-range">₹{{ priceMin }}L — ₹{{ priceMax >= 1000 ? '1Cr+' : priceMax + 'L' }}</div>
            <input type="range" min="0" max="1000" step="5" v-model.number="priceMin" class="slider" />
            <input type="range" min="0" max="1000" step="5" v-model.number="priceMax" class="slider" />
            <div class="dd-actions">
              <a @click="priceMin = 0; priceMax = 1000">Clear</a>
              <button class="btn-apply" @click="applyFilters">Apply</button>
            </div>
          </div>
        </div>

        <div class="filter-dd" :class="{ open: openDd === 'more' }">
          <button class="filter-btn" @click="toggleDd('more')">
            <span class="fb-label">More</span>
            <span class="fb-arrow"><i class="bi bi-chevron-down"></i></span>
          </button>
          <!-- Single-select quick filters, added 23 Oct 2026 per the owner's own spec. -->
          <div v-if="openDd === 'more'" class="dd-panel more-panel">
            <div v-for="o in moreOptions" :key="o.value" class="more-row" :class="{ active: more === o.value }" @click="selectMore(o.value)">
              {{ o.label }}
            </div>
            <div class="dd-actions">
              <a @click="more = ''; applyFilters()">Clear</a>
            </div>
          </div>
        </div>
      </div>

      <div class="toolbar">
        <select v-model="sort" class="sort-select" @change="applyFilters">
          <option value="">Default</option>
          <option value="leased">Leased Property</option>
          <option value="lease_period">Lease Period Remaining</option>
          <option value="price">Price</option>
          <option value="rent">Rent</option>
        </select>
        <div class="view-toggle">
          <button :class="['view-btn', { active: view === 'grid' }]" @click="view = 'grid'"><i class="bi bi-grid-3x3-gap"></i></button>
          <button :class="['view-btn', { active: view === 'list' }]" @click="view = 'list'"><i class="bi bi-list-ul"></i></button>
        </div>
      </div>

      <div v-if="properties.length" :class="['prop-grid', view]">
        <div v-for="p in properties" :key="p.id" class="card" @click="router.visit(`/properties/${p.id}`)">
          <div class="photo">
            <img v-if="p.cover_url" :src="p.cover_url" alt="" class="cover-img" loading="lazy" />
            <div class="badge">{{ typeLabel(p.property_type) }}</div>
            <!-- 22 Dec 2026 -- real Save (saved_properties), listed on the dashboard. -->
            <SaveButton class="heart-save" :property-id="p.id" :saved="savedSet.has(p.id)" />
            <div class="overlay-label">{{ p.property_sub_type || typeLabel(p.property_type) }}<span v-if="p.area_sqft"> / {{ p.area_sqft }} Sqft</span></div>
          </div>
          <div class="body">
            <div class="loc-price-row">
              <div class="loc"><strong>Location:</strong> {{ p.city || '—' }}</div>
              <div class="price" v-if="p.expected_price_lacs">₹{{ p.expected_price_lacs }}L</div>
            </div>
            <div class="status-row"><strong>Status:</strong> {{ p.status_label }}</div>
            <div class="bottom-row">
              <div class="rating" v-if="p.admin_rating"><i class="bi bi-star-fill"></i> {{ p.admin_rating }}</div>
              <div class="sold-out" v-if="p.total_bid_pct > 0">Fraction Sold Out {{ p.total_bid_pct }}%</div>
              <button class="btn-details" @click.stop="router.visit(`/properties/${p.id}`)">See Details</button>
            </div>
          </div>
        </div>
      </div>
      <div v-else class="empty-state">No properties listed yet.</div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import SaveButton from '@/Components/SaveButton.vue'

const props = defineProps({
  savedIds: { type: Array, default: () => [] },
  properties: { type: Array, default: () => [] },
  filterLabel: { type: String, default: null },
  allCities: { type: Array, default: () => [] },
  appliedFilters: { type: Object, default: () => ({}) },
})
const savedSet = computed(() => new Set((props.savedIds || []).map(String)))

// Order per the owner's own spec: "All, Commercial, residential, Others" -- 'others' here also
// covers the real 'industrial' column value server-side, so no listing is ever unreachable from
// every checkbox.
const propertyTypes = ['commercial', 'residential', 'others']
function typeLabel(t) {
  return { residential: 'Residential', commercial: 'Commercial', industrial: 'Industrial', others: 'Others' }[t] || t
}

const moreOptions = [
  { value: 'on_lease', label: 'On Lease' },
  { value: 'completion_stage', label: 'Completion Stage' },
  { value: 'completion_lt_1y', label: 'Completion in 1 Year' },
  { value: 'completion_gt_1y', label: 'Completion > 1 Year' },
]

const openDd = ref(null)
function toggleDd(name) {
  openDd.value = openDd.value === name ? null : name
}

const selectedCities = ref([...(props.appliedFilters.cities || [])])
const selectedTypes = ref([...(props.appliedFilters.types || [])])
const priceMin = ref(props.appliedFilters.price_min ? Number(props.appliedFilters.price_min) : 0)
const priceMax = ref(props.appliedFilters.price_max ? Number(props.appliedFilters.price_max) : 1000)
const sort = ref(props.appliedFilters.sort || '')
const more = ref(props.appliedFilters.more || '')
const view = ref('grid')

function selectMore(v) {
  more.value = v
  applyFilters()
}

function applyFilters() {
  const params = new URLSearchParams()
  selectedCities.value.forEach(c => params.append('cities[]', c))
  selectedTypes.value.forEach(t => params.append('types[]', t))
  if (priceMin.value > 0) params.set('price_min', priceMin.value)
  if (priceMax.value < 1000) params.set('price_max', priceMax.value)
  if (sort.value) params.set('sort', sort.value)
  if (more.value) params.set('more', more.value)
  openDd.value = null
  router.visit(`/properties?${params.toString()}`)
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { margin-bottom: 16px; }
.back-home { display: inline-block; font-size: 13px; color: var(--subtle); text-decoration: none; cursor: pointer; margin-bottom: 8px; font-weight: 600; }
.back-home:hover { color: var(--primary-text); }
.title { font-size: 20px; font-weight: 700; color: var(--text); }
.title em { font-style: normal; color: var(--primary-text); }
.filter-chip { margin-top: 8px; display: inline-flex; align-items: center; gap: 10px; background: rgba(15,118,110,0.08); border: 1px solid rgba(15,118,110,0.35); color: var(--primary-text); font-size: 13px; font-weight: 700; padding: 6px 12px; border-radius: 20px; }
.clear-filter { color: var(--muted); font-size: 13px; cursor: pointer; font-weight: 600; }
.clear-filter:hover { color: var(--text); }

/* 28 Oct 2026, owner's own spec: box 1.5x, font 1.5x, horizontal spacing between the 4 tabs
   3x -- applies here and anywhere this filter bar is reached (Create Your Growth Story's
   Invest/Reinvest cards land here too, same component). */
.filter-bar { display: flex; gap: 30px; flex-wrap: wrap; margin-bottom: 16px; position: relative; z-index: 20; }
.filter-dd { position: relative; }
.filter-btn { display: flex; align-items: center; gap: 12px; background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 15px; padding: 15px 21px; font-size: 18.75px; font-weight: 700; cursor: pointer; }
.filter-dd.open .filter-btn { border-color: var(--primary); color: var(--text); }
.fb-label { white-space: nowrap; }
.fb-value { color: var(--primary-text); font-weight: 600; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.fb-arrow { color: var(--subtle); font-size: 15px; }
.dd-panel { position: absolute; top: calc(100% + 6px); left: 0; min-width: 220px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px; box-shadow: 0 10px 30px rgba(15,23,42,0.12); display: flex; flex-direction: column; gap: 6px; }
.check-row { font-size: 14px; color: var(--text-2); display: flex; align-items: center; gap: 7px; white-space: nowrap; }
.dd-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--border); }
.dd-actions a { font-size: 13px; color: var(--muted); cursor: pointer; }
.dd-actions a:hover { color: var(--text); }
.btn-apply { background: var(--primary); color: #fff; border: none; border-radius: 6px; padding: 6px 14px; font-size: 13px; font-weight: 700; cursor: pointer; }
.price-panel { min-width: 240px; }
.price-range { font-size: 14px; color: var(--primary-text); font-weight: 700; margin-bottom: 8px; }
.slider { width: 100%; margin-bottom: 4px; }
.more-panel { min-width: 200px; padding: 8px; }
.more-row { font-size: 14px; color: var(--text-2); padding: 8px 10px; border-radius: 8px; cursor: pointer; }
.more-row:hover { background: var(--surface); }
.more-row.active { background: rgba(15,118,110,0.12); color: var(--primary-text); font-weight: 700; }

.toolbar { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-bottom: 14px; }
.sort-select { background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 8px 12px; font-size: 13px; }
.view-toggle { display: flex; gap: 4px; }
.view-btn { background: var(--surface); border: 1px solid var(--border); color: var(--muted); border-radius: 6px; width: 32px; height: 32px; cursor: pointer; }
.view-btn.active { border-color: var(--primary); color: var(--primary-text); }

.prop-grid.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
.prop-grid.list { display: flex; flex-direction: column; gap: 12px; }
.prop-grid.list .card { display: flex; }
.prop-grid.list .photo { width: 180px; flex-shrink: 0; height: auto; }
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; cursor: pointer; transition: border-color .15s; }
.card:hover { border-color: var(--primary); }
.cover-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.photo { position: relative; height: 150px; background: linear-gradient(135deg, var(--surface-2), var(--bg)); }
.badge { position: absolute; top: 8px; left: 8px; background: rgba(255,255,255,0.92); color: var(--primary-text); font-size: 12px; font-weight: 700; padding: 3px 9px; border-radius: 10px; }
.heart-save { position: absolute !important; top: 8px; right: 8px; z-index: 2; }
.heart { position: absolute; top: 8px; right: 8px; width: 26px; height: 26px; border-radius: 50%; background: rgba(0,0,0,.4); color: var(--text); display: flex; align-items: center; justify-content: center; font-size: 15px; cursor: default; }
.overlay-label { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,.55); color: #fff; font-size: 13px; padding: 5px 8px; }
.body { padding: 12px 14px 14px; flex: 1; min-width: 0; }
.loc-price-row { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; margin-bottom: 6px; }
.loc { font-size: 13px; color: var(--text-2); }
.loc strong { color: var(--text); }
.price { font-size: 15px; font-weight: 700; color: var(--primary-text); white-space: nowrap; }
.status-row { font-size: 13px; color: var(--text-2); margin-bottom: 8px; }
.status-row strong { color: var(--text-2); }
.bottom-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.rating { font-size: 13px; color: var(--warning); font-weight: 700; }
.sold-out { font-size: 12px; color: var(--muted); }
.btn-details { background: transparent; border: 1px solid var(--primary); color: var(--primary-text); border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 700; cursor: pointer; white-space: nowrap; }

.empty-state { text-align: center; padding: 40px; font-size: 14px; color: var(--subtle); background: var(--surface); border: 1px solid var(--border); border-radius: 12px; }

@media (max-width: 860px) {
  .filter-bar { gap: 8px; }
  .filter-btn { padding: 8px 10px; font-size: 13px; }
  .fb-value { display: none; }
}
</style>
