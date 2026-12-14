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
          <button class="btn-remove" @click="removeMember(i)" v-if="form.members.length > 2"><i class="bi bi-x-lg"></i></button>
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
.back { font-size:13px; color:var(--text-2); cursor:pointer; }
.back:hover { color:var(--primary-text); }
.admin-title { font-size:20px; font-weight: 700; color:var(--text); letter-spacing:-.02em; }
.admin-title em { font-style:normal; color:var(--primary-text); }
.form-block { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:14px; margin-bottom:14px; }
.section-label { font-size:12px; font-weight:700; color:var(--muted); letter-spacing:.1em; margin-bottom:10px; }
.input { width:100%; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:10px 12px; font-size:13px; margin-bottom:8px; outline:none; box-sizing:border-box; }
.input:focus { border-color:var(--primary); }
.member-row { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.mr-label { font-size:13px; font-weight: 700; color:var(--primary-text); width:24px; flex-shrink:0; }
.input-sm { flex:1; background:var(--bg); border:1px solid var(--border); color:var(--text); border-radius:8px; padding:8px 10px; font-size:13px; outline:none; }
.input-sm:focus { border-color:var(--primary); }
.input-stake { width:60px; flex-shrink:0; background:var(--bg); border:1px solid var(--border); color:var(--primary-text); border-radius:8px; padding:8px; font-size:13px; font-weight:700; outline:none; text-align:center; }
.input-stake:focus { border-color:var(--primary); }
.btn-remove { background:rgba(185,28,28,0.1); border:1px solid var(--danger); color:var(--danger); border-radius:6px; padding:4px 8px; font-size:13px; cursor:pointer; flex-shrink:0; }
.stake-total { font-size:13px; color:var(--text-2); margin:10px 0; padding:8px 12px; background:var(--bg); border-radius:8px; }
.stake-total.over { color:var(--danger); }
.unallocated { color:var(--primary-text); }
.over-text { color:var(--danger); font-weight:700; }
.btn-add-member { background:transparent; border:1px dashed var(--border); color:var(--text-2); border-radius:8px; padding:8px; width:100%; font-size:13px; cursor:pointer; margin-top:4px; }
.btn-add-member:hover { border-color:var(--primary); color:var(--primary-text); }
.error { font-size:13px; color:var(--danger); margin-bottom:12px; padding:10px 14px; background:rgba(185,28,28,0.1); border-radius:8px; }
.btn-submit { width:100%; background:var(--primary); color:#fff; border:none; border-radius:10px; padding:14px; font-size:15px; font-weight: 700; cursor:pointer; }
.btn-submit:disabled { opacity:.4; cursor:not-allowed; }
</style>
