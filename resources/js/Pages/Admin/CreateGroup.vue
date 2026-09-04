<template>
  <AppLayout>
    <div class="screen">
      <div class="admin-hdr">
        <div class="back" @click="router.visit('/admin')">← Admin</div>
        <div class="admin-title">Create <em>Group</em></div>
      </div>

      <div class="form-block">
        <div class="section-label">GROUP DETAILS</div>
        <input v-model="form.name" class="input" placeholder="Group name e.g. Group G-002 — Sector 62" />
        <input v-model="form.property_city" class="input" placeholder="Property city" />
        <select v-model="form.property_type" class="input">
          <option value="commercial">Commercial</option>
          <option value="residential">Residential</option>
        </select>
        <input v-model="form.property_cost" class="input" placeholder="Property cost (₹)" type="number" />
      </div>

      <!-- Property link selection -->
      <div class="form-block">
        <div class="section-label">LINK PROPERTY LISTING (optional)</div>
        <select v-model="form.property_link_id" class="input">
          <option value="">No property linked yet</option>
          <option v-for="p in properties" :key="p.id" :value="p.id">
            {{ p.portal_name }} — {{ p.property_title }} — {{ p.city }}
          </option>
        </select>
      </div>

      <!-- Members -->
      <div class="form-block">
        <div class="section-label">ASSIGN MEMBERS</div>
        <div v-for="(member, i) in form.members" :key="i" class="member-row">
          <div class="mr-label">M{{ i+1 }}</div>
          <select v-model="member.user_id" class="input-sm">
            <option value="">Select member</option>
            <option v-for="u in users" :key="u.id" :value="u.id">
              {{ u.name }} — {{ u.phone }} — {{ u.city }}
            </option>
          </select>
          <input v-model="member.stake_pct" class="input-stake" placeholder="%" type="number" min="1" max="99" />
          <button class="btn-remove" @click="removeMember(i)" v-if="form.members.length > 2">✕</button>
        </div>

        <div class="stake-total" :class="{ over: totalStake > 100 }">
          Total stake: {{ totalStake }}% / 100%
          <span v-if="totalStake < 100" class="unallocated">({{ 100 - totalStake }}% unallocated)</span>
          <span v-if="totalStake > 100" class="over-text">OVER 100% — reduce stakes</span>
        </div>

        <button class="btn-add-member" @click="addMember" v-if="form.members.length < 10">
          + Add Member
        </button>
      </div>

      <div v-if="errors.members" class="error">{{ errors.members }}</div>

      <button class="btn-submit" @click="submit" :disabled="submitting || totalStake > 100">
        {{ submitting ? 'Creating...' : 'Create Group →' }}
      </button>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({ users: Array, properties: Array })

const submitting = ref(false)
const errors = ref({})

const form = ref({
  name: '',
  property_city: '',
  property_type: 'commercial',
  property_cost: '',
  property_link_id: '',
  members: [
    { user_id: '', stake_pct: '' },
    { user_id: '', stake_pct: '' },
  ]
})

const totalStake = computed(() => form.value.members.reduce((s, m) => s + (parseFloat(m.stake_pct) || 0), 0))

function addMember() { form.value.members.push({ user_id: '', stake_pct: '' }) }
function removeMember(i) { form.value.members.splice(i, 1) }

function submit() {
  submitting.value = true
  router.post('/admin/groups/create', form.value, {
    onError: (e) => { errors.value = e; submitting.value = false },
    onFinish: () => { submitting.value = false },
  })
}
</script>

<style scoped>
.screen { min-height:calc(100vh - 60px); padding:16px 20px 80px; }
.admin-hdr { display:flex; align-items:center; gap:12px; margin-bottom:20px; }
.back { font-size:12px; color:#aaa; cursor:pointer; }
.back:hover { color:#00f5d4; }
.admin-title { font-size:20px; font-weight:900; color:#fff; letter-spacing:-.02em; }
.admin-title em { font-style:normal; color:#00f5d4; }
.form-block { background:#111; border:1px solid #1e1e1e; border-radius:12px; padding:14px; margin-bottom:14px; }
.section-label { font-size:9px; font-weight:700; color:#888; letter-spacing:.1em; margin-bottom:10px; }
.input { width:100%; background:#0a0a0a; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:10px 12px; font-size:12px; margin-bottom:8px; outline:none; box-sizing:border-box; }
.input:focus { border-color:#00f5d4; }
.member-row { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.mr-label { font-size:11px; font-weight:900; color:#00f5d4; width:24px; flex-shrink:0; }
.input-sm { flex:1; background:#0a0a0a; border:1px solid #1e1e1e; color:#fff; border-radius:8px; padding:8px 10px; font-size:11px; outline:none; }
.input-sm:focus { border-color:#00f5d4; }
.input-stake { width:60px; flex-shrink:0; background:#0a0a0a; border:1px solid #1e1e1e; color:#00f5d4; border-radius:8px; padding:8px; font-size:12px; font-weight:700; outline:none; text-align:center; }
.input-stake:focus { border-color:#00f5d4; }
.btn-remove { background:rgba(239,68,68,.1); border:1px solid #ef4444; color:#ef4444; border-radius:6px; padding:4px 8px; font-size:11px; cursor:pointer; flex-shrink:0; }
.stake-total { font-size:12px; color:#aaa; margin:10px 0; padding:8px 12px; background:#0a0a0a; border-radius:8px; }
.stake-total.over { color:#ef4444; }
.unallocated { color:#00f5d4; }
.over-text { color:#ef4444; font-weight:700; }
.btn-add-member { background:transparent; border:1px dashed #333; color:#aaa; border-radius:8px; padding:8px; width:100%; font-size:12px; cursor:pointer; margin-top:4px; }
.btn-add-member:hover { border-color:#00f5d4; color:#00f5d4; }
.error { font-size:12px; color:#ef4444; margin-bottom:12px; padding:10px 14px; background:rgba(239,68,68,.1); border-radius:8px; }
.btn-submit { width:100%; background:#00f5d4; color:#0a0a0a; border:none; border-radius:10px; padding:14px; font-size:14px; font-weight:900; cursor:pointer; }
.btn-submit:disabled { opacity:.4; cursor:not-allowed; }
</style>
