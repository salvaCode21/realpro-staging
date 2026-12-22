<template>
  <section id="reminders" class="ct">
    <!-- Reminders bar -->
    <div class="ct-bar" :class="{ hot: totalAlerts > 0 }">
      <i class="bi bi-bell-fill ct-bell"></i>
      <span class="ct-bar-title">Reminders</span>
      <span v-if="totalAlerts" class="ct-bar-count">{{ totalAlerts }} action{{ totalAlerts === 1 ? '' : 's' }} waiting for you</span>
      <span v-else class="ct-bar-calm">{{ tabs.length ? "You're all caught up" : "Nothing to track yet" }}</span>
    </div>

    <!-- Nothing to track yet: say why, and how to get started. -->
    <div v-if="!tabs.length" class="ct-empty">
      <i class="bi bi-buildings"></i>
      <div class="ct-empty-title">No properties to track yet</div>
      <p>Reminders and your voting appear here once you show share interest in a property.
        Each property gets its own tab with the DB, KR1, KR2, BATNA, MAQ, MH and MI stages, your votes and your voting history.</p>
      <Link href="/properties" class="ui-btn ui-btn-primary ui-btn-sm">Browse properties</Link>
    </div>

    <!-- Property tabs -->
    <div v-if="tabs.length" class="ct-tabs" role="tablist">
      <button v-for="t in tabs" :key="t.key" role="tab" :aria-selected="t.key === activeKey"
        :class="['ct-tab', { on: t.key === activeKey }]" @click="activeKey = t.key">
        <span class="ct-tab-label">{{ t.label }}</span>
        <span class="ct-tab-sub">{{ t.title }}</span>
        <span v-if="t.alerts" class="ct-tab-dot" :title="t.alerts + ' pending'">{{ t.alerts }}</span>
      </button>
    </div>

    <div v-if="tab" class="ct-panel">
      <div class="ct-head">
        <div>
          <div class="ct-title">{{ tab.title }} <span v-if="tab.ref" class="ct-ref">{{ tab.ref }}</span></div>
          <div class="ct-meta">
            <span v-if="tab.group_name"><i class="bi bi-people"></i> {{ tab.group_name }}</span>
            <span><i class="bi bi-flag"></i> {{ tab.stage_label }}</span>
            <span><i class="bi bi-pie-chart"></i> {{ tab.my_stake }}% share</span>
            <span v-if="tab.deadline" class="ct-due"><i class="bi bi-hourglass-split"></i> Round closes {{ until(tab.deadline) }}</span>
          </div>
        </div>
        <div class="ct-links">
          <Link v-if="tab.group_url" :href="tab.group_url" class="ct-link">Open group page <i class="bi bi-arrow-right"></i></Link>
          <Link v-if="tab.property_url" :href="tab.property_url" class="ct-link">View property <i class="bi bi-arrow-right"></i></Link>
        </div>
      </div>

      <!-- Stage boxes -->
      <div class="ct-stages">
        <div v-for="s in tab.stages" :key="s.key" :class="['ct-stage', 's-' + s.state]">
          <div class="ct-stage-top">
            <span class="ct-stage-key">{{ s.key }}</span>
            <span class="ct-pill">{{ stateLabel[s.state] }}</span>
          </div>
          <div class="ct-stage-note">{{ s.note }}</div>
          <div v-if="s.deadline && ['pending','soon'].includes(s.state)" class="ct-stage-due">Closes {{ until(s.deadline) }}</div>
          <Link v-if="s.url && s.cta" :href="s.url" class="ct-stage-cta">{{ s.cta }} <i class="bi bi-arrow-right"></i></Link>
        </div>
      </div>

      <!-- KR table: DB questions -->
      <div v-if="tab.db_rows.length" class="ct-block">
        <div class="ct-block-title">Your DB votes and KR responses</div>
        <div class="ct-table">
          <div class="ct-tr ct-th">
            <div>Question</div><div>Option voted</div><div>KR response received</div><div>Change</div>
          </div>
          <template v-for="r in tab.db_rows" :key="r.question_id">
            <div class="ct-tr">
              <div class="ct-q"><b>{{ r.code }}</b> {{ r.label }}</div>
              <div>
                <template v-if="r.voted">
                  <span class="ct-opt">{{ r.voted.code }}</span> {{ r.voted.name }}
                  <span class="ct-small">{{ r.voted_in }}</span>
                </template>
                <span v-else class="ct-muted">Not voted yet</span>
              </div>
              <div>
                <template v-if="r.kr">
                  <span class="ct-goal">{{ r.kr.stage }} · {{ r.kr.code }}</span> {{ r.kr.label }}
                  <button v-if="r.kr.text" class="ct-mini" @click="toggle(openKr, r.question_id)">{{ openKr[r.question_id] ? 'Hide' : 'Read' }}</button>
                </template>
                <span v-else class="ct-muted">Not received yet</span>
              </div>
              <div>
                <button v-if="r.can_change" class="ct-change" @click="startChange(r)">
                  {{ editing === r.question_id ? 'Cancel' : 'Do you wish to change voting?' }}
                </button>
                <span v-else-if="r.voted" class="ct-voted"><i class="bi bi-check-circle-fill"></i> Voted</span>
                <Link v-else-if="tab.group_id" :href="`/groups/${tab.group_id}/vote`" class="ct-mini">Vote now</Link>
              </div>
            </div>
            <div v-if="openKr[r.question_id] && r.kr" class="ct-krtext">{{ r.kr.text }}</div>
            <div v-if="editing === r.question_id" class="ct-edit">
              <div class="ct-edit-q">Choose your option for {{ r.code }} — {{ r.label }}</div>
              <label v-for="o in r.options" :key="o.id" :class="['ct-choice', { on: choice === o.id }]">
                <input type="radio" :value="o.id" v-model="choice" />
                <span class="ct-opt">{{ o.code }}</span> {{ o.name }}
                <span v-if="r.voted && o.id === r.voted.id" class="ct-small">current</span>
              </label>
              <div class="ct-edit-actions">
                <button class="ui-btn ui-btn-primary ui-btn-sm" :disabled="!choice || choice === r.voted?.id || saving" @click="submitChange(r)">
                  {{ saving ? 'Saving…' : 'Submit' }}
                </button>
                <button class="ui-btn ui-btn-outline ui-btn-sm" @click="editing = null">Cancel</button>
                <Link :href="`/groups/${tab.group_id}/vote`" class="ct-mini">Change all on the voting page</Link>
              </div>
            </div>
          </template>
        </div>
        <div v-if="tab.group_id && !tab.can_change && tab.db_rows.some(r => r.voted)" class="ct-foot">
          This voting round is closed, so your votes are locked. They can be changed again in the next open round.
        </div>
        <div v-if="errors.vote" class="ct-error">{{ errors.vote }}</div>
      </div>

      <!-- BATNA -->
      <div v-if="tab.batna_rows.length" class="ct-block">
        <div class="ct-block-title">BATNA</div>
        <div class="ct-table">
          <div class="ct-tr ct-th"><div>Question</div><div>Your current vote</div><div>Your BATNA answer</div><div>Change</div></div>
          <div v-for="r in tab.batna_rows" :key="r.code" class="ct-tr">
            <div class="ct-q"><b>{{ r.code }}</b> {{ r.label }}</div>
            <div><span class="ct-opt">{{ r.current.code }}</span> {{ r.current.name }}</div>
            <div>
              <span v-if="r.response" :class="['ct-yn', r.response]">{{ r.response === 'yes' ? 'Yes' : 'No' }}</span>
              <span v-else class="ct-wait">Pending</span>
            </div>
            <div>
              <Link v-if="tab.batna_open" :href="`/groups/${tab.group_id}/batna`" class="ct-change">{{ r.response ? 'Do you wish to change voting?' : 'Answer now' }}</Link>
              <span v-else-if="r.response" class="ct-voted"><i class="bi bi-check-circle-fill"></i> Voted</span>
              <span v-else class="ct-muted">Closed</span>
            </div>
          </div>
        </div>
      </div>

      <!-- MAQ -->
      <div v-if="tab.maq_rows.length" class="ct-block">
        <div class="ct-block-title">MAQ</div>
        <div class="ct-table">
          <div class="ct-tr ct-th"><div>Question</div><div>Your MAQ answer</div><div></div><div>Change</div></div>
          <div v-for="r in tab.maq_rows" :key="r.code" class="ct-tr">
            <div class="ct-q"><b>{{ r.code }}</b> {{ r.label }}</div>
            <div>
              <span v-if="r.response" :class="['ct-yn', r.response]">{{ r.response === 'yes' ? 'Yes' : 'No' }}</span>
              <span v-else class="ct-wait">Pending</span>
            </div>
            <div></div>
            <div>
              <Link v-if="tab.maq_open" :href="`/groups/${tab.group_id}/maq`" class="ct-change">{{ r.response ? 'Do you wish to change voting?' : 'Answer now' }}</Link>
              <span v-else-if="r.response" class="ct-voted"><i class="bi bi-check-circle-fill"></i> Voted</span>
              <span v-else class="ct-muted">Closed</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Voting history: Share / DB / BATNA / MAQ. A tab opens its history grid below it. -->
      <div v-if="tab.history" class="ct-block">
        <div class="ct-block-title">Voting history</div>
        <div class="vh-tabs">
          <button v-for="h in histTabs" :key="h.key" :class="['vh-tab', { on: hist === h.key }]" @click="hist = hist === h.key ? null : h.key">
            {{ h.label }} <span class="vh-n">{{ tab.history[h.key].columns.length }}</span>
            <i :class="['bi', hist === h.key ? 'bi-chevron-up' : 'bi-chevron-down']"></i>
          </button>
        </div>
        <template v-if="hist">
          <div v-if="!tab.history[hist].columns.length" class="vh-empty">No {{ histTabs.find(h => h.key === hist).label }} changes recorded yet.</div>
          <div v-else class="vh-wrap">
            <table class="vh">
              <thead>
                <tr>
                  <th class="vh-q">{{ hist === 'share' ? '' : 'Question' }}</th>
                  <th v-for="c in tab.history[hist].columns" :key="c.key">
                    <div class="vh-date">{{ fmtDate(c.at) }}</div>
                    <div class="vh-time">{{ fmtTime(c.at) }}</div>
                    <div v-if="c.tags.length" class="vh-tag">{{ c.tags.join(' · ') }}</div>
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in tab.history[hist].rows" :key="r.code">
                  <th class="vh-q"><b v-if="r.code !== 'SHARE'">{{ r.code }}</b> {{ r.label }}</th>
                  <td v-for="c in tab.history[hist].columns" :key="c.key">
                    <span v-if="r.cells[c.key]" :class="['vh-cell', { changed: r.cells[c.key].changed, first: r.cells[c.key].first }]" :title="r.cells[c.key].title || ''">
                      {{ r.cells[c.key].value }}<small v-if="r.cells[c.key].title && hist !== 'share'">{{ r.cells[c.key].title }}</small>
                    </span>
                    <span v-else class="vh-none">—</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="tab.history[hist].columns.length" class="vh-legend">
            <span class="vh-cell first">First</span> first entry
            <span class="vh-cell changed">Changed</span> different from the previous entry
            <span class="vh-cell">Same</span> re-submitted unchanged
          </div>
        </template>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const props = defineProps({ tabs: { type: Array, default: () => [] } })
const page = usePage()
const errors = computed(() => page.props.errors || {})

const activeKey = ref(props.tabs[0]?.key)
watch(() => props.tabs, (t) => { if (!t.some(x => x.key === activeKey.value)) activeKey.value = t[0]?.key })
const tab = computed(() => props.tabs.find(t => t.key === activeKey.value))
watch(activeKey, () => { hist.value = null })
const totalAlerts = computed(() => props.tabs.reduce((n, t) => n + t.alerts, 0))

const stateLabel = {
  pending: 'Pending', voted: 'Voted', upcoming: 'Upcoming', soon: 'Starts soon',
  locked: 'Locked', not_required: 'Not needed', closed: 'Closed',
}

const histTabs = [
  { key: 'share', label: 'Share' }, { key: 'db', label: 'DB' },
  { key: 'batna', label: 'BATNA' }, { key: 'maq', label: 'MAQ' },
]
const hist = ref(null)
const fmtDate = (iso) => new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
const fmtTime = (iso) => new Date(iso).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' })

const openKr = reactive({})
const toggle = (obj, k) => { obj[k] = !obj[k] }

const editing = ref(null)
const choice = ref(null)
const saving = ref(false)
function startChange(r) {
  if (editing.value === r.question_id) { editing.value = null; return }
  editing.value = r.question_id
  choice.value = r.voted?.id ?? null
}
function submitChange(r) {
  saving.value = true
  router.post(`/dashboard/groups/${tab.value.group_id}/change-vote`, { question_id: r.question_id, option_id: choice.value }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { editing.value = null },
    onFinish: () => { saving.value = false },
  })
}

// Live "closes in ..." text, refreshed every minute.
const now = ref(Date.now())
let timer
onMounted(() => { timer = setInterval(() => { now.value = Date.now() }, 60000) })
onBeforeUnmount(() => clearInterval(timer))
function until(iso) {
  const ms = new Date(iso).getTime() - now.value
  if (ms <= 0) return 'now'
  const h = Math.floor(ms / 3600000), d = Math.floor(h / 24)
  if (d >= 1) return `in ${d}d ${h % 24}h`
  if (h >= 1) return `in ${h}h ${Math.floor(ms / 60000) % 60}m`
  return `in ${Math.max(1, Math.floor(ms / 60000))}m`
}
</script>

<style scoped>
.ct { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; margin-bottom: 24px; overflow: hidden; box-shadow: 0 6px 20px -14px rgba(15,23,42,.35); }

.ct-bar { display: flex; align-items: center; gap: 10px; padding: 11px 18px; background: var(--surface-2); border-bottom: 1px solid var(--border); font-size: 14px; }
.ct-bar.hot { background: linear-gradient(90deg, #fee2e2, #fff1f2); border-bottom-color: #fecaca; }
.ct-bell { color: var(--muted); }
.ct-bar.hot .ct-bell { color: #dc2626; animation: ct-ring 1.6s ease-in-out infinite; transform-origin: 50% 0; }
.ct-bar-title { font-weight: 700; color: var(--text); letter-spacing: .02em; text-transform: uppercase; font-size: 12px; }
.ct-bar-count { color: #b91c1c; font-weight: 700; animation: ct-blink 1.4s ease-in-out infinite; }
.ct-bar-calm { color: var(--text-2); }

.ct-tabs { display: flex; gap: 6px; padding: 12px 14px 0; overflow-x: auto; border-bottom: 1px solid var(--border); }
.ct-tab { position: relative; display: flex; flex-direction: column; align-items: flex-start; gap: 1px; padding: 8px 14px 10px; min-width: 150px; max-width: 230px;
  background: transparent; border: 1px solid transparent; border-bottom: 0; border-radius: 10px 10px 0 0; cursor: pointer; font: inherit; text-align: left; color: var(--text-2); }
.ct-tab:hover { background: var(--surface-2); }
.ct-tab.on { background: var(--surface); border-color: var(--border); color: var(--text); margin-bottom: -1px; box-shadow: inset 0 3px 0 var(--primary); }
.ct-tab-label { font-weight: 700; font-size: 14px; }
.ct-tab-sub { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%; }
.ct-tab-dot { position: absolute; top: 6px; right: 8px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; background: #dc2626; color: #fff;
  font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; animation: ct-pulse-red 1.6s ease-out infinite; }

.ct-panel { padding: 16px 18px 18px; }
.ct-empty { padding: 28px 20px; text-align: center; display: grid; justify-items: center; gap: 8px; }
.ct-empty > .bi { font-size: 30px; color: var(--muted); }
.ct-empty-title { font-size: 16px; font-weight: 700; color: var(--text); }
.ct-empty p { margin: 0 auto 6px; max-width: 560px; font-size: 13px; line-height: 1.55; color: var(--text-2); }
.ct-head { display: flex; justify-content: space-between; gap: 12px 24px; flex-wrap: wrap; margin-bottom: 14px; }
.ct-title { font-size: 17px; font-weight: 700; color: var(--text); }
.ct-ref { font-family: var(--font-mono); font-size: 12px; color: var(--muted); font-weight: 400; margin-left: 6px; }
.ct-meta { display: flex; flex-wrap: wrap; gap: 6px 16px; margin-top: 4px; font-size: 13px; color: var(--text-2); }
.ct-meta .bi { color: var(--muted); }
.ct-due { color: #b45309; font-weight: 600; }
.ct-links { display: flex; gap: 14px; align-items: center; }
.ct-link { font-size: 13px; font-weight: 700; color: var(--primary-text); text-decoration: none; }
.ct-link:hover { text-decoration: underline; }

.ct-stages { display: grid; grid-template-columns: repeat(7, minmax(128px, 1fr)); gap: 8px; overflow-x: auto; padding-bottom: 4px; }
.ct-stage { display: flex; flex-direction: column; gap: 6px; padding: 10px; border-radius: 10px; border: 1px solid var(--border); background: var(--bg); min-height: 116px; }
.ct-stage-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
.ct-stage-key { font-weight: 700; font-size: 15px; color: var(--text); }
.ct-pill { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: rgba(15,23,42,.06); color: var(--text-2); white-space: nowrap; }
.ct-stage-note { font-size: 12px; color: var(--text-2); line-height: 1.35; flex: 1; }
.ct-stage-due { font-size: 11px; font-weight: 700; color: #b45309; }
.ct-stage-cta { font-size: 12px; font-weight: 700; color: var(--primary-text); text-decoration: none; }
.ct-stage-cta:hover { text-decoration: underline; }

.s-voted { background: #ecfdf5; border-color: #a7f3d0; }
.s-voted .ct-pill { background: #16a34a; color: #fff; }
.s-pending { background: #fff7ed; border-color: #fdba74; animation: ct-flash 1.6s ease-in-out infinite; }
.s-pending .ct-pill { background: #dc2626; color: #fff; }
.s-pending .ct-stage-cta { color: #c2410c; }
.s-soon { background: #fffbeb; border-color: #fde68a; }
.s-soon .ct-pill { background: #f59e0b; color: #fff; }
.s-not_required .ct-pill { background: #e2e8f0; color: #475569; }
.s-locked, .s-upcoming { opacity: .8; }
.s-closed .ct-pill { background: #cbd5e1; color: #334155; }

.ct-block { margin-top: 18px; }
.ct-block-title { font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--text-2); margin-bottom: 8px; }
.ct-table { border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
.ct-tr { display: grid; grid-template-columns: 1.4fr 1.4fr 1.6fr 1.2fr; gap: 10px; padding: 10px 12px; border-top: 1px solid var(--border); font-size: 13px; color: var(--text); align-items: center; }
.ct-tr:first-child { border-top: 0; }
.ct-th { background: var(--surface-2); font-size: 12px; font-weight: 700; color: var(--text-2); }
.ct-q b { color: var(--primary-text); margin-right: 4px; }
.ct-opt { display: inline-block; min-width: 20px; text-align: center; font-weight: 700; font-size: 12px; padding: 1px 6px; border-radius: 6px; background: var(--primary-soft, rgba(15,118,110,.1)); color: var(--primary-text); margin-right: 4px; text-transform: uppercase; }
.ct-goal { font-weight: 700; font-size: 12px; color: #7c3aed; margin-right: 4px; }
.ct-small { display: block; font-size: 11px; color: var(--muted); margin-top: 2px; }
.ct-muted { color: var(--muted); }
.ct-wait { font-weight: 700; color: #dc2626; animation: ct-blink 1.4s ease-in-out infinite; }
.ct-voted { color: #16a34a; font-weight: 700; }
.ct-yn { font-weight: 700; padding: 2px 10px; border-radius: 999px; font-size: 12px; }
.ct-yn.yes { background: #dcfce7; color: #166534; }
.ct-yn.no { background: #fee2e2; color: #991b1b; }
.ct-mini { background: none; border: 0; padding: 0; margin-left: 6px; font: inherit; font-size: 12px; font-weight: 700; color: var(--primary-text); cursor: pointer; text-decoration: underline; }
.ct-change { display: inline-block; background: transparent; border: 1px solid var(--primary); color: var(--primary-text); border-radius: 8px; padding: 6px 10px;
  font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none; text-align: center; }
.ct-change:hover { background: rgba(15,118,110,.08); }
.ct-krtext { padding: 10px 14px; background: #faf5ff; border-top: 1px dashed #ddd6fe; font-size: 13px; line-height: 1.5; color: var(--text); white-space: pre-line; }
.ct-edit { padding: 12px 14px; background: var(--surface-2); border-top: 1px dashed var(--border); }
.ct-edit-q { font-size: 13px; font-weight: 700; margin-bottom: 8px; color: var(--text); }
.ct-choice { display: flex; align-items: center; gap: 6px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; background: var(--surface); margin-bottom: 6px; font-size: 13px; cursor: pointer; }
.ct-choice.on { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(15,118,110,.15); }
.ct-choice .ct-small { display: inline; margin: 0 0 0 auto; }
.ct-edit-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-top: 10px; }
.ct-foot { font-size: 12px; color: var(--muted); margin-top: 8px; }
.ct-error { margin-top: 8px; font-size: 13px; color: #b91c1c; font-weight: 600; }

.vh-tabs { display: flex; gap: 8px; flex-wrap: wrap; }
.vh-tab { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface);
  font: inherit; font-size: 13px; font-weight: 700; color: var(--text-2); cursor: pointer; }
.vh-tab:hover { border-color: var(--primary); color: var(--primary-text); }
.vh-tab.on { background: var(--primary); border-color: var(--primary); color: #fff; }
.vh-n { font-size: 11px; padding: 0 6px; border-radius: 999px; background: rgba(15,23,42,.08); }
.vh-tab.on .vh-n { background: rgba(255,255,255,.25); }
.vh-empty { margin-top: 10px; padding: 14px; font-size: 13px; color: var(--muted); border: 1px dashed var(--border); border-radius: 10px; }
.vh-wrap { margin-top: 10px; overflow-x: auto; border: 1px solid var(--border); border-radius: 10px; }
.vh { border-collapse: collapse; width: 100%; font-size: 13px; }
.vh th, .vh td { padding: 8px 10px; border-bottom: 1px solid var(--border); border-left: 1px solid var(--border); text-align: left; vertical-align: top; white-space: nowrap; }
.vh tr:last-child th, .vh tr:last-child td { border-bottom: 0; }
.vh thead th { background: var(--surface-2); font-weight: 700; }
.vh .vh-q { position: sticky; left: 0; background: var(--surface); border-left: 0; min-width: 190px; white-space: normal; font-weight: 400; z-index: 1; }
.vh thead .vh-q { background: var(--surface-2); }
.vh-q b { color: var(--primary-text); margin-right: 4px; }
.vh-date { font-size: 12px; color: var(--text); }
.vh-time { font-size: 11px; color: var(--muted); font-weight: 400; }
.vh-tag { margin-top: 3px; font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #7c3aed; }
.vh-cell { display: inline-block; padding: 3px 8px; border-radius: 6px; background: rgba(15,23,42,.05); font-weight: 700; color: var(--text); }
.vh-cell small { display: block; font-weight: 400; font-size: 11px; color: var(--text-2); max-width: 180px; white-space: normal; }
.vh-cell.first { background: rgba(15,118,110,.1); color: var(--primary-text); }
.vh-cell.changed { background: #fef3c7; color: #92400e; box-shadow: inset 0 0 0 1px #fcd34d; }
.vh-none { color: var(--border); }
.vh-legend { display: flex; flex-wrap: wrap; gap: 6px 8px; align-items: center; margin-top: 8px; font-size: 12px; color: var(--muted); }
.vh-legend .vh-cell { font-size: 11px; padding: 1px 6px; margin-left: 6px; }

@keyframes ct-flash { 0%, 100% { box-shadow: 0 0 0 0 rgba(220,38,38,0); } 50% { box-shadow: 0 0 0 4px rgba(220,38,38,.22); border-color: #f87171; } }
@keyframes ct-blink { 0%, 100% { opacity: 1; } 50% { opacity: .45; } }
@keyframes ct-pulse-red { 0% { box-shadow: 0 0 0 0 rgba(220,38,38,.5); } 100% { box-shadow: 0 0 0 8px rgba(220,38,38,0); } }
@keyframes ct-ring { 0%, 60%, 100% { transform: rotate(0); } 10%, 30% { transform: rotate(14deg); } 20%, 40% { transform: rotate(-14deg); } }
@media (prefers-reduced-motion: reduce) { .s-pending, .ct-bar-count, .ct-wait, .ct-tab-dot, .ct-bar.hot .ct-bell { animation: none; } }

@media (max-width: 760px) {
  .ct-panel { padding: 14px; }
  .ct-stages { grid-template-columns: repeat(7, 140px); }
  .ct-th { display: none; }
  .ct-tr { grid-template-columns: 1fr 1fr; }
  .ct-q { grid-column: 1 / -1; }
}
</style>
