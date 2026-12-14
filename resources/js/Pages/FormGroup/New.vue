<template>
  <AppLayout>
    <div class="screen">
      <div class="hdr">
        <div class="back" @click="router.visit('/dashboard')">← Dashboard</div>
        <div class="title">Form Your own Group</div>
      </div>
      <div v-if="$page.props.flash?.status" class="flash">{{ $page.props.flash.status }}</div>

      <form @submit.prevent="submit">
        <!-- 28 Oct 2026, owner's own report: these 4 fields were missing entirely -- the page
             read as asking an already-logged-in member to re-identify themselves. Name/mobile
             are shown read-only (verified account, never re-typed); email is pre-filled if
             already on file, editable if not; willingness to invest is optional. -->
        <div class="section-label">YOUR OWN DETAILS</div>
        <div class="row2">
          <div class="readonly-field">{{ leadUser.name }}</div>
          <div class="readonly-field">+91 {{ leadUser.phone.replace(/^91/, '') }}</div>
        </div>
        <input v-model="form.lead_email" class="input" type="email" placeholder="Your email" />
        <input v-model="form.lead_willingness_to_invest" class="input" placeholder="Your willingness to invest (optional)" />

        <div class="section-label">WHICH PROPERTY DO YOU HAVE IN MIND?</div>
        <select v-model="form.property_id" class="input" required>
          <option value="">Select a property *</option>
          <option v-for="p in properties" :key="p.id" :value="p.id">
            {{ p.reference_code }} — {{ p.property_sub_type || p.property_type }} · {{ p.city }}
            <template v-if="p.expected_price_lacs"> · ₹{{ p.expected_price_lacs }}L</template>
          </option>
        </select>

        <div class="section-label">YOUR OWN DECLARED SHARE</div>
        <p class="hint">This is the combined share you're declaring for this group right now;
          you don't need the full co-owner roster filled in yet to submit.</p>
        <input v-model.number="form.declared_total_stake_pct" class="input pct" type="number" min="1" max="100" placeholder="Your declared combined share % *" />

        <div class="section-label">WHO ARE YOUR CO-OWNERS? (OPTIONAL FOR NOW)</div>
        <p class="hint">Add whatever you already know — even just a name, or nothing at all.
          You can add co-owners or fill in missing details any time, before or after admin
          first admits this group. Each needs a real registered account with a matching mobile
          number before they can actually be added as a member.</p>

        <div v-for="(m, i) in form.members" :key="i" class="member-row">
          <input v-model="m.name" class="input" placeholder="Name" />
          <input v-model="m.mobile" class="input" placeholder="Mobile" />
          <input v-model="m.email" class="input" type="email" placeholder="Email" />
          <input v-model.number="m.pledged_stake_pct" class="input pct" type="number" min="0" max="100" placeholder="%" />
          <button type="button" class="btn-del" @click="form.members.splice(i, 1)"><i class="bi bi-x-lg"></i></button>
        </div>
        <button type="button" class="btn-add" @click="form.members.push({ name: '', mobile: '', email: '', pledged_stake_pct: null })">+ Add co-owner slot</button>

        <div class="total-row" :class="{ over: totalPct > 100 }">
          Total declared: {{ totalPct }}%
          <span v-if="totalPct > 100"> — exceeds 100%</span>
        </div>

        <button class="btn-main" type="submit" :disabled="totalPct > 100 || !form.property_id || !form.declared_total_stake_pct">Submit for Admin Review →</button>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ properties: Array, leadUser: Object, prefill: Object })

// 28 Nov 2026 -- a reserve-listed member's own group-chat notice links here with their
// pre-exclusion stake and the same property already filled in -- a convenience default,
// never forced; both fields stay fully editable.
const form = ref({
  property_id: props.prefill?.property_id || '',
  declared_total_stake_pct: props.prefill?.stake_pct ?? null,
  lead_email: props.leadUser?.email || '',
  lead_willingness_to_invest: '',
  members: [],
})

// 26 Oct 2026 -- incremental roster: the lead's own declared_total_stake_pct counts once,
// plus whatever co-owner pledges are already filled in (blank slots contribute 0).
const totalPct = computed(() =>
  (Number(form.value.declared_total_stake_pct) || 0) +
  form.value.members.reduce((sum, m) => sum + (Number(m.pledged_stake_pct) || 0), 0)
)

function submit() {
  router.post('/form-group/new', form.value)
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 16px 20px 80px; }
.hdr { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
.back { font-size: 13px; color: var(--subtle); cursor: pointer; }
.back:hover { color: var(--primary-text); }
.title { font-size: 16px; font-weight: 700; color: var(--text); flex: 1; }
.flash { background: rgba(15,118,110,0.1); color: var(--primary-text); padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
.section-label { font-size: 12px; font-weight: 700; color: var(--subtle); letter-spacing: .1em; margin: 18px 0 8px; }
.hint { font-size: 13px; color: var(--subtle); margin: 0 0 12px; line-height: 1.5; }
.input { width: 100%; background: var(--surface); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 10px 12px; font-size: 14px; outline: none; box-sizing: border-box; font-family: var(--font); margin-bottom: 8px; }
.input:focus { border-color: var(--primary); }
.row2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 8px; margin-bottom: 8px; }
.readonly-field { background: var(--surface); border: 1px solid var(--border); color: var(--primary-text); border-radius: 8px; padding: 10px 12px; font-size: 14px; font-weight: 700; box-sizing: border-box; }
.member-row { display: flex; gap: 6px; align-items: center; margin-bottom: 8px; }
.member-row .input.pct { max-width: 70px; flex-shrink: 0; }
.btn-del { background: rgba(185,28,28,0.1); border: 1px solid var(--danger); color: var(--danger); border-radius: 6px; padding: 8px 10px; font-size: 13px; cursor: pointer; flex-shrink: 0; }
.btn-del:disabled { opacity: .3; cursor: not-allowed; }
.btn-add { background: transparent; border: 1px dashed var(--border); color: var(--primary-text); border-radius: 8px; padding: 8px; font-size: 13px; cursor: pointer; width: 100%; margin-bottom: 12px; }
.total-row { font-size: 13px; color: var(--text-2); margin: 10px 0; }
.total-row.over { color: var(--danger); font-weight: 700; }
.btn-main { width: 100%; background: var(--primary); color: #fff; border: none; border-radius: 10px; padding: 14px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; }
.btn-main:disabled { opacity: .4; cursor: not-allowed; }
</style>
