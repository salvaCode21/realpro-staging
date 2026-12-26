<template>
  <AppLayout>
    <div class="pg">
      <div class="pg-head">
        <h1>My roles</h1>
        <p>What you do on WeGrowTogetherr, and what each role needs from you right now.</p>
      </div>

      <div class="roles">
        <span v-for="r in roles" :key="r" class="role"><i :class="['bi', roleIcon(r)]"></i>{{ r }}</span>
      </div>

      <!-- Buyer / co-owner -->
      <section class="card">
        <div class="c-head"><i class="bi bi-house-heart"></i> Co-owner</div>
        <p class="c-text">Invest in properties alongside other members and vote on how each one is run.</p>
        <div class="links">
          <Link href="/dashboard" class="ui-btn ui-btn-ghost ui-btn-sm">My properties</Link>
          <Link href="/dashboard/financials" class="ui-btn ui-btn-ghost ui-btn-sm">Financials</Link>
          <Link href="/properties" class="ui-btn ui-btn-primary ui-btn-sm">Invest in a property</Link>
        </div>
      </section>

      <!-- Seller -->
      <section class="card">
        <div class="c-head"><i class="bi bi-house-up"></i> Seller</div>
        <template v-if="sellerCards.length || listings">
          <p class="c-text">{{ listings }} {{ listings === 1 ? 'listing' : 'listings' }} submitted<span v-if="sellerCards.length"> · admitted as seller in {{ sellerCards.length }} {{ sellerCards.length === 1 ? 'group' : 'groups' }}</span>.</p>
          <div v-for="(c, i) in sellerCards" :key="i" class="row">
            <div>
              <div class="r-title">{{ c.property_label || c.group_name }} <span v-if="c.property_ref" class="ref">{{ c.property_ref }}</span></div>
              <div class="r-sub">{{ c.status_label }}</div>
            </div>
            <div class="r-acts">
              <Link :href="c.url" class="ui-btn ui-btn-primary ui-btn-sm">{{ c.action_title }}</Link>
              <Link v-for="(a, j) in c.extra_actions || []" :key="j" :href="a.url" class="ui-btn ui-btn-ghost ui-btn-sm">{{ a.title }}</Link>
            </div>
          </div>
          <div class="links"><Link href="/sell" class="ui-btn ui-btn-ghost ui-btn-sm">My listings</Link></div>
        </template>
        <template v-else>
          <div class="become">
            <div>
              <div class="b-title">Become a seller</div>
              <p class="c-text">Own a property? List it for sale and we'll find a group of co-buyers for it. Your listing is reviewed by our team before it goes live.</p>
            </div>
            <Link href="/sell/new" class="ui-btn ui-btn-primary ui-btn-sm"><i class="bi bi-plus-lg"></i> List a property to sell</Link>
          </div>
        </template>
      </section>

      <!-- Leaser (27 Dec 2026) -- same listing form, 'lease' intent (/lease/new) -->
      <section class="card">
        <div class="c-head"><i class="bi bi-key"></i> Leaser</div>
        <template v-if="leaseListings">
          <p class="c-text">{{ leaseListings }} {{ leaseListings === 1 ? 'property' : 'properties' }} listed for lease.</p>
          <div class="links">
            <Link href="/sell" class="ui-btn ui-btn-ghost ui-btn-sm">My listings</Link>
            <Link href="/lease/new" class="ui-btn ui-btn-ghost ui-btn-sm">List another for lease</Link>
          </div>
        </template>
        <div v-else class="become">
          <div>
            <div class="b-title">Become a leaser</div>
            <p class="c-text">Have a property to rent out? List it for lease and reach tenants and investor groups. Your listing is reviewed by our team before it goes live.</p>
          </div>
          <Link href="/lease/new" class="ui-btn ui-btn-primary ui-btn-sm"><i class="bi bi-plus-lg"></i> List a property for lease</Link>
        </div>
      </section>

      <!-- Providers -->
      <section class="card">
        <div class="c-head"><i class="bi bi-briefcase"></i> Service provider</div>
        <template v-if="providerStatus.length">
          <div v-for="p in providerStatus" :key="p.type" class="row">
            <div>
              <div class="r-title">{{ typeName(p.type) }}</div>
              <div class="r-sub">
                <span :class="['st', 'st-' + p.status]">
                  <i :class="['bi', p.status === 'approved' ? 'bi-check-circle' : p.status === 'rejected' ? 'bi-x-circle' : 'bi-hourglass-split']"></i>
                  {{ p.status === 'approved' ? 'Approved · listed in the directory' : p.status === 'rejected' ? 'Not approved' : 'Waiting for admin review' }}
                </span>
              </div>
            </div>
            <div class="r-acts">
              <Link :href="`/resources/${p.type}/profile`" class="ui-btn ui-btn-ghost ui-btn-sm">Edit profile</Link>
              <Link v-if="p.status === 'approved'" :href="`/resources/${p.type}`" class="ui-btn ui-btn-ghost ui-btn-sm">Directory</Link>
            </div>
          </div>
        </template>
        <template v-else>
          <p class="c-text">Offer legal, finance, broker or other services to property groups.</p>
          <div class="links">
            <Link href="/resources/finance/register" class="ui-btn ui-btn-ghost ui-btn-sm">Register as a Finance Agent</Link>
            <Link href="/resources/legal/register" class="ui-btn ui-btn-ghost ui-btn-sm">Register as a Legal Advisor</Link>
          </div>
        </template>
      </section>

      <!-- Admin -->
      <section v-if="adminPanel" class="card">
        <div class="c-head"><i class="bi bi-shield-lock"></i> Admin</div>
        <p class="c-text">Items waiting for the team.</p>
        <div class="q-grid">
          <Link v-for="q in adminQueues" :key="q.key" :href="q.href" :class="['q', { hot: q.n > 0 }]">
            <div class="q-num">{{ q.n }}</div>
            <div class="q-lbl">{{ q.label }}</div>
          </Link>
        </div>
        <div class="links"><Link href="/admin" class="ui-btn ui-btn-primary ui-btn-sm">Open admin console</Link></div>
      </section>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- ROLE-SPECIFIC CARDS as their own dashboard page.
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  roles: { type: Array, default: () => [] },
  signupRole: String,
  sellerCards: { type: Array, default: () => [] },
  providerStatus: { type: Array, default: () => [] },
  adminPanel: Object,
  listings: { type: Number, default: 0 },
  leaseListings: { type: Number, default: 0 },
  tracker: Array,
})

const QUEUES = [
  ['pending_interests', 'Share requests', '/admin/property-interests'],
  ['groups_needing_permit', 'Groups to permit', '/admin'],
  ['pending_listings', 'Listings to review', '/admin/property-listings'],
  ['pending_visit_requests', 'Visit requests', '/admin/visit-requests'],
  ['pending_providers', 'Provider sign-ups', '/admin/resource-providers/finance'],
  ['pending_accord_docs', 'Accord documents', '/admin/accord-documents'],
  ['pending_proposals', 'Question proposals', '/admin/question-proposals'],
  ['pending_exit_relistings', 'Exit relistings', '/admin/exit-relistings'],
]
const adminQueues = computed(() => {
  const counts = props.adminPanel?.counts || props.adminPanel || {}
  return QUEUES.filter(([k]) => counts[k] !== undefined).map(([key, label, href]) => ({ key, label, href, n: counts[key] }))
})

function roleIcon(r) {
  if (r === 'Admin') return 'bi-shield-lock'
  if (r === 'Seller') return 'bi-house-up'
  if (r === 'Leaser') return 'bi-key'
  if (r === 'Buyer') return 'bi-house-heart'
  return 'bi-briefcase'
}
function typeName(t) {
  return { legal: 'Legal Advisor', finance: 'Finance Agent', broker: 'Broker / Agent', developer: 'Developer', 'channel-partner': 'Channel Partner', 'financial-fund': 'Financial Fund', 'financial-institution': 'Financial Institution' }[t] || t
}
</script>

<style scoped>
.pg { max-width: 900px; margin: 0 auto; padding: 28px 24px 48px; }
.pg-head h1 { font-size: 24px; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -.02em; }
.pg-head p { margin: 4px 0 14px; color: var(--text-2); font-size: 14px; }
.roles { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
.role { display: inline-flex; gap: 6px; align-items: center; font-size: 13px; font-weight: 600; padding: 5px 12px; border-radius: 999px; background: rgba(15,118,110,.1); color: var(--primary-text); }
.card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 16px 18px; margin-bottom: 14px; }
.c-head { font-weight: 700; font-size: 15px; color: var(--text); display: flex; gap: 8px; align-items: center; }
.c-text { font-size: 13px; color: var(--text-2); margin: 6px 0 10px; }
.links { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
.row { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 10px 0; border-top: 1px solid var(--border); }
.r-title { font-weight: 600; color: var(--text); font-size: 14px; }
.ref { font-family: var(--font-mono); font-size: 12px; color: var(--muted); font-weight: 400; margin-left: 4px; }
.r-sub { font-size: 12px; color: var(--text-2); margin-top: 2px; }
.r-acts { display: flex; gap: 6px; flex-wrap: wrap; }
.st { display: inline-flex; gap: 5px; align-items: center; }
.st-approved { color: #166534; }
.st-pending { color: #92400e; }
.st-rejected { color: #b91c1c; }
.q-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.q { background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; text-decoration: none; }
.q:hover { border-color: var(--primary); }
.q.hot { border-left: 3px solid #d97706; }
.q-num { font-size: 20px; font-weight: 700; color: var(--text); }
.q-lbl { font-size: 12px; color: var(--text-2); }
.become { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; margin-top: 8px; padding: 12px 14px; border: 1px dashed var(--primary); border-radius: 12px; background: rgba(15,118,110,.04); }
.become > div { flex: 1 1 280px; }
.become .c-text { margin: 2px 0 0; }
.b-title { font-weight: 700; color: var(--text); font-size: 14px; }
@media (max-width: 700px) { .q-grid { grid-template-columns: repeat(2, 1fr); } }
</style>
