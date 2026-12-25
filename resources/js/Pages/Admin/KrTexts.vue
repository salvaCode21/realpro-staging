<template>
  <AppLayout>
    <div class="kr">
      <div class="ui-page-header">
        <div><div class="ui-page-title">KR Texts</div></div>
        <div class="hdr-note"><i class="bi bi-shield-check"></i> Edits apply to the next message sent. Messages members already received never change.</div>
      </div>

      <!-- KPI tiles (double as quick filters) -->
      <div class="tiles">
        <button v-for="t in tiles" :key="t.key" :class="['ui-card', 'tile', { on: t.on }]" :disabled="!t.click" @click="t.click && t.click()">
          <span class="tl"><i :class="['bi', t.icon]" :style="{ color: t.color }"></i> {{ t.label }}</span>
          <span class="tv">{{ t.value }}</span>
          <span class="th">{{ t.hint }}</span>
        </button>
      </div>

      <!-- Filter bar -->
      <div class="ui-card fbar">
        <div class="baskets" role="tablist" aria-label="Basket">
          <button v-for="b in baskets" :key="b.key" role="tab" :aria-selected="f.basket === b.key" :class="['bk', { on: f.basket === b.key }]" @click="f.basket = b.key">
            {{ b.label }} <span class="bc">{{ b.count }}</span>
          </button>
        </div>
        <div class="frow">
          <div class="search">
            <i class="bi bi-search"></i>
            <input v-model="f.q" class="ui-form-control" placeholder="Search code, question wording or message text…" />
          </div>
          <select v-model="f.goal" class="ui-form-control" aria-label="GOAL code">
            <option value="">All GOAL codes</option>
            <option v-for="(label, g) in goals" :key="g" :value="g">GOAL-{{ g }} · {{ label }}</option>
          </select>
          <select v-model="f.status" class="ui-form-control" aria-label="Status">
            <option value="">Active and inactive</option>
            <option value="active">Active only</option>
            <option value="inactive">Inactive only</option>
          </select>
          <label class="tg"><input v-model="f.missing" type="checkbox" /> Missing responses only</label>
          <label class="tg"><input v-model="f.low" type="checkbox" /> Low move rate (under 30%)</label>
          <button v-if="anyFilter" class="ui-btn ui-btn-ghost ui-btn-sm" @click="resetFilters"><i class="bi bi-x-lg"></i> Clear</button>
        </div>
      </div>

      <!-- View tabs -->
      <div class="tabs" role="tablist">
        <button role="tab" :class="['tab', { on: view === 'grid' }]" :aria-selected="view === 'grid'" @click="view = 'grid'">
          <i class="bi bi-grid-3x3-gap"></i> Questions &amp; responses <span class="tc">{{ gridRows.length }}</span>
        </button>
        <button role="tab" :class="['tab', { on: view === 'list' }]" :aria-selected="view === 'list'" @click="view = 'list'">
          <i class="bi bi-list-ul"></i> All responses <span class="tc">{{ listRows.length }}</span>
        </button>
        <span class="grow"></span>
        <span class="legend">
          <span><span class="dot good"></span> 60%+ moved</span>
          <span><span class="dot warn"></span> 30–59%</span>
          <span><span class="dot crit"></span> under 30%</span>
          <span><span class="miss-mini">+ Add</span> missing</span>
        </span>
      </div>

      <!-- ================= TAB 1: grid ================= -->
      <div v-if="view === 'grid'" class="ui-card res">
        <div class="table-wrap">
          <table class="grid">
            <thead>
              <tr>
                <th class="st0"></th>
                <th class="st1">Code</th>
                <th class="st2">Question</th>
                <th>Options</th>
                <th class="num">Bar</th>
                <th v-for="g in goalCols" :key="g" class="gh" :title="goals[g]">
                  <span class="gbadge" :style="goalStyle(g)">{{ g }}</span> {{ goals[g] }}
                </th>
                <th>Last edited</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <template v-for="q in gridRows" :key="q.id">
                <tr :class="{ off: !q.is_active, open: expanded === q.id }">
                  <td class="st0">
                    <button class="exp" :aria-expanded="expanded === q.id" :title="expanded === q.id ? 'Hide options' : 'Edit options and option-level responses'" @click="toggleExpand(q)">
                      <i :class="['bi', expanded === q.id ? 'bi-chevron-down' : 'bi-chevron-right']"></i>
                    </button>
                  </td>
                  <td class="st1">
                    <div class="code">{{ q.code }}</div>
                    <div class="sub">{{ q.basket }}<template v-if="q.group_name"> · {{ q.group_name }}</template></div>
                    <span v-if="!q.is_active" class="pill off-p">Inactive</span>
                    <span v-if="q.voting_groups" class="pill live-p" :title="`${q.voting_groups} group(s) are voting on ${q.code} right now`"><i class="bi bi-broadcast"></i> {{ q.voting_groups }} voting</span>
                  </td>

                  <!-- Question cell: click to edit in place -->
                  <td class="st2 qcell">
                    <div v-if="qEdit?.id !== q.id" class="editable" tabindex="0" role="button" title="Click to edit the question" @click="startQEdit(q)" @keydown.enter="startQEdit(q)">
                      <div class="qlabel">{{ q.label }}</div>
                      <div class="qtext">{{ q.question_text }}</div>
                      <i class="bi bi-pencil ed-ic"></i>
                    </div>
                    <div v-else class="inline-ed">
                      <input v-model="qEdit.label" class="ui-form-control" maxlength="100" aria-label="Short label" />
                      <textarea v-model="qEdit.question_text" class="ui-form-control" rows="4" aria-label="Question text"></textarea>
                      <input v-model="qEdit.note" class="ui-form-control" maxlength="300" placeholder="Change note (optional)" />
                      <div v-if="q.voting_groups" class="live-warn"><i class="bi bi-exclamation-triangle"></i> {{ q.voting_groups }} group(s) are voting on {{ q.code }}. They will see the new wording immediately.</div>
                      <div class="ed-act">
                        <button class="ui-btn ui-btn-primary ui-btn-sm" :disabled="busy" @click="saveQuestion(q)">Save</button>
                        <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="qEdit = null">Cancel</button>
                      </div>
                    </div>
                  </td>

                  <td class="opts" @click="openExpand(q)">
                    <span v-for="o in q.options" :key="o.id" :class="['ochip', { anc: o.is_anchor }]" :title="o.display_name">
                      ({{ o.code }}) <template v-if="o.is_anchor"><i class="bi bi-star-fill"></i></template>
                    </span>
                  </td>
                  <td class="num"><span class="bar">{{ fmtPct(q.threshold) }}</span></td>

                  <!-- GOAL cells -->
                  <td v-for="g in goalCols" :key="g" class="gcell">
                    <template v-if="!applies(q, g)"><span class="na" title="This GOAL code does not fire for this question">—</span></template>
                    <template v-else-if="general(q, g)">
                      <button :class="['resp', { inactive: !general(q, g).is_active, sel: drawer?.text?.id === general(q, g).id }]" @click="openText(general(q, g), q)">
                        <span class="rtxt">{{ snippet(general(q, g).template_text) }}</span>
                        <span class="rmeta">
                          <span v-if="!general(q, g).is_active" class="pill off-p">Off</span>
                          <span class="v">v{{ general(q, g).version }}</span>
                          <span v-if="general(q, g).rate !== null" :class="['rate', rateTone(general(q, g).rate)]"><span class="dot"></span>{{ general(q, g).rate }}% moved</span>
                          <span v-else class="dim">not sent yet</span>
                          <span v-if="optionLevelCount(q, g)" class="ov" :title="`${optionLevelCount(q, g)} option-level response(s) override this one`">+{{ optionLevelCount(q, g) }} option</span>
                        </span>
                      </button>
                    </template>
                    <button v-else-if="g === 'D' && !optionLevelCount(q, g)" class="add add-soft" @click="newText(q, g, null)" title="GOAL-D has no responses yet, so it never sends">+ Add</button>
                    <button v-else-if="!optionLevelCount(q, g)" :class="['add', { 'add-soft': !q.is_active }]" @click="newText(q, g, null)"><i class="bi bi-plus-lg"></i> Add</button>
                    <button v-else class="add add-soft" @click="openExpand(q)">{{ optionLevelCount(q, g) }} option-level only</button>
                  </td>

                  <td class="nowrap"><template v-if="q.edited_at"><div>{{ fmtDate(q.edited_at) }}</div><div class="sub">{{ q.edited_by }}</div></template><span v-else class="dim">—</span></td>
                  <td class="menu-cell">
                    <div class="menu-wrap">
                      <button class="ui-btn ui-btn-ghost ui-btn-sm" :aria-expanded="menu === q.id" aria-label="Row menu" @click.stop="menu = menu === q.id ? null : q.id"><i class="bi bi-three-dots-vertical"></i></button>
                      <div v-if="menu === q.id" class="menu" @click.stop>
                        <button @click="menu = null; startQEdit(q)"><i class="bi bi-pencil"></i> Edit question</button>
                        <button @click="menu = null; openExpand(q)"><i class="bi bi-ui-radios"></i> Edit options</button>
                        <button @click="menu = null; openHistory('question', q.id, `${q.code} question`)"><i class="bi bi-clock-history"></i> Question history</button>
                        <button @click="menu = null; toggleQuestion(q)"><i :class="['bi', q.is_active ? 'bi-pause-circle' : 'bi-play-circle']"></i> {{ q.is_active ? 'Make inactive' : 'Make active' }}</button>
                      </div>
                    </div>
                  </td>
                </tr>

                <!-- Expanded row: options + rules + option-level responses -->
                <tr v-if="expanded === q.id" class="xrow">
                  <td :colspan="7 + goalCols.length">
                    <div class="xpanel">
                      <div class="xcol">
                        <div class="xh">Options <span class="dim">· click a name or description to edit</span></div>
                        <div v-for="o in q.options" :key="o.id" :class="['orow', { anc: o.is_anchor }]">
                          <div class="ocode">({{ o.code }})<i v-if="o.is_anchor" class="bi bi-star-fill" title="Anchor option"></i></div>
                          <div class="obody">
                            <template v-if="oEdit?.id !== o.id">
                              <div class="editable" tabindex="0" role="button" @click="startOEdit(o)" @keydown.enter="startOEdit(o)">
                                <div class="oname">{{ o.display_name }} <span v-if="o.is_anchor" class="pill anc-p">Anchor</span></div>
                                <div class="odesc">{{ o.description }}</div>
                                <i class="bi bi-pencil ed-ic"></i>
                              </div>
                            </template>
                            <div v-else class="inline-ed">
                              <input v-model="oEdit.display_name" class="ui-form-control" maxlength="100" aria-label="Option name" />
                              <textarea v-model="oEdit.description" class="ui-form-control" rows="3" aria-label="Option description"></textarea>
                              <input v-model="oEdit.note" class="ui-form-control" maxlength="300" placeholder="Change note (optional)" />
                              <div v-if="q.voting_groups" class="live-warn"><i class="bi bi-exclamation-triangle"></i> {{ q.voting_groups }} group(s) are voting on {{ q.code }}. They will see the new label immediately.</div>
                              <div class="ed-act">
                                <button class="ui-btn ui-btn-primary ui-btn-sm" :disabled="busy" @click="saveOption(q, o)">Save</button>
                                <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="oEdit = null">Cancel</button>
                                <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="openHistory('option', o.id, `${q.code} option (${o.code})`)"><i class="bi bi-clock-history"></i> History</button>
                              </div>
                            </div>
                          </div>
                          <div class="ovotes" :title="`${o.votes} current vote(s) on this option`">{{ o.votes }} <span class="dim">votes</span></div>
                        </div>

                        <div class="rules">
                          <div class="xh">Consensus rules <span v-if="!canRules" class="pill lock-p"><i class="bi bi-lock"></i> Super Admin only</span></div>
                          <div class="rgrid">
                            <label>Anchor option
                              <select v-model="rules.anchor" class="ui-form-control" :disabled="!canRules">
                                <option v-for="o in q.options" :key="o.id" :value="o.code">({{ o.code }}) {{ o.display_name }}</option>
                              </select>
                            </label>
                            <label>Consensus bar for new groups
                              <div class="pct-in"><input v-model.number="rules.threshold" type="number" min="50" max="100" step="1" class="ui-form-control" :disabled="!canRules" /><span>%</span></div>
                            </label>
                          </div>
                          <div v-if="canRules && rulesChanged(q)" class="rule-effect">
                            <div v-if="rules.anchor !== q.anchor_option_code"><i class="bi bi-arrow-repeat"></i> Anchor changes from ({{ q.anchor_option_code }}) to ({{ rules.anchor }}) at the next recalculation, <b>including {{ q.voting_groups }} group(s) voting now</b>. Who counts as "at anchor" and which GOAL code each member gets will change. Closed rounds stay as they are.</div>
                            <div v-if="rules.threshold !== q.threshold"><i class="bi bi-people"></i> New groups will need {{ fmtPct(rules.threshold) }} instead of {{ fmtPct(q.threshold) }}. Groups already formed keep the bar they started with.</div>
                            <input v-model="rules.note" class="ui-form-control" maxlength="300" placeholder="Change note (recommended)" />
                            <div class="ed-act">
                              <button class="ui-btn ui-btn-primary ui-btn-sm" :disabled="busy" @click="saveRules(q)">Save rule change</button>
                              <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="resetRules(q)">Cancel</button>
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="xcol wide">
                        <div class="xh">Option-level responses <span class="dim">· override the general response for members on that option</span></div>
                        <div class="ol-wrap">
                          <table class="ol">
                            <thead><tr><th>Option</th><th v-for="g in goalCols.filter(g => applies(q, g))" :key="g"><span class="gbadge" :style="goalStyle(g)">{{ g }}</span></th></tr></thead>
                            <tbody>
                              <tr v-for="o in q.options" :key="o.id">
                                <td class="nowrap"><b>({{ o.code }})</b> <span class="dim clip">{{ o.display_name }}</span></td>
                                <td v-for="g in goalCols.filter(g => applies(q, g))" :key="g">
                                  <button v-if="optionText(q, g, o.code)" :class="['mini', { inactive: !optionText(q, g, o.code).is_active }]" @click="openText(optionText(q, g, o.code), q)">
                                    v{{ optionText(q, g, o.code).version }}<template v-if="optionText(q, g, o.code).rate !== null"> · {{ optionText(q, g, o.code).rate }}%</template>
                                  </button>
                                  <button v-else class="mini add-mini" :title="`Add GOAL-${g} response only for members on (${o.code})`" @click="newText(q, g, o.code)">+</button>
                                </td>
                              </tr>
                            </tbody>
                          </table>
                        </div>
                        <div class="dim small">Empty means members on that option get the general response in the main row.</div>
                      </div>
                    </div>
                  </td>
                </tr>
              </template>
              <tr v-if="!gridRows.length"><td :colspan="7 + goalCols.length" class="empty">No questions match these filters.</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ================= TAB 2: flat list ================= -->
      <div v-else class="ui-card res">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th v-for="c in listCols" :key="c.key" :class="[c.cls, 'sortable']" :aria-sort="sort.key === c.key ? (sort.dir === 1 ? 'ascending' : 'descending') : 'none'" @click="setSort(c.key)">
                  {{ c.label }} <i v-if="sort.key === c.key" :class="['bi', sort.dir === 1 ? 'bi-caret-up-fill' : 'bi-caret-down-fill']"></i>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in listRows" :key="r.t.id" :class="['rowlink', { off: !r.t.is_active }]" @click="openText(r.t, r.q)">
                <td class="nowrap"><b>{{ r.q.code }}</b></td>
                <td><span class="gbadge" :style="goalStyle(r.t.goal_code)">{{ r.t.goal_code }}</span></td>
                <td>{{ r.t.option_code ? `(${r.t.option_code})` : 'all' }}</td>
                <td class="clip2">{{ r.t.title }}</td>
                <td class="msg">{{ snippet(r.t.template_text, 110) }}</td>
                <td class="num">{{ r.t.sent }}</td>
                <td class="num">{{ r.t.moved }}</td>
                <td class="num"><span v-if="r.t.rate !== null" :class="['rate', rateTone(r.t.rate)]"><span class="dot"></span>{{ r.t.rate }}%</span><span v-else class="dim">—</span></td>
                <td class="num">v{{ r.t.version }}</td>
                <td><span :class="['pill', r.t.is_active ? 'on-p' : 'off-p']">{{ r.t.is_active ? 'Active' : 'Inactive' }}</span></td>
                <td class="nowrap"><template v-if="r.t.edited_at">{{ r.t.edited_by }}<div class="sub">{{ fmtDate(r.t.edited_at) }}</div></template><span v-else class="dim">Seeded</span></td>
              </tr>
              <tr v-if="!listRows.length"><td :colspan="listCols.length" class="empty">No responses match these filters.</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ================= Side panel: one KR response ================= -->
      <transition name="slide">
        <aside v-if="drawer" class="drawer" role="dialog" aria-modal="false" :aria-label="drawerTitle">
          <div class="dh">
            <div>
              <div class="dt"><span class="gbadge" :style="goalStyle(drawer.goal)">{{ drawer.goal }}</span> GOAL-{{ drawer.goal }} · {{ goals[drawer.goal] }}</div>
              <div class="ds">{{ drawer.q.code }} · {{ drawer.q.label }} · {{ drawer.option ? `members on (${drawer.option}) only` : 'all options' }}</div>
            </div>
            <button class="ui-btn ui-btn-ghost ui-btn-sm" aria-label="Close" @click="closeDrawer"><i class="bi bi-x-lg"></i></button>
          </div>

          <div class="dtabs">
            <button :class="{ on: drawer.tab === 'edit' }" @click="drawer.tab = 'edit'">{{ drawer.text ? 'Edit' : 'New response' }}</button>
            <button v-if="drawer.text" :class="{ on: drawer.tab === 'history' }" @click="loadDrawerHistory">History <span class="dim">v{{ drawer.text.version }}</span></button>
          </div>

          <div v-if="drawer.tab === 'edit'" class="dbody">
            <div v-if="drawer.text" class="dstats">
              <div><span class="k">Sent</span><span class="v">{{ drawer.text.sent }}</span></div>
              <div><span class="k">Moved after</span><span class="v">{{ drawer.text.moved }}</span></div>
              <div><span class="k">Move rate</span><span class="v"><template v-if="drawer.text.rate !== null"><span :class="['rate', rateTone(drawer.text.rate)]"><span class="dot"></span>{{ drawer.text.rate }}%</span></template><template v-else>—</template></span></div>
              <div><span class="k">All versions</span><span class="v">{{ drawer.text.sent_all }} sent</span></div>
            </div>

            <div v-if="conflict" class="conflict">
              <div class="ch"><i class="bi bi-people"></i> Another admin saved this response (version {{ conflict.version }}) while you were editing.</div>
              <div class="cgrid">
                <div><div class="cl">Their version</div><pre>{{ conflict.template_text }}</pre></div>
                <div><div class="cl">Your version</div><pre>{{ draft.template_text }}</pre></div>
              </div>
              <div class="ed-act">
                <button class="ui-btn ui-btn-primary ui-btn-sm" @click="saveText(true)">Keep mine</button>
                <button class="ui-btn ui-btn-outline ui-btn-sm" @click="useTheirs">Use theirs</button>
              </div>
            </div>

            <label v-if="!drawer.text && copySources.length" class="fld">Start from another question's GOAL-{{ drawer.goal }} response
              <select class="ui-form-control" @change="copyFrom($event.target.value); $event.target.value = ''">
                <option value="">Choose one to copy…</option>
                <option v-for="s in copySources" :key="s.id" :value="s.id">{{ s.code }} · {{ s.title }}</option>
              </select>
            </label>

            <label class="fld"><span>Title <span class="dim">(admin only, members do not see it)</span></span>
              <input v-model="draft.title" class="ui-form-control" maxlength="100" />
            </label>

            <div class="fld">
              <div class="flab">Message</div>
              <div class="ph-bar" role="toolbar" aria-label="Insert placeholder">
                <button v-for="(label, p) in placeholders" :key="p" type="button" class="ph" :title="label" @click="insertPh(p)">[{{ p }}]</button>
              </div>
              <textarea ref="ta" v-model="draft.template_text" class="ui-form-control msg-ta" rows="12" spellcheck="true"></textarea>
              <div class="checks">
                <span v-if="!draft.template_text.trim()" :class="drawer.text ? 'bad' : 'dim'"><i :class="['bi', drawer.text ? 'bi-x-circle' : 'bi-pencil']"></i> {{ drawer.text ? 'The message cannot be empty' : 'Write the message members will receive' }}</span>
                <span v-for="b in badPh" :key="b" class="bad"><i class="bi bi-x-circle"></i> {{ b }} is not a placeholder the engine knows</span>
                <span v-if="draft.template_text.trim() && !badPh.length" class="okc"><i class="bi bi-check-circle"></i> Placeholders OK</span>
                <span class="dim">{{ draft.template_text.length }} characters</span>
              </div>
            </div>

            <div class="fld">
              <div class="flab">Preview <span class="dim">· as a member would receive it, with sample values</span></div>
              <div class="preview" v-html="previewHtml"></div>
            </div>

            <label class="fld"><span>Change note <span class="dim">(optional, saved with the version)</span></span>
              <input v-model="draft.note" class="ui-form-control" maxlength="300" placeholder="e.g. Softer tone, shorter opening" />
            </label>

            <div class="effect"><i class="bi bi-info-circle"></i> Applies to the next GOAL-{{ drawer.goal }} message prepared for {{ drawer.q.code }}. Messages already prepared or sent keep their wording.</div>
          </div>

          <div v-else class="dbody">
            <div v-if="history.loading" class="dim">Loading…</div>
            <div v-for="(h, i) in history.rows" :key="h.id" class="hv">
              <div class="hvh">
                <b>Version {{ h.version }}</b>
                <span v-if="i === 0" class="pill on-p">Live</span>
                <span v-if="h.data.is_active === false" class="pill off-p">Inactive</span>
                <span class="dim">{{ fmtDate(h.created_at) }} · {{ h.editor || 'Seeded' }}</span>
                <span class="grow"></span>
                <button v-if="i > 0" class="ui-btn ui-btn-outline ui-btn-sm" :disabled="busy" @click="restore(h)"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
              </div>
              <div v-if="h.note" class="hnote">{{ h.note }}</div>
              <div v-if="i < history.rows.length - 1 && history.rows[i + 1].data.template_text === h.data.template_text && history.rows[i + 1].data.title === h.data.title" class="hsame"><i class="bi bi-dash-circle"></i> Wording unchanged from version {{ history.rows[i + 1].version }}</div>
              <div v-else class="diff" v-html="i < history.rows.length - 1 ? diffHtml(history.rows[i + 1].data.template_text, h.data.template_text) : esc(h.data.template_text)"></div>
            </div>
          </div>

          <div v-if="drawer.tab === 'edit'" class="dfoot">
            <button v-if="drawer.text" class="ui-btn ui-btn-ghost ui-btn-sm" :disabled="busy" @click="toggleText">
              <i :class="['bi', drawer.text.is_active ? 'bi-pause-circle' : 'bi-play-circle']"></i> {{ drawer.text.is_active ? 'Switch off' : 'Switch on' }}
            </button>
            <span class="grow"></span>
            <span v-if="savedMsg" class="saved"><i class="bi bi-check-circle-fill"></i> {{ savedMsg }}</span>
            <button class="ui-btn ui-btn-ghost ui-btn-sm" @click="closeDrawer">Cancel</button>
            <button class="ui-btn ui-btn-primary ui-btn-sm" :disabled="busy || !canSave" @click="saveText(false)">{{ drawer.text ? 'Save new version' : 'Add response' }}</button>
          </div>
        </aside>
      </transition>

      <!-- History modal for questions / options -->
      <div v-if="hModal" class="ui-modal-backdrop" @click.self="hModal = null">
        <div class="ui-card hmodal" role="dialog" aria-modal="true" :aria-label="`History: ${hModal.title}`">
          <div class="dh"><div class="dt">History · {{ hModal.title }}</div><button class="ui-btn ui-btn-ghost ui-btn-sm" aria-label="Close" @click="hModal = null"><i class="bi bi-x-lg"></i></button></div>
          <div class="dbody">
            <div v-if="hModal.loading" class="dim">Loading…</div>
            <div v-for="(h, i) in hModal.rows" :key="h.id" class="hv">
              <div class="hvh">
                <b>Version {{ h.version }}</b><span v-if="i === 0" class="pill on-p">Live</span>
                <span class="dim">{{ fmtDate(h.created_at) }} · {{ h.editor || 'Seeded' }}</span>
                <span class="grow"></span>
                <button v-if="i > 0" class="ui-btn ui-btn-outline ui-btn-sm" :disabled="busy" @click="restore(h, true)"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
              </div>
              <div v-if="h.note" class="hnote">{{ h.note }}</div>
              <dl class="hdl">
                <template v-for="(val, key) in h.data" :key="key">
                  <dt>{{ fieldLabel(key) }}</dt>
                  <dd v-html="i < hModal.rows.length - 1 && typeof val === 'string' ? diffHtml(String(hModal.rows[i + 1].data[key] ?? ''), val) : esc(String(val))"></dd>
                </template>
              </dl>
            </div>
          </div>
        </div>
      </div>

      <div v-if="toast" :class="['toast', toast.tone]" role="status"><i :class="['bi', toast.tone === 'err' ? 'bi-exclamation-octagon' : 'bi-check-circle-fill']"></i> {{ toast.msg }}</div>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, reactive, computed, watch, nextTick, onMounted, onBeforeUnmount } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  questions: Array, texts: Array, goals: Object, placeholders: Object, sample: Object, canRules: Boolean,
})

// Local copy of texts so a save updates the cell without a full reload.
const texts = ref([...props.texts])
watch(() => props.texts, v => { texts.value = [...v] })

// ---------------------------------------------------------------- filters
const f = reactive({ basket: sessionStorage.getItem('krBasket') || 'all', q: '', goal: '', status: '', missing: false, low: false })
watch(() => f.basket, v => sessionStorage.setItem('krBasket', v))
const view = ref(sessionStorage.getItem('krView') || 'grid')
watch(view, v => sessionStorage.setItem('krView', v))
const anyFilter = computed(() => f.q || f.goal || f.status || f.missing || f.low)
function resetFilters() { Object.assign(f, { q: '', goal: '', status: '', missing: false, low: false }) }

const GOAL_ORDER = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'V']
const goalCols = computed(() => f.goal ? [f.goal] : GOAL_ORDER.filter(g => props.goals[g]))
// Categorical palette, fixed order, one hue per GOAL code (identity only; the letter is always shown).
const SERIES = ['#257de0', '#f47230', '#00b894', '#94a3b8', '#f2a600', '#ec4647', '#6a4ce2', '#008a17']
const goalStyle = g => ({ background: SERIES[GOAL_ORDER.indexOf(g)] || '#94a3b8' })

/** VAL is answered only by GOAL-V; every other question uses A–G. */
const applies = (q, g) => (q.basket === 'VAL') === (g === 'V')

const byQ = computed(() => {
  const m = {}
  for (const t of texts.value) (m[t.question_id] ||= []).push(t)
  return m
})
const general = (q, g) => (byQ.value[q.id] || []).find(t => t.goal_code === g && !t.option_code)
const optionText = (q, g, code) => (byQ.value[q.id] || []).find(t => t.goal_code === g && t.option_code === code)
const optionLevelCount = (q, g) => (byQ.value[q.id] || []).filter(t => t.goal_code === g && t.option_code).length
/** A cell counts as missing when the GOAL applies and nothing (general or option-level) exists. GOAL-D is not counted: it has never had responses. */
const missingGoals = q => GOAL_ORDER.filter(g => g !== 'D' && props.goals[g] && applies(q, g) && !general(q, g) && !optionLevelCount(q, g))
const isLow = t => t.rate !== null && t.rate < 30

const baskets = computed(() => {
  const c = k => props.questions.filter(q => k === 'all' || q.basket === k).length
  return [{ key: 'all', label: 'All' }, { key: 'DB', label: 'DB' }, { key: 'MH', label: 'MH' }, { key: 'MI', label: 'MI' }, { key: 'VAL', label: 'VAL' }]
    .map(b => ({ ...b, count: c(b.key) }))
})

const needle = computed(() => f.q.trim().toLowerCase())
function qMatches(q) {
  if (f.basket !== 'all' && q.basket !== f.basket) return false
  if (f.status === 'active' && !q.is_active) return false
  if (f.status === 'inactive' && q.is_active) return false
  if (f.goal && !applies(q, f.goal)) return false
  if (needle.value) {
    const hay = [q.code, q.label, q.question_text, ...q.options.map(o => o.display_name), ...(byQ.value[q.id] || []).map(t => t.template_text + ' ' + t.title)].join(' ').toLowerCase()
    if (!hay.includes(needle.value)) return false
  }
  if (f.missing) {
    const m = missingGoals(q)
    if (f.goal ? !m.includes(f.goal) : !m.length) return false
  }
  if (f.low && !(byQ.value[q.id] || []).some(t => isLow(t) && (!f.goal || t.goal_code === f.goal))) return false
  return true
}
const gridRows = computed(() => props.questions.filter(qMatches))

// ---------------------------------------------------------------- flat list
const qById = computed(() => Object.fromEntries(props.questions.map(q => [q.id, q])))
const listCols = [
  { key: 'code', label: 'Question' }, { key: 'goal', label: 'GOAL' }, { key: 'option', label: 'Option' }, { key: 'title', label: 'Title' },
  { key: 'msg', label: 'Message' }, { key: 'sent', label: 'Sent', cls: 'num' }, { key: 'moved', label: 'Moved', cls: 'num' },
  { key: 'rate', label: 'Move rate', cls: 'num' }, { key: 'version', label: 'Version', cls: 'num' }, { key: 'active', label: 'Active' }, { key: 'edited', label: 'Edited by' },
]
const sort = reactive({ key: 'code', dir: 1 })
function setSort(k) { if (sort.key === k) sort.dir *= -1; else { sort.key = k; sort.dir = k === 'rate' ? 1 : (['sent', 'moved', 'version'].includes(k) ? -1 : 1) } }
const listRows = computed(() => {
  const rows = texts.value.map(t => ({ t, q: qById.value[t.question_id] })).filter(({ t, q }) => {
    if (!q) return false
    if (f.basket !== 'all' && q.basket !== f.basket) return false
    if (f.goal && t.goal_code !== f.goal) return false
    if (f.status === 'active' && !t.is_active) return false
    if (f.status === 'inactive' && t.is_active) return false
    if (f.low && !isLow(t)) return false
    if (f.missing) return false
    if (needle.value && ![q.code, t.title, t.template_text].join(' ').toLowerCase().includes(needle.value)) return false
    return true
  })
  const val = ({ t, q }) => ({
    code: q.code, goal: t.goal_code, option: t.option_code || '', title: t.title, msg: t.template_text, sent: t.sent, moved: t.moved,
    rate: t.rate === null ? 999 : t.rate, version: t.version, active: t.is_active ? 0 : 1, edited: t.edited_by || '',
  })[sort.key]
  return rows.sort((a, b) => {
    const x = val(a), y = val(b)
    return (typeof x === 'number' ? x - y : String(x).localeCompare(String(y), undefined, { numeric: true })) * sort.dir
  })
})

// ---------------------------------------------------------------- tiles
const tiles = computed(() => {
  const qs = props.questions
  const missing = qs.filter(q => q.is_active).reduce((n, q) => n + missingGoals(q).length, 0)
  const low = texts.value.filter(isLow).length
  const sent = texts.value.reduce((n, t) => n + t.sent, 0)
  const moved = texts.value.reduce((n, t) => n + t.moved, 0)
  const live = qs.filter(q => q.voting_groups).length
  return [
    { key: 'q', label: 'Questions', icon: 'bi-question-circle', color: '#257de0', value: `${qs.filter(q => q.is_active).length}`, hint: `${qs.length - qs.filter(q => q.is_active).length} inactive` },
    { key: 'r', label: 'Responses', icon: 'bi-chat-left-text', color: '#00b894', value: texts.value.filter(t => t.is_active).length, hint: `${texts.value.filter(t => !t.is_active).length} switched off` },
    { key: 'm', label: 'Missing responses', icon: 'bi-exclamation-circle', color: '#dc3c3d', value: missing, hint: 'No message is sent for these', on: f.missing, click: () => { f.missing = !f.missing; view.value = 'grid' } },
    { key: 'l', label: 'Low move rate', icon: 'bi-graph-down', color: '#f18a59', value: low, hint: 'Under 30% of members moved', on: f.low, click: () => { f.low = !f.low } },
    { key: 's', label: 'Move rate', icon: 'bi-arrow-left-right', color: '#6a4ce2', value: sent ? `${Math.round(moved / sent * 100)}%` : '—', hint: sent ? `${moved} of ${sent} messages` : 'No messages sent yet' },
    { key: 'v', label: 'Voting now', icon: 'bi-broadcast', color: '#f2a600', value: live, hint: 'Questions with live groups' },
  ]
})

// ---------------------------------------------------------------- helpers
const fmtPct = v => `${Number(v).toFixed(Number(v) % 1 ? 1 : 0)}%`
const fmtDate = d => d ? new Date(String(d).replace(' ', 'T')).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : ''
const rateTone = r => r >= 60 ? 'good' : r >= 30 ? 'warn' : 'crit'
function snippet(text, n = 70) {
  // The first line of seeded messages is a heading ("CONVERGENCE NEEDED -- …"); show the body.
  const lines = String(text || '').split('\n').map(l => l.trim()).filter(Boolean)
  // e.g. "ADVISE INEFFICIENCY -- Financial Commitment" or "REINFORCE -- DB1"
  const isHeading = l => /^[A-Z0-9 ()&/'’.,:-]{4,}?(\s--|\s—|$)/.test(l)
  const body = lines.length > 1 && isHeading(lines[0]) ? lines.slice(1).join(' ') : lines.join(' ')
  return body.length > n ? body.slice(0, n).trimEnd() + '…' : body
}
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
const fieldLabel = k => ({ label: 'Short label', question_text: 'Question', anchor_option_code: 'Anchor option', consensus_threshold: 'Consensus bar', is_active: 'Active', display_name: 'Option name', description: 'Description' }[k] || k)

/** Word-level diff: removed words struck in red, added words in green. */
function diffHtml(a, b) {
  const A = String(a ?? '').split(/(\s+)/), B = String(b ?? '').split(/(\s+)/)
  if (A.length * B.length > 250000) return esc(b)
  const m = A.length, n = B.length, L = Array.from({ length: m + 1 }, () => new Int32Array(n + 1))
  for (let i = m - 1; i >= 0; i--) for (let j = n - 1; j >= 0; j--) L[i][j] = A[i] === B[j] ? L[i + 1][j + 1] + 1 : Math.max(L[i + 1][j], L[i][j + 1])
  let i = 0, j = 0, out = ''
  while (i < m && j < n) {
    if (A[i] === B[j]) { out += esc(A[i]); i++; j++ }
    else if (L[i + 1][j] >= L[i][j + 1]) { if (A[i].trim()) out += `<del>${esc(A[i])}</del>`; else out += esc(A[i]); i++ }
    else { out += B[j].trim() ? `<ins>${esc(B[j])}</ins>` : esc(B[j]); j++ }
  }
  while (i < m) { if (A[i].trim()) out += `<del>${esc(A[i])}</del>`; i++ }
  while (j < n) { out += B[j].trim() ? `<ins>${esc(B[j])}</ins>` : esc(B[j]); j++ }
  return out
}

const xsrf = () => decodeURIComponent((document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/) || [])[1] || '')
async function api(url, body = null) {
  const res = await fetch(url, {
    method: body ? 'POST' : 'GET', credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrf(), 'X-Requested-With': 'XMLHttpRequest' },
    body: body ? JSON.stringify(body) : undefined,
  })
  const json = await res.json().catch(() => ({}))
  if (res.status === 419) json.message = 'Session expired. Reload the page.'
  return { ok: res.ok, status: res.status, json }
}

const toast = ref(null)
let toastT
function say(msg, tone = 'ok') { toast.value = { msg, tone }; clearTimeout(toastT); toastT = setTimeout(() => (toast.value = null), 3800) }
const busy = ref(false)
const reloadQuestions = () => new Promise(r => router.reload({ only: ['questions'], preserveScroll: true, onFinish: r }))
function putText(t) {
  const i = texts.value.findIndex(x => x.id === t.id)
  if (i >= 0) texts.value.splice(i, 1, t); else texts.value.push(t)
}

// ---------------------------------------------------------------- question / option edit
const qEdit = ref(null)
function startQEdit(q) { qEdit.value = { id: q.id, label: q.label, question_text: q.question_text, note: '', base: q.updated_at } }
async function saveQuestion(q, force = false) {
  if (q.voting_groups && !force && !confirm(`${q.voting_groups} group(s) are voting on ${q.code} right now. They will see the new wording immediately. Save?`)) return
  busy.value = true
  const { ok, status, json } = await api(`/admin/kr-texts/question/${q.id}`, { label: qEdit.value.label, question_text: qEdit.value.question_text, note: qEdit.value.note, base_updated_at: qEdit.value.base, force })
  busy.value = false
  if (status === 409 && confirm(`${json.message}\n\nTheir wording:\n${json.conflict.question_text}\n\nPress OK to keep yours, or Cancel to load theirs.`)) return saveQuestion(q, true)
  if (status === 409) { await reloadQuestions(); qEdit.value = null; return say('Loaded the other admin\'s version.') }
  if (!ok) return say(json.message || 'Could not save.', 'err')
  qEdit.value = null; await reloadQuestions(); say(json.message)
}
async function toggleQuestion(q) {
  if (q.is_active && !confirm(`Make ${q.code} inactive? New groups will not get this question. Groups and votes so far are not changed.`)) return
  const { ok, json } = await api(`/admin/kr-texts/question/${q.id}/toggle`, {})
  if (!ok) return say(json.message || 'Could not change.', 'err')
  await reloadQuestions(); say(json.message)
}

const expanded = ref(null)
const rules = reactive({ anchor: '', threshold: 90, note: '' })
function resetRules(q) { Object.assign(rules, { anchor: q.anchor_option_code, threshold: q.threshold, note: '' }) }
function toggleExpand(q) { if (expanded.value === q.id) expanded.value = null; else openExpand(q) }
function openExpand(q) { expanded.value = q.id; oEdit.value = null; resetRules(q) }
const rulesChanged = q => rules.anchor !== q.anchor_option_code || Number(rules.threshold) !== Number(q.threshold)
async function saveRules(q) {
  const parts = []
  if (rules.anchor !== q.anchor_option_code) parts.push(`anchor (${q.anchor_option_code}) → (${rules.anchor})${q.voting_groups ? `, affecting ${q.voting_groups} group(s) voting now` : ''}`)
  if (Number(rules.threshold) !== Number(q.threshold)) parts.push(`bar ${fmtPct(q.threshold)} → ${fmtPct(rules.threshold)} for new groups`)
  if (!confirm(`Change ${q.code}: ${parts.join('; ')}?`)) return
  busy.value = true
  const { ok, json } = await api(`/admin/kr-texts/question/${q.id}`, { label: q.label, question_text: q.question_text, anchor_option_code: rules.anchor, threshold: rules.threshold, note: rules.note, base_updated_at: q.updated_at })
  busy.value = false
  if (!ok) return say(json.message || 'Could not save.', 'err')
  await reloadQuestions(); resetRules(qById.value[q.id] || q); say(json.message)
}

const oEdit = ref(null)
function startOEdit(o) { oEdit.value = { id: o.id, display_name: o.display_name, description: o.description, note: '', base: o.updated_at } }
async function saveOption(q, o, force = false) {
  if (q.voting_groups && !force && !confirm(`${q.voting_groups} group(s) are voting on ${q.code} right now. They will see the new option label immediately. Save?`)) return
  busy.value = true
  const { ok, status, json } = await api(`/admin/kr-texts/option/${o.id}`, { display_name: oEdit.value.display_name, description: oEdit.value.description, note: oEdit.value.note, base_updated_at: oEdit.value.base, force })
  busy.value = false
  if (status === 409 && confirm(`${json.message}\n\nTheir wording:\n${json.conflict.display_name}\n\nPress OK to keep yours, or Cancel to load theirs.`)) return saveOption(q, o, true)
  if (status === 409) { await reloadQuestions(); oEdit.value = null; return say('Loaded the other admin\'s version.') }
  if (!ok) return say(json.message || 'Could not save.', 'err')
  oEdit.value = null; await reloadQuestions(); say(json.message)
}

// ---------------------------------------------------------------- side panel
const drawer = ref(null)
const draft = reactive({ title: '', template_text: '', note: '' })
const conflict = ref(null)
const savedMsg = ref('')
const ta = ref(null)
const history = reactive({ loading: false, rows: [] })
const drawerTitle = computed(() => drawer.value ? `GOAL-${drawer.value.goal} response for ${drawer.value.q.code}` : '')
const dirty = computed(() => drawer.value && (drawer.value.text
  ? draft.title !== drawer.value.text.title || draft.template_text !== drawer.value.text.template_text
  : draft.template_text.trim().length > 0))

function confirmDiscard() { return !dirty.value || confirm('Discard your unsaved changes?') }
function openText(t, q) {
  if (drawer.value?.text?.id === t.id) return
  if (!confirmDiscard()) return
  drawer.value = { text: t, q, goal: t.goal_code, option: t.option_code, tab: 'edit' }
  Object.assign(draft, { title: t.title, template_text: t.template_text, note: '' }); conflict.value = null; savedMsg.value = ''
}
function newText(q, g, option) {
  if (!confirmDiscard()) return
  drawer.value = { text: null, q, goal: g, option, tab: 'edit' }
  const title = `GOAL-${g} -- ${props.goals[g]} -- ${q.code}${option ? ` (${option})` : ''}`
  Object.assign(draft, { title: title.slice(0, 100), template_text: '', note: '' }); conflict.value = null; savedMsg.value = ''
  nextTick(() => ta.value?.focus())
}
function closeDrawer() { if (confirmDiscard()) { drawer.value = null; conflict.value = null } }

const copySources = computed(() => drawer.value ? texts.value.filter(t => t.goal_code === drawer.value.goal && t.question_id !== drawer.value.q.id && !t.option_code)
  .map(t => ({ ...t, code: qById.value[t.question_id]?.code || '?' })).sort((a, b) => a.code.localeCompare(b.code, undefined, { numeric: true })) : [])
function copyFrom(id) {
  const s = texts.value.find(t => t.id === id); if (!s) return
  if (draft.template_text.trim() && !confirm('Replace what you have typed with this response?')) return
  draft.template_text = s.template_text
  say(`Copied from ${qById.value[s.question_id]?.code}. Check any question-specific wording before saving.`)
}

function insertPh(p) {
  const el = ta.value, token = `[${p}]`
  if (!el) { draft.template_text += token; return }
  const s = el.selectionStart ?? draft.template_text.length, e = el.selectionEnd ?? s
  draft.template_text = draft.template_text.slice(0, s) + token + draft.template_text.slice(e)
  nextTick(() => { el.focus(); el.setSelectionRange(s + token.length, s + token.length) })
}
const badPh = computed(() => {
  const found = [...draft.template_text.matchAll(/\[([^[\]\n]{1,40})\]/g)].map(m => m[1])
  return [...new Set(found.filter(p => /^[A-Z_ ]+$/.test(p) && !props.placeholders[p]).map(p => `[${p}]`))]
})
const canSave = computed(() => draft.title.trim() && draft.template_text.trim() && !badPh.value.length && dirty.value)

const previewHtml = computed(() => {
  if (!drawer.value) return ''
  const q = drawer.value.q
  const anchor = q.options.find(o => o.is_anchor)
  const voter = (drawer.value.option && q.options.find(o => o.code === drawer.value.option)) || q.options.find(o => !o.is_anchor) || anchor
  const vals = { ...props.sample, ANCHOR_OPTION: anchor?.display_name || props.sample.ANCHOR_OPTION, VOTER_OPTION: voter?.display_name || props.sample.VOTER_OPTION }
  const txt = draft.template_text || ''
  if (!txt.trim()) return '<span class="dim">The preview appears as you type.</span>'
  return esc(txt).replace(/\[([A-Z_ ]{1,40})\]/g, (m, p) => vals[p] !== undefined ? `<mark>${esc(vals[p])}</mark>` : `<span class="badph">${m}</span>`)
})

async function saveText(force) {
  if (!drawer.value || busy.value) return
  busy.value = true
  const d = drawer.value
  const body = d.text
    ? { id: d.text.id, title: draft.title, template_text: draft.template_text, note: draft.note, base_version: d.text.version, force }
    : { question_id: d.q.id, goal_code: d.goal, option_code: d.option, title: draft.title, template_text: draft.template_text, note: draft.note }
  const { ok, status, json } = await api('/admin/kr-texts/text', body)
  busy.value = false
  if (status === 409 && json.conflict) { conflict.value = json.conflict; return }
  if (status === 409 && json.existing_id) {
    const ex = texts.value.find(t => t.id === json.existing_id)
    say(json.message, 'err'); if (ex) { drawer.value = null; openText(ex, d.q) } return
  }
  if (!ok) return say(json.message || 'Could not save.', 'err')
  putText(json.text)
  drawer.value = { ...d, text: json.text }
  Object.assign(draft, { title: json.text.title, template_text: json.text.template_text, note: '' })
  conflict.value = null; savedMsg.value = json.message; say(json.message)
  setTimeout(() => { if (savedMsg.value === json.message) savedMsg.value = '' }, 5000)
}
function useTheirs() {
  const t = conflict.value
  putText(t); drawer.value = { ...drawer.value, text: t }
  Object.assign(draft, { title: t.title, template_text: t.template_text, note: '' }); conflict.value = null
}
async function toggleText() {
  const t = drawer.value.text
  if (t.is_active && !confirm(`Switch off this GOAL-${t.goal_code} response? The engine will skip it.${t.option_code ? ' Members on this option will get the general response instead.' : ' If no other response exists for this GOAL and question, no message is sent.'}`)) return
  busy.value = true
  const { ok, json } = await api(`/admin/kr-texts/text/${t.id}/toggle`, {})
  busy.value = false
  if (!ok) return say(json.message || 'Could not change.', 'err')
  putText(json.text); drawer.value = { ...drawer.value, text: json.text }; say(json.message)
}

async function loadDrawerHistory() {
  drawer.value.tab = 'history'; history.loading = true; history.rows = []
  const { json } = await api(`/admin/kr-texts/history/kr_text/${drawer.value.text.id}`)
  history.rows = json.versions || []; history.loading = false
}

const hModal = ref(null)
async function openHistory(type, id, title) {
  hModal.value = { type, id, title, loading: true, rows: [] }
  const { json } = await api(`/admin/kr-texts/history/${type}/${id}`)
  if (hModal.value) Object.assign(hModal.value, { rows: json.versions || [], loading: false })
}

async function restore(h, isModal = false) {
  if (!confirm(`Restore version ${h.version}? It is saved as a new version; nothing is deleted.`)) return
  busy.value = true
  const { ok, json } = await api(`/admin/kr-texts/restore/${h.id}`, {})
  busy.value = false
  if (!ok) return say(json.message || 'Could not restore.', 'err')
  say(json.message)
  if (isModal) { await reloadQuestions(); return openHistory(hModal.value.type, hModal.value.id, hModal.value.title) }
  putText(json.text); drawer.value = { ...drawer.value, text: json.text }
  Object.assign(draft, { title: json.text.title, template_text: json.text.template_text, note: '' })
  loadDrawerHistory()
}

// ---------------------------------------------------------------- menus / keys
const menu = ref(null)
const closeMenu = () => (menu.value = null)
const onKey = e => {
  if (e.key === 'Escape') { if (hModal.value) hModal.value = null; else if (menu.value) menu.value = null; else if (drawer.value) closeDrawer() }
  if ((e.ctrlKey || e.metaKey) && e.key === 's' && drawer.value?.tab === 'edit') { e.preventDefault(); if (canSave.value) saveText(false) }
}
const onLeave = e => { if (dirty.value) { e.preventDefault(); e.returnValue = '' } }
onMounted(() => { document.addEventListener('click', closeMenu); document.addEventListener('keydown', onKey); window.addEventListener('beforeunload', onLeave) })
onBeforeUnmount(() => { document.removeEventListener('click', closeMenu); document.removeEventListener('keydown', onKey); window.removeEventListener('beforeunload', onLeave) })
</script>

<style scoped>
.kr { padding: 4px 0 60px; }
.hdr-note { font-size: 13px; color: var(--text-2); display: flex; align-items: center; gap: 6px; }
.hdr-note .bi { color: #0aac23; }
.grow { flex: 1; }
.dim { color: var(--text-2); }
.small { font-size: 12px; margin-top: 6px; }
.sub { font-size: 12px; color: var(--text-2); }
.nowrap { white-space: nowrap; }
.num { text-align: right; font-variant-numeric: tabular-nums; }

/* tiles */
.tiles { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1300px) { .tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.tile { text-align: left; padding: 12px 14px; display: flex; flex-direction: column; gap: 2px; border: 1px solid var(--border); transition: border-color .15s, box-shadow .15s; }
.tile:not(:disabled) { cursor: pointer; }
.tile:disabled { cursor: default; opacity: 1; color: inherit; }
.tile:not(:disabled):hover { border-color: var(--primary); }
.tile.on { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(15,118,110,.15); }
.tl { font-size: 12px; font-weight: 600; color: var(--text-2); display: flex; align-items: center; gap: 6px; }
.tl .bi { font-size: 12px; }
.tv { font-size: 24px; font-weight: 700; color: var(--text); font-variant-numeric: tabular-nums; }
.th { font-size: 12px; color: var(--subtle); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* filters */
.fbar { padding: 12px; margin-bottom: 14px; display: flex; flex-direction: column; gap: 10px; }
.baskets { display: flex; gap: 6px; flex-wrap: wrap; }
.bk { border: 1px solid var(--border); background: var(--surface); border-radius: 18px; padding: 5px 12px; font-size: 13px; font-weight: 600; color: var(--text-2); cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
.bk:hover { border-color: var(--primary); }
.bk.on { background: rgba(15,118,110,.1); border-color: var(--primary); color: var(--primary-text); }
.bc { font-size: 11px; background: var(--surface-2, #f1f5f9); border-radius: 9px; padding: 0 7px; }
.frow { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.frow > select { width: auto; min-width: 170px; }
.search { position: relative; flex: 1 1 280px; }
.search .bi { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--subtle); }
.search input { padding-left: 32px; width: 100%; }
.tg { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text); white-space: nowrap; cursor: pointer; }

/* view tabs */
.tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin-bottom: 14px; align-items: center; flex-wrap: wrap; }
.tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; background: none; border: 0; border-bottom: 2px solid transparent; margin-bottom: -1px; font-size: 14px; font-weight: 600; color: var(--text-2); cursor: pointer; }
.tab:hover { color: var(--text); }
.tab.on { color: var(--primary-text); border-bottom-color: var(--primary); }
.tc { font-size: 12px; padding: 1px 8px; border-radius: 10px; background: var(--surface-2, #f1f5f9); color: var(--text-2); }
.tab.on .tc { background: rgba(15,118,110,.1); color: var(--primary-text); }
.legend { display: flex; gap: 14px; font-size: 12px; color: var(--text-2); padding: 0 4px 6px; flex-wrap: wrap; }
.legend > span { display: inline-flex; align-items: center; gap: 5px; }
.miss-mini { font-size: 11px; font-weight: 700; color: #b42323; border: 1px dashed #e8a0a0; border-radius: 5px; padding: 0 5px; }

/* tables */
.res { padding: 0; overflow: hidden; }
.table-wrap { overflow: auto; max-height: calc(100vh - 210px); }
table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
th { position: sticky; top: 0; z-index: 2; text-align: left; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--text-2); padding: 9px 10px; border-bottom: 1px solid var(--border); white-space: nowrap; background: var(--surface-2, #f8fafc); }
td { padding: 9px 10px; border-bottom: 1px solid var(--border); vertical-align: top; color: var(--text); background: var(--surface); }
tr.off td { background: #fafafa; }
tr.off .qlabel, tr.off .qtext { color: var(--text-2); }
tr.open td { background: rgba(15,118,110,.03); }
.sortable { cursor: pointer; user-select: none; }
.sortable:hover { color: var(--text); }
.empty { text-align: center; color: var(--text-2); padding: 30px; }

/* sticky left columns of the grid */
.grid .st0, .grid .st1, .grid .st2 { position: sticky; z-index: 1; }
.grid th.st0, .grid th.st1, .grid th.st2 { z-index: 3; }
.grid .st0 { left: 0; width: 36px; min-width: 36px; padding: 9px 4px 9px 8px; }
.grid .st1 { left: 36px; min-width: 92px; width: 92px; }
.grid .st2 { left: 128px; min-width: 300px; max-width: 300px; box-shadow: 1px 0 0 var(--border); }
.exp { border: 0; background: none; cursor: pointer; color: var(--text-2); padding: 2px 4px; border-radius: 4px; }
.exp:hover { background: var(--surface-2, #f1f5f9); color: var(--text); }
.code { font-weight: 700; }
.pill { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 10px; white-space: nowrap; margin-top: 3px; }
.off-p { background: #f1f5f9; color: #475569; }
.on-p { background: #e7f7ea; color: #087a1b; }
.live-p { background: #fff6e0; color: #8a5a00; }
.anc-p { background: #eef4fd; color: #1c5fae; margin: 0 0 0 4px; }
.lock-p { background: #f1f5f9; color: #475569; margin: 0 0 0 6px; text-transform: none; letter-spacing: 0; }

.editable { position: relative; border-radius: 6px; padding: 4px 22px 4px 6px; margin: -4px -6px; cursor: text; border: 1px solid transparent; }
.editable:hover, .editable:focus { border-color: var(--border-strong, #cbd5e1); background: var(--surface); outline: none; }
.editable:focus-visible { box-shadow: 0 0 0 2px rgba(15,118,110,.25); }
.ed-ic { position: absolute; right: 5px; top: 6px; font-size: 11px; color: var(--subtle); opacity: 0; }
.editable:hover .ed-ic, .editable:focus .ed-ic { opacity: 1; }
.qlabel { font-weight: 600; }
.qtext { color: var(--text-2); font-size: 12px; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
.inline-ed { display: flex; flex-direction: column; gap: 6px; }
.inline-ed textarea { resize: vertical; font-family: inherit; }
.ed-act { display: flex; gap: 6px; flex-wrap: wrap; }
.live-warn { font-size: 12px; color: #8a5a00; background: #fff6e0; border-radius: 6px; padding: 6px 8px; }

.opts { cursor: pointer; min-width: 120px; }
.ochip { display: inline-flex; align-items: center; gap: 2px; font-size: 12px; padding: 1px 6px; border-radius: 6px; background: var(--surface-2, #f1f5f9); margin: 0 3px 3px 0; }
.ochip.anc { background: #eef4fd; color: #1c5fae; font-weight: 700; }
.ochip .bi { font-size: 9px; }
.bar { font-weight: 600; }

.gh { min-width: 190px; }
.gbadge { display: inline-grid; place-items: center; width: 18px; height: 18px; border-radius: 5px; color: #fff; font-size: 11px; font-weight: 700; margin-right: 4px; vertical-align: -1px; }
.gcell { min-width: 190px; max-width: 230px; }
.na { color: var(--subtle); }
.resp { width: 100%; text-align: left; border: 1px solid var(--border); background: var(--surface); border-radius: 8px; padding: 7px 8px; cursor: pointer; display: flex; flex-direction: column; gap: 5px; font: inherit; color: inherit; transition: border-color .15s, box-shadow .15s; }
.resp:hover { border-color: var(--primary); }
.resp.sel { border-color: var(--primary); box-shadow: 0 0 0 2px rgba(15,118,110,.18); }
.resp.inactive { background: #fafafa; border-style: dashed; }
.resp.inactive .rtxt { color: var(--text-2); text-decoration: line-through; }
.rtxt { font-size: 12px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.rmeta { display: flex; gap: 6px; align-items: center; font-size: 11px; flex-wrap: wrap; }
.rmeta .pill { margin: 0; }
.v { color: var(--text-2); font-weight: 600; }
.ov { color: #1c5fae; }
.rate { display: inline-flex; align-items: center; gap: 4px; font-weight: 600; color: var(--text); }
.dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; background: #94a3b8; }
.good .dot, .dot.good { background: #0aac23; }
.warn .dot, .dot.warn { background: #fbb315; }
.crit .dot, .dot.crit { background: #dc3c3d; }
.add { width: 100%; border: 1px dashed #e8a0a0; background: #fdf3f3; color: #b42323; border-radius: 8px; padding: 10px 8px; font-size: 12px; font-weight: 700; cursor: pointer; }
.add:hover { background: #fbe6e6; border-color: #dc3c3d; }
.add-soft { border-color: var(--border); background: var(--surface); color: var(--text-2); font-weight: 600; }
.add-soft:hover { background: var(--surface-2, #f8fafc); border-color: var(--primary); color: var(--primary-text); }

.menu-cell { width: 40px; }
.menu-wrap { position: relative; }
.menu { position: absolute; right: 0; top: 100%; z-index: 30; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 8px 24px rgba(15,23,42,.12); padding: 4px; min-width: 190px; }
.menu button { display: flex; width: 100%; gap: 8px; align-items: center; padding: 7px 10px; background: none; border: 0; text-align: left; font-size: 13px; color: var(--text); border-radius: 6px; cursor: pointer; }
.menu button:hover { background: var(--surface-2, #f1f5f9); }

/* expanded row */
.xrow > td { padding: 0; background: rgba(15,118,110,.03); }
.xpanel { display: grid; grid-template-columns: minmax(360px, 1fr) minmax(360px, 1.2fr); gap: 18px; padding: 14px 16px 16px 48px; position: sticky; left: 0; max-width: calc(100vw - 340px); }
@media (max-width: 1100px) { .xpanel { grid-template-columns: 1fr; max-width: none; } }
.xh { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--text-2); margin-bottom: 8px; }
.xh .dim { text-transform: none; letter-spacing: 0; font-weight: 500; }
.orow { display: grid; grid-template-columns: 44px 1fr 60px; gap: 10px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; background: var(--surface); margin-bottom: 6px; }
.orow.anc { border-color: #a9c8f0; }
.ocode { font-weight: 700; display: flex; gap: 3px; align-items: flex-start; }
.ocode .bi { font-size: 10px; color: #1c5fae; margin-top: 3px; }
.oname { font-weight: 600; }
.odesc { font-size: 12px; color: var(--text-2); line-height: 1.45; }
.ovotes { text-align: right; font-size: 12px; font-variant-numeric: tabular-nums; }
.rules { margin-top: 14px; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; background: var(--surface); }
.rgrid { display: grid; grid-template-columns: 1fr 160px; gap: 10px; }
.rgrid label { font-size: 12px; font-weight: 600; color: var(--text-2); display: flex; flex-direction: column; gap: 4px; }
.pct-in { display: flex; align-items: center; gap: 6px; }
.rule-effect { margin-top: 10px; font-size: 12px; display: flex; flex-direction: column; gap: 8px; background: #fff6e0; color: #6b4600; border-radius: 6px; padding: 8px 10px; }
.ol-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 8px; background: var(--surface); }
.ol th { position: static; }
.ol td, .ol th { padding: 6px 8px; }
.ol tr:last-child td { border-bottom: 0; }
.clip { display: inline-block; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
.mini { border: 1px solid var(--border); background: var(--surface); border-radius: 6px; padding: 2px 8px; font-size: 12px; cursor: pointer; font-variant-numeric: tabular-nums; }
.mini:hover { border-color: var(--primary); }
.mini.inactive { text-decoration: line-through; color: var(--text-2); }
.add-mini { border-style: dashed; color: var(--text-2); width: 30px; }

/* flat list */
.rowlink { cursor: pointer; }
.rowlink:hover td { background: rgba(15,118,110,.04); }
td.msg { color: var(--text-2); font-size: 12px; min-width: 260px; max-width: 420px; }
.clip2 { max-width: 240px; }

/* side panel */
.drawer { position: fixed; top: 0; right: 0; bottom: 0; width: min(560px, 100vw); z-index: 1100 !important; background: var(--surface); border-left: 1px solid var(--border); box-shadow: -12px 0 32px rgba(15,23,42,.12); z-index: 60; display: flex; flex-direction: column; }
.slide-enter-active, .slide-leave-active { transition: transform .2s ease; }
.slide-enter-from, .slide-leave-to { transform: translateX(100%); }
.dh { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--border); }
.dt { font-weight: 700; font-size: 15px; display: flex; align-items: center; gap: 4px; }
.ds { font-size: 12px; color: var(--text-2); margin-top: 3px; }
.dtabs { display: flex; gap: 2px; padding: 0 12px; border-bottom: 1px solid var(--border); }
.dtabs button { background: none; border: 0; border-bottom: 2px solid transparent; padding: 9px 10px; font-weight: 600; font-size: 13px; color: var(--text-2); cursor: pointer; margin-bottom: -1px; }
.dtabs button.on { color: var(--primary-text); border-bottom-color: var(--primary); }
.dbody { flex: 1; overflow-y: auto; padding: 14px 16px; display: flex; flex-direction: column; gap: 12px; }
.dstats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.dstats > div { border: 1px solid var(--border); border-radius: 8px; padding: 7px 9px; display: flex; flex-direction: column; }
.dstats .k { font-size: 11px; color: var(--text-2); }
.dstats .v { font-size: 15px; font-weight: 700; font-variant-numeric: tabular-nums; }
.fld { display: flex; flex-direction: column; gap: 5px; font-size: 12px; font-weight: 600; color: var(--text-2); }
.fld .dim { font-weight: 500; }
.flab { font-size: 12px; font-weight: 600; color: var(--text-2); }
.ph-bar { display: flex; flex-wrap: wrap; gap: 4px; }
.ph { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11px; border: 1px solid #c7d8f3; background: #eef4fd; color: #1c5fae; border-radius: 5px; padding: 2px 6px; cursor: pointer; }
.ph:hover { background: #dfeafb; }
.msg-ta { font-family: inherit; font-size: 13px; line-height: 1.6; resize: vertical; font-weight: 400; color: var(--text); }
.checks { display: flex; flex-wrap: wrap; gap: 10px; font-weight: 500; font-size: 12px; }
.bad { color: #b42323; }
.okc { color: #087a1b; }
.preview { white-space: pre-wrap; font-size: 13px; line-height: 1.6; background: #f6faf9; border: 1px solid #d5e9e5; border-radius: 10px; padding: 12px 14px; color: var(--text); font-weight: 400; max-height: 300px; overflow: auto; }
.preview :deep(mark) { background: #e3f3df; color: #0b5d17; border-radius: 3px; padding: 0 2px; }
.preview :deep(.badph) { background: #fde8e8; color: #b42323; border-radius: 3px; padding: 0 2px; }
.effect { font-size: 12px; color: var(--text-2); background: var(--surface-2, #f8fafc); border-radius: 8px; padding: 8px 10px; }
.dfoot { display: flex; gap: 8px; align-items: center; padding: 12px 16px; border-top: 1px solid var(--border); }
.saved { color: #087a1b; font-size: 12px; font-weight: 600; display: inline-flex; gap: 5px; align-items: center; }
.conflict { border: 1px solid #f3c27a; background: #fff8ea; border-radius: 10px; padding: 10px 12px; display: flex; flex-direction: column; gap: 8px; }
.ch { font-weight: 600; font-size: 13px; color: #6b4600; }
.cgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.cl { font-size: 11px; font-weight: 700; color: var(--text-2); text-transform: uppercase; margin-bottom: 3px; }
.cgrid pre { white-space: pre-wrap; font-family: inherit; font-size: 12px; background: var(--surface); border: 1px solid var(--border); border-radius: 6px; padding: 6px 8px; margin: 0; max-height: 180px; overflow: auto; }

/* history */
.hv { border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; }
.hvh { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 13px; }
.hvh .pill { margin: 0; }
.hsame { font-size: 12px; color: var(--text-2); margin-top: 6px; }
.hnote { font-size: 12px; color: var(--text-2); font-style: italic; margin-top: 4px; }
.diff { white-space: pre-wrap; font-size: 12px; line-height: 1.55; margin-top: 6px; max-height: 220px; overflow: auto; }
.diff :deep(ins), .hdl :deep(ins) { background: #e3f3df; color: #0b5d17; text-decoration: none; }
.diff :deep(del), .hdl :deep(del) { background: #fde8e8; color: #b42323; }
.hmodal { width: min(640px, 94vw); max-height: 86vh; display: flex; flex-direction: column; padding: 0; }
.hdl { display: grid; grid-template-columns: 120px 1fr; gap: 4px 10px; margin: 8px 0 0; font-size: 12px; }
.hdl dt { color: var(--text-2); font-weight: 600; }
.hdl dd { margin: 0; white-space: pre-wrap; }
.ui-modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,.4); display: grid; place-items: center; z-index: 1200; }

.toast { position: fixed; bottom: 22px; left: 50%; transform: translateX(-50%); z-index: 1300; background: #0f172a; color: #fff; padding: 10px 16px; border-radius: 10px; font-size: 13px; display: flex; gap: 8px; align-items: center; box-shadow: 0 8px 24px rgba(15,23,42,.25); max-width: 90vw; }
.toast.ok .bi { color: #4ade80; }
.toast.err { background: #7f1d1d; }
</style>
