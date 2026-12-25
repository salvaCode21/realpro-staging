<template>
  <AppLayout>
    <div class="screen">
      <!-- Header -->
      <div class="hdr">
        <div>
          <h1>Analytics</h1>
          <p class="sub">Users, properties, groups and activity across the platform. Updated {{ fmtTime(generatedAt) }}.</p>
        </div>
        <div class="range">
          <button v-for="r in ranges" :key="r.key" :class="{ on: r.key === range }" :disabled="loading" @click="setRange(r.key)">{{ r.label }}</button>
        </div>
      </div>

      <div class="tabs">
        <button v-for="t in TABS" :key="t.key" :class="['tab', { on: tab === t.key }]" @click="tab = t.key"><i :class="['bi', t.icon]"></i> {{ t.label }}</button>
      </div>

      <div :class="{ fading: loading }">
        <!-- ================= OVERVIEW ================= -->
        <template v-if="tab === 'overview'">
          <div class="tiles">
            <button v-for="m in METRICS" :key="m.key" :class="['tile', { on: picked.includes(m.key) }]" @click="toggleMetric(m.key)"
              :title="picked.includes(m.key) ? 'Remove from chart' : 'Add to chart'">
              <div class="tile-top">
                <span class="tile-lbl"><i :class="['bi', m.icon]"></i> {{ m.label }}</span>
                <i class="key" :style="{ background: picked.includes(m.key) ? colorFor(m.key) : 'var(--border)' }"></i>
              </div>
              <div class="tile-val">{{ full(kpis[m.key].value) }}</div>
              <div v-if="hasPrev" :class="['delta', deltaCls(kpis[m.key])]">
                <i :class="['bi', deltaIcon(kpis[m.key])]"></i> {{ deltaText(kpis[m.key]) }} <span>vs previous</span>
              </div>
              <div v-else class="delta flat"><span>{{ rangeLabel }}</span></div>
              <svg class="spark" viewBox="0 0 100 24" preserveAspectRatio="none"><path :d="spark(trends[m.key])" fill="none" :stroke="picked.includes(m.key) ? colorFor(m.key) : '#94a3b8'" stroke-width="1.5" vector-effect="non-scaling-stroke" /></svg>
            </button>
          </div>

          <div class="card">
            <div class="card-h">
              <div>
                <div class="card-t">Activity over time</div>
                <div class="card-s">{{ rangeLabel }}, per {{ bucket }}. Tap the tiles above to choose up to 3 lines.</div>
              </div>
            </div>
            <TrendChart :labels="trends.labels" :series="chartSeries" :bucket="bucket" :height="260" />
          </div>

          <div class="totals">
            <div v-for="t in totalTiles" :key="t.label" class="tot">
              <div class="tot-v">{{ t.value }}</div>
              <div class="tot-l">{{ t.label }}</div>
              <div v-if="t.sub" class="tot-s">{{ t.sub }}</div>
            </div>
          </div>

          <div class="grid2">
            <div class="card">
              <div class="card-t">Investor journey</div>
              <div class="card-s">All time · how many people reach each step</div>
              <Funnel class="mt" :steps="funnels.investor" />
            </div>
            <div class="card">
              <div class="card-t">Seller listing pipeline</div>
              <div class="card-s">All time · listings at each stage</div>
              <Funnel class="mt" :steps="funnels.listing" />
            </div>
          </div>
        </template>

        <!-- ================= USERS ================= -->
        <template v-if="tab === 'users'">
          <div class="mini-kpis">
            <div><b>{{ full(totals.users) }}</b><span>Registered users</span></div>
            <div><b>{{ full(kpis.signups.value) }}</b><span>New in {{ rangeLabel.toLowerCase() }}</span></div>
            <div><b>{{ full(totals.members) }}</b><span>In an active group</span></div>
            <div><b>{{ totals.users ? Math.round((totals.members / totals.users) * 100) : 0 }}%</b><span>Of users are group members</span></div>
            <div><b>{{ full(totals.admins) }}</b><span>Admin staff</span></div>
          </div>
          <div class="card">
            <div class="card-t">Sign-ups</div>
            <div class="card-s">{{ rangeLabel }}, per {{ bucket }}</div>
            <TrendChart :labels="trends.labels" :series="[{ name: 'Sign-ups', color: SERIES[0], data: trends.signups }]" :bucket="bucket" />
          </div>
          <div class="grid2">
            <div class="card"><div class="card-t">Joined as</div><div class="card-s">Role chosen at sign-up</div><BarList class="mt" :rows="users.by_role" unit="users" /></div>
            <div class="card"><div class="card-t">Where users are</div><div class="card-s">Top cities</div><BarList class="mt" :rows="users.by_city" unit="users" :color="SERIES[2]" /></div>
          </div>
          <div class="card">
            <div class="card-t">Investor profile</div>
            <div class="card-s">Answers from profile setup</div>
            <div class="splits">
              <div><div class="split-t">Liquidity</div><SplitBar :rows="users.liquidity" /></div>
              <div><div class="split-t">Investment interest</div><SplitBar :rows="users.interest" /></div>
              <div><div class="split-t">Co-owning with others</div><SplitBar :rows="users.joint" /></div>
              <div><div class="split-t">Preferred browsing style</div><SplitBar :rows="users.ui_flow" /></div>
            </div>
          </div>
          <div class="card">
            <div class="card-t">Newest sign-ups</div>
            <table class="tbl mt">
              <thead><tr><th>Name</th><th>City</th><th>Joined as</th><th>When</th></tr></thead>
              <tbody>
                <tr v-for="(u, i) in users.recent" :key="i"><td>{{ u.name }}</td><td>{{ u.city || '—' }}</td><td>{{ u.role }}</td><td class="muted">{{ ago(u.at) }}</td></tr>
                <tr v-if="!users.recent.length"><td colspan="4" class="muted">No users yet.</td></tr>
              </tbody>
            </table>
          </div>
        </template>

        <!-- ================= PROPERTIES ================= -->
        <template v-if="tab === 'properties'">
          <div class="mini-kpis">
            <div><b>{{ full(totals.properties) }}</b><span>Listings in total</span></div>
            <div><b>{{ full(totals.properties_live) }}</b><span>Live on the site</span></div>
            <div><b>{{ full(kpis.listings.value) }}</b><span>New in {{ rangeLabel.toLowerCase() }}</span></div>
            <div><b>{{ properties.avg_price_lacs ? '₹' + lacs(properties.avg_price_lacs) : '—' }}</b><span>Average asking price</span></div>
            <div><b>{{ full(kpis.interests.value) }}</b><span>Interests in {{ rangeLabel.toLowerCase() }}</span></div>
          </div>
          <div class="card">
            <div class="card-t">Review status</div>
            <SplitBar class="mt" :rows="statusRows(properties.by_status)" />
          </div>
          <div class="card">
            <div class="card-t">New listings and investor interest</div>
            <div class="card-s">{{ rangeLabel }}, per {{ bucket }}</div>
            <TrendChart :labels="trends.labels" :series="[{ name: 'New listings', color: SERIES[0], data: trends.listings }, { name: 'Investor interests', color: SERIES[1], data: trends.interests }]" :bucket="bucket" />
          </div>
          <div class="grid3">
            <div class="card"><div class="card-t">Property type</div><BarList class="mt" :rows="properties.by_type" unit="listings" /></div>
            <div class="card"><div class="card-t">City</div><BarList class="mt" :rows="properties.by_city" unit="listings" :color="SERIES[2]" /></div>
            <div class="card"><div class="card-t">Asking price</div><BarList class="mt" :rows="properties.price_bands" unit="listings" :color="SERIES[6]" /></div>
          </div>
          <div class="card">
            <div class="card-h">
              <div><div class="card-t">Most popular approved properties</div><div class="card-s">Ranked by interest, saves and visit requests. Click a column to sort.</div></div>
            </div>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr>
                  <th>Property</th>
                  <th v-for="c in PROP_COLS" :key="c.key" class="r sortable" @click="sortProps(c.key)">{{ c.label }} <i v-if="propSort.key === c.key" :class="['bi', propSort.dir > 0 ? 'bi-arrow-up' : 'bi-arrow-down']"></i></th>
                </tr></thead>
                <tbody>
                  <tr v-for="p in topProps" :key="p.id" class="link-row" @click="router.visit(`/properties/${p.id}`)">
                    <td><div class="t-name">{{ p.title }}</div><div class="t-sub">{{ p.ref || '—' }} <span v-if="!p.live" class="tag">hidden</span></div></td>
                    <td class="r">{{ p.price_lacs ? '₹' + lacs(p.price_lacs) : '—' }}</td>
                    <td class="r">{{ p.interests }}</td>
                    <td class="r"><div class="mini-bar"><span :style="{ width: p.taken_pct + '%' }"></span></div>{{ p.taken_pct }}%</td>
                    <td class="r">{{ p.saves }}</td>
                    <td class="r">{{ p.visits }}</td>
                  </tr>
                  <tr v-if="!topProps.length"><td colspan="6" class="muted">No approved properties yet.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </template>

        <!-- ================= GROUPS ================= -->
        <template v-if="tab === 'groups'">
          <div class="mini-kpis">
            <div><b>{{ full(totals.groups) }}</b><span>Groups in total</span></div>
            <div><b>{{ full(totals.groups_active) }}</b><span>In progress</span></div>
            <div><b>{{ groups.avg_members }}</b><span>Average members</span></div>
            <div><b>{{ groups.avg_stake }}%</b><span>Average stake filled</span></div>
            <div><b>{{ totals.value_in_groups ? '₹' + compact(totals.value_in_groups) : '—' }}</b><span>Property value in groups</span></div>
          </div>
          <div class="grid2">
            <div class="card">
              <div class="card-t">Where groups are</div>
              <div class="card-s">Click a stage to open the Groups page filtered to it</div>
              <BarList class="mt" :rows="groups.by_phase" unit="groups" clickable @pick="openPhase" />
            </div>
            <div class="card">
              <div class="card-t">Groups formed</div>
              <div class="card-s">{{ rangeLabel }}, per {{ bucket }}</div>
              <TrendChart :labels="trends.labels" :series="[{ name: 'Groups formed', color: SERIES[0], data: trends.groups }]" :bucket="bucket" :height="200" />
            </div>
          </div>
          <div class="grid2">
            <div class="card"><div class="card-t">Group size</div><div class="card-s">Active members per group</div><BarList class="mt" :rows="groups.sizes" unit="groups" :color="SERIES[2]" /></div>
            <div class="card"><div class="card-t">Stake filled</div><div class="card-s">How much of each property is spoken for</div><BarList class="mt" :rows="groups.stake" unit="groups" :color="SERIES[6]" /></div>
          </div>
          <div class="card">
            <div class="card-t">Deal-breaker questions</div>
            <div class="card-s">Across {{ groups.deal_breakers[0]?.groups || 0 }} group(s) that have started voting: how many agreed each one, and average anchor support</div>
            <div v-if="!groups.deal_breakers.length" class="muted mt">No deal-breaker questions set up.</div>
            <div class="db-grid mt">
              <div v-for="d in groups.deal_breakers" :key="d.code" class="db">
                <div class="db-top"><span class="code">{{ d.code }}</span><span class="db-l" :title="d.label">{{ d.label }}</span></div>
                <div class="db-num"><b>{{ d.resolved }}</b>/{{ d.groups }} groups agreed</div>
                <div class="mini-bar wide"><span :style="{ width: (d.groups ? (d.resolved / d.groups) * 100 : 0) + '%' }"></span></div>
                <div class="db-sub">Avg anchor support {{ d.avg_anchor === null ? '—' : d.avg_anchor + '%' }}</div>
              </div>
            </div>
          </div>
          <div class="grid2">
            <div class="card">
              <div class="card-t">KR message effectiveness</div>
              <div class="card-s">GOAL messages fired and how often the member moved afterwards</div>
              <table class="tbl mt">
                <thead><tr><th>GOAL</th><th class="r">Fired</th><th class="r">Sent</th><th class="r">Moved</th><th>Move rate</th></tr></thead>
                <tbody>
                  <tr v-for="g in groups.goal" :key="g.code">
                    <td><b>GOAL-{{ g.code }}</b> <span class="muted">{{ GOAL_NAMES[g.code] || '' }}</span></td>
                    <td class="r">{{ g.total }}</td><td class="r">{{ g.sent }}</td><td class="r">{{ g.moved }}</td>
                    <td><div class="rate"><div class="mini-bar"><span :style="{ width: rate(g) + '%' }"></span></div>{{ rate(g) }}%</div></td>
                  </tr>
                  <tr v-if="!groups.goal.length"><td colspan="5" class="muted">No GOAL messages fired yet.</td></tr>
                </tbody>
              </table>
            </div>
            <div class="card">
              <div class="card-t">Resolution rounds</div>
              <div class="split-t mt">BATNA responses</div>
              <SplitBar :rows="[{ label: 'Moved to anchor (yes)', value: groups.batna.yes, color: STATUS.good }, { label: 'Stayed (no)', value: groups.batna.no, color: STATUS.critical }]" empty="No BATNA responses yet" />
              <div class="split-t mt">MAQ responses</div>
              <SplitBar :rows="[{ label: 'Accepted compromise (yes)', value: groups.maq.yes, color: STATUS.good }, { label: 'Declined (no)', value: groups.maq.no, color: STATUS.critical }]" empty="No MAQ responses yet" />
              <div class="pair mt">
                <div><b>{{ groups.reserve }}</b><span>On a reserve list</span></div>
                <div><b>{{ groups.exits }}</b><span>Exit requests pending</span></div>
              </div>
              <div class="split-t mt">Votes by round</div>
              <BarList :rows="groups.votes_by_round" unit="votes" :color="SERIES[0]" empty="No votes yet" />
            </div>
          </div>
          <div class="card">
            <div class="card-h">
              <div><div class="card-t">All groups</div><div class="card-s">Click a row to open the group</div></div>
              <div class="search"><i class="bi bi-search"></i><input v-model="gq" placeholder="Search groups" /></div>
            </div>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr>
                  <th class="sortable" @click="sortGroups('name')">Group</th>
                  <th>Stage</th>
                  <th v-for="c in GROUP_COLS" :key="c.key" class="r sortable" @click="sortGroups(c.key)">{{ c.label }} <i v-if="groupSort.key === c.key" :class="['bi', groupSort.dir > 0 ? 'bi-arrow-up' : 'bi-arrow-down']"></i></th>
                </tr></thead>
                <tbody>
                  <tr v-for="g in groupRows" :key="g.id" class="link-row" @click="router.visit(`/admin/groups/${g.id}`)">
                    <td><div class="t-name">{{ g.name }}</div><div class="t-sub">{{ g.city || '—' }} · created {{ fmtDate(g.created_at) }}</div></td>
                    <td><span class="pill">{{ PHASE_NAMES[g.phase] }}</span></td>
                    <td class="r">{{ g.members }}</td>
                    <td class="r"><div class="mini-bar"><span :style="{ width: Math.min(g.stake, 100) + '%' }"></span></div>{{ g.stake }}%</td>
                    <td class="r">{{ g.resolved }}</td>
                    <td class="r">{{ full(g.votes) }}</td>
                    <td class="r">{{ g.value ? '₹' + compact(g.value) : '—' }}</td>
                  </tr>
                  <tr v-if="!groupRows.length"><td colspan="7" class="muted">No groups match.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </template>

        <!-- ================= GROUP GROWTH ================= -->
        <template v-if="tab === 'growth'">
          <div class="mini-kpis six">
            <div><b class="pos">+{{ growth.summary.share_added }}%</b><span>Share added</span><small>across all groups, {{ rangeLabel.toLowerCase() }}</small></div>
            <div><b :class="growth.summary.share_lost < 0 ? 'neg' : ''">{{ growth.summary.share_lost }}%</b><span>Share lost</span><small>reserve moves, exits, reductions</small></div>
            <div><b>+{{ growth.summary.members_joined }}</b><span>Members joined</span><small>{{ growth.summary.members_left }} left</small></div>
            <div><b>{{ growth.summary.funded }}</b><span>Fully funded groups</span><small>share at 100%</small></div>
            <div><b>{{ growth.summary.with_gap }}</b><span>Groups with a gap</span><small>still need share filled</small></div>
            <div><b>{{ growth.summary.avg_fill }}%</b><span>Average share filled</span><small>all groups</small></div>
          </div>

          <div class="grid2">
            <div class="card">
              <div class="card-t">Members across all groups</div>
              <div class="card-s">{{ rangeLabel }}, active members at the end of each {{ bucket }}</div>
              <TrendChart :labels="trends.labels" :series="[{ name: 'Active members', color: SERIES[0], data: growth.series.members }]" :bucket="bucket" :height="200" />
            </div>
            <div class="card">
              <div class="card-t">Fully funded groups</div>
              <div class="card-s">{{ rangeLabel }}, groups at 100% share at the end of each {{ bucket }}</div>
              <TrendChart :labels="trends.labels" :series="[{ name: 'Fully funded groups', color: SERIES[2], data: growth.series.funded }]" :bucket="bucket" :height="200" />
            </div>
          </div>

          <div class="card">
            <div class="card-h">
              <div><div class="card-t">Share and members by group</div><div class="card-s">Change over {{ rangeLabel.toLowerCase() }}. Click a group to see its history and consequences below.</div></div>
              <div class="search"><i class="bi bi-search"></i><input v-model="growQ" placeholder="Search groups" /></div>
            </div>
            <div class="legend-row">
              <span><i class="sw" :style="{ background: SERIES[0] }"></i> Share at start of period</span>
              <span><i class="sw" :style="{ background: SERIES[2] }"></i> Added in period</span>
              <span><i class="sw lost"></i> Lost in period</span>
            </div>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr>
                  <th class="sortable" @click="sortGrowth('name')">Group</th>
                  <th class="sortable" @click="sortGrowth('share_now')">Share filled <i v-if="growSort.key === 'share_now'" :class="['bi', growSort.dir > 0 ? 'bi-arrow-up' : 'bi-arrow-down']"></i></th>
                  <th class="r sortable" @click="sortGrowth('share_delta')">Change <i v-if="growSort.key === 'share_delta'" :class="['bi', growSort.dir > 0 ? 'bi-arrow-up' : 'bi-arrow-down']"></i></th>
                  <th class="r sortable" @click="sortGrowth('members_now')">Members <i v-if="growSort.key === 'members_now'" :class="['bi', growSort.dir > 0 ? 'bi-arrow-up' : 'bi-arrow-down']"></i></th>
                  <th class="r">Joined · left</th>
                  <th class="r sortable" @click="sortGrowth('gap')">Gap <i v-if="growSort.key === 'gap'" :class="['bi', growSort.dir > 0 ? 'bi-arrow-up' : 'bi-arrow-down']"></i></th>
                  <th>Outlook</th>
                </tr></thead>
                <tbody>
                  <tr v-for="g in growthRows" :key="g.id" :class="['link-row', { sel: g.id === selGrowth?.id }]" @click="growSel = g.id">
                    <td><div class="t-name">{{ g.name }}</div><div class="t-sub">{{ g.city || '—' }} · {{ PHASE_NAMES[g.phase] }}</div></td>
                    <td>
                      <div class="fill" :title="`Start ${g.share_start}% → now ${g.share_now}%`">
                        <span :style="{ width: Math.min(100, Math.min(g.share_start, g.share_now)) + '%', background: SERIES[0] }"></span>
                        <span v-if="g.share_delta > 0" :style="{ width: Math.min(100 - Math.min(100, g.share_start), g.share_delta) + '%', background: SERIES[2] }"></span>
                        <span v-if="g.share_delta < 0" class="lost" :style="{ width: Math.min(100, -g.share_delta) + '%' }"></span>
                      </div>
                      <div class="t-sub">{{ g.share_now }}% of 100%</div>
                    </td>
                    <td class="r"><span :class="['chg', g.share_delta > 0 ? 'up' : g.share_delta < 0 ? 'down' : 'flat']">{{ signed(g.share_delta) }}%</span></td>
                    <td class="r"><b>{{ g.members_now }}</b><span class="muted">/{{ g.max_members }}</span> <span v-if="g.members_delta" :class="['chg', g.members_delta > 0 ? 'up' : 'down']">{{ signed(g.members_delta) }}</span></td>
                    <td class="r">+{{ g.joined }} · −{{ g.left }}</td>
                    <td class="r">{{ g.gap ? g.gap + '%' : '—' }}<div v-if="g.gap_inr" class="t-sub">₹{{ compact(g.gap_inr) }}</div></td>
                    <td><span :class="['tone', g.outlook.tone]"><i :class="['bi', TONE_ICON[g.outlook.tone]]"></i> {{ g.outlook.text }}</span></td>
                  </tr>
                  <tr v-if="!growthRows.length"><td colspan="7" class="muted">No groups yet.</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <div v-if="selGrowth" class="card">
            <div class="card-h">
              <div>
                <div class="card-t">{{ selGrowth.name }}</div>
                <div class="card-s">{{ selGrowth.share_start }}% → {{ selGrowth.share_now }}% share · {{ selGrowth.members_start }} → {{ selGrowth.members_now }} members over {{ rangeLabel.toLowerCase() }}</div>
              </div>
              <button class="btn-link" @click="router.visit(`/admin/groups/${selGrowth.id}`)">Open group <i class="bi bi-chevron-right"></i></button>
            </div>
            <div class="grid2 tight">
              <div>
                <div class="split-t">Share filled (%)</div>
                <TrendChart :labels="trends.labels" :series="[{ name: 'Share filled %', color: SERIES[0], data: selGrowth.series.share }]" :bucket="bucket" :height="190" />
              </div>
              <div>
                <div class="split-t">Active members</div>
                <TrendChart :labels="trends.labels" :series="[{ name: 'Members', color: SERIES[1], data: selGrowth.series.members }]" :bucket="bucket" :height="190" />
              </div>
            </div>
            <div class="split-t mt">What changed and the consequences</div>
            <div class="events">
              <div v-for="(e, i) in selGrowth.events" :key="i" class="ev">
                <span :class="['ev-ic', e.type]"><i :class="['bi', EV_ICON[e.type] || 'bi-dot']"></i></span>
                <div class="ev-b">
                  <div class="ev-t">{{ e.title }}</div>
                  <div class="ev-m">
                    {{ fmtTime(e.at) }}
                    <template v-if="e.share_after !== null"> · share now {{ e.share_after }}% · {{ e.members_after }} member{{ e.members_after === 1 ? '' : 's' }}</template>
                  </div>
                  <div v-for="(c, j) in e.consequences" :key="j" :class="['tone', c.tone, 'cons']"><i :class="['bi', TONE_ICON[c.tone]]"></i> {{ c.text }}</div>
                </div>
              </div>
              <div v-if="!selGrowth.events.length" class="muted">No changes recorded for this group yet.</div>
            </div>
          </div>

          <div class="card">
            <div class="card-t">Latest changes across all groups</div>
            <div class="card-s">{{ rangeLabel }} · newest first</div>
            <div class="events">
              <div v-for="(e, i) in growth.feed" :key="i" class="ev">
                <span :class="['ev-ic', e.type]"><i :class="['bi', EV_ICON[e.type] || 'bi-dot']"></i></span>
                <div class="ev-b">
                  <div class="ev-t"><a href="#" @click.prevent="growSel = e.group_id">{{ e.group }}</a>: {{ e.title }}</div>
                  <div class="ev-m">{{ fmtTime(e.at) }}<template v-if="e.share_after !== null"> · share {{ e.share_after }}% · {{ e.members_after }} members</template></div>
                  <div v-for="(c, j) in e.consequences" :key="j" :class="['tone', c.tone, 'cons']"><i :class="['bi', TONE_ICON[c.tone]]"></i> {{ c.text }}</div>
                </div>
              </div>
              <div v-if="!growth.feed.length" class="muted">No share or member changes in this period.</div>
            </div>
          </div>
        </template>

        <!-- ================= ENGAGEMENT ================= -->
        <template v-if="tab === 'engagement'">
          <div class="mini-kpis">
            <div><b>{{ full(kpis.votes.value) }}</b><span>Votes in {{ rangeLabel.toLowerCase() }}</span></div>
            <div><b>{{ full(kpis.messages.value) }}</b><span>Group chat messages</span></div>
            <div><b>{{ full(engagement.saved) }}</b><span>Properties saved</span><small>by {{ engagement.savers }} users</small></div>
            <div v-if="engagement.testimonials"><b>{{ engagement.testimonials.approved }}</b><span>Testimonials live</span><small>avg {{ engagement.testimonials.avg_rating || '—' }} ★ · {{ engagement.testimonials.pending }} waiting</small></div>
            <div v-if="engagement.ledger"><b>₹{{ compact(engagement.ledger.income - engagement.ledger.deductions) }}</b><span>Net paid to owners</span><small>₹{{ compact(engagement.ledger.income) }} in · ₹{{ compact(engagement.ledger.deductions) }} out</small></div>
          </div>
          <div class="card">
            <div class="card-t">Voting and chat</div>
            <div class="card-s">{{ rangeLabel }}, per {{ bucket }}</div>
            <TrendChart :labels="trends.labels" :series="[{ name: 'Votes', color: SERIES[0], data: trends.votes }, { name: 'Chat messages', color: SERIES[1], data: trends.messages }]" :bucket="bucket" />
          </div>
          <div class="grid2">
            <div class="card"><div class="card-t">Investor interests</div><div class="card-s">All time, by decision</div><SplitBar class="mt" :rows="statusRows(engagement.interests_status)" empty="No interests yet" /></div>
            <div class="card"><div class="card-t">Visit requests</div><div class="card-s">All time, by status</div><SplitBar class="mt" :rows="statusRows(engagement.visits)" empty="No visit requests yet" /></div>
          </div>
          <div class="card">
            <div class="card-t">Service partners</div>
            <div class="card-s">Registrations by partner type</div>
            <table class="tbl mt">
              <thead><tr><th>Type</th><th class="r">Approved</th><th class="r">Waiting</th><th class="r">Rejected</th><th>Approved share</th></tr></thead>
              <tbody>
                <tr v-for="p in engagement.providers" :key="p.label">
                  <td>{{ p.label }}</td><td class="r">{{ p.approved }}</td><td class="r">{{ p.pending }}</td><td class="r">{{ p.rejected }}</td>
                  <td><div class="rate"><div class="mini-bar"><span :style="{ width: share(p) + '%' }"></span></div>{{ share(p) }}%</div></td>
                </tr>
                <tr v-if="!engagement.providers.length"><td colspan="5" class="muted">No partner registrations yet.</td></tr>
              </tbody>
            </table>
          </div>
        </template>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
// 22 Dec 2026 -- admin Analytics dashboard (see Admin\AnalyticsController).
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import TrendChart from '@/Components/Charts/TrendChart.vue'
import BarList from '@/Components/Charts/BarList.vue'
import SplitBar from '@/Components/Charts/SplitBar.vue'
import Funnel from '@/Components/Charts/Funnel.vue'
import { SERIES, STATUS, compact, full } from '@/Components/Charts/palette.js'

const props = defineProps({
  range: String, ranges: Array, bucket: String, hasPrev: Boolean,
  kpis: Object, totals: Object, trends: Object, funnels: Object,
  users: Object, properties: Object, groups: Object, engagement: Object, growth: Object, generatedAt: String,
})

const TABS = [
  { key: 'overview', label: 'Overview', icon: 'bi-speedometer2' },
  { key: 'users', label: 'Users', icon: 'bi-people' },
  { key: 'properties', label: 'Properties', icon: 'bi-buildings' },
  { key: 'groups', label: 'Groups & consensus', icon: 'bi-diagram-3' },
  { key: 'growth', label: 'Group growth', icon: 'bi-graph-up-arrow' },
  { key: 'engagement', label: 'Engagement', icon: 'bi-activity' },
]
const METRICS = [
  { key: 'signups', label: 'New users', icon: 'bi-person-plus' },
  { key: 'listings', label: 'New listings', icon: 'bi-house-add' },
  { key: 'interests', label: 'Investor interests', icon: 'bi-hand-index' },
  { key: 'groups', label: 'Groups formed', icon: 'bi-people' },
  { key: 'votes', label: 'Votes cast', icon: 'bi-check2-square' },
  { key: 'messages', label: 'Chat messages', icon: 'bi-chat-dots' },
]
const PHASE_NAMES = { forming: 'Forming', consensus: 'Consensus voting', resolution: 'BATNA / MAQ', stake: 'Stake top-up', buying: 'Buying', agreement: 'Agreement', complete: 'Complete' }
const GOAL_NAMES = { A: 'Move to anchor', B: 'Advise inefficiency', C: 'Convergence needed', D: 'Self-ownership query', E: 'Reinforce at anchor', F: 'Negative movement', G: 'Near anchor', V: 'Valuation' }

const tab = ref(sessionStorage.getItem('analyticsTab') || 'overview')
watch(tab, (v) => sessionStorage.setItem('analyticsTab', v))
const loading = ref(false)
const rangeLabel = computed(() => props.ranges.find((r) => r.key === props.range)?.label || '')
function setRange(k) {
  if (k === props.range) return
  router.get('/admin/analytics', { range: k }, { preserveScroll: true, preserveState: true, onStart: () => (loading.value = true), onFinish: () => (loading.value = false) })
}

// Overview metric picker -- colours follow the metric (fixed slot per metric), never its pick order.
const picked = ref(['signups', 'interests', 'groups'])
const colorFor = (k) => SERIES[METRICS.findIndex((m) => m.key === k)]
function toggleMetric(k) {
  if (picked.value.includes(k)) { if (picked.value.length > 1) picked.value = picked.value.filter((x) => x !== k) }
  else picked.value = [...picked.value.slice(-2), k]
}
const chartSeries = computed(() => METRICS.filter((m) => picked.value.includes(m.key)).map((m) => ({ name: m.label, color: colorFor(m.key), data: props.trends[m.key] })))

function spark(d) {
  if (!d?.length) return ''
  const max = Math.max(1, ...d)
  return d.map((v, i) => `${i ? 'L' : 'M'}${((i / Math.max(1, d.length - 1)) * 100).toFixed(1)},${(22 - (v / max) * 20).toFixed(1)}`).join('')
}
function deltaPct(k) { return k.prev ? Math.round(((k.value - k.prev) / k.prev) * 100) : null }
function deltaText(k) { const d = deltaPct(k); if (d === null) return k.value ? 'New' : 'No change'; return (d > 0 ? '+' : '') + d + '%' }
function deltaCls(k) { const d = deltaPct(k); if (d === null) return k.value ? 'up' : 'flat'; return d > 0 ? 'up' : d < 0 ? 'down' : 'flat' }
function deltaIcon(k) { const c = deltaCls(k); return c === 'up' ? 'bi-arrow-up-right' : c === 'down' ? 'bi-arrow-down-right' : 'bi-dash' }

const totalTiles = computed(() => [
  { label: 'Registered users', value: full(props.totals.users), sub: `${full(props.totals.members)} in active groups` },
  { label: 'Live properties', value: full(props.totals.properties_live), sub: `${full(props.totals.properties)} listings in total` },
  { label: 'Groups', value: full(props.totals.groups), sub: `${full(props.totals.groups_active)} in progress` },
  { label: 'Property value in groups', value: props.totals.value_in_groups ? '₹' + compact(props.totals.value_in_groups) : '—', sub: 'Agreed cost or asking price' },
])

// Status-coloured splits (approved/pending/rejected etc.) -- always labelled in the legend.
const STATUS_OF = { approved: STATUS.good, confirmed: STATUS.good, pending: STATUS.warning, countered: STATUS.serious, rejected: STATUS.critical, declined: STATUS.critical }
const statusRows = (rows) => (rows || []).map((r) => ({ ...r, color: STATUS_OF[String(r.label).toLowerCase()] || STATUS.neutral }))

// Properties table
const PROP_COLS = [{ key: 'price_lacs', label: 'Price' }, { key: 'interests', label: 'Interests' }, { key: 'taken_pct', label: 'Stake requested' }, { key: 'saves', label: 'Saves' }, { key: 'visits', label: 'Visits' }]
const propSort = ref({ key: null, dir: -1 })
function sortProps(k) { propSort.value = { key: k, dir: propSort.value.key === k ? -propSort.value.dir : -1 } }
const topProps = computed(() => {
  const rows = [...(props.properties.top || [])]
  const { key, dir } = propSort.value
  return key ? rows.sort((a, b) => ((a[key] ?? -1) - (b[key] ?? -1)) * dir) : rows
})

// Groups table
const GROUP_COLS = [{ key: 'members', label: 'Members' }, { key: 'stake', label: 'Stake filled' }, { key: 'resolved', label: 'Questions agreed' }, { key: 'votes', label: 'Votes' }, { key: 'value', label: 'Value' }]
const gq = ref('')
const groupSort = ref({ key: null, dir: -1 })
function sortGroups(k) { groupSort.value = { key: k, dir: groupSort.value.key === k ? -groupSort.value.dir : (k === 'name' ? 1 : -1) } }
const groupRows = computed(() => {
  const t = gq.value.trim().toLowerCase()
  const rows = (props.groups.list || []).filter((g) => !t || [g.name, g.city, PHASE_NAMES[g.phase]].some((v) => v && v.toLowerCase().includes(t)))
  const { key, dir } = groupSort.value
  if (!key) return rows
  return [...rows].sort((a, b) => (key === 'name' ? a.name.localeCompare(b.name) : (a[key] ?? -1) - (b[key] ?? -1)) * dir)
})
function openPhase(r) {
  const s = JSON.parse(sessionStorage.getItem('adminGroupsView') || '{}')
  sessionStorage.setItem('adminGroupsView', JSON.stringify({ ...s, phase: r.key, q: '' }))
  router.visit('/admin')
}

// Group growth (24 Dec 2026): share filled / members per group and what each change caused.
const TONE_ICON = { good: 'bi-check-circle-fill', warning: 'bi-exclamation-circle-fill', serious: 'bi-arrow-down-circle-fill', critical: 'bi-x-circle-fill', neutral: 'bi-dash-circle' }
const EV_ICON = { join: 'bi-person-plus-fill', increase: 'bi-arrow-up', decrease: 'bi-arrow-down', reserve: 'bi-pause-fill', exit: 'bi-box-arrow-right', consensus: 'bi-diagram-3' }
const growQ = ref('')
const growSort = ref({ key: 'share_delta', dir: -1 })
function sortGrowth(k) { growSort.value = { key: k, dir: growSort.value.key === k ? -growSort.value.dir : (k === 'name' ? 1 : -1) } }
const growthRows = computed(() => {
  const t = growQ.value.trim().toLowerCase()
  const rows = (props.growth?.groups || []).filter((g) => !t || [g.name, g.city].some((v) => v && v.toLowerCase().includes(t)))
  const { key, dir } = growSort.value
  return [...rows].sort((a, b) => (key === 'name' ? a.name.localeCompare(b.name) : (a[key] - b[key]) || (b.members_delta - a.members_delta)) * dir)
})
const growSel = ref(null)
const selGrowth = computed(() => (props.growth?.groups || []).find((g) => g.id === growSel.value) || growthRows.value[0] || null)
const signed = (v) => (v > 0 ? '+' : v < 0 ? '−' : '') + Math.abs(Math.round(v * 100) / 100)

const rate = (g) => (g.total ? Math.round((g.moved / g.total) * 100) : 0)
const share = (p) => { const t = p.approved + p.pending + p.rejected; return t ? Math.round((p.approved / t) * 100) : 0 }
const lacs = (l) => (l >= 100 ? (l / 100).toFixed(2).replace(/\.?0+$/, '') + ' Cr' : Math.round(l) + ' L')
function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—' }
function fmtTime(d) { return d ? new Date(d).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }) : '' }
function ago(d) {
  if (!d) return '—'
  const s = (Date.now() - new Date(d).getTime()) / 1000
  if (s < 3600) return `${Math.max(1, Math.floor(s / 60))}m ago`
  if (s < 86400) return `${Math.floor(s / 3600)}h ago`
  if (s < 86400 * 30) return `${Math.floor(s / 86400)}d ago`
  return fmtDate(d)
}
</script>

<style scoped>
.screen { min-height: calc(100vh - 60px); padding: 20px 24px 80px; max-width: 1280px; }
.hdr { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; }
.hdr h1 { margin: 0; font-size: 24px; font-weight: 700; color: var(--text); letter-spacing: -.02em; }
.sub { margin: 4px 0 0; font-size: 14px; color: var(--text-2); }
.range { display: flex; border: 1px solid var(--border); border-radius: 9px; overflow: hidden; background: var(--surface); }
.range button { border: 0; background: none; padding: 8px 12px; font: inherit; font-size: 13px; font-weight: 600; color: var(--text-2); cursor: pointer; }
.range button.on { background: var(--primary); color: #fff; }
.tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin-bottom: 16px; overflow-x: auto; }
.tab { border: 0; background: none; padding: 10px 14px; font: inherit; font-size: 14px; font-weight: 600; color: var(--text-2); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; white-space: nowrap; display: inline-flex; gap: 6px; align-items: center; }
.tab.on { color: var(--primary-text); border-bottom-color: var(--primary); }
.fading { opacity: .5; pointer-events: none; transition: opacity .15s; }
.mt { margin-top: 12px; }
.muted { color: var(--muted); }

.tiles { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1250px) { .tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.tile { text-align: left; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 12px 12px 8px; cursor: pointer; font: inherit; display: flex; flex-direction: column; gap: 2px; transition: border-color .15s, box-shadow .15s; }
.tile:hover { border-color: var(--primary); }
.tile.on { box-shadow: 0 0 0 1px var(--primary) inset; border-color: var(--primary); }
.tile-top { display: flex; justify-content: space-between; align-items: center; }
.tile-lbl { font-size: 12px; font-weight: 600; color: var(--text-2); display: inline-flex; gap: 5px; }
.key { width: 14px; height: 3px; border-radius: 2px; display: inline-block; }
.tile-val { font-size: 24px; font-weight: 700; color: var(--text); letter-spacing: -.02em; }
.delta { font-size: 12px; font-weight: 700; display: flex; gap: 4px; align-items: center; white-space: nowrap; overflow: hidden; }
.delta span { font-weight: 400; color: var(--muted); }
.delta.up { color: #006c10; } .delta.down { color: #b91c1c; } .delta.flat { color: var(--muted); }
.spark { width: 100%; height: 24px; margin-top: 4px; }

.card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; margin-bottom: 14px; position: relative; }
.card-h { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; flex-wrap: wrap; margin-bottom: 26px; }
.card-t { font-size: 15px; font-weight: 700; color: var(--text); }
.card-s { font-size: 12px; color: var(--muted); margin-top: 2px; margin-bottom: 26px; }
.card-h .card-s { margin-bottom: 0; }
.card > .card-s + .mt, .card > .card-s + .splits { margin-top: -14px; }
.grid2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.grid3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
@media (max-width: 980px) { .grid2, .grid3 { grid-template-columns: 1fr; } }
.grid2 > .card, .grid3 > .card { margin-bottom: 14px; }

.totals { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 900px) { .totals { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.tot { background: var(--bg); border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; }
.tot-v { font-size: 20px; font-weight: 700; color: var(--text); }
.tot-l { font-size: 12px; font-weight: 600; color: var(--text-2); }
.tot-s { font-size: 11px; color: var(--muted); }

.mini-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1000px) { .mini-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.mini-kpis > div { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; display: flex; flex-direction: column; }
.mini-kpis b { font-size: 20px; color: var(--text); }
.mini-kpis span { font-size: 12px; color: var(--text-2); font-weight: 600; }
.mini-kpis small { font-size: 11px; color: var(--muted); }

.splits { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 28px; }
@media (max-width: 980px) { .splits { grid-template-columns: 1fr; } }
.split-t { font-size: 12px; font-weight: 700; color: var(--text-2); margin-bottom: 6px; }

.tbl-wrap { overflow-x: auto; }
.tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
.tbl th { text-align: left; font-size: 11px; font-weight: 700; color: var(--muted); padding: 8px 10px; border-bottom: 1px solid var(--border); white-space: nowrap; }
.tbl td { padding: 9px 10px; border-bottom: 1px solid var(--border); color: var(--text); vertical-align: middle; }
.tbl tbody tr:last-child td { border-bottom: 0; }
.sortable { cursor: pointer; user-select: none; }
.sortable:hover { color: var(--text); }
.link-row { cursor: pointer; }
.link-row:hover { background: var(--bg); }
.r { text-align: right !important; }
.t-name { font-weight: 700; }
.t-sub { font-size: 12px; color: var(--muted); }
.tag { font-size: 10px; background: var(--surface-2); color: var(--text-2); border-radius: 4px; padding: 1px 5px; }
.pill { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: rgba(15,118,110,.08); color: var(--primary-text); white-space: nowrap; }
.mini-bar { display: inline-block; width: 60px; height: 6px; background: var(--surface-2); border-radius: 999px; overflow: hidden; vertical-align: middle; margin-right: 6px; }
.mini-bar.wide { display: block; width: 100%; margin: 4px 0; }
.mini-bar span { display: block; height: 100%; background: #257de0; border-radius: 999px; }
.rate { display: flex; align-items: center; font-size: 12px; white-space: nowrap; }

.db-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px; }
.db { border: 1px solid var(--border); border-radius: 10px; padding: 10px 12px; }
.db-top { display: flex; gap: 6px; align-items: center; }
.code { font-size: 11px; font-weight: 700; background: #0b1f33; color: #fff; border-radius: 5px; padding: 1px 6px; }
.db-l { font-size: 13px; font-weight: 600; color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.db-num { font-size: 12px; color: var(--text-2); margin-top: 6px; }
.db-num b { font-size: 16px; color: var(--text); }
.db-sub { font-size: 11px; color: var(--muted); }
.pair { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.pair > div { background: var(--bg); border-radius: 10px; padding: 8px 12px; display: flex; flex-direction: column; }
.pair b { font-size: 18px; color: var(--text); }
.pair span { font-size: 12px; color: var(--text-2); }
.search { position: relative; }
.search .bi { position: absolute; left: 10px; top: 10px; color: var(--muted); font-size: 12px; }
.search input { height: 34px; border: 1px solid var(--border); border-radius: 8px; padding: 0 10px 0 28px; font: inherit; font-size: 13px; background: var(--surface); color: var(--text); width: 220px; box-sizing: border-box; }

.mini-kpis.six { grid-template-columns: repeat(6, minmax(0, 1fr)); }
@media (max-width: 1250px) { .mini-kpis.six { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.mini-kpis b.pos { color: #006c10; } .mini-kpis b.neg { color: #b91c1c; }
.legend-row { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--text-2); margin: -14px 0 8px; }
.legend-row span { display: inline-flex; align-items: center; gap: 6px; }
.sw { width: 12px; height: 8px; border-radius: 2px; display: inline-block; }
.sw.lost, .fill .lost { background: repeating-linear-gradient(135deg, #dc3c3d 0 3px, #f7c8c8 3px 6px); }
.fill { display: flex; gap: 2px; width: 160px; height: 8px; background: var(--surface-2); border-radius: 999px; overflow: hidden; }
.fill span { display: block; height: 100%; }
.fill span:first-child { border-radius: 999px 0 0 999px; }
.chg { font-size: 12px; font-weight: 700; padding: 2px 7px; border-radius: 999px; white-space: nowrap; }
.chg.up { background: #e7f7ea; color: #006c10; } .chg.down { background: #fdeaea; color: #b91c1c; } .chg.flat { color: var(--muted); }
.tone { display: inline-flex; align-items: flex-start; gap: 6px; font-size: 12px; font-weight: 600; line-height: 1.35; }
.tone .bi { margin-top: 1px; }
.tone.good .bi { color: #0aac23; } .tone.warning .bi { color: #d99a00; } .tone.serious .bi { color: #f18a59; } .tone.critical .bi { color: #dc3c3d; } .tone.neutral .bi { color: #94a3b8; }
.tone.cons { display: flex; font-weight: 500; color: var(--text); margin-top: 4px; }
tr.sel { background: rgba(37,125,224,.06); }
tr.sel td:first-child { box-shadow: inset 3px 0 0 #257de0; }
.grid2.tight { gap: 20px; }
.btn-link { border: 1px solid var(--border); background: var(--surface); border-radius: 8px; padding: 6px 12px; font: inherit; font-size: 13px; font-weight: 600; color: var(--text); cursor: pointer; }
.btn-link:hover { border-color: var(--primary); color: var(--primary-text); }
.events { display: flex; flex-direction: column; max-height: 460px; overflow-y: auto; }
.ev { display: flex; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); }
.ev:last-child { border-bottom: 0; }
.ev-ic { width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0; font-size: 13px; background: #eef2f7; color: #475569; }
.ev-ic.join { background: #e8f1fc; color: #257de0; } .ev-ic.increase { background: #e7f7ea; color: #008a17; }
.ev-ic.decrease, .ev-ic.reserve, .ev-ic.exit { background: #fdeaea; color: #dc3c3d; }
.ev-b { flex: 1; min-width: 0; }
.ev-t { font-size: 14px; font-weight: 600; color: var(--text); }
.ev-t a { color: var(--primary-text); }
.ev-m { font-size: 12px; color: var(--muted); }
</style>
