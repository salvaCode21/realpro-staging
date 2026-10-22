<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="title">Browse <em>Properties</em></div>
        <div v-if="filterLabel" class="filter-chip">{{ filterLabel }}
          <a class="clear-filter" @click="router.visit('/properties')">✕ Clear</a>
        </div>
      </div>

      <div class="layout">
        <!-- Sidebar filters -- matches the owner's own reference screenshot for the real
             "sorting properties table" that "View all properties" links to (22 Oct 2026). -->
        <aside class="sidebar">
          <div class="filter-box">
            <div class="filter-label">Location</div>
            <input v-model="citySearch" class="filter-search" placeholder="Search city..." />
            <div class="check-list">
              <label class="check-row"><input type="checkbox" v-model="allLocationChecked" @change="toggleAllCities" /> All Location</label>
              <label v-for="c in filteredCities" :key="c" class="check-row">
                <input type="checkbox" :value="c" v-model="selectedCities" /> {{ c }}
              </label>
            </div>
            <div class="filter-actions">
              <a @click="selectedCities = []; citySearch = ''">Clear</a>
              <button class="btn-apply" @click="applyFilters">Apply</button>
            </div>
          </div>

          <div class="filter-box">
            <div class="filter-label">Property Type</div>
            <div class="check-list">
              <label v-for="t in propertyTypes" :key="t" class="check-row">
                <input type="checkbox" :value="t" v-model="selectedTypes" /> {{ typeLabel(t) }}
              </label>
            </div>
            <div class="filter-actions">
              <a @click="selectedTypes = []">Clear</a>
              <button class="btn-apply" @click="applyFilters">Apply</button>
            </div>
          </div>

          <div class="filter-box">
            <div class="filter-label">Filter by price</div>
            <div class="price-range">₹{{ priceMin }}L — ₹{{ priceMax }}L</div>
            <input type="range" min="0" max="1000" step="5" v-model.number="priceMin" class="slider" />
            <input type="range" min="0" max="1000" step="5" v-model.number="priceMax" class="slider" />
            <div class="filter-actions">
              <a @click="priceMin = 0; priceMax = 1000">Clear</a>
              <button class="btn-apply" @click="applyFilters">Apply</button>
            </div>
          </div>
        </aside>

        <div class="main">
          <div class="toolbar">
            <select v-model="sort" class="sort-select" @change="applyFilters">
              <option value="">Default</option>
              <option value="leased">Leased Property</option>
              <option value="lease_period">Lease Period Remaining</option>
              <option value="price">Price</option>
              <option value="rent">Rent</option>
            </select>
            <div class="view-toggle">
              <button :class="['view-btn', { active: view === 'grid' }]" @click="view = 'grid'">▦</button>
              <button :class="['view-btn', { active: view === 'list' }]" @click="view = 'list'">☰</button>
            </div>
          </div>

          <div v-if="properties.length" :class="['prop-grid', view]">
            <div v-for="p in properties" :key="p.id" class="card" @click="router.visit(`/properties/${p.id}`)">
              <div class="photo">
                <div class="badge">{{ typeLabel(p.property_type) }}</div>
                <!-- Visual only, no backing wishlist table/persistence -- not a real feature,
                     just matching the reference's own card layout. -->
                <div class="heart" @click.stop>♡</div>
                <div class="overlay-label">{{ p.property_sub_type || typeLabel(p.property_type) }}<span v-if="p.area_sqft"> / {{ p.area_sqft }} Sqft</span></div>
              </div>
              <div class="body">
                <div class="loc-price-row">
                  <div class="loc"><strong>Location:</strong> {{ p.city || '—' }}</div>
                  <div class="price" v-if="p.expected_price_lacs">₹{{ p.expected_price_lacs }}L</div>
                </div>
                <div class="status-row"><strong>Status:</strong> {{ p.status_label }}</div>
                <div class="bottom-row">
                  <div class="rating" v-if="p.admin_rating">★ {{ p.admin_rating }}</div>
                  <div class="sold-out" v-if="p.total_bid_pct > 0">Fraction Sold Out {{ p.total_bid_pct }}%</div>
                  <button class="btn-details" @click.stop="router.visit(`/properties/${p.id}`)">See Details</button>
                </div>
              </div>
            </div>
          </div>
          <div v-else class="empty-state">No properties listed yet.</div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed } from 'vue'

const props = defineProps({
  properties: { type: Array, default: () => [] },
  filterLabel: { type: String, default: null },
  allCities: { type: Array, default: () => [] },
  appliedFilters: { type: Object, default: () => ({}) },
})

const propertyTypes = ['residential', 'commercial', 'industrial', 'others']
function typeLabel(t) {
  return { residential: 'Residential', commercial: 'Commercial', industrial: 'Industrial', others: 'Others' }[t] || t
}

const citySearch = ref('')
const selectedCities = ref([...(props.appliedFilters.cities || [])])
const allLocationChecked = ref(selectedCities.value.length === 0)
const filteredCities = computed(() => props.allCities.filter(c => c.toLowerCase().includes(citySearch.value.toLowerCase())))
function toggleAllCities() {
  if (allLocationChecked.value) selectedCities.value = []
}

const selectedTypes = ref([...(props.appliedFilters.types || [])])
const priceMin = ref(props.appliedFilters.price_min ? Number(props.appliedFilters.price_min) : 0)
const priceMax = ref(props.appliedFilters.price_max ? Number(props.appliedFilters.price_max) : 1000)
const sort = ref(props.appliedFilters.sort || '')
const view = ref('grid')

function applyFilters() {
  const params = new URLSearchParams()
  selectedCities.value.forEach(c => params.append('cities[]', c))
  selectedTypes.value.forEach(t => params.append('types[]', t))
  if (priceMin.value > 0) params.set('price_min', priceMin.value)
  if (priceMax.value < 1000) params.set('price_max', priceMax.value)
  if (sort.value) params.set('sort', sort.value)
  router.visit(`/properties?${params.toString()}`)
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { margin-bottom: 16px; }
.title { font-size: 20px; font-weight: 900; color: #fff; }
.title em { font-style: normal; color: #00f5d4; }
.filter-chip { margin-top: 8px; display: inline-flex; align-items: center; gap: 10px; background: rgba(0,245,212,.08); border: 1px solid rgba(0,245,212,.3); color: #00f5d4; font-size: 11.5px; font-weight: 700; padding: 6px 12px; border-radius: 20px; }
.clear-filter { color: #888; font-size: 11px; cursor: pointer; font-weight: 600; }
.clear-filter:hover { color: #fff; }

.layout { display: grid; grid-template-columns: 220px 1fr; gap: 20px; align-items: start; }
.sidebar { display: flex; flex-direction: column; gap: 14px; }
.filter-box { background: #111; border: 1px solid #1e1e1e; border-radius: 12px; padding: 14px; }
.filter-label { font-size: 11px; font-weight: 800; color: #fff; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 10px; }
.filter-search { width: 100%; background: #0a0a0a; border: 1px solid #1e1e1e; color: #fff; border-radius: 6px; padding: 7px 10px; font-size: 12px; margin-bottom: 8px; box-sizing: border-box; }
.check-list { display: flex; flex-direction: column; gap: 6px; max-height: 160px; overflow-y: auto; margin-bottom: 10px; }
.check-row { font-size: 12px; color: #ccc; display: flex; align-items: center; gap: 6px; }
.filter-actions { display: flex; justify-content: space-between; align-items: center; }
.filter-actions a { font-size: 11px; color: #888; cursor: pointer; }
.filter-actions a:hover { color: #fff; }
.btn-apply { background: #00f5d4; color: #0a0a0a; border: none; border-radius: 6px; padding: 6px 14px; font-size: 11px; font-weight: 800; cursor: pointer; }
.price-range { font-size: 12px; color: #00f5d4; font-weight: 700; margin-bottom: 8px; }
.slider { width: 100%; margin-bottom: 4px; }

.main { min-width: 0; }
.toolbar { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-bottom: 14px; }
.sort-select { background: #111; border: 1px solid #1e1e1e; color: #fff; border-radius: 8px; padding: 8px 12px; font-size: 12px; }
.view-toggle { display: flex; gap: 4px; }
.view-btn { background: #111; border: 1px solid #1e1e1e; color: #888; border-radius: 6px; width: 32px; height: 32px; cursor: pointer; }
.view-btn.active { border-color: #00f5d4; color: #00f5d4; }

.prop-grid.grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
.prop-grid.list { display: flex; flex-direction: column; gap: 12px; }
.prop-grid.list .card { display: flex; }
.prop-grid.list .photo { width: 180px; flex-shrink: 0; height: auto; }
.card { background: #111; border: 1px solid #1e1e1e; border-radius: 14px; overflow: hidden; cursor: pointer; transition: border-color .15s; }
.card:hover { border-color: #00f5d4; }
.photo { position: relative; height: 150px; background: linear-gradient(135deg, #1e1e1e, #0a0a0a); }
.badge { position: absolute; top: 8px; left: 8px; background: rgba(0,245,212,.15); color: #00f5d4; font-size: 10px; font-weight: 700; padding: 3px 9px; border-radius: 10px; }
.heart { position: absolute; top: 8px; right: 8px; width: 26px; height: 26px; border-radius: 50%; background: rgba(0,0,0,.4); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 14px; cursor: default; }
.overlay-label { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,.55); color: #fff; font-size: 11px; padding: 5px 8px; }
.body { padding: 12px 14px 14px; flex: 1; min-width: 0; }
.loc-price-row { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; margin-bottom: 6px; }
.loc { font-size: 12px; color: #ccc; }
.loc strong { color: #fff; }
.price { font-size: 15px; font-weight: 900; color: #00f5d4; white-space: nowrap; }
.status-row { font-size: 11.5px; color: #999; margin-bottom: 8px; }
.status-row strong { color: #ccc; }
.bottom-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.rating { font-size: 11.5px; color: #f59e0b; font-weight: 700; }
.sold-out { font-size: 10.5px; color: #888; }
.btn-details { background: transparent; border: 1px solid #00f5d4; color: #00f5d4; border-radius: 6px; padding: 6px 12px; font-size: 11px; font-weight: 700; cursor: pointer; white-space: nowrap; }

.empty-state { text-align: center; padding: 40px; font-size: 13px; color: #555; background: #111; border: 1px solid #1e1e1e; border-radius: 12px; }

@media (max-width: 860px) {
  .layout { grid-template-columns: 1fr; }
  .sidebar { flex-direction: row; flex-wrap: wrap; }
  .filter-box { flex: 1; min-width: 160px; }
}
</style>
