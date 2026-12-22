<template>
  <AppLayout>
    <div class="rec">
      <div class="rec-head">
        <h1>My Records</h1>
        <p>Every record you are part of, in one place: Consensus, Deal and Registration Records, your Accord Cards and every signature you've given.</p>
      </div>

      <div class="rec-sum">
        <div class="sum"><div class="sum-num">{{ summary.documents }}</div><div class="sum-lbl">Documents ready</div></div>
        <div class="sum"><div class="sum-num">{{ summary.signed }}</div><div class="sum-lbl">Signatures given</div></div>
        <div :class="['sum', { hot: summary.to_sign }]"><div class="sum-num">{{ summary.to_sign }}</div><div class="sum-lbl">Waiting for your signature</div></div>
        <div class="sum"><div class="sum-num">{{ summary.accords }}</div><div class="sum-lbl">Accord Cards</div></div>
      </div>

      <div v-if="!properties.length" class="rec-empty">
        <i class="bi bi-folder2-open"></i>
        <div class="rec-empty-title">No records yet</div>
        <p>Records are created as a property group moves forward: the Consensus Record once your group agrees, then the Deal Record and the Registration Record. They will all be listed here.</p>
      </div>

      <div v-for="p in properties" :key="p.group_id" class="rp">
        <div class="rp-top">
          <div>
            <div class="rp-title">{{ p.title }} <span v-if="p.ref" class="rp-ref">{{ p.ref }}</span></div>
            <div class="rp-group"><i class="bi bi-people"></i> {{ p.group_name }}<span v-if="p.as_seller" class="rp-seller">You are the seller</span></div>
          </div>
          <Link v-if="p.accord" :href="p.accord.url" class="rp-accord">
            <i class="bi bi-award"></i> Accord Card
            <small v-if="p.accord.reached_at">Agreed {{ fmt(p.accord.reached_at) }}</small>
          </Link>
          <span v-else class="rp-accord off"><i class="bi bi-award"></i> Accord Card <small>Not reached yet</small></span>
        </div>

        <div class="rp-docs">
          <div class="rd rd-head"><div>Document</div><div>Status</div><div>Your signature</div><div></div></div>
          <div v-for="d in p.docs" :key="d.key" class="rd">
            <div class="rd-name"><i class="bi bi-file-earmark-pdf"></i> {{ d.label }}</div>
            <div>
              <span v-if="d.generated_at" class="st ok">Ready · {{ fmt(d.generated_at) }}</span>
              <span v-else-if="d.exists" class="st wait">Being prepared</span>
              <span v-else class="st off">Not started</span>
            </div>
            <div>
              <span v-if="d.signed_at" class="sig"><i class="bi bi-pen"></i> Signed {{ fmt(d.signed_at) }}<small v-if="d.signed_name">as {{ d.signed_name }}</small></span>
              <Link v-else-if="d.needs_signature" :href="d.page_url" class="sign-now">Sign now <i class="bi bi-arrow-right"></i></Link>
              <span v-else class="st off">—</span>
            </div>
            <div class="rd-actions">
              <a v-if="d.pdf_url" :href="d.pdf_url" target="_blank" rel="noopener" class="dl"><i class="bi bi-download"></i> PDF</a>
              <Link v-if="d.exists" :href="d.page_url" class="open">Open</Link>
            </div>
          </div>
        </div>

        <div v-if="p.attachments.length" class="rp-att">
          <span class="rp-att-lbl">Attachments</span>
          <a v-for="a in p.attachments" :key="a.url" :href="a.url" target="_blank" rel="noopener" class="att"><i class="bi bi-paperclip"></i> {{ a.label }}</a>
        </div>
      </div>

      <div v-if="signatures.length" class="rec-sigs">
        <div class="rec-sigs-title">All my signatures</div>
        <div class="sg sg-head"><div>Signed on</div><div>Document</div><div>Property</div><div>Signed as</div></div>
        <Link v-for="(s, i) in signatures" :key="i" :href="s.page_url" class="sg">
          <div>{{ s.signed_at ? fmtFull(s.signed_at) : '—' }}</div>
          <div><b>{{ s.document }}</b></div>
          <div>{{ s.property }} <small>{{ s.group }}</small></div>
          <div>{{ s.signed_name || '—' }} <small v-if="s.as_seller">(seller)</small></div>
        </Link>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps({
  properties: { type: Array, default: () => [] },
  signatures: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
  tracker: { type: Array, default: () => [] },
})

const fmt = (iso) => new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
const fmtFull = (iso) => new Date(iso).toLocaleString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
</script>

<style scoped>
.rec { max-width: 1040px; margin: 0 auto; padding: 28px 24px 48px; }
.rec-head h1 { font-size: 24px; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -.02em; }
.rec-head p { margin: 4px 0 20px; color: var(--text-2); font-size: 14px; }

.rec-sum { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 22px; }
.sum { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; }
.sum-num { font-size: 24px; font-weight: 700; color: var(--text); }
.sum-lbl { font-size: 12px; color: var(--text-2); margin-top: 2px; }
.sum.hot { border-color: #fca5a5; background: #fff7ed; }
.sum.hot .sum-num { color: #b91c1c; }

.rec-empty { text-align: center; padding: 36px 20px; background: var(--surface); border: 1px dashed var(--border); border-radius: 14px; display: grid; justify-items: center; gap: 8px; }
.rec-empty > .bi { font-size: 30px; color: var(--muted); }
.rec-empty-title { font-size: 16px; font-weight: 700; color: var(--text); }
.rec-empty p { margin: 0; max-width: 560px; font-size: 13px; line-height: 1.55; color: var(--text-2); }

.rp { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 18px; margin-bottom: 14px; }
.rp-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.rp-title { font-size: 16px; font-weight: 700; color: var(--text); }
.rp-ref { font-family: var(--font-mono); font-size: 12px; color: var(--muted); font-weight: 400; margin-left: 6px; }
.rp-group { font-size: 13px; color: var(--text-2); margin-top: 2px; }
.rp-seller { margin-left: 8px; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #ede9fe; color: #5b21b6; }
.rp-accord { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 10px; background: linear-gradient(135deg, #fef3c7, #fde68a); color: #78350f; font-weight: 700; font-size: 13px; text-decoration: none; }
.rp-accord small { font-weight: 400; font-size: 11px; opacity: .85; }
.rp-accord.off { background: var(--surface-2); color: var(--muted); }

.rp-docs { border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
.rd { display: grid; grid-template-columns: 1.3fr 1fr 1.3fr 0.9fr; gap: 10px; padding: 10px 12px; border-top: 1px solid var(--border); align-items: center; font-size: 13px; color: var(--text); }
.rd:first-child { border-top: 0; }
.rd-head { background: var(--surface-2); font-size: 12px; font-weight: 700; color: var(--text-2); }
.rd-name { font-weight: 700; }
.rd-name .bi { color: #dc2626; margin-right: 4px; }
.st { font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
.st.ok { background: #dcfce7; color: #166534; }
.st.wait { background: #fef3c7; color: #92400e; }
.st.off { background: none; color: var(--muted); font-weight: 400; padding: 0; }
.sig { color: #166534; font-weight: 600; }
.sig small { display: block; font-weight: 400; color: var(--muted); font-size: 11px; }
.sign-now { font-weight: 700; color: #c2410c; text-decoration: none; animation: blink 1.4s ease-in-out infinite; }
.rd-actions { display: flex; gap: 10px; justify-content: flex-end; }
.dl, .open { font-size: 12px; font-weight: 700; text-decoration: none; color: var(--primary-text); }
.dl { padding: 4px 10px; border: 1px solid var(--primary); border-radius: 8px; }
.dl:hover, .open:hover { text-decoration: underline; }

.rp-att { display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; margin-top: 10px; font-size: 13px; }
.rp-att-lbl { font-size: 12px; font-weight: 700; color: var(--text-2); }
.att { color: var(--primary-text); text-decoration: none; }
.att:hover { text-decoration: underline; }

.rec-sigs { margin-top: 24px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; }
.rec-sigs-title { padding: 12px 16px; font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--text-2); }
.sg { display: grid; grid-template-columns: 1.1fr 1fr 1.4fr 1fr; gap: 10px; padding: 10px 16px; border-top: 1px solid var(--border); font-size: 13px; color: var(--text); text-decoration: none; }
a.sg:hover { background: var(--surface-2); }
.sg small { display: block; color: var(--muted); font-size: 11px; }
.sg-head { background: var(--surface-2); font-size: 12px; font-weight: 700; color: var(--text-2); }

@keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
@media (prefers-reduced-motion: reduce) { .sign-now { animation: none; } }
@media (max-width: 760px) {
  .rec { padding: 20px 16px 40px; }
  .rec-sum { grid-template-columns: 1fr 1fr; }
  .rd-head, .sg-head { display: none; }
  .rd, .sg { grid-template-columns: 1fr 1fr; }
}
</style>
