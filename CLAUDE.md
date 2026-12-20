# RealPro — Project Knowledge Base

Laravel 13.30.1 · Vue 3 · Inertia.js · PostgreSQL 16 · PHP 8.3.6
(corrected 12 Oct 2026: this line previously said "Laravel 11" -- stale/wrong, confirmed
against composer.lock's actual locked version and the installed vendor/ copy; never a real
version this repo ran.)
GitHub: `Realpra/realpro-app` · EC2: `ubuntu@100.28.8.57` `/var/www/realpro` (instance
`i-04ab31a14499c738a`)
(corrected 20 Oct 2026: a real Elastic IP was allocated and associated with this instance --
`100.28.8.57` -- specifically to stop the address from changing on every stop/restart, the
problem that caused the two prior stale-IP corrections (`54.221.9.120`, then `98.85.125.143`).
This address is now permanent as long as the Elastic IP stays associated with this instance --
no more re-checking the console after a reboot. Root cause of the 19 Oct "wegrowtogetherr.com
shows a stray blog/ad page" report: the EC2 instance's public IP had drifted from what DNS's A
record pointed at, and AWS had recycled the old, now-unpointed IP to an unrelated customer.
DNS's A record for `wegrowtogetherr.com` (and `www`) needs to be updated to this new
`100.28.8.57` once, by the owner, at their DNS registrar -- not something checkable or doable
from this sandbox, which has no outbound access to that domain at all (confirmed: the egress
proxy hard-denies `wegrowtogetherr.com:443`, policy-level, not a transient failure).)
Dark UI: bg `#0a0a0a`/`#111`, accent `#00f5d4`, borders `#1e1e1e`

---

## Working Rules (read first)

- **Never commit or push without stating exactly what will change and getting explicit yes.**
  No exceptions — build artifacts, lockfiles, and "cleanup" commits all require permission.
- Never present speculated arithmetic as code output — paste raw terminal output only.
- EC2 deploys are infrequent and deliberate — only when the build is sizeable.
- SSH key: `C:\Users\A K SINGH\Downloads\realpro-win.pem`
- DB: user `realpro_app`, name `realpro_production`, password stored separately — never hardcode.

---

## Platform Overview

WeGrowTogetherr / RealPro: fractional property co-ownership SaaS for Indian retail investors.
Groups of 2–5 members co-own one revenue-generating asset. The platform runs a structured
consensus engine to align members on three deal-breaker questions before purchase.

---

## Consensus Engine — Stage Flow

**[REBUILT 14 Oct 2026, Checkpoint 3 pushed `8f4efa8`]** KR1 → Pol.is → Doodle → 48hr window →
KR2 → BATNA → MAQ → **stake reconciliation** → buy process (seller onboarded, no vote) → Accord
Card.

"Purchase Vote" as a separate GO/NO-GO poll is **retired by owner decision** (14 Oct 2026) and
its trigger role is fully replaced: `purchase_votes`/`PurchaseVote.vue`/`purchaseVoteSubmit()`
are left in place as dead code (not deleted, same handling as the Discover/Properties
duplication), but no longer anything's trigger. The buy decision is the moment every applicable
DB question resolves (90% straight, or the diluted MAQ-compromise bar) AND the group's stake is
back at 100%. After that there is no further vote; it becomes a process (seller added to the
group's chat for price/terms negotiation, then a normal deal close).

| Stage | Round | Who receives | Threshold | groups.status value |
|---|---|---|---|---|
| KR1 | 1 | All voters | — (GOAL engine fires) | voting / goal_fired |
| 48hr self-correction | 2 | All voters | — | window_open → window_closed |
| KR2 | 2 | All voters | 90% weighted | kr2 → goal_fired |
| BATNA | 3 | Non-anchor voters (writes to `batna_responses`, not `votes`) | — | batna |
| MAQ | 4 | Non-anchor-after-BATNA voters | group's own *pinned* `maq_threshold_pct` (snapshot at formation, default 75%) full-pool stake-weighted; single-tier lowest-stake-objector exclusion trial gated by the group's pinned `min_consensus_bloc_pct` (default 50%) if full pool falls short | maq → stake_reconciliation (once any exclusion happens) |
| Stake reconciliation | — | Any active member (voluntary, chronological, capped) | gap closed to exactly 100% **AND** every applicable DB question resolved | stake_reconciliation → seller_discussion (only once BOTH are true — see the 14 Oct bug-fix note below) |
| Buy process (no vote) | — | Seller + members, via group chat | — (process, not a threshold) | seller_discussion — built and pushed 14 Oct 2026 |
| Accord Card | — | All | — | agreement |

**Two real bugs found and fixed during a 14 Oct 2026 fact-check pass, after the above was first
built** (not caught by the original live-Postgres verification, which never happened to hit
either timing window): (1) `StakeFillController` was advancing the group straight to
`seller_discussion` the moment a stake gap closed, without checking that *every* DB question was
resolved — reachable because MAQ's exclusion can set `stake_reconciliation` after just one
question resolves, independent of the others. (2) `RecalculateConsensus`'s own "all resolved"
branch always parked the group at `stake_reconciliation`, even when the group's stake was
*already* 100% at that exact moment (no gap at all) — meaning nobody would ever call
`StakeFillController` to advance it, so the group would have sat there permanently. Both fixed:
the status only advances to `seller_discussion` once all questions are resolved, from whichever
of the two code paths gets there first; `RecalculateConsensus` now checks the current stake
total directly and skips the holding state entirely if there's no gap to reconcile. Re-verified
live against real Postgres 16 for both the "gap closes before other questions resolve" case (stays
parked, correctly) and the "stake already 100% when the last question resolves" case (advances
straight through, correctly).

MAQ's old per-individual trigger model (checked at BATNA-vote time: at-anchor / positive-
direction / DB1-option-d / already-yes) is retired — rebuilt 14 Oct 2026 into the stake-weighted
Phase 1-3 model above. See Still Open #15 for full detail and what's still not pinned down.

---

## Deal-Breaker Questions

| Code | Label | Anchor | Threshold |
|---|---|---|---|
| DB1 | Ownership Structure | option c (LLP-SPV) | 90% |
| DB2 | Early Exit Mechanism | option b | 90% |
| DB3 | Distress Exit Mechanism | option b | 90% |

---

## GOAL Engine Codes

| Code | Label | Fires for | Question scope |
|---|---|---|---|
| A | Move to Anchor | Non-anchor voters | DB3 |
| B | Advise Inefficiency | Non-anchor voters | DB2 |
| C | Convergence Needed | Non-anchor voters | ALL |
| D | Self-Ownership Query | DB1 option d voters | DB1 |
| E | Reinforce At Anchor | Anchor voters | ALL |
| F | Negative Movement | Voters moving away | ALL |
| G | Near-Anchor | Near-anchor voters | DB1 |
| V | Valuation SDCR | — | VAL |

---

## Database Schema — All Tables

### groups
UUID PK. Core group record.
- name varchar(100)
- property_city varchar(50) nullable
- property_type varchar(30) nullable — residential/commercial/mixed
- property_cost decimal(12,2) nullable — current agreed cost in INR
- status enum(19) as of migration `2026_10_14_000001`: forming, active, voting, polis_shown,
  doodle_shown, window_open, goal_fired, batna, maq, purchase_vote, seller_discussion, agreement,
  complete, **window_closed, kr2, stake_reconciliation, valuation, llp_formation** (5 added 14
  Oct 2026 — these 5 values were being written by live code before the enum had them, a real
  DB-constraint crash; see Still Open #5, now fixed)
- total_stake_allocated decimal(5,2) default 0
- creation_permitted bool default false
- permitted_at timestamp nullable
- permitted_by UUID nullable
- property_id UUID nullable FK → properties (added 14 Oct 2026, migration `2026_10_14_000002`)
- business_head_user_id UUID nullable FK → users (added 14 Oct 2026, same migration — the admin
  who approved the group into existence)
- seller_user_id UUID nullable FK → users — **built and pushed 14 Oct 2026** (migration
  `2026_10_14_000007`, `AdminController::admitSeller()`): set by admin once DB consensus + 100%
  stake are both finalized (gate re-checked server-side at admission, not trusted from status
  alone); the seller is a real registered platform user, added to the group's chat at that
  point, never a `group_members` row (no stake, not part of consensus)
- pinned_maq_threshold_pct, pinned_min_consensus_bloc_pct decimal(5,2) nullable — **built and
  pushed 14 Oct 2026** (same migration): snapshot of `config('consensus.maq_threshold_pct'/
  'min_consensus_bloc_pct')` taken at formation via `AdminController::pinThresholds()`, read by
  `evaluateMaq()`/`FireMaq` instead of the live config value — a group keeps running on the
  value in effect when it started even if admin changes the default later. Verified live:
  changing the config default mid-test did not affect an already-formed group's resolution.

### group_members
UUID PK. One row per user per group.
- group_id UUID FK → groups
- user_id UUID FK → users
- stake_pct decimal(5,2)
- stake_inr decimal(12,2) nullable
- stake_inr_input decimal(12,2) nullable
- stake_entered_as_inr bool default false
- anonymous_label varchar(10) — M1/M2/M3/M4/M5
- status enum: active, waiting_list, reserve_list, exited, **exit_request_pending** (added 14
  Oct 2026, migration `2026_10_14_000005`)
- stake_confirmed_at timestamp nullable (added same migration)
- waiting_list_questions JSON nullable
- maq_accepted JSON nullable
- joined_at timestamp — doubles as the registration-priority order for the stake-fill mechanism
  (first-joined gets first priority); see `StakeFillController` below
- Unique: (group_id, user_id), (group_id, anonymous_label)

### db_questions
UUID PK. Seeded via xlsx import.
- code varchar(10) unique — DB1/DB2/DB3/VAL/PUR
- label varchar(100)
- question_text text
- anchor_option_code varchar(5)
- consensus_threshold decimal(5,2) default 90.00 — snapshotted per group into
  `group_question_thresholds` at formation (built 14 Oct 2026, migration `2026_10_14_000007`);
  `RecalculateConsensus` reads the group's own snapshot, falling back to this live column only
  for groups formed before the fix
- sequence smallint
- is_active bool
- group_id UUID nullable FK → groups, cascade delete (added 14 Oct 2026, migration
  `2026_10_14_000006`) — NULL = global catalog (DB1/DB2/DB3/VAL/PUR), set = an admin-added,
  group-scoped ad-hoc question. Every engine query (`VoteController`, `WindowController`,
  `PolisController`, `VoterController`, `FireGoalEngine`, `FireBatna`, `FireMaq`,
  `RecalculateConsensus`) was made group-scoped against this column on 14 Oct 2026 — previously
  every query was hardcoded to the global DB1-3 set only.

### options
UUID PK. Seeded via xlsx import. Options per question (a–h).
- question_id UUID FK → db_questions
- code varchar(5)
- display_name varchar(100)
- description varchar(200)
- deviance_score smallint
- icon varchar(50) nullable
- is_anchor bool
- is_anchor_compatible bool
- sequence smallint
- Unique: (question_id, code)

### votes
UUID PK. All votes across all rounds.
- group_id, member_id, question_id, option_id UUIDs FK
- round smallint — 1=KR1, 2=48hr, 3=KR2/post, 4=BATNA
- concern_chip_ids JSON nullable
- concern_text text nullable
- is_current bool default true
- deviance_score smallint nullable
- tier varchar(30) nullable
- cosine_signal decimal(5,4) nullable
- Index: (group_id, question_id, is_current), (member_id, question_id, round)

### group_consensus
UUID PK. One row per group per question.
- group_id, question_id UUIDs FK
- anchor_pct decimal(5,2) default 0
- majority_option_id UUID nullable FK → options
- majority_pct decimal(5,2) nullable
- deviance_score decimal(5,2) nullable
- status enum(11): voting, polis_shown, doodle_shown, window_open, window_closed, goal_fired, kr_sent, batna, maq, resolved, waiting
- polis_shown_at, doodle_shown_at, window_opens_at, window_closes_at, goal_fired_at, resolved_at timestamps
- Unique: (group_id, question_id)

### goal_assignments
UUID PK.
- group_id, member_id, question_id UUIDs FK
- goal_code varchar(5) — A/B/C/D/E/F/G/V
- goal_label varchar(60)
- kr_text_id UUID nullable FK → kr_texts
- kr_text_final text nullable
- property_cost_at_fire decimal(12,2) nullable
- member_stake_pct_at_fire decimal(5,2) nullable
- member_stake_inr_at_fire decimal(12,2) nullable
- dispatch_channel varchar(20) default 'whatsapp'
- dispatched bool default false
- dispatched_at timestamp nullable
- voter_moved_after bool nullable
- round smallint
- fired_at timestamp
- Index: (group_id, member_id, question_id, round)

### kr_texts
UUID PK. Template library. Seeded via xlsx import.
- goal_code varchar(5)
- question_id UUID FK → db_questions
- option_code varchar(5) nullable
- title varchar(100)
- template_text text — placeholders: [VOTER_NAME] [STAKE_PCT] [STAKE_INR] [PROPERTY_COST] [ANCHOR_OPTION] [VOTER_OPTION] [UPSIDE_INR] [GROUP_VOTES] [CONSENSUS_PCT] [GAP_PCT] [COMBINED_STAKE_PCT]
- version smallint default 1
- is_active bool
- send_count int, move_count int
- admin_notes text nullable
- Index: (goal_code, question_id)

### accord_records
UUID PK. One row per group, written at GO.
- group_id UUID unique FK → groups
- db1_option_id, db2_option_id, db3_option_id, valuation_option_id UUID FKs → options
- valuation_increment_pct decimal(5,2) nullable
- final_property_cost decimal(12,2) nullable
- purchase_vote_pct decimal(5,2) nullable
- accord_card_url varchar(500) nullable
- charter_pdf_url varchar(500) nullable
- blockchain_hash varchar(255) nullable
- blockchain_block varchar(100) nullable
- blockchain_stamped_at, accord_reached_at timestamps

### escrow_records
UUID PK. Created September 2. **Fully designed, fully unimplemented** (confirmed 12 Oct 2026):
group_id, member_id nullable (null = group-level), type (bidding/phase1/phase2/phase3/full),
amount_inr, amount_pct, status enum (dormant/pending/held/release_requested/released/refunded/
referred_back), razorpay_order_id/payment_id, release_remarks, release_requested_by, released_by,
release_requested_at, released_at. Zero code anywhere reads or writes this table — see Still
Open #7.

### property_links
UUID PK. Admin-curated property listing links (Housing.com/99acres/etc.), optionally assigned to
a group. group_id, added_by, url, portal_name, property_title, listed_price_inr, location,
is_selected, selected_at, + (added 12 Oct 2026, migration `2026_10_12_000005`) city, property_type,
admin_note, is_active — these 4 were always written by `storePropertyLink()` and always collected
by `Admin/PropertyLinks.vue`'s form, but never existed on the table until this fix; `group_id` was
also made nullable in the same migration (every real admin-curated link is inserted with
group_id=null by design — a shared pool, read back via whereNull — but the column had no
->nullable() until now). See Still Open #4 for the crash this caused and the fix.

### ml_predictions
UUID PK. Created September 2. group_id nullable (null = synthetic seed data), is_synthetic,
predicted_rounds, predicted_consistent_no_member_id/question_id, consistent_no_confidence,
model_accuracy, model_version, input_features/raw_output JSON, predicted_at. Read by
`AdminController`'s Analytics page and `DashboardController` (confirmed 12 Oct 2026) — unlike
escrow_records, this one has a real, live reader; whether anything ever WRITES a real (non-seed)
prediction row was not checked this pass.

### option_values
UUID PK. Seeded via xlsx import. 10 rows V01–V10.
- code varchar(10) unique
- name varchar(100) — Liability Protection / Tax Efficiency / Simplicity / Market Exposure / Group Protection / Price Certainty / Flexibility / Full Control / Exit Ease / Low Compliance Cost
- description varchar(300) nullable
- question_code varchar(10) nullable
- sequence smallint
- is_active bool

### option_value_map
UUID PK. Many-to-many options ↔ option_values.
- option_id UUID FK → options (cascade)
- value_id UUID FK → option_values (cascade)
- Unique: (option_id, value_id)

### properties
UUID PK. ~80 columns. Stage I: seller, type, location, dimensions, price, ownership, status. Stage II: lease, legal, construction, amenities, parking, repairs. Stage III: documents. Admin: portal_name, external_url, agent_name, admin_status (default 'pending'), approved_by, approved_at, interest_count, is_active. Indexes on city, property_type, admin_status, is_active.

### batna_responses (NOT YET RUN ON EC2 — migration 2026_10_11_000001)
UUID PK. unique(group_id, member_id, question_id). response enum(yes/no). option_id nullable FK.

### maq_responses (NOT YET RUN ON EC2)
UUID PK. unique(group_id, member_id, question_id). response enum(yes/no).

### valuation_votes (NOT YET RUN ON EC2)
UUID PK. unique(group_id, member_id). option_id FK. increment_pct decimal(5,2). stake_weight decimal(5,2). is_current bool.

### purchase_votes (NOT YET RUN ON EC2)
UUID PK. unique(group_id, member_id). vote enum(go/no). reason text nullable. **Retired by owner
decision 14 Oct 2026** — see Still Open #15. Not yet removed from code; dead going forward.

### vote_history (built 12 Oct 2026, migration `2026_10_12_000002` — undocumented in this
section until 14 Oct 2026 despite being in real use since the Guidance Matrix build)
UUID PK. Append-only audit log — every stage of a member's journey, for correctness-checking
and grievance/complaint review (owner requirement, 14 Oct 2026: "essential to check if things
are working OK... if any complaint/grievance on website misbehaving").
- member_id, group_id UUIDs
- question_code varchar nullable, round smallint nullable, option_code varchar nullable — all
  null for non-question events (e.g. a stake change)
- response_type varchar — free-form tag: `vote` (KR1 + 48hr window revisions), `batna`, `maq`,
  `stake_initial` (at group formation / interest-approval), `stake_change` (via
  `StakeFillController`)
- response_value varchar nullable — option code for votes; `"{old} -> {new}"` for stake changes;
  the raw stake_pct for `stake_initial`
- deviance_score smallint nullable
- recorded_at, created_at, updated_at timestamps
- Write sites as of 14 Oct 2026: `VoteController::store()` (KR1),
  `VoterController::batnaSubmit()`/`maqSubmit()`, `WindowController::submit()` (48hr revisions —
  added 14 Oct 2026, was missing entirely before: a real gap, revisions left no trail),
  `StakeFillController::store()` (added 14 Oct 2026 — was missing entirely), `AdminController::
  storeGroup()`/`approveInterest()` (added 14 Oct 2026 — initial share assignment was unlogged).
  **All verified live against real Postgres and pushed** (`8f4efa8`).
- `RecordsVoteHistory` trait (`app/Traits/RecordsVoteHistory.php`) is the single write path —
  every controller above uses the same `recordVoteHistory()` method, never a raw insert.

### property_interests (built 14 Oct 2026, migration `2026_10_14_000003` — undocumented in this
section until now despite being live since Checkpoint 1)
UUID PK. The pre-group interest-expression holding table.
- property_id, user_id UUIDs
- requested_stake_pct decimal(5,2)
- status enum: pending, approved, rejected
- group_id UUID nullable — filled only at approval (`approveInterest()`), always null going in;
  looking it up by `property_id` instead of this column was a real bug found and fixed in
  Checkpoint 1 (every 2nd approval on the same property was creating a duplicate group)
- decided_by, decided_at

### question_proposals / question_proposal_votes (built 15 Oct 2026, migration
`2026_10_15_000001` — "Group-added questions," see Still Open #15)
`question_proposals`: UUID PK. group_id, proposed_by (user_id) UUIDs FK. title varchar(100),
question_text text. status enum: voting, approved, rejected, populated (default voting).
populated_question_id UUID nullable FK → db_questions, set null on delete.
`question_proposal_votes`: UUID PK. proposal_id FK (cascade), member_id FK → group_members
(cascade), vote enum(yes/no). Unique: (proposal_id, member_id) — resubmitting updates the
existing vote rather than stacking. Resolution (`QuestionProposalController::evaluateProposal()`)
is stake-weighted against the group's own pinned `maq_threshold_pct`, re-run after every vote;
crossing it only flips status to `approved` — admin still manually populates via
`AdminController::populateProposal()`, never fully automated.

### group_question_thresholds (built 14 Oct 2026, migration `2026_10_14_000007`)
UUID PK. group_id, question_id UUIDs FK. consensus_threshold_pct decimal(5,2). Unique:
(group_id, question_id). One row per applicable DB question, populated at group formation by
`AdminController::pinThresholds()` — the per-group snapshot of `db_questions.consensus_threshold`
described above.

### group_messages (built 14 Oct 2026, migration `2026_10_14_000004`; `sender_role` column +
real controller/route/screen added 14 Oct 2026, migration `2026_10_14_000007`)
UUID PK. Group chat — real, working, built and pushed.
- group_id, sender_user_id UUIDs
- sender_role enum: owner, admin, seller — default `admin` (added 14 Oct 2026). **Always
  server-determined in `GroupMessageController::roleFor()`, never trusted from the client**, so
  nobody can spoof the label. Admin-side messages display as **"Coordinator"** in `Chat.vue`
  regardless of which specific staff account is logged in.
- body text, attachment_url nullable
- Confirmed 14 Oct 2026: chat participation is decoupled from `group_members` —
  `AdminController::storeGroup()`'s "Welcome aboard" seed message inserts with the admin's own
  user id, which is never a `group_members` row. Same pattern extended to the seller (no
  `group_members` row, no stake, not part of consensus).
- `GroupMessageController` (new) + `Groups/Chat.vue` (new), routes `GET/POST /groups/{id}/chat`,
  linked from `GroupHome.vue`'s "Group Chat →" button — deliberately linked from day one, unlike
  `Properties/Browse.vue`, which shipped with no in-app entry point at all (see below).
  Verified live: owner/admin/seller roles all post and display correctly; a non-member is
  correctly rejected with 403.

---

## Admin-Configurable Settings (`config/consensus.php`)

Named, env-adjustable values instead of hardcoded numbers — owner requirement: "these are
variables which admin may be changing from time to time," not magic numbers in code.
- `max_group_members` (default 20, `MAX_GROUP_MEMBERS`) — added 14 Oct 2026, pre-dates this
  session's MAQ rebuild.
- `maq_threshold_pct` (default 75, `MAQ_THRESHOLD_PCT`) — the MAQ compromise bar, separate from
  each DB question's own `consensus_threshold` (90%).
- `min_consensus_bloc_pct` (default 50, `MIN_CONSENSUS_BLOC_PCT`) — the floor: the aligned+yes
  bloc must hold at least this much stake before a single lowest-stake objector can be excluded
  via MAQ's Phase 3 trial. Prevents a minority from outvoting a majority into reserve.
- Both added 14 Oct 2026. These are the **defaults for new groups only** — each group snapshots
  its own copy at formation (`groups.pinned_maq_threshold_pct`/`pinned_min_consensus_bloc_pct`,
  built 14 Oct 2026) so a later change here never retroactively shifts a group already running.

## Stake Fill (`StakeFillController`, built 14 Oct 2026)

Shared mechanism for closing a gap to 100% stake — used both for a group-formation/interest-
approval shortfall and for the gap a MAQ Phase 3 exclusion leaves behind. Any active member may
submit `increase_pct`; applied chronologically as requests arrive (no batching), each one capped
against whatever gap remains at that moment, so the request that closes the gap lands exactly on
100% even if it asked for more. If nobody fills it, nothing is forced — the group simply stays
open, normally closed instead by new members via the `property_interests` approval pipeline.
Route: `POST /groups/{id}/stake-fill`. Logs every change to `vote_history` (`stake_change`).

Also where `GenerateAccordCard` now dispatches from (built 14 Oct 2026, replacing the retired
`purchaseVoteSubmit()` trigger) — once a fill closes the last gap AND every applicable DB
question has resolved, the group advances to `seller_discussion` and the job fires, guarded
against double-dispatch by checking no `accord_records` row exists yet. See the Stage Flow
table above for the two related bugs found and fixed in this exact handoff logic.

Real, separate gap found and fixed in the same session: `AdminController::approveInterest()` had
no overflow check at all (unlike `storeGroup()`'s existing `>100` rejection) — an approval could
silently push a group's total stake past 100%. Fixed 14 Oct 2026.

---

## Data Import Screen

Route: /admin/data-import — admin-only. Storage: storage/data-files/.
Stats row: 4 cards — live counts of db_questions, options, kr_texts, option_values.

Step 1 — Upload: .xlsx picker → POST /admin/data-import/upload → storage/data-files/.
Step 2 — Import: each file gets "▶ Import from {filename}" button → POST /admin/data-import/import-file.

importKrData() — triggered by filename containing Full_KR2_GOAL:
1. Delete all from option_value_map, option_values, votes, options, db_questions, kr_texts
2. Insert 3 db_questions rows (DB1/DB2/DB3)
3. Loop "KR2 Sheet" tabs: parse QUESTION markers, GOAL-A–G texts, KR2 RESPONSE TABLE rows for options
4. Insert options with sequence = insertion order + 1
5. Insert kr_texts for GOAL-A–G + GOAL-V
6. Insert 10 option_values using $vSeq++ counter (BUG FIX — was array_search)
7. Insert option_value_map from hardcoded mapping

importProperties() — triggered by filename containing Property:
1. Read "Property Data Template" + "DB Field Reference" sheets
2. Build labelToDb map from DB Field Reference
3. Scan rows 5+ for field names, resolve to DB columns
4. For columns C–G: collect values, skip if no city, insert with UUID/admin_status/is_active/timestamps

MAQ and guidance_matrix filenames fall through to "File noted" flash — no real handler.
Bug fixed 2026-10-11: $vSeq++ replaces array_search for option_values sequence.

---

## Voter Screens Built (2026-10-11)

| Screen | Vue file | GET route | POST route |
|---|---|---|---|
| BATNA | Groups/Batna.vue | /groups/{id}/batna | same |
| MAQ | Groups/Maq.vue | /groups/{id}/maq | same |
| Reserve List | Groups/ReserveList.vue | /groups/{id}/reserve-list | /reserve-list/join |
| Valuation Q | Groups/ValuationQ.vue | /groups/{id}/valuation | same |
| Purchase Vote | Groups/PurchaseVote.vue | /groups/{id}/purchase-vote | same |
| Accord Card | Groups/AccordCard.vue | /groups/{id}/accord | /accord/sign |

accordSign() is a stub — touches group_member.updated_at only.
valuationQ() has hardcoded fallback options (A=SDCR, B=CMA, C=Professional, D=Increment) if no VAL question in db_questions.

### Property browsing — two screens exist, by design, not accident (resolved 14 Oct 2026, built & pushed 15 Oct 2026 — `dfc4151`)

| Screen | Vue file | Backed by | Status |
|---|---|---|---|
| Discover (swipe) | Pages/Discover.vue | real `PropertyController::discover()`, rewired 15 Oct 2026 | Fully real and working |
| Properties (plain list) | Pages/Properties/Browse.vue + Show.vue | real `PropertyController`/`PropertyInterestController`, built Checkpoint 1 | Fully real and working |

Owner confirmed (14 Oct 2026) these are two **intentional** UI skins over the identical business
flow and process — the swipe/gamified `Discover.vue` for Gen-Z-style users, the plain
`Properties/Browse.vue` for millennial-style users. **[DONE 15 Oct 2026]** Built: a per-user
`users.ui_flow_preference` (`classic`/`swipe`, migration `2026_10_15_000002`), captured as a 4th
`ProfileSetup.vue` question; `PropertyController::discover()` reuses the same `cardData()` as
`browse()` (extended with `gross_yield_pct`/`agent_name`/`rera_certified` in the base, non-detail
set too); `Discover.vue` rewired off its hardcoded mock cards onto the real `properties` prop,
with swipe-right opening a genuine stake-% input that posts to the real
`PropertyInterestController::store()` (no longer gated on a nonexistent `featured` flag);
`GroupHome.vue`'s "Browse properties →" now routes by the member's own stored preference instead
of the hardcoded `/discover`. Also fixed in the same pass, found by live execution: `store()`
redirected unconditionally to `properties.show` on success, which would have yanked Discover's
swipe flow away to a different page on every successful submit — changed to `back()`, correct
for both call sites. Verified live against real Postgres 16 + a clean frontend build.

---

## Seller Listing Pipeline v2 (built 15 Oct 2026)

Built from the owner's full seller-data spec — `Seller_data_23May26.xlsx` (the full DB field
list for a property record) + `SELL_Full_Page_Stages_1_2_3_14June26.xlsx` (the 3-stage seller
form, field-by-field, color-coded mandatory-per-stage with an admin query/reply mechanic) — plus
an earlier, less-detailed `Seller_Form.xlsx` and a `commonfloor.com` screenshot set used only as
a rough screen-layout reference (per the owner's own note), not copied pixel-for-pixel. This
replaces the three-field-group placeholder `properties` table had carried since 6 Sept 2026
(whose own code comments already said "Stage I/II/III" — this build is the real version of
that same intended structure, not a parallel system).

**Confirmed first**: nothing like this pipeline existed before — no OTP re-verification gate, no
multi-listing/exclusivity capture, no chain-of-title beyond the current owner, no per-field admin
query/reply, no category taxonomy beyond the flat `property_type`/`property_sub_type` pair, and
`admin_status`/`approved_by`/`approved_at` (in schema since the original `properties` migration)
had zero writers anywhere in the codebase — any review gate they implied was never actually
reachable. This build is what finally writes to that gate.

### What's built
- **`properties` table extended** (migration `2026_10_15_000003`) — ~75 new columns: OTP gate
  (`mobile_verified_at`), submission workflow (`submission_stage` 1/2/3,
  `stage1/2/3_submitted_at`), multi-listing/exclusivity, full RERA/loan detail, price basis,
  size/amenities extensions (18 new flat amenity booleans, same convention as the original 11),
  `property_categories` (multi-tick, JSON) and `category_specific_data` (JSON) for the long tail
  of category-conditional micro-fields (e.g. farm house plot length/width, co-work cabin counts)
  that would otherwise need dozens of sparsely-populated columns, and the admin-side business
  parameters (chip/fractional-unit fields, investment profile, accessibility rating).
- **6 new child tables** (migration `2026_10_15_000004`) for genuinely repeating data:
  `property_neighbourhood_entries` (top-3 ranked per category), `property_lease_history`,
  `property_ownership_chain` (full chain from original owner to current seller),
  `property_documents`, `property_media`, `property_payment_plan_stages`, plus
  `property_listing_history` and `property_admin_queries` (the AQ1/AQ2/AQ3 per-field
  query/reply mechanic the spec calls for).
- **`SellerPropertyController`** — `stage1Store` (creates the property row, fires the OTP),
  `verifyOtpStore` (reuses the same `users.otp`/`otp_expires_at` columns the login flow already
  has — the seller is already authenticated here, so this only sets
  `properties.mobile_verified_at`, it doesn't re-login), `stage2Store` (location/ownership/
  loan/RERA/price/size/amenities), `stage3Store` (description + all 5 repeating child tables,
  replace-on-resubmit), `mySell` (the Phase 1 / Phase 2 / Live tabs seen in the owner's own UI
  reference), `replyQuery` (seller's side of the admin query mechanic).
- **`AdminController` additions** — `propertyListings` (review queue), `propertyListingDetail`,
  `raisePropertyQuery`, `approveListing` (guarded: refuses to approve before
  `submission_stage === 3`, verified live), `rejectListing`. `approveListing` is the first real
  writer `admin_status`/`approved_by`/`approved_at`/`is_active` has ever had.
- **Vue pages**: `Sell/Stage1.vue`, `Sell/VerifyOtp.vue`, `Sell/Stage2.vue`, `Sell/Stage3.vue`,
  `Sell/MySell.vue`, `Admin/PropertyListings.vue`, `Admin/PropertyListingDetail.vue` — dark-UI
  styled consistent with the rest of the app (the commonfloor-blue reference screenshots were
  layout guidance only, not a style to copy).
- **Entry points wired from day one** — `Dashboard.vue` now has a real "Sell a Property →"
  button (the Properties/Browse.vue "built but unreachable" mistake from 15 Oct earlier this
  session is not repeated here); the "Listings" tab was added to all 7 admin screens' nav bar.

### Follow-ups (built 16 Oct 2026, all 3 verified live)
- **(a) Category-specific dynamic fields — DONE.** Owner chose "all categories now." All ~20
  sub-categories from the spec (`resources/js/categoryFields.js`) now render real Stage 2 form
  inputs via the new `DynamicCategoryFields.vue` component, keyed off whichever categories the
  seller ticked in Stage 1, storing into `properties.category_specific_data`. Verified live: a
  seller who ticked Apartment/Flat + Farm House got both category field-groups rendered, and
  both saved correctly as a keyed JSON object.
- **(b) Real file-upload pipeline — DONE, then revised 16 Oct 2026 onto a dedicated AJAX
  endpoint.** Stage 3's document/media rows are real `<input type="file">` fields (virtual-tour
  media stays a URL field, matching the spec's own "YouTube/Mov URL" language for that one
  case), validated (size: images ≤2MB, video ≤50MB, documents ≤10MB; extension allow-list per
  kind) and stored to the local public disk (`storage/app/public`, matching the one existing
  precedent in this app, `DataImportController::upload()`; no cloud storage exists anywhere
  else). **Originally built riding on Inertia's native multipart support (`forceFormData`) —
  changed the same day after the owner asked directly why that mechanism was chosen without
  being flagged as a decision, given the site is also the mobile interface (no native app
  until the project succeeds, both iOS and Android targeted via the website itself).** After
  discussing the real tradeoff — immediate per-file feedback (a bad file rejected the moment
  it's picked, not after the whole form is filled) vs. the one real cost (a second endpoint to
  maintain) — owner's explicit final call: **"dedicated AJAX endpoint for uploads... is finally
  decided."** Rebuilt: a new `SellerPropertyController::uploadFile()` (`POST
  /sell/{propertyId}/upload`) accepts one file at a time, returns `{url}` as JSON, and is called
  immediately on `@change` from `Stage3.vue` (plain `fetch()`, CSRF token read from a new
  `<meta name="csrf-token">` tag in `app.blade.php` since there's no axios/bootstrap.js setup in
  this app to attach it automatically) — the final Stage 3 submit now carries only the
  already-uploaded URLs, no raw files. `stage3Store()`'s document/media loops simplified to
  match (drop the old per-row `$request->file(...)` lookup). `php artisan storage:link` now
  required as a deploy step (not yet run on EC2 — see Still Open). Verified live: a real
  uploaded file lands on disk at the expected path and the stored URL resolves there; an
  oversized file is correctly rejected by the upload call itself, before Stage 3 submission.

### Mobile strategy — PWA, built 16 Oct 2026

Same discussion as above, decided together as one piece: the website itself (not a native app)
is the mobile interface for the foreseeable future, for both iOS and Android, and should feel
app-like. Owner's final call covered both halves at once: **"dedicated AJAX endpoint for
uploads + PWA for the overall app-like experience — both, independently... is finally
decided."** Native app (Capacitor/TWA wrapping this same PWA, or a full rebuild) stays
explicitly deferred — not needed "till the project succeeds."

Built: `vite-plugin-pwa` (manifest + service worker generation), wired into the existing
Laravel+Vite build rather than a separate pipeline:
- `vite.config.js` — `VitePWA({...})`: manifest (`name`/`short_name` "WeGrowTogetherr",
  `background_color`/`theme_color` `#0a0a0a` matching the dark UI, `display: 'standalone'`,
  `start_url: '/dashboard'`, `scope: '/'`, 3 icons incl. one `purpose: 'maskable'`),
  `injectRegister: null` (no auto-injected `<script>`/`<link>` — there's no Vite-built
  `index.html` for the plugin to inject into; Blade owns the page shell), `registerType:
  'autoUpdate'`. **Deliberately left at the plugin's default `outDir`/`base`** (Vite's own
  `build.outDir`, i.e. `public/build/`) rather than the site root — tried moving `sw.js` to the
  root first to get `scope: '/'`, but vite-plugin-pwa always points its generated
  `manifest.webmanifest` precache entry at a bare filename assumed to sit next to `sw.js`;
  splitting them into different directories made that fetch 404 and silently failed the whole
  SW install (confirmed live: registration entered `installing`, then vanished a second later
  with no console error — the swallowed rejection inside the plugin's own generated
  `.catch(e=>{s?.(e)})`, since no `onRegisterError` callback was wired). Reverted to the
  default, co-located layout — harmless here because `workbox.navigateFallback: null` means
  this worker only ever precaches fingerprinted JS/CSS (all genuinely under `/build/` anyway),
  never full-page navigations, so scope `/build/` costs nothing. **Why `navigateFallback` is
  off at all**: this app is session-auth'd and server-rendered first on every route (Inertia
  hydrates, it doesn't own routing the way a pure SPA shell does) — caching an HTML shell for
  offline navigation risked silently serving a stale authenticated page to the wrong session;
  only static build assets are precached.
- `resources/js/app.js` — `registerSW({ immediate: true })` from the `virtual:pwa-register`
  module (manual registration, matching `injectRegister: null` above).
- `resources/views/app.blade.php` — `<link rel="manifest" href="/build/manifest.webmanifest">`
  plus the iOS-specific tags Safari needs since it ignores the manifest's own `display`/icons
  (`apple-mobile-web-app-capable`, `apple-mobile-web-app-status-bar-style`,
  `apple-mobile-web-app-title`, `apple-touch-icon`) — standard since iOS Safari 11.3; no
  automatic install prompt on iOS either way, only manual Share → Add to Home Screen.
- `public/icons/` — `icon-192.png`/`icon-512.png`/`maskable-512.png`/`apple-touch-icon.png`,
  generated via ImageMagick (dark `#0a0a0a` background, `#00f5d4` "W" mark) since no existing
  logo asset exists in this repo beyond `public/favicon.ico`. Placeholder branding, not a design
  pass — swap in real artwork whenever one exists.

Verified live (disposable Postgres + a real `php artisan serve` + headless Chromium via
Playwright): `npm run build` emits `public/build/sw.js` + `manifest.webmanifest` cleanly; the
service worker registers, installs, and reaches `activated` within ~1s with zero console
errors; `manifest.webmanifest` serves as valid JSON with the correct icons/scope; all icon
assets return 200.

**Not done / explicitly out of scope for this pass**: no push-notification wiring (iOS only
supports PWA push since 16.4, Android has supported it for years — not asked for yet), no
offline page-shell experience (ruled out above, on purpose), no Capacitor/TWA native wrapper
(the explicitly deferred next step if app-store presence is ever needed — cheap, days not
months, since it would wrap this same PWA rather than requiring a rebuild).
- **(c) Stage-escalation validation — DONE, scoped explicitly, not a literal field-by-field
  spec mapping.** `SellerPropertyController::autoRaiseEscalationQueries()` runs at the end of
  Stage 3 submission: for a seeded set of fields the spec explicitly calls "optional through
  Stage II, mandatory by Stage III" (RERA certification status, price basis, registry
  possibility, the title-establishment explanation when papers aren't available, loan
  eligibility when the seller said the property isn't currently on loan) — any still blank gets
  a system-raised `property_admin_queries` row (`auto_raised=true`, `raised_by=null`, needed a
  small migration to make that column nullable) rather than blocking submission, exactly
  matching the owner's stated rule ("if seller still doesn't fill, admin insists or fills it
  himself"). Admin review screen shows an "auto-flagged" badge to tell these apart from queries
  a human admin raised. **Real bug caught by live testing, not static review**: the loan-
  eligibility check originally used `!$p->property_on_loan`, which is PHP-truthy for both
  "explicitly said not on loan" (`false`) and "never answered the question" (`null`) —
  wrongly flagging sellers who simply hadn't reached that field yet. Fixed to
  `$p->property_on_loan === false` (strict), re-verified: a seller who filled every escalating
  field correctly gets zero auto-queries, and re-submitting Stage 3 doesn't duplicate
  already-raised ones.
- **Still not attempted, stated plainly**: this is a seeded set of the spec's clearest-called-
  out escalation examples, not an exhaustive field-by-field mapping of the entire xlsx's
  stage-mandatory color legend (which mixes real validation rules with admin-UI rendering
  hints) — extending the seed list is cheap if the owner names more fields that should escalate.

### Verified live (disposable Postgres 16, torn down after)
Full lifecycle exercised end-to-end: Stage 1 create → OTP generate → OTP verify (sets
`mobile_verified_at`) → Stage 2 update (confirmed amenity booleans set correctly, e.g.
`cctv`/`lift`/`gymnasium` true, `swimming_pool` correctly left false) → Stage 3 (confirmed all 5
child tables — neighbourhood, ownership chain, documents, media, payment plan — insert
correctly) → admin raises a query → seller replies (`status` flips to `replied`) → admin
approves → confirmed `admin_status='approved'`, `is_active=true`, `live_status='live'`, and the
property becomes visible through the *exact* query `PropertyController::browse()`/`discover()`
already use (no separate "is it live" logic to keep in sync). Also verified the approval guard:
attempting to approve a listing still at `submission_stage=1` correctly throws a 422, not a
silent pass. Frontend build clean (`npm run build`, all new pages compiled with no errors).

---

## Resource Providers (built 16 Oct 2026 — Finance Agent role first)

Traced against the owner's "Edit_to_Post_on_Claude_June26 Part 1/2" reference material — screen
captures of an earlier, pre-rebrand build under the old name "RealPra" (blue/white UI, 2021
copyright footer). That material is a layout/flow reference, not a pixel spec (same treatment
as the earlier commonfloor screenshots) — it documents an identical registration/profile/
directory/settings pattern across all three provider roles (legal, broker/agent, finance), so
the schema was built generic from day one, but only the **Finance Agent** role gets a real nav
entry point now, per the owner's explicit "build it one by one, easiest/most-needed stakeholder
first" sequencing — legal and broker reuse the same table/controller later with just new entry
points, no new migration.

**What's built**:
- **`resource_providers` table** (migration `2026_10_16_000002`) — one row per
  (user, provider_type), `provider_type` enum(legal/broker/finance), company/contact/address/
  logo/services(JSON)/areas_served(JSON)/bio/social_links(JSON) fields, `status`
  enum(pending/approved/rejected) + approved_by/approved_at — same admin-approval-gate pattern
  as the Seller Listing Pipeline.
- **`ResourceProviderController`** — `registerShow`/`registerStore`, `profileShow`/
  `profileUpdate`, `settingsShow`/`deleteAccount` (all auth'd, gated to the provider's own row),
  `directory` (public, paginated, approved-only) and `show` (public single profile, approved-
  only). One controller, parameterized by `$type`, shared across all three roles.
- **`AdminController` additions** — `resourceProviders($type)` review queue (pending-first
  sort), `approveResourceProvider`/`rejectResourceProvider`.
- **Vue pages**: `ResourceProviders/Register.vue`, `Profile.vue`, `Settings.vue`,
  `Directory.vue`, `Show.vue`, `Admin/ResourceProviders.vue` — dark-UI styled consistent with
  the rest of the app.
- **Entry points wired from day one**: `Dashboard.vue` gained "Register as a Finance Agent →"
  and "Browse Finance Agents →" buttons (same discipline as the Seller Pipeline's own entry
  point, deliberately not repeating the `Properties/Browse.vue` "built but unreachable"
  mistake); all 8 admin pages' nav bars gained a "Finance Agents" link.
- **Deliberately deferred, not built this pass**: the reference material's "Query-Consultation"
  and "Fix an appointment" buttons on directory cards — both belong to the separately-sequenced
  query/ticket system and visit-request flow, not this pass. Building throwaway stubs for them
  now would just be rework later.

**Real bug caught by live testing, not static review**: the reference material's Settings page
showed a "Change Password" field (the old RealPra build used email/password login) — but this
platform's real `users` table has **no password column at all**; it's pure OTP-based auth
(confirmed against the live schema and the real registration flow, not assumed from the
reference). Built the change-password route/controller method/UI anyway on first pass since
the reference showed it, then caught the schema mismatch via live Postgres testing before ever
shipping it — dropped entirely rather than built against a field that doesn't exist. Settings
page now correctly has only the "Delete My Account" action (removes the provider registration
row only, confirmed live — the underlying platform user account is untouched).

**Verified live** (disposable Postgres 16, torn down after): full registration → pending →
admin-approval → public-directory-visible → public-show-page lifecycle; the `unique(user_id,
provider_type)` constraint correctly rejects a duplicate registration; a non-admin correctly
gets 403 attempting to approve; profile update correctly preserves the existing logo when no
new file is re-uploaded; delete correctly removes only the provider row, not the user account.
Frontend build clean.

**Still open from this same round of owner clarifications, not yet built** — build order
confirmed by owner: Finance Agent (above, done) → property listing card + detail page (in
progress, see below) → listings multi-row layout → everything else below.

---

## Front-end flow clarifications gathered 16 Oct 2026 (not yet built, recorded so nothing is lost)

A long round of owner clarifications on the front-end/UI roadmap, each checked against the real
code where possible before being recorded here — not guessed at.

- **FAQ placement + 3×5 content matrix.** FAQ link goes in the top nav bar, right side. The
  5-vertical structure (General / Property Subject / Legal / Finance / What's New) owner
  confirmed earlier is cross-cut by a second axis: **3 content folds per vertical** — General,
  Why WeGrowTogetherr, and FAQ itself. Owner's own example: picking the "Legal" vertical
  populates `General_Legal`, `WhyWeGrowTogetherr_Legal`, and `FAQ_Legal` content together — i.e.
  every piece of FAQ content needs **two tags** (vertical × fold), 15 cells total. Needs its own
  content table, same pattern as the existing `guidance_content` table (which only has one tag
  dimension) — not yet built.
- **Query/ticket system, now fully specified** (supersedes the vaguer "bot-driven intake"
  framing from the first pass): a query is routed by subject to Legal/Property/Finance staff,
  who draft a response, which goes to **admin for approval**, then on to the query-seeker. No
  smart bot yet — too complex for a business that isn't yes/no — just an instant static
  acknowledgment ("Thanks, your query has been received."); a real tag-based smart-reply bot is
  explicitly deferred until there's enough real response history to train against. **New
  Coordinator role** proposed whose responsibilities include monitoring this query queue — role
  system to be built extensible, more roles added later as needed. Admin gets a monitoring page;
  an undisposed/stale query should trigger an email to admin; sort order is oldest-to-newest,
  re-sorted to last-reply-first once answered. Not yet built — sequenced after the listing
  card/detail page and multi-row layout.
- **Visit-request flow** — draft proposed (not yet built, not yet owner-corrected): a request
  form (date, time slot, visitor name/phone pre-filled, optional note) off a property's "Plan a
  Visit" button, landing in an admin/coordinator queue to confirm or counter-propose a slot, with
  an immediate on-screen confirmation plus later in-app notification once actually confirmed.
- **Listings page — multi-row sort bands, [ANSWERED 18 Oct 2026, not yet built]**: each row is
  its own independent sort criterion (e.g. "Recent Launches," "Highest Sold," "Cheapest" — the
  owner's own retail reference example), each row scrollable on its own via `<`/`>` arrows.
  **The row-level up/down arrows question is resolved: both behaviors are wanted** — up/down
  collapse/expands that row, AND separately, below the first 2 rows shown on initial load, a
  Previous / page-numbers / Next control pages through any further sort-band rows (not a flip of
  a row's own sort direction). Not yet built.
- **Language + UI-mode selectors [CONFIRMED 18 Oct 2026]**: a language selector (Hindi/English/
  Tamil/etc.) belongs in the top corner of the front/landing page. Separately, registration
  should offer a Classic/Gen Z/Gaming UI-mode choice — Classic maps to the
  "Edit_to_Post_on_Claude_June26" reference material already reviewed (see Resource Providers
  section above). **Owner confirmed directly: Gen Z and Gaming both route to the existing
  swipe-based `Discover.vue` flow** — the `users.ui_flow_preference` column's existing
  `classic`/`swipe` split already covers this mapping correctly. Not yet built (still needs a
  3-way UI-mode capture at registration instead of today's 2-way `classic`/`swipe`); the
  original Gen-Z/gaming UI source file referenced earlier turned out not to exist as a separate
  RealPro artifact (see the correction to Still Open #12) — nothing further to wait on here.
- **Admin photo curation, new finding**: for the property card/detail redesign, the primary
  photo isn't necessarily just "whatever the seller uploaded first" — admin approval is the
  real gate, and admin may also send their own team to shoot an exclusive photo that supersedes
  the seller's own uploads. Not yet built: needs an `is_primary` flag (or equivalent) on
  `property_media` plus an admin-side upload/selection control on the listing review screen.
- **Footer content [NEW 18 Oct 2026, not yet built]** — the Property Detail page was confirmed
  earlier (17 Oct real-build verification) to have zero footer content at all. Owner gave the
  full site-footer nav/link map directly, column by column:
  - **Our Products**: Buy Properties → the existing Invest/Buy flow; Sell Properties → the
    existing top-bar Sell tab; Lease Properties → the existing (not-fully-built) Lease tab,
    link it in for flow even though the feature itself isn't fully built yet; Agent and Brokers
    → the existing Services-dropdown Legal/Agent entries; Become an Affiliate → not yet
    developed, keep the tab but no link target yet; Restructured Sale → keep the tab, no build
    yet, owner will specify later; **Divest per sale of property → a genuinely new, not-yet-
    built mechanism**: a full 100% owner who wants to sell only part of their stake (e.g. sell
    50%, keep 50%) — this is really a variant of the Sell flow with a new "what % do you want to
    sell?" entry field, which then opens a direct listing where the original owner is already
    seeded as a 50%-stake member and group formation proceeds from there. Recorded for a future
    build, not started.
  - **About Us**: "What We Do" → the "Let's explore RealPra" hero block near the top of the
    home page; Our Team → a new founders bio/photo page, not yet built (a better layout than the
    old reference is fine, owner's call deferred); Our Partners → the existing top-bar
    "Resources" dropdown.
  - **Resources** (new dropdown, not yet built): How It Works → links the existing "Learn more
    about co-investing" tab; Portfolio Investments → a new scroll section under Resources, not
    yet built; Learning Centre → links FAQ; Markets → not required, drop it; Financing → a new
    entry under Resources alongside Portfolio Investments, not yet built; Bring Your Own Property
    → links the existing "Sell a Property" top-bar tab; Fund Partners → folds into Portfolio
    Investments for now; FAQs → links FAQ.
  - **Services**: Legals → links the existing Legal Agent entry; Property Loans → keep the tab,
    no further build yet; Agent/Brokers → links the existing populated Agent/Brokers screen;
    Lease → links the existing top-bar Lease tab (not fully developed, link kept for flow);
    Valuation → links the existing Financial Agent entry; Innovative Financing → links the
    existing "Let's explore RealPra" hero block.
  **[DONE 18 Oct 2026] Built**, per this exact spec — `resources/js/Components/SiteFooter.vue`
  (new), wired into `AppLayout.vue` so it appears site-wide (not page-specific), directly closing
  the gap originally flagged on the Property Detail page. 4 columns exactly as above; every item
  with a real existing destination today links there (`Buy Properties`→`/properties`, `Sell
  Properties`/`Bring Your Own Property`→`/sell`, `Agent and Brokers`/`Agent / Brokers`→
  `/resources/broker`, `Legals`→`/resources/legal`, `Valuation`→`/resources/finance`, `What We
  Do`/`Innovative Financing`→`/dashboard`, the closest real equivalent to "home"/the hero block
  since this app has no separate public marketing landing page — confirmed by reading
  `routes/web.php`, `/` itself renders the Register screen). Everything the owner said to "keep
  the tab" without a build (Lease Properties, Become an Affiliate, Restructured Sale, Divest Part
  of a Property, Our Team, Our Partners, How It Works, Portfolio Investments, Learning Centre,
  Financing, Fund Partners, FAQs, Property Loans, Lease) renders as a visibly dimmed, non-
  navigating item — never a fake link to a page that doesn't exist, same honest-placeholder
  convention used throughout this project. "Divest Part of a Property" (the new partial-sale
  mechanism flagged above) stays inert here too — only the footer entry was in scope, not the
  new flow behind it.

  **Verified live** (disposable Postgres 16, created and torn down within this build, via a real
  `php artisan serve` + real OTP-authenticated headless-Chromium session): the footer renders
  correctly on both `/dashboard` and `/properties/{id}` (the originally-flagged page) with all 4
  column headings present; clicking a real link ("Sell Properties") correctly navigated to
  `/sell`; clicking an inert item ("FAQs") correctly did nothing (URL unchanged); zero console
  errors. `npm run build` clean. Disposable DB dropped, server stopped, temp files removed.
  **[DEPLOYED]** This "Not committed/pushed" line was stale, predating even the 23 Oct 2026
  deploy — `SiteFooter.vue` has been live on EC2 since that deploy and is confirmed still
  rendering correctly as of the 28 Oct 2026 deploy. (Corrected 28 Oct 2026, same stale-note
  class as several others already fixed elsewhere in this file.)

### Property listing card + detail page — design mockup built, paused for owner review

Per the owner's own request ("create a design flow and screens... so that I tell corrections
first before you build"), rather than building this blind: checked what the card/detail page
actually need against the real schema first (not guessed) — **almost everything is already
real data**: `% sold`/`members in group` (`PropertyController::cardData()`'s `total_bid_pct`/
`member_count`), cost (`expected_price_lacs`), and the lease/under-construction/possession
status pill map directly onto the already-captured `property_status` field (`under_construction`
/`possession_taken`/`on_lease`/`self_use`/`waiting_for_lease`/`launching_soon`/`launching`) from
Stage 1 of the seller form. The only real gaps for the 7-tab detail page (matching the reference
material's Summary/Financials/Analysis/Buy Process/Neighbourhood/Loans/Similar Listings
layout): the "Analysis" tab's columns (`investment_category`/`advisable_horizon`/
`fit_for_mortgage`/etc.) exist on `properties` but have zero writers — needs a small admin
input form; no chart or map data exists at all (no price history, no lat/lng columns) — flagged
rather than faked; "Similar Listings" needs only a small query, no schema change; "Buy Process"
is proposed to reuse the real, already-built consensus engine's live group stage rather than
build a second, parallel thing (the reference material's own version of this tab was itself an
empty placeholder).

Built as a 2-screen interactive mockup (the Browse-page card row, and the full 7-tab detail
page with working tab-switching) at:
**https://claude.ai/artifact/R2VSpNb6Jagc4AkFd67EkA**
— each tab carries a green ("real data already captured") or orange ("new work needed") badge
so corrections can be marked directly against what's real vs. what still needs deciding.
**Paused here, by the owner's own request, for review next session** — nothing from this
section has been coded yet, this mockup is the explicit checkpoint before any of it is.

**Review in progress, 17 Oct 2026 — going page by page, Summary tab first.** Owner is reviewing
against the real reference screenshots (RealPra, old blue/white build) one page at a time,
starting with Summary; corrections get folded into the mockup immediately so the whole thing
stays buildable the moment the owner says yes, per their own instruction. Summary-tab corrections
made so far: the shared header's photo-overlay caption + "% Invested"/"Request Recd" badges,
Share/Add-to-cart/Save as visible labeled taps (not just icons — the first pass had only icons
with a hover `title`, no visible text, a real gap caught by the owner's own re-read of the
mockup, not guessed at), the info-grid category headings restyled as underlined tap-target links
matching the reference exactly (destination TBD — proposed: a detail drawer/modal per field,
owner's call before build), the Summary tab's own 3-column panel (Occupancy+Lease+disclaimer /
Map+ratings / a new "Annual Financial Highlights" box — Year 1/3/5, Expected Rent/Expenses/
Property taxes/Loan Payments/Net Cash Flow, "See more in Financials" link), and a "Buy Process"
teaser block shown directly beneath Summary's own content (not yet confirmed whether this repeats
under every tab or is Summary-specific — settled when the Buy Process page itself is reviewed).

**New schema proposed, not yet built — seller review rating.** The "SELLER REVIEW ★★★★☆" badge
next to the title has no backing table today. Proposed: a new `seller_reviews` table — `id`,
`seller_user_id` (FK `users`, the seller being rated), `property_id` (FK `properties`, nullable —
which listing/deal the review is about), `reviewer_user_id` (FK `users`), `rating` smallint 1–5,
`review_text` nullable, `created_at`; `unique(reviewer_user_id, seller_user_id)` — one review per
seller per reviewer, not per listing, since this rates the seller as a counterparty. Displayed
rating is a live `AVG(rating)` query, not a cached column, matching this app's existing
convention elsewhere. Who can post: gated to a user who was a real `group_members`/
`property_interests` participant on a deal that seller was actually admitted to (reuses the real
check already built in `AdminController::admitSeller()`) — prevents fake reviews from non-
transacting users. This is a genuinely new mechanism, not a rename of anything existing;
recorded here so it's ready to build as soon as the owner confirms, not something to re-derive
later.

**Round 2, 17 Oct 2026 — Financials tab (priority), plus Analysis/Buy Process/Similar Listings
corrected from the same screenshot batch.** Owner posted larger, clearer reference screenshots
of all 4 remaining tabs and asked to apply corrections across the whole mockup, Financials first.
- **Financials** — added the 4th stat box (Historical High/Low price, e.g. "₹6L June 2021" /
  "₹8L May 2020" — two new data points, no columns today) and a "Click to see report" link under
  the Property Price box (links to the real valuator report once that concept exists); the Total
  Return panel's pill row corrected from 3 items to 4 ("Hist 20Yr/10Yr/5Yr/1Yr" — the reference's
  own text literally repeats "Hist 5Yr" twice, read as a source typo rather than copied verbatim,
  flagged for owner confirmation); added the "Cum. Net Cashflow ₹80K" row above the projection
  table; table header corrected to "Net Cashflow | Year 1 | Year 3 | Year 5 | Year 10". All of
  this — historical price pair, the live slider recompute, the cashflow projection — is genuinely
  new: needs stored valuator-report/historical-price fields plus a small calc formula, owner's
  call on the exact math and which fields are admin-entered vs. computed, before build.
- **Analysis** — the loan/RERA boxes restyled to match the reference (small label line + large
  bold NO/Yes value, real-data badge moved below instead of sitting on top); "PROPERTY AMENITIES"
  and "WRITE THE DETAILS OF SUPERIORITY OF THE PROPERTY" headings restyled as the same underlined
  tap-target links used on Summary's info grid, matching the reference's consistent link styling
  across tabs.
- **Buy Process** — added the "BUYING THE PROPERTY DETAILS" / "MORE BUYING GUIDE AND DETAILS
  SHOULD BE SHOWN HERE" block the reference shows below the main Buy Process panel — both are
  empty content placeholders in the reference itself (admin-authored copy, not yet written there
  either), so built the same way here rather than inventing content. The NH/road-distance/VASTU
  bullet line appears under this block too, same as on Analysis — flagged as unconfirmed whether
  that's one shared block reused across tabs or a copy-paste in the source material itself.
- **Similar Listings** — fully rebuilt as the real 3-card grid shown in the reference (Residential
  badge + photo + city overlay, title + price, location, status, star rating + "Fraction Sold Out
  %", "See Details" button) — the previous pass had just two plain text rows, not this card
  layout at all. "Rating" reuses the same new `seller_reviews`-style mechanism flagged above (or
  possibly a separate property-level rating — not yet distinguished, owner's call); "Status" needs
  `property_status` formatted into the reference's exact "U/Cons · Ready by DD.M.YY" wording, not
  built yet; the query itself (same city + type, excluding the current listing) is small, no
  schema change.

**Round 3, 17 Oct 2026 — card layout + two small linkage/paging corrections, no new screenshots
needed; scope corrected same day after a real misread.** Owner gave 3 corrections from the
already-reviewed screenshots, no re-upload required — all 3 scoped to the **property detail
page** (`Detail.dc.html`'s Summary/Financials/Analysis/Buy Process/Similar Listings/
Neighbourhood/Loans tabs), not the Home or Listings artboards. First pass wrongly also slimmed
`Main.dc.html`'s Featured cards and added paging to `Listings.dc.html`'s main grid — owner caught
it directly ("you slimmed out the photo on first page: featured listing page... I had asked for
the particular property pages") — **both reverted back to their original full-width-photo
layout**, since that wasn't asked for. Corrected, final scope:
- **Property cards slimmed on `Detail.dc.html`'s Similar Listings tab only** — owner's exact
  feedback: the draft's stacked full-width-photo-then-details layout "eats away space" and looks
  "overbearing" next to the reference screenshots' slimmer cards; the rounded stat-box/badge
  styling that distinguishes field types was called out as good and kept as-is. Rebuilt as
  horizontal cards — photo as a ~45% width side panel, details alongside, tighter padding and
  smaller type — rather than the previous full-width photo strip on top.
- **"Total Return" underline, Financials tab** — owner clarified the underline isn't decorative,
  it signals a real link to "a calculation and text sheet" behind the number. Restyled to the same
  `gridLink` tap-target treatment as the rest of the grid headers; proposed destination (a
  breakdown sheet showing the appreciation/rent/holding-period inputs behind the number) flagged,
  not decided.
- **Previous/Next paging added to the Similar Listings tab only** (`Detail.dc.html`) — owner:
  after the similar-listings grid there should be a Previous/Next control to page through more.
  Proposed as a simple offset/cursor over the existing same-city/type query; no schema change.

**Round 4, 17 Oct 2026 — the real header bug, found and fixed.** Owner reported the photo was
STILL full-width on every one of the 7 tabs despite round 3's fixes, "unlike the screenshots,"
with "some area too large... some in lines in unseemly manner" — and asked whether screenshots
needed re-uploading. They didn't: re-reading my own `Detail.dc.html` against the already-seen
reference made the actual bug obvious without needing another look. The shared header block
(photo, title, Share/Add-to-cart/Save, badges, price box, bullet list, info grid — rendered once
above the tab bar, common to all 7 tabs) had been stacked full-width top-to-bottom the entire
time; every round 1–3 fix (the gallery strip, the underlined info-grid links, the seller-review
badge, etc.) had been layered correctly in content but inside that same wrong single-column
shape, so the actual full-width-photo defect survived three rounds of content-level fixes. Fixed
properly this round: rebuilt the whole header as a 2-column grid (photo ~42% left / title+badges+
price+info-grid ~58% right, matching the reference exactly), photo height cut from 260px to
200px to suit the narrower column, gallery strip and Plan a Visit reflowed to fit under the
photo instead of a 5-wide row, and the separate Stake Sold/Members/Sq.ft stat-box row beneath
the info grid was dropped — it only duplicated what "PROPERTY BASIC DETAILS" already shows and
was part of what made the header too tall. This header is shared across all 7 tabs, so the one
fix applies everywhere at once — Summary/Financials/Analysis/Buy Process/Similar Listings/
Neighbourhood/Loans all now share the corrected side-by-side layout. Same-day follow-up: the
reference's photo/gallery/"Plan a Visit" are all one row, not two — combined back into a single
row to match exactly.

**Round 5, 17 Oct 2026 — whole-page area-utilization pass, all 7 tabs.** Owner: "yours look
cluttered... make exactly nearly the same area utilisation and layout as in my uploaded
screenshots." Real source identified: box padding (16px→12px), inter-section gaps (14px→10px),
and line-heights (up to 2.1) were all looser than the reference throughout every tab — and the
real/new documentation badges, while useful for review, were carrying full explanatory sentences
inline on the canvas, adding real bulk the reference obviously doesn't have. Tightened
end-to-end: every box's padding/gap/line-height reduced roughly 25–30%, header photo trimmed to
184px, and every badge shortened to a short tag (e.g. "REAL — property_on_loan" instead of a full
sentence) — the full explanations aren't lost, they're already on record in this file's own
round-by-round log above, which is the right home for them, not the mockup canvas itself.
Structure/content/data-bindings unchanged, this was a pure density pass.

### Property Listing Card + Detail Page — real build, 17 Oct 2026

Owner confirmed ready after 5 mockup review rounds and answered the remaining open design
questions directly; built as a full, real feature — migrations, controllers, a live Vue page —
not a mockup. **[DEPLOYED]** This predates item 24's first-ever EC2 deploy (19 Oct 2026) and
was swept up in it; `php artisan migrate:status` re-confirmed on 23 Oct 2026 that this
section's own migration (`2026_10_17_000001_add_detail_page_fields_to_properties`) has `Ran`
on the production server. (Corrected 23 Oct 2026 — this "Not yet committed/pushed" line had
simply never been updated since it was first written, long before any EC2 deploy existed for
this project.)

**What's built:**
- **Migration `2026_10_17_000001_add_detail_page_fields_to_properties.php`** — checked the real
  `properties` schema first (base table + the Seller Pipeline's `2026_10_15_000003` extension)
  before adding anything; price/loan/amenity/lease/chip fields all already existed and are
  reused as-is. Genuinely new: `admin_rating`/`admin_rating_notes`, `valuator_report_price_lacs`/
  `valuator_report_url`, `historical_high_price_lacs`+date, `historical_low_price_lacs`+date,
  the 4 Financials-calculator assumption inputs (`down_payment_pct`, `loan_interest_rate_pct`,
  `closing_costs_pct`, `annual_appreciation_pct`, each with a platform-wide default), and
  `buying_guide_copy` (admin-editable text, not hardcoded template copy).
- **Migration `2026_10_17_000002_create_property_visit_requests_table.php`** — the "Plan a
  Visit" flow's own table (property_id, user_id, visitor_name/phone, requested_date/time_slot,
  note, status enum(pending/confirmed/countered/declined), confirmed_date/time_slot/by/at,
  admin_note).
- **`PropertyController`** — `show()` rebuilt to feed the real 7-tab page: `cardData()` extended
  with `admin_rating` and a new `formatStatusLabel()` (real `property_status`/`possession_date`
  columns formatted into the reference's "U/Cons · Ready by DD.M.YY" wording); new
  `buyProcessStats()` (every Buy Process figure mapped to a real `property_interests`/
  `groups`/`group_members` query — % Sold Out = confirmed active-member stake, Proposals
  Received = pending-interest stake, Reserve List = `reserve_list`-status member stake; the
  reference's own "X% under process for matching protocols for varied conditions" line has no
  real equivalent and was dropped rather than invented); new `financials()` (documented formula
  below); new `similarListings()` (same city+type, excluding self, capped at 9 for 3-at-a-time
  client paging); new `requestVisit()`.
- **`AdminController`** — `approveListing()` now optionally accepts `admin_rating` alongside
  approval (owner: "after admin approval... this rating data point is also given"); new
  `updatePropertyRating()` for adjusting it independently later; new `visitRequests()` (pending-
  first queue) and `respondVisitRequest()` (confirm/counter-propose/decline, writes
  `confirmed_by`/`confirmed_at`).
- **`resources/js/Pages/Properties/Show.vue`** — fully rebuilt (same route, `/properties/{id}`)
  as the real 7-tab page from the final (Round 5, tightened) mockup: the side-by-side header,
  all 7 tabs bound to live data, "Want to Invest" reusing the existing real
  `PropertyInterestController::store()` flow, "Plan a Visit" posting to the new
  `requestVisit()` route with on-screen status reflection, Similar Listings with real
  Previous/Next client-side paging.
- **`resources/js/Pages/Admin/VisitRequests.vue`** (new) + **`admin_rating` input added to
  `Admin/PropertyListingDetail.vue`'s approve flow** — both wired into all 9 admin nav bars
  (Analytics/Dashboard/Groups/KrTexts/PropertyInterests/PropertyLinks/PropertyListings/
  ResourceProviders/Users) from day one, deliberately not repeating this project's twice-
  documented "built but unreachable" mistake.

**Design decisions made per the owner's direct answers (17 Oct 2026):**
1. Info-grid tap-links (Property Location, Year of Built, etc., and "Total Return") — owner:
   "nothing yet." Rendered as styled, inert links — no destination this pass.
2. **Rating model corrected.** The mockup had floated a crowd-sourced `seller_reviews` table as
   a proposal (never built). Owner's direct answer superseded it: "the site has its own rating
   model... after admin approval... this rating data point is also given" — a real
   `admin_rating` column on `properties`, set by admin, not a review table. Built that way.
3. Financials calculator — owner: "keep it. Your call." Built as a standard, documented
   mortgage/cashflow model (see `PropertyController::financials()`'s own doc-comment for the
   full formula) — flagged explicitly as one reasonable model, adjustable later, not presented
   as definitive.
4. Buy Process tab — owner: "accepted for build." Built against real `property_interests`/
   `groups`/`group_members` data, pre-group-formation stage, as scoped.
5. "Buying the property details"/"More buying guide" — owner: "they be there, your call" on
   content. Real admin-editable `buying_guide_copy` column with an honest first-draft paragraph,
   not Lorem ipsum, not hardcoded.
6. Neighbourhood + Loans tabs — owner: "both are fine suggestions and agreed to proceed," plus
   "just above / by side the location map box" on Neighbourhood. Built with the same visual map
   placeholder used on Summary (no real lat/lng columns exist anywhere in the schema — confirmed
   by grep, not guessed — so no real geocoding was attempted).
7. "Plan a Visit" — owner: "yes." Built as described above.

**Real bug caught by live testing, not static review:** the first pass of the Financials
calculator computed whole-property mortgage cashflow (down payment, loan payment, rent, net
cashflow) but displayed "Immediate Investment" as a single chip's tiny value next to it —
seeding real numbers (₹85L property, ₹1L chip) showed a nonsensical "-₹1,20,144/yr" cashflow
sitting next to a ₹1L investment figure. Root cause: this platform sells a % stake outright, not
a personal mortgage per buyer, so every investor-facing figure must be the investor's **chip
fraction** of the whole-property economics, not the whole-property figures themselves. Fixed:
`financials()` now computes whole-property economics internally, then multiplies every
investor-facing rupee figure (sliders, Total Return, Cum. Net Cashflow, the Year-1/3/5/10 table)
by `chip_value / property_price`. Re-verified live: a ₹1L chip on an ₹85L property now shows a
coherent ~-₹118/month cashflow and ~₹5,000 year-1 appreciation gain, not a six-figure mismatch.

**Verified live** (disposable Postgres 16, created and torn down within this build): seeded a
real property + group + active/reserve members + a pending interest; exercised `show()` fully
through Inertia (confirmed the rendered component, every data block present, `financials`/
`buy_process` populated correctly from real queries); the Plan-a-Visit flow end to end —
submission, a past-date request correctly rejected by validation, the admin queue showing the
real row, admin confirming it, and the member's own next page-load reflecting "confirmed"; the
Similar Listings query against a second real matching property; the rating flow — admin approving
a still-pending (stage-2) listing correctly rejected with 422, approving a stage-3 listing with
an inline rating accepted, and `updatePropertyRating()` adjusting it afterward. `npm run build`
clean throughout (including right after the `PropertyListingDetail.vue` rating-field edit).

**Not done / explicitly out of scope this pass, not guessed at:**
- The Financials sliders are real, server-computed investor-prorated values rendered as
  **disabled** range inputs (correct proportions, not placeholder numbers) — not live
  drag-to-recompute client-side math. Genuinely interactive recompute-on-drag would be a real
  follow-up, not attempted here without being asked.
- `property_media`'s admin photo-curation (`is_primary` flag + an admin-side photo-selection
  control) — flagged in an earlier CLAUDE.md round as a separate, not-yet-built item; this pass
  reused `sequence`-ordered media as-is and did not add that flag, since it wasn't one of the
  8 questions the owner answered this round.
- No notification-center subsystem was built for visit-request confirmations (checked first —
  none exists anywhere in this app); the member's own page re-fetching the request's `status`
  is the whole mechanism for this pass, matching the directive's own scope note.
- **[DEPLOYED]** The "EC2 deploy not touched" note below was accurate when first written but
  is now stale — both migrations were run as part of item 24's first EC2 deploy and
  re-confirmed `Ran` via `php artisan migrate:status` during the 23 Oct 2026 deploy. (Corrected
  23 Oct 2026, same stale-note class as the two fixed just above in this section.)

---

## Admin Screens (pre-existing)

Dashboard, Groups, GroupDetail, CreateGroup, Users, Analytics, KrTexts, PropertyLinks, DataImport — all in resources/js/Pages/Admin/.

---

## Project xlsx Files

| File | Purpose | Import handler |
|---|---|---|
| Full_KR2_GOAL_Engine_Complete.xlsx | Seeds DB questions, options, KR texts, option values | ✓ importKrData() |
| WeGrowTogetherr_Property_Data_Template.xlsx | Seeds properties table | ✓ importProperties() |
| MAQ_Majority_Acceptance_Question.xlsx | Design doc + dialogue templates | ✗ Not needed |
| guidance_matrix_complete.xlsx | 8-domain guidance content | ✓ [DONE 12 Oct 2026] its CONTENT was fully built into the new `guidance_content` table via `GuidanceContentSeeder` (hand-authored from the source material, not a live file-upload import) — the "✗" that used to sit here meant "no upload-and-import route was built for this file," never "this file's content wasn't needed." Don't read this row as inert; see Still Open #1. |
| consensus_matrix.xlsx | Early design matrix (March 2026) | ✗ Not imported |
| consensus_matrix_v3.xlsx | Design matrix v3 (March 2026) | ✗ Not imported |
| consensus_matrix_final.xlsx | Final design matrix (March 2026) | ✗ Not imported |

---

## MAQ File — Findings (2026-10-11)

Read in full. 6 sheets. Conclusion: NO import handler needed — design doc only.
All content (question text, 75% threshold, YES/NO logic, reserve list flow) already in codebase as constants.

Gap flagged: ≥50% of original group stake must be active before Purchase Vote can proceed.
This check is NOT enforced in purchaseVoteSubmit(). Currently only checks 75% GO vote threshold.

---

## guidance_matrix_complete.xlsx — Open Decision (owner reviewed the file; model confirmed)

8-domain guidance content. No target table in schema, and the file itself was never saved into
`storage/data-files/` in this repo (checked — only 2 files are there: `Full_KR2_GOAL_Engine_
Complete.xlsx`, `WeGrowTogetherr_Property_Data_Template_Filled.xlsx`).

Owner studied the real guidance-matrix and KR2 source files directly and described the intended
model; each part checked against the live code before being confirmed:

- **Guidance Matrix** = PRE-choice, per-question contextual help (what a question means/implies/
  its repercussions before the member answers), re-shown at later review/change points reflecting
  the member's CURRENT position. Confirmed: does not exist anywhere in this codebase today — no
  table, no handler, no UI. This is Option 1 below, now the confirmed direction (Options 2/3
  rejected as wrong-purpose, same conclusion as before, now owner-confirmed not just recommended).
- **KR Texts** = POST-choice, personalized, consensus/logic-driven persuasive messaging —
  confirmed to already be exactly this (see `FireGoalEngine.php`'s GOAL priority chain
  D>E>F>G>C>B>A and its placeholder calculations). No change needed here; this already works as
  described. Checked full git history for any earlier/different name — none found, `kr_texts` has
  had that name since its one creating commit (`5f7695d`).
- **Option Values** = stays as the existing 10-value catalog (V01–V10) mapped to OPTIONS via
  `option_value_map` — owner: "let option values sit where they are." BUT a real gap was found
  in how they're meant to be *used*: owner described them as personalized per-user, "generated
  based on his registration or past transactions." Checked both halves — "past transactions"
  doesn't exist as a concept anywhere in this app; "registration" IS real: `users` captures
  `liquidity_tier`, `investment_interest`, `joint_preference` at signup (`ProfileSetup.vue` →
  `ProfileController.php`), fully live. Nothing today connects those 3 fields to `option_values`
  — the only live consumer (`PolisController::getSharedValues()`) derives a GROUP-level tally
  from votes already cast, not a per-user profile from registration answers. **This per-user
  mapping is new logic, not a rename/relocation of anything existing** — see PENDING below.

| Option | Approach | Migration | Semantic fit |
|---|---|---|---|
| 1 — New guidance_content table | domain, topic, body_text, sequence, is_active | Yes | ✓ Confirmed direction |
| 2 — Reuse kr_texts | New goal_code range e.g. GD-LEG | No | ✗ Wrong purpose |
| 3 — Reuse option_values | description col too short (300 chars) | No | ✗ Wrong purpose |

**[DONE 12 Oct 2026]** Option 1 built: `guidance_content` (106 rows, DB1/DB2/DB3), `GuidanceEngine`,
`GuidanceController`, `Guidance.vue`, plus the `vote_history` substrate the `vote_history`
condition type needs. Live-verified on real Postgres 16/PHP 8.3.6/Laravel 13.30.1, pushed to
`origin/main`. See Still Open #1 for the one open caveat (7 vs. "8" domains).

Still needed, separately: the exact rule for mapping a user's registration answers
(`liquidity_tier`/`investment_interest`/`joint_preference`) to which `option_values` they'd
likely prioritize — owner's call, not guessed at (see Still Open #2 — this is a different,
still-untouched mechanism from the guidance_content build above).

---

## Commits — 2026-10-11 (resolved)

All 3 unauthorized commits (`ccdd7bb`, `425b5ec`, `e4d3cb5`) were pushed without permission
by the claude.ai-chat session that made them, then reverted the same day by that same session
before this project moved to Claude Code. On arrival, owner was shown the exact content/
context/effect of each of the 3 commits and decided explicitly:

| Hash | What | Owner decision | Current state |
|---|---|---|---|
| `ccdd7bb` | README test line ("# test") | Discard | stays reverted |
| `425b5ec` | 6 Vue screens, VoterController, migration, DataImportController bug fix | **Keep** | restored via `git revert a8dbcfb` → commit `69b59fe`, reviewed again, pushed to `origin/main` |
| `e4d3cb5` | package-lock.json cosmetic name fix | Discard | stays reverted |

October 11 migration (`2026_10_11_000001_create_voter_response_tables.php`) still NOT yet run
on EC2. EC2 deploy when ready: `git pull` → `php artisan migrate` → `npm run build`.

---

## Working Environment (added 2026-10-11)

This project moved from the claude.ai chat interface to **Claude Code** — the same product
`pro-engineering` (a sibling project) already runs on. Real repo clone, real git, direct file
read/write, same standing rule as always: push only on explicit permission, stated exactly,
every time, no exceptions.

---

## Still Open

1. **[DONE 12 Oct 2026]** Guidance Matrix build — `guidance_content` table (106 rows, DB1/DB2/
   DB3), `GuidanceEngine`, `GuidanceController`, `Guidance.vue`, `vote_history` (+ backfill)
   built, live-verified on real Postgres 16 + PHP 8.3.6 + Laravel 13.30.1, pushed to
   `origin/main`. One open caveat: this file's own earlier text called it "8-domain guidance
   content" -- the actual seeded build has 7 distinct domains (`Buyer`, `CA/Tax`, `Consensus`,
   `Financial`, `Legal`, `Market`, `Platform`), none applying to all 3 questions at once (DB1:6,
   DB2:3, DB3:2). `guidance_matrix_complete.xlsx` itself was never saved into this repo, so
   whether an 8th domain was missed cannot be checked from code alone -- needs the project
   owner to confirm against the original file whether a domain is missing, or "8" was simply
   imprecise.
2. **Registration → option_values mapping** — new logic needed to turn a user's
   `liquidity_tier`/`investment_interest`/`joint_preference` into a personal slice of the
   `option_values` catalog for guidance personalization. Exact mapping rule is owner's decision,
   not guessed at. (Distinct from #1 above -- #1 gates guidance_content TEXT by these same
   fields; this item is about the separate option_values catalog, still untouched.)
3. **Minimum viable group check — ORIGINAL FRAMING WAS WRONG, corrected 13 Oct 2026 by the
   owner's own red-annotated review of `Minimum_Viable_Group_Guard.xlsx`.** The original item
   (below, struck through in spirit) assumed a group's "active" population could genuinely
   shrink below its original stake through real exits. Checked against the real code and
   corrected:
   - **Reserve/waiting list is already built correctly and is NOT what the original framing
     described.** It's a pre-purchase holding pen: a member who hasn't moved after repeated
     BATNA/MAQ rounds gets parked (`status='reserve_list'`), and `joinReserveList()`'s own
     message confirms it: *"You may re-join at any time by accepting the group consensus."*
     Not a bug, not a permanent loss of stake.
   - **Ownership always sums to 100% once a property is owned — exit is always matched by a
     buy-in (someone else's % increases, or a new owner enters), never a shrinkage.** Confirmed
     by code: `'exited'` is a real enum value on `group_members.status`, but zero code anywhere
     ever sets it — there is no exit/sale/stake-transfer mechanism built at all yet. The original
     "5 members shrink to 2, holding only 30% of original stake" danger scenario describes
     something that cannot happen in this codebase today. Withdrawn.
   - **Sharpened, still-open question** (not what was originally asked): should a reserve/
     waiting-list member's stake still count toward the denominator of the 75%/80%/90%
     thresholds (since they still own their % of the group, just haven't aligned/voted yet), or
     is excluding them from the denominator (today's actual behavior in `purchaseVoteSubmit()`/
     `valuationQSubmit()`) the intended design — i.e. the group's effective decision-making
     population legitimately shrinks to just the currently-aligned members, with reserve-listed
     members simply uncounted until they rejoin? Owner confirmed (13 Oct, G6): "Different %
     [thresholds] are narrated in taking decisions and depending on criticality/routine matter
     the decision taking % has been varied" -- i.e. 75%/80%/90% being different numbers for
     different decision types is deliberate, not itself the bug. Which population each
     percentage is measured against is the part still open.
   - **New, separate, concrete bug found 13 Oct 2026 while reviewing the owner's own UI demo
     file (`WeGrowTogetherr — Interactive Platform Demo.html`)**: the demo's Purchase Vote
     screen computes "weighted stake voted GO" as the SUM of GO-voters' `stake_pct` against the
     group's full 100% stake (20%+30%+20%=70%, +20%=90%) -- a genuine stake-weighted
     calculation. The real code does NOT do this: `purchaseVoteSubmit()` computes
     `(COUNT of GO votes) / (COUNT of members where status='active')` -- a flat headcount
     ratio, not weighted by stake at all. This makes Purchase Vote the ONE inconsistent spot in
     the whole consensus engine -- DB1/DB2/DB3's `votes`/`group_consensus` and
     `valuationQSubmit()`'s 80% check are both genuinely stake-weighted; only `purchaseVoteSubmit()`
     counts heads. Three independent sources now agree this should be stake-weighted (the
     owner's own repeated point that ownership/stake is what matters, not headcount; the rest of
     the codebase's own convention; the demo's own explicit depicted math).
   - **Coded, pushed, then reverted the same day (13 Oct 2026) -- a bigger question surfaced
     first.** The stake-weighting fix itself (`SUM(stake_pct)` instead of `COUNT()`) was applied,
     verified live against real Postgres 16 reproducing the demo's own exact numbers, and pushed
     (`bb0cb54`). The owner then raised something more fundamental: **the buy decision is
     supposed to come from DB-consensus stake % reaching its own threshold (grown via
     KR→BATNA→MAQ), not from a separate GO/NO-GO poll at all** -- "this simple % does not
     dictate buy." If that's right, `purchase_votes`/`purchaseVoteSubmit()` may not be the
     right mechanism to exist as a standalone vote in the first place, regardless of how its
     internal percentage is counted -- fixing the counting method would have been polishing a
     screen that might need to be replaced, not kept. Reverted (`23e8e89`, a clean `git revert`
     of `bb0cb54`, not a history rewrite) rather than leave a fix applied to a mechanism whose
     own legitimacy is now in question. `purchaseVoteSubmit()` is back to its original
     headcount-based check -- **this is explicitly a known-wrong state, kept deliberately
     unfixed** until the real question is resolved, not an oversight.
   - **[RESOLVED 14 Oct 2026, see item 15]** The question of whether "Purchase Vote" is its own
     distinct stage, or whether the buy should simply be the moment DB consensus crosses
     threshold with no second vote -- owner answered directly: **no second vote**. Full detail,
     including what replaces it, in Still Open #15.
4. `accordSign()` stub — owner confirmed (12 Oct 2026) the real intended flow is manual: the
   Accord Card is downloaded and shared with every member to sign/digitally-sign one by one,
   outside the platform -- so the stub not doing e-signature/blockchain is correct as designed.
   BUT 3 real, separate, confirmed CRASH bugs were found and fixed the same day in the code path
   that builds this record (`app/Jobs/GenerateAccordCard.php`, dispatched from
   `purchaseVoteSubmit()` the moment GO hits 75%):
   - Queried `group_consensus.is_resolved`/`.winning_option_id` -- neither column exists (real
     columns: `status`/`majority_option_id`). Fixed.
   - Wrote `accord_records.go_decision_at`/`member_count`/`agreed_terms` -- none of the three
     are real columns, and nothing reads them anyway (both real consumers,
     `VoterController::accordCard()`/`purchaseVote()`, already recompute the same "agreed
     terms" live from the option-id columns). Dropped from the write rather than migrated in.
   - Set `groups.status = 'communications'` -- not a valid value in the status enum (13 real
     values). Removed; `purchaseVoteSubmit()` already sets `status='agreement'` right before
     dispatching this job, so nothing was left to set.
   - **Bigger finding surfaced while fixing the above, NOT fixed, needs a real decision**:
     `accord_records.db1_option_id`/`db2_option_id`/`db3_option_id` have ZERO writers anywhere
     in the entire codebase (confirmed by repo-wide grep) -- and `group_consensus.status` is
     NEVER set to `'resolved'` by any code either (only a transient, never-persisted display
     boolean in `PolisController`). This means the actual agreed DB1/DB2/DB3 answers -- the
     three deal-breaker questions this whole platform exists to resolve -- never make it onto
     the permanent Accord Record. `VoterController::accordCard()`'s and `purchaseVote()`'s
     "Summary of agreed terms" sections will show EMPTY today, even after a real, successful GO
     decision. This is likely the single most important functional gap for going live: the
     closing legal/contractual record doesn't actually capture what the group agreed to. Needs
     a decision on WHERE in the flow each of DB1/DB2/DB3 gets "locked in" (most likely: whenever
     a question's live consensus crosses its 90% threshold) and a real writer built for it --
     not guessed at here. **[UPDATE 14 Oct 2026]** the natural write hook now exists and is
     confirmed real: `RecalculateConsensus`'s `if ($resolved)` branch already sets
     `group_consensus.status = 'resolved'` the instant a question crosses threshold -- the
     missing write would sit right there. Still genuinely unanswered: is `accord_records` meant
     to be a live running snapshot (overwritten if a later MAQ exclusion changes the mix before
     stake reconciliation finishes) or a final lock (written once, never touched again)? Not
     guessed at; needs the owner's call before this is built.
   - **Owner's 13 Oct 2026 clarification directly confirms and sharpens this finding, but
     doesn't close it.** The real trigger for "proceed to buy" is described as: DB1/DB2/DB3
     (and other questions voted upon) each reaching consensus among the full share-holding
     membership -- NOT a separate 75%-GO vote on `purchase_votes` (confirmed: "the firing at
     75% is totally wrong if the context is accord report for proceeding to buy"). This matches
     exactly what's broken above. Two things still needed before this is buildable, not guessed
     at: **(a)** does "100% of share-holding members" mean 100% of currently-active
     (non-reserve) members, or literally every original member including those parked on
     reserve? **(b)** does "other questions voted upon" (to be recorded alongside DB1-3 in the
     same accord document) mean specifically `VAL`+`PUR` (the only other real `db_questions`
     rows that exist today), or the broader not-yet-built "lifecycle questions" set described in
     item 10 below? Owner may clarify via the original design logs (see item 12).
   - **Related structural question, found 13 Oct 2026, also NOT YET ANSWERED**: `db_questions`/
     `options` has full, real rows for `PUR` and `VAL` too -- same shape as DB1/DB2/DB3 (real
     `consensus_threshold`, `anchor_option_code`, seeded options with deviance scores). But the
     actual resolution of Purchase/Valuation runs entirely through separate, specialized tables
     (`purchase_votes`/`valuation_votes`), never touching `votes`/`group_consensus` for these two
     questions at all. Is this intentional (the `db_questions`/`options` rows for PUR/VAL exist
     only as a shared reference catalog so `PurchaseVote.vue`/`ValuationQ.vue` can display
     question text/option labels, while the real threshold logic correctly lives in the
     specialized tables) -- or is this the same "specified once, built twice" pattern as the
     worker-routing/estimates duplication this project's sibling (`pro-engineering`) has
     repeatedly found? Not guessed at.
   - `accord_records.db1_option_id`/`db2_option_id`/`db3_option_id`/`valuation_option_id` were
     also all `NOT NULL` with no code path ever supplying all four at once (each real writer
     only ever touches its own slice) -- every first insert into this table would have failed
     outright. Fixed: made all four nullable (migration `2026_10_12_000006`).
   - `property_links` had the same class of bug, found while checking this: `added_by` is
     `NOT NULL` but never supplied by `storePropertyLink()`; `group_id` is `NOT NULL` but the
     controller always inserts it as `null` (an admin-curated, not-yet-assigned pool link,
     read back via `whereNull('group_id')`); and the insert writes `city`/`property_type`/
     `admin_note`/`is_active`, none of which existed on the table at all despite the live
     `Admin/PropertyLinks.vue` form genuinely collecting all three. Every real "Add Property
     Link" submission would have failed. Fixed: migration `2026_10_12_000005` adds the 4
     columns + drops `group_id`'s NOT NULL; controller now passes `added_by` from the real
     authenticated admin.
   - **[DONE 18 Oct 2026]** The "bigger finding" above — `accord_records.db1_option_id`/
     `db2_option_id`/`db3_option_id` had zero writers, confirmed with direct live evidence
     (`"terms":[]` on the real page) as recently as this same day — is now fixed, as part of the
     full 3-stage legal document system. See the new "3-Stage Legal Document System" section
     and Still Open #21 below for the complete build, the real bug found and fixed during live
     verification (signatures made after a PDF was generated never reached the downloaded file),
     and what's still deliberately deferred (Aadhaar e-signature, blockchain hashing).
5. `groups.status` enum gap, re-scoped per owner's 12-13 Oct 2026 clarification rounds. The
   missing `'valuation'` enum value was never really the gap -- two genuinely different
   real-world scenarios got untangled instead:
   - **Scenario A — individual member exit (their own % only)**: governed entirely by whatever
     DB2 (Early Exit)/DB3 (Distress Exit) protocol the group already agreed upfront (ROFR to
     group, penalty terms, open-market terms -- the real option sets in `OptionsSeeder`). Once
     that member has gone through the agreed protocol and is "out," whatever price they
     personally negotiate for their own % is their own business -- no group valuation vote, no
     effect on remaining members. Needs no new machinery beyond DB2/DB3 themselves (not yet
     built as a real workflow, but the governance terms exist).
   - **Scenario B — whole-group property sale**: two-step. (1) Try informal agreement on sale
     price via a group chat first -- if they agree, done, no vote needed. (2) If that fails, the
     group votes to invoke a valuation -- the act of voting for it is the signal they want one
     (no separate "do we want a valuation, yes/no" vote). "Valuation decision is not another
     question" -- it's the existing `VAL` answer (the formula/method, a real pre-purchase
     governance question, 5 real options, 80% threshold -- already correctly built) being
     invoked, and per the owner (13 Oct) "cannot be limited" to that one locked-in choice: the
     group can re-vote fresh among `VAL`'s options at the actual point of full sale/exit. Members
     may also want a valuation BEFORE deciding to sell at all, just to inform that decision --
     not strictly "decide to sell, then value." Owner: this exact mechanism's schema/coding
     "shall be intuitive roll out... not a blocker" -- deliberately not over-specified now.
   - **The REAL gap, confirmed still real**: **no group chat box and no chronological
     property-group history/document-log exist anywhere in this schema or codebase** (confirmed
     -- no messages/chat/history/document table of any kind among the 20 tables documented
     above). Scenario B's informal-chat-first step, and sharing a valuation report the way the
     owner describes, cannot happen on the platform today. Needs a scoped decision before
     building: at minimum a group-scoped message/document table (sender, body/file, timestamp)
     and a feed UI -- not attempted here without that decision, since it's new scope, not a bug
     fix.
   - **[NEW 13 Oct 2026] 4 more invalid `groups.status` writes found, beyond `'valuation'`/
     `'communications'` above -- confirmed by reading the real 13-value enum
     (migration `2026_09_02_135212`) against every live write site.** All five throw a real
     DB constraint error the moment that code path runs, not a silent no-op:
     `WindowController::submit()` (the member-facing 48hr-window submit button) and
     `AdminController::closeWindow()` both write `'window_closed'`; `triggerKr2()` writes
     `'kr2'`; `triggerLlp()` writes `'llp_formation'`; `recordGo()` writes `'communications'`
     -- a second, separate live site from the one already fixed inside
     `GenerateAccordCard.php`. None of these five values exist in the enum. Not yet fixed.
6. **[DONE]** Queue-worker infra question, found while investigating item 4: `QUEUE_CONNECTION=
   database` (`.env.example`/`config/queue.php`'s own default) -- every `ShouldQueue` job in
   this app (`GenerateAccordCard`, `FireGoalEngine`, `FireBatna`, `FireMaq`) only ever actually
   runs if a persistent `php artisan queue:work` process (or Supervisor-managed equivalent) is
   running on EC2. Nothing in CLAUDE.md records whether one exists. If it doesn't, EVERY queued
   job in the app -- not just the ones audited today -- silently sits in the `jobs` table
   forever and nothing in the GOAL-engine/Accord-card pipeline ever actually fires in
   production. Needs confirming on the EC2 box directly (`sudo systemctl status <worker
   service>` or equivalent), not something checkable from a sandbox.
   - **[NEW 13 Oct 2026] Correction -- the worker question turned out not to be the real
     bottleneck for `FireBatna`/`FireMaq`.** Confirmed by grepping every `::dispatch(` call site
     in the app: **nothing anywhere ever dispatches `FireBatna` or `FireMaq`** -- not an event,
     not a controller, not another job. `AdminController::triggerBatna()`/`sendMaq()` only flip
     `groups.status`; they never create the `goal_assignments` rows that `Batna.vue`/`Maq.vue`
     read. A queue worker running on EC2 would not fix this -- there is nothing queued to run.
     Same for `SendKrTexts`: it's only ever dispatched from inside `FireBatna`/`FireMaq` (both
     dead), so it has never fired even for round 1 -- KR1's `goal_assignments` rows sit at
     `dispatched=false` permanently, and the WhatsApp-send placeholder inside it
     (`Log::info(...)`, real API call never wired) has never actually executed in production.
7. `escrow_records` — migration builds a genuinely well-designed schema (Razorpay order/payment
   ids, a `dormant→pending→held→release_requested→released/refunded/referred_back` status
   workflow, requester/approver/remarks) but has ZERO code anywhere reading or writing it
   (confirmed by repo-wide grep) -- a fully designed, fully unbuilt payment-escrow feature.
   **Owner confirmed 13 Oct 2026: deliberate.** This is real bank/Razorpay integration work the
   owner will do directly in the future, if opted into at all -- the existing schema is meant as
   exactly this, a skeleton with "the node from where it will take off." No build needed now; no
   action taken. The one thing still unidentified: WHICH point in the live flow that "node"
   would actually attach to (most likely: once a Purchase/sale decision is finalized and money
   needs to move) -- not pinned down, since the owner hasn't asked for it yet.
8. `vendor/` incomplete in this cloud sandbox by default — resolved for this session by
   installing the exact decided stack locally (PHP 8.3.6, PostgreSQL 16, Laravel 13.30.1 via a
   real `composer install`) and verifying every fix above against it directly; this sandbox has
   no persistent disk, so a future session starting fresh will need to redo that setup (or work
   from EC2/locally) before `php artisan` works again here.
9. Full project history before 2026-10-11 not captured — older sessions need separate review
   before this file is complete. **See item 12 below -- this is now the standing next action,
   not just a note.**
10. **[NEW 13 Oct 2026] "Lifecycle governance questions" framework — confirmed real and intended,
    NOT YET BUILT.** Owner: "besides db questions, several other questions... during lifetime of
    ownership -- maintenance, lease, exit, bla bla -- have a pre-defined way to decide [a %]."
    Confirmed by code: `db_questions`/`options` as built is specifically the one-time
    pre-purchase package (DB1-3 + VAL + PUR) -- there is no table or mechanism today for
    "maintenance decision needs X%," "lease renewal needs Y%," etc. Owner's own explanation of
    WHY DB1-3 are called "DB" (Deal Breaker): they were pulled out of a larger original question
    set specifically because they were the must-have, deal-breaking items requiring mandatory
    high-threshold consensus -- hence "DB." **The build methodology (KR1→Pol.is→Doodle→Window→
    KR2→BATNA→MAQ) was deliberately built against DB first, as a working template, with the
    explicit, stated intent to later apply the same mechanics to the rest of that original,
    larger question set** -- except those other, non-deal-breaker questions don't need to hit
    the same consensus bar; missing full agreement on them doesn't break the deal the way
    missing it on DB1-3 would. Owner has (or will link) an older reference table listing that
    full original question set, from which DB1-3 were the critical subset -- **not yet
    provided/read**. Do not design this framework's schema until that reference is seen (see
    item 12).
11. **[NEW 13 Oct 2026] Groups cannot revise or add their own questions/options/terms — confirmed
    real gap, directly needed per the owner.** Owner: "the group may decide not only in
    db1/2/3 but other question options also... during voting they may revise the questions/add
    questions of their concern or agree to any terms." Confirmed by code:
    `db_questions`/`options` have NO `group_id` column at all (checked both migrations
    directly) -- they are a single, platform-wide catalog. The only writer of new rows is
    `importKrData()` (admin-only, bulk xlsx import, DELETES and re-seeds the ENTIRE global
    catalog every time it runs). There is currently zero runtime capability for an individual
    group to revise an existing question, add a new option, or raise a custom term of their
    own. Needed eventually per item 10's generalized framework; not designed or built yet --
    schema would need real group-scoping, not guessed at blind. **[DONE 15 Oct 2026]** The
    group-scoping half (`db_questions.group_id`) and the propose/vote/populate mechanism itself
    are both now built and pushed -- see item 15's "Group-added questions" bullet for full
    detail. This item's original gap (zero runtime capability for a group to raise its own
    question) is closed; item 10's broader lifecycle-questions framework remains separately
    deferred.
12. **[CORRECTED 18 Oct 2026 -- the original framing of this item was simply wrong.** The four
    `.docx` log file names below were never RealPro material at all -- that reference was a
    mix-up carried over from this project's sibling (`pro-engineering`), not something the owner
    ever provided here. Owner confirmed directly: the real original background document for
    this project is the one already pasted directly into this session early on (the "input data
    format and UI decisions" material), which has been in active use this whole time -- there is
    no separate, unread manuscript to go mine. ~~`Claude_Log_June26.docx`, `Claude_Log_
    July_2026.docx`, `August_2026_Log.docx`, `Claude_upto_17Sep26_from_May26.docx`~~ do not apply
    to this project; struck through rather than deleted so the correction itself stays on record.
    Items 2/4/10/11's open sub-questions are NOT blocked on any unread file -- they're blocked on
    direct owner decisions, same as everything else in this file.
13. **[NEW 13 Oct 2026] Demo/reference files reviewed, mostly confirm existing design, one real
    bug found.** Owner shared a working UI reference set: `WeGrowTogetherr — Interactive
    Platform Demo.html` (a standalone, static HTML/CSS/vanilla-JS mockup, zero backend, zero
    framework -- a visual/UX reference only, NOT a competing build; does not change the decided
    stack), its text-identical `word_file_for_UI.docx` export, and `WeGrowTogetherr — Core Idea
    Deck.html` (checked -- mostly a Tailwind framework stylesheet with no additional spec
    content). The demo's flow sequence (Setup→KR1→Pol.is→Doodle→48hr→GOAL→KR2→BATNA→MAQ→Val
    Q→GO→Done) and feature list both match what's already built/documented -- no contradiction
    found there. The one real, concrete finding is the stake-weighting bug now folded into item
    3 above (`purchaseVoteSubmit()` should be stake-weighted like the rest of the engine, not a
    headcount ratio) -- not yet coded.
14. **[NEW 13 Oct 2026] Full buy-process-flow trace, user's request ("what happens from a user
    showing interest in a listed property" through to purchase) -- confirmed the automatic
    stage-progression wiring is structurally broken, well beyond the enum gaps in items 5/6
    above.** Read every controller/job/event in the chain directly, not inferred from this file:
    - **No user-initiated path from "browsing a property" to "forming a group" exists.**
      `Discover.vue` (the swipe-card screen) is pure front-end mock data -- hardcoded cards,
      local swipe state, no backend call at all; "Begin Your Investment Journey" just navigates
      to `/dashboard`. Every real group today is created entirely by an admin
      (`AdminController::storeGroup()`), hand-picking members and stakes. Not a bug -- just
      confirming the gap explicitly, since it reads as more built than it is.
    - **`EventServiceProvider` wires 4 event -> listener pairs
      (`AllMembersVoted->TriggerGoalEngine`, `WindowClosed->TriggerRecalculate`,
      `ConsensusReached->TriggerValuationQ`, `PurchaseVoteGo->TriggerAccordCard`) -- but 3 of
      the 4 events are never actually dispatched anywhere in the app** (confirmed by grepping
      every `::dispatch(` site). Only `AllMembersVoted` (KR1 completing) really fires.
      `purchaseVoteSubmit()` works around its own dead event by calling
      `GenerateAccordCard::dispatch()` directly -- the one place in the app that does this.
    - Net effect, confirmed by tracing each stage: **only KR1 voting, Pol.is reveal, and
      Position Map genuinely work end-to-end today.** Everything from the 48hr window onward is
      either a live DB crash (item 5's five invalid enum writes) or a stage that silently never
      fires (BATNA, MAQ, Valuation Q -- item 6's dispatch gap; KR2's `triggerKr2()` is also a
      crash, not just unimplemented). Migrating the 4 pending voter-response tables, by itself,
      would not fix BATNA/MAQ -- the screens would still render empty, because nothing creates
      the `goal_assignments` rows they read.
    - Reconciled against the pre-Claude-Code status report from 11 Oct 2026 (the "what's done /
      what remains" summary from the session that built the voter screens): that report's claim
      "FireBatna, FireMaq... all wired to events in EventServiceProvider" was not accurate then
      and is not accurate now -- `FireBatna`/`FireMaq` were never wired to any event. Its "fit
      for testing today" list also overstated readiness: the 48hr self-correction window submit
      button and 5 separate admin `GroupDetail` trigger buttons will throw a real DB error when
      clicked, not just "need the new tables migrated first."
    - Current real table/migration count, for the record: 22 app-specific tables (the 19
      documented above, plus `guidance_content`/`vote_history` from item 1's build, plus the 4
      voter-response tables) across 25 total migration files (22 app + 3 Laravel framework), 7
      of which are still unrun on EC2 -- not 19 tables / 1 pending migration as the 11 Oct report
      had it.
15. **[DONE — fully closed 15 Oct 2026] Checkpoint 2 + MAQ/BATNA rebuild pushed (`5c1a138`);
    Purchase Vote retired, seller onboarding, chat, threshold pinning pushed (`8f4efa8`);
    group-added questions and the Discover/Properties resolution pushed (`dfc4151`).**
    **Fact-checked 14 Oct 2026, after this item was first written** — two real bugs were found
    in the Checkpoint 3 build by deliberately re-verifying every claim against live code rather
    than trusting the original pass, both fixed and re-verified before this file was corrected;
    see the Stage Flow table's bug-fix note above for the full detail. Nothing else in this item
    was found to be inaccurate on recheck.
    - **Checkpoint 2, pushed**: dispatch wiring (`triggerBatna`/`sendMaq`/`triggerValuation` now
      actually dispatch their jobs), every DB-question query made group-scoped (with an explicit
      VAL/PUR exclusion guard on KR1/window/Pol.is), `GroupController::getNextAction()` URL
      fixes + `stake_reconciliation` case, `RecalculateConsensus` rewritten onto real
      `group_consensus` columns (now counts every member's latest vote across rounds, not just
      revisers; transitions the group to `stake_reconciliation` once all DB questions resolve),
      `FireValuationQ`'s same column-name fix, `FireGoalEngine`/`FireBatna`'s `goal_assignments`
      column fixes (`kr_text_final`/`voter_moved_after`/`goal_label`, not the nonexistent columns
      they wrote before), `recordGo()`'s `'communications'` -> `'agreement'` fix, the 5-value
      `groups.status` enum fix (`window_closed`/`kr2`/`stake_reconciliation`/`valuation`/
      `llp_formation`).
    - **MAQ/BATNA rebuild, same push**: `FireMaq` now triggers off `batna_responses` (what
      `batnaSubmit()` actually writes) instead of a `votes.round=3` row never written, so it had
      never actually fired before this fix. `VoterController::evaluateMaq()` implements the real
      resolution: full-pool stake-weighted check against `maq_threshold_pct`, falling back to a
      **single-tier** trial that excludes only the lowest-stake objector (never cascading
      further), gated by `min_consensus_bloc_pct` so a minority can't outvote a majority into
      reserve. `StakeFillController` (new) is the shared voluntary stake-increase mechanism. Also
      fixed: `batna()`/`maq()` were reading a nonexistent `personalised_text` column instead of
      the real `kr_text_final` -- BATNA/MAQ notice text had been silently blank on screen this
      whole time.
    - **Verified**: all of the above exercised against real, disposable Postgres 16 (created and
      torn down within the session) with the exact numeric scenarios discussed in chat --
      outright MAQ success (90% full pool), a single-tier trial exclusion (70%->77.8% after
      excluding the one lowest-stake objector, the other larger "no" voter correctly left
      active, no cascading), a genuinely-stuck case (45%, even excluding the smallest, nothing
      forced), and the `min_consensus_bloc_pct` floor correctly blocking an exclusion that was
      mathematically viable but would have let a 45%-stake minority exclude a 55%-stake
      majority. Stake-fill's overshoot-capping (a request for more than the remaining gap lands
      exactly on 100%) also verified live.
    - **Purchase Vote retired, owner's words**: "purchase vote journey starts after two things
      are achieved: (i) the structured consensus... 90%... or 75% if diluted... (ii) 100% share
      are achieved... AFTER THIS THERE IS NO VOTE. IT MOVES AS A PROCESS FOR BUY PROCESS. THE
      GROUP CHAT ONBOARDS THE SELLER IN THAT CHAT GROUP AND THEY DISCUSS THE NEGOTIATION, TERMS
      ETC." `purchase_votes`/`PurchaseVote.vue`/`purchaseVoteSubmit()` are confirmed dead code,
      left in place rather than deleted. **[DONE, pushed `8f4efa8`]** `GenerateAccordCard`'s
      dispatch trigger moved from `purchaseVoteSubmit()` to `StakeFillController`/
      `RecalculateConsensus` — see the Stage Flow table's bug-fix note for the two real timing
      bugs found and fixed in this exact handoff after the initial build.
    - **[DONE, pushed `8f4efa8`] Threshold pinning**, owner requirement: "the 90% and 75% are
      admin given values, a variable which may change... but the builds the group which started
      with what 90%/75% value get run by that historic value for that property group." Built:
      `groups.pinned_maq_threshold_pct`/`pinned_min_consensus_bloc_pct` + `group_question_
      thresholds` (migration `2026_10_14_000007`), populated at formation by `AdminController::
      pinThresholds()`, read by `evaluateMaq()`/`FireMaq`/`RecalculateConsensus` instead of the
      live config/column. Verified live: changing the config default mid-test did not affect an
      already-formed group's resolution, both in the actual math and in the MAQ notice text.
    - **[DONE, pushed `8f4efa8`] Seller onboarding**: seller registers as a normal platform
      user; admin adds them via `AdminController::admitSeller()`, which re-checks server-side
      (not trusted from `groups.status` alone) that DB consensus is fully resolved AND active
      stake is at 100% before setting `groups.seller_user_id`. Confirmed via re-reading
      `storeGroup()`'s own existing "Welcome aboard" chat insert that chat participation is
      already decoupled from `group_members` (the admin who posts that message is never a
      `group_members` row) -- so the seller does NOT need a `group_members` row, a stake, or any
      `member_role` safeguard against the stake/consensus math. That safeguard concern (raised,
      then corrected, this session) was solving a problem that doesn't exist. Verified live: both
      the pass (conditions met) and the reject (422, consensus not resolved yet) cases.
    - **[DONE, pushed `8f4efa8`] Group chat**: `GroupMessageController` (new) + `Groups/Chat.vue`
      (new) + `group_messages.sender_role` (`owner`/`admin`/`seller`), **server-determined, never
      client-supplied** (so nobody can spoof the label). Admin-side messages display as
      **"Coordinator"** (owner's exact naming, 14 Oct 2026) regardless of which specific staff
      account is logged in -- "anyone from website side" can fill that role; the chat shows the
      role, not the individual. Linked from `GroupHome.vue`'s "Group Chat →" button from day one
      -- deliberately avoiding the exact "built but unreachable" mistake found with
      `Properties/Browse.vue` the same session. Verified live: owner/admin/seller roles all post
      and display correctly; a non-member is correctly rejected with 403.
    - **[DONE 15 Oct 2026, pushed `dfc4151`] Group-added questions** (distinct from item 10/11's
      broader lifecycle framework, which stays sequenced after the DB pipeline per owner: "life
      cycle questions will be added... once the whole crucial and deal breaker questions
      consensus resolution is formulated"): built exactly as specified — "it can be floated by
      any property group member or admin and we can set rule that if 75% share vote agree to
      bring that question in db, admin populates it." New `question_proposals`/
      `question_proposal_votes` tables (migration `2026_10_15_000001`); `QuestionProposalController`
      (member-or-admin floats, members vote, live stake-weighted tally re-evaluated after every
      vote against the group's own *pinned* `maq_threshold_pct`, not a hardcoded 75%);
      `AdminController::populateProposal()` creates the real group-scoped `db_questions`/
      `options` rows plus a `group_question_thresholds` snapshot only once a proposal crosses
      threshold — never self-service end-to-end, admin still executes the final step, exactly as
      specified. `Groups/QuestionProposals.vue` + `Admin/QuestionProposals.vue`, both linked from
      day one (`GroupHome.vue`'s "Propose a Question →", `GroupDetail.vue`'s "Proposals →").
      **Real bug found by live execution, not static review**: `options.description` is NOT
      NULL, not nullable as assumed — fixed to fall back to the option's own display name.
      Verified live: the full float → vote → threshold-crossed → populate lifecycle, confirming
      the new question is correctly group-scoped and visible alongside DB1-3 afterward.
    - **`option_values` personalization**: owner confirmed, do after the whole checkpoint series
      is built and pushed -- not before. No change to item 2's status.
    - **[DONE, pushed `8f4efa8`] Record-keeping**: owner requirement,
      "the records have to be kept for each stage of response: share, initial, kr1, kr2, any
      change by self at any point, share changes to, batna, maq... this is essential to check if
      things are working OK... if any complaint/grievance on website misbehaving." `vote_history`
      + the `RecordsVoteHistory` trait already existed and covered KR1/BATNA/MAQ -- two real
      gaps found and fixed: `WindowController::submit()` (48hr revisions) and
      `StakeFillController`/`AdminController` (stake changes, initial share) were writing
      nothing. All three fixed and verified live.
    - **[DONE 15 Oct 2026, pushed `dfc4151`] Discover.vue vs. Properties/Browse.vue**: see the
      updated table in "Voter Screens Built" above. Both stay, by design, not accident, and both
      are now fully real and working.
16. **[DONE 14 Oct 2026, pushed `8f4efa8`]** Three `vote_history` logging fixes --
    `WindowController.php`, `StakeFillController.php`, `AdminController.php` (the additions
    described in item 15's "Record-keeping" bullet). Verified live against real, disposable
    Postgres 16 (torn down after), then pushed together with the Checkpoint 3 build.
17. **[NEW 14 Oct 2026] Two real timing bugs found and fixed by a deliberate fact-check pass on
    Checkpoint 3, after it had already been built, verified, and reported as done.** Owner asked
    explicitly for "matter of fact check and validation so that no lie/mislead... gets ignored"
    before documenting the checkpoint as complete -- re-reading the actual code surfaced two
    real gaps the original verification pass had not happened to exercise:
    - `StakeFillController` could advance a group straight to `seller_discussion` the moment a
      stake gap closed, without checking that every DB question was resolved -- reachable
      because MAQ's exclusion sets `stake_reconciliation` after just one question resolves,
      independent of the others. A group could reach "ready for buy process" while DB2/DB3 were
      still genuinely unresolved.
    - `RecalculateConsensus`'s "all resolved" branch always parked the group at
      `stake_reconciliation`, even when stake was already exactly 100% at that moment (no gap at
      all) -- meaning nobody would ever call `StakeFillController` to advance it further, so the
      group would have sat there permanently with no path forward.
    Both fixed and re-verified live against real Postgres 16 (both the "gap closes while other
    questions are still pending" case and the "stake already 100% when the last question
    resolves" case), then pushed together with this documentation correction. Recorded here
    rather than silently folded into item 15, per the owner's explicit instruction that factual
    corrections get dealt with openly, not glossed over.
18. **[DONE 15 Oct 2026, pushed `dfc4151`] Group-added questions and the Discover/Properties
    reconciliation built** — the last two "specified but not yet built" items from item 15. Full
    detail recorded in item 15's own bullets (now updated) and the new `question_proposals`/
    `question_proposal_votes` schema entries above; recorded here as its own item, not folded
    silently into 15, matching item 17's precedent. Two real bugs caught by live execution, not
    static review, both fixed before push: `options.description` is NOT NULL (assumed nullable);
    `PropertyInterestController::store()`'s unconditional redirect to `properties.show` would
    have yanked Discover.vue's swipe flow to a different page on every successful interest
    submission. Verified against real, disposable Postgres 16 (the full proposal lifecycle, the
    new question's group-scoping, profile-preference save/validation, `discover()`'s real data
    shape) and a clean frontend build.
19. **[DONE 16 Oct 2026] Seller Listing Pipeline v2 — built, verified, pushed (`4bcc0b9`); all 3
    follow-ups now also built and verified.** Full detail in the "Seller Listing Pipeline v2"
    section above, including its own "Follow-ups" subsection. Owner answered the one genuine
    fork (category scope) at the start of this session: **"all categories now."** All three —
    (a) dynamic category-specific fields for all ~20 sub-categories, (b) real file uploads with
    size/type validation to local disk, (c) stage-escalation auto-queries — built and verified
    live against disposable Postgres, including a real bug caught and fixed in (c)'s loan-
    eligibility check (see that section for detail).
    - **[NEW 16 Oct 2026, same day] (b)'s upload mechanism revised onto a dedicated AJAX
      endpoint, and PWA basics built — both per the owner's explicit final decision** ("dedicated
      AJAX endpoint for uploads + PWA for the overall app-like experience... is finally
      decided"), reached after a direct question about why the original Inertia-bundled-upload
      choice wasn't flagged, given this site is also the mobile interface (no native app until
      the project succeeds, both iOS and Android targeted via the website itself). Full detail
      in the "Mobile strategy — PWA" section and (b)'s own updated bullet above. Verified live:
      the new upload endpoint (incl. its oversized-file rejection path) and the simplified
      `stage3Store()` against disposable Postgres; the generated service worker installing and
      reaching `activated` with zero console errors via headless Chromium.
    - **[DEPLOYED]** Also swept up in item 24's first EC2 deploy, same as above. The
      `php artisan storage:link` dependency flagged here has long since been run — re-confirmed
      during the 23 Oct 2026 deploy (`The [public/storage] link already exists.`). (Corrected
      23 Oct 2026, same stale-note class as the line above.)
20. **[DONE 18 Oct 2026] First-ever single, continuous live run of the ENTIRE consensus pipeline,
    starting from the real "Want to Invest" button on the rebuilt Property Detail page (17 Oct
    2026 build) all the way through to a real Accord Card record.** This exact chain, from this
    exact entry point, had never been exercised end-to-end before — every prior verification
    pass tested either an individual stage in isolation or the pipeline starting from an
    admin-created group, not from the real front-door UI click. Run against disposable Postgres
    16 + a real `php artisan serve` + real OTP-based registration/login (curl with cookie jars)
    + a real headless-Chromium Playwright session for the UI step specifically, all torn down
    after. Scenario: 4 real members (M1 30%/M2 30%/M3 25%/M4 15%) on one group formed from a
    real `property_interests` row created by clicking "Want to Invest" on `Properties/Show.vue`.

    **Stage-by-stage result — every stage PASSED, one real bug found and fixed along the way:**
    - **Front door (Playwright)**: real browser load of `/properties/{id}`, click "Buy Process"
      tab → "Want to Invest" → fill stake % → submit. PASS — zero console errors, real
      `property_interests` row created via the real `PropertyInterestController::store()`
      endpoint, not a raw DB write.
    - **Admin approval** (`approveInterest()`, real HTTP): PASS — group created, thresholds
      pinned (`pinThresholds()`), all 4 members' `group_members` rows inserted with correct
      stakes.
    - **KR1 voting** (`VoteController::store()`, all 4 members, real HTTP): PASS — DB2/DB3 both
      landed at 100% aligned; DB1 landed at 85% (3 of 4 members on anchor, M4 off), correctly
      short of the 90% bar, correctly NOT yet resolved.
    - **Pol.is / Doodle** (page renders): PASS — both pages render real group data, no errors.
    - **48hr self-correction window** (`WindowController::submit()`, a real revision vote):
      PASS — real round-2 revision accepted, `RecalculateConsensus` auto-dispatched and
      correctly resolved DB2/DB3 (`group_consensus.status='resolved'`, both at 100%) while
      correctly leaving DB1 open (still 85%, still short of 90%).
    - **KR2** (`triggerKr2()`): PASS — status transition clean, no crash (this is the exact
      write site flagged as a live enum-crash risk in earlier review rounds; the 2026-10-14
      enum migration confirmed still in effect).
    - **BATNA** (`triggerBatna()` fire + real per-member `batnaSubmit()` responses): PASS —
      correct `goal_assignments`/`batna_responses` rows created for the non-anchor members on
      DB1 only (the one still-open question), matching the documented question-scope rule.
    - **MAQ** (`sendMaq()` fire + real per-member `maqSubmit()` responses): PASS, via the
      full-pool-threshold-met branch (M1+M2+M3 = 85% stake-weighted aligned-or-yes, clearing the
      group's pinned 75% MAQ threshold without needing the single-tier exclusion trial). **Note:
      this run exercised the "threshold met from the full pool" branch only — the separate
      single-tier lowest-stake-objector exclusion branch was NOT separately exercised this run**
      (both branches call the same fixed code path, see bug below, but only one was driven by
      real data this time).
    - **REAL BUG FOUND AND FIXED, live, not from static review alone**:
      `VoterController::evaluateMaq()` correctly computed MAQ resolution and correctly moved
      objectors via `reserveForQuestion()`, but **never wrote anything to `group_consensus`** —
      so a question resolved via MAQ stayed `status='voting'` forever. Since
      `admitSeller()`/`StakeFillController::allQuestionsResolved()` both gate purely off
      `group_consensus.status='resolved'` counts, this silently blocked the entire downstream
      pipeline (stake reconciliation → seller_discussion → Accord Card) for **any group that
      needed BATNA/MAQ to resolve a question** — i.e. any group that didn't clear the straight
      90% bar from KR1/window alone, which is plausibly the common case, not an edge case. Only
      a question resolved purely by `RecalculateConsensus` (the 90%-anchor path) had ever
      actually reached `group_consensus.status='resolved'` before this fix, in any group, ever.
      **Fixed**: added `resolveConsensusViaMaq($groupId, $questionId, $achievedPct)` to
      `VoterController.php`, called from both success branches of `evaluateMaq()` — writes the
      same `group_consensus` row `RecalculateConsensus` would have written (anchor option as the
      resolved position, the real achieved stake-weighted % as `majority_pct`/`anchor_pct`,
      `status='resolved'`). Re-verified live after the fix, with state reset via direct SQL for
      a clean single-pass measurement: `anchor_pct=85.00`, `majority_pct=85.00`,
      `status='resolved'`, correct anchor option — exactly the expected number. **This fix is
      applied to `app/Http/Controllers/VoterController.php` and left UNCOMMITTED**, per the
      standing rule — needs the owner's explicit go-ahead to commit/push.
    - **Stake reconciliation**: PASS — once DB1 resolved via the fix above, `allQuestionsResolved()`
      correctly saw all 3 applicable questions (DB1/DB2/DB3) resolved; a real `StakeFillController`
      submission (M1 absorbing M4's excluded 15% gap, 30%→45%) correctly closed the stake gap to
      exactly 100% and correctly advanced `groups.status` to `seller_discussion`, correctly
      guarded against double-dispatch.
    - **Accord Card generation**: PASS — `GenerateAccordCard` fired automatically off the stake
      fill closing the last gap; a real `accord_records` row was created (confirmed via direct
      SQL: exactly 1 row).
    - **Seller admission** (`admitSeller()`, real HTTP): PASS — the server-side re-check (DB
      consensus fully resolved AND active stake at 100%, not trusted from `groups.status` alone)
      correctly passed, for the first time ever confirmed working via the BATNA/MAQ path
      specifically (previously only confirmed via the simpler straight-90% path).
    - **Still Open #4 re-confirmed, still real, now with direct user-facing evidence, not just a
      DB-column check**: the live Accord Card screen's own real Inertia JSON payload for this
      fully-resolved group shows `"terms":[]` — a genuinely empty array, confirmed by reading the
      actual `data-page` JSON the real page serves, not inferred. `accord_records.db1_option_id`/
      `db2_option_id`/`db3_option_id`/`valuation_option_id` are still unwritten by any code path
      (re-confirmed by re-reading `GenerateAccordCard.php`, which builds a `$terms` array used
      only for `Log::info()`, never persisted). This is the single most consequential
      confirmation from this run: a group can now walk the entire real pipeline, end to end,
      from a real UI click to a real Accord Card existing — and the one thing that record still
      cannot show its members is which DB1/DB2/DB3 options they actually agreed to. Still not
      fixed this pass, per the standing instruction to confirm (not silently fix) an already-
      documented, out-of-scope gap.

    **Final honest answer**: yes, as of the fix applied this run, a full continuous chain from
    clicking "Want to Invest" on the real Property Detail page through to a real `accord_records`
    row existing now works end-to-end, verified live. Before this run's fix, it did not —
    any group whose consensus depended on BATNA/MAQ (not the straight 90% KR1/window path) would
    have been silently stuck at `stake_reconciliation` forever, regardless of stake. The accord
    record's own DB1/DB2/DB3 content gap (Still Open #4) remains open and is now confirmed with
    direct, live, user-facing evidence rather than static code reading alone.

    Cleanup performed per the standing rule: disposable Postgres 16 database dropped and the
    service stopped; the temporary `php artisan serve` process stopped; no temporary auth-bypass
    routes were ever added this run (real OTP registration/login was used throughout, confirmed
    by `git status` showing zero route-file changes). The only uncommitted change in the repo
    after this run is the `VoterController.php` fix described above.
21. **[DONE 18 Oct 2026] The 3-stage legal document system — built, migrated, and verified
    live, closing Still Open #4 (the Accord Record's `db1/db2/db3_option_id` columns had zero
    writers).** Full build detail, the exact owner specification it was built against, the real
    bug found during live verification, and what's deliberately deferred (Aadhaar e-signature,
    blockchain hashing) are all in the new "3-Stage Legal Document System" section below.
    **[DEPLOYED]** This "Not yet committed/pushed" line was stale, predating even the first-ever
    EC2 deploy (item 24) — 5 migrations, 2 controllers, 1 trait, 3 PDF blade views, 4 Vue pages,
    and `barryvdh/laravel-dompdf` have been live since then, re-confirmed as of the 28 Oct 2026
    deploy (`laravel-dompdf` appears in that deploy's own `composer install` package-discovery
    output). (Corrected 28 Oct 2026.)
22. **[DONE 18 Oct 2026] Second full-chain re-verification — one continuous pass chaining the
    KR1→BATNA→MAQ→Accord run with the 3-stage document system, and specifically engineering the
    scenario so MAQ's single-tier exclusion-trial branch fires (not just the full-pool-threshold
    branch the first full-chain run happened to exercise).** A background fork had been asked to
    run this; it was still showing "running" after 17+ minutes with zero filesystem evidence of
    real work (no disposable Postgres process, no file changes, no CLAUDE.md update) — stalled or
    never actually running, not confirmable either way from outside it. Re-run synchronously
    instead, start to finish, no further background hand-off, against a fresh disposable
    Postgres 16 (created and torn down within this run). Scenario: 4 real members, stakes
    engineered as M1=40%/M2=30%/M3=20%/M4=10% — the exact numbers behind the "70%→77.8%"
    single-tier exclusion case documented in Still Open #15's MAQ rebuild — on DB1 only (DB2/DB3
    resolved cleanly via a straight 100% KR1 anchor vote, no BATNA/MAQ needed for them).
    - **Full stage-by-stage result, every stage real HTTP with real OTP auth (except the one UI
      step, below) — ALL PASSED**: real Playwright click on "Want to Invest" (Property Detail
      page, Buy Process tab) for M1 using a real authenticated session (cookies from a real
      `/register`→`/verify-otp` OTP login, not a bypass) → admin approval (`approveInterest`,
      auto-creates the group, pins thresholds 75%/50%) ×4 members → KR1 (DB2/DB3 100% anchor;
      DB1 70% anchor — M1+M2 on anchor `c`, M3 on `d`, M4 on `a`) → 48hr window (M1 submits,
      triggers `RecalculateConsensus`: DB2/DB3 resolve at 100%, DB1 stays open at 70%) → KR2
      (status transition clean, no crash) → BATNA (fires for M3/M4 on DB1 only, both respond
      "no") → **MAQ — full-pool check fails (70% < pinned 75% threshold); the single-tier trial
      then fires for the first time together with the `resolveConsensusViaMaq` fix: excludes
      only M4 (10%, the lowest-stake objector), trial pool 90%, aligned 70%/90% = 77.78% ≥ 75% ✓,
      min-bloc floor 70% ≥ 50% ✓ — M4 correctly moved to `reserve_list`, M3 (the larger "no"
      voter, 20%) correctly stays active, no cascading** → `group_consensus` for DB1 confirmed
      written as `status='resolved'`, `majority_pct=77.78`, matching exactly → stake
      reconciliation (M1 fills the 10% gap, 40%→50%, closing to exactly 100%) → group correctly
      advances straight to `seller_discussion` → Accord Card auto-generated, confirmed via direct
      SQL: `db1_option_id`/`db2_option_id`/`db3_option_id` all populated with the real resolved
      anchor options (DB1's via the MAQ path specifically) → seller admitted (`admitSeller`'s
      server-side re-check passed) → **Stage 1 Consensus Record**: admin generates with a real
      comment, `pdftotext` confirmed correct property/member/term/comment content, 3 members
      sign, PDF re-render confirmed via `pdftotext` showing all 3 real signer names/timestamps →
      **Stage 2 Deal Record**: seller taps `in_process`, a member taps `succeeded` with company
      registration/price/payment-terms, PDF generated immediately (`pdftotext` confirmed it
      correctly carries forward Stage 1's terms), a second `succeeded` tap correctly rejected
      (422, locked), seller + a member both sign, PDF re-render confirmed both signers (one
      `signed_as_seller=true`) → **Stage 3 Registration Record**: a member uploads a real file
      with a registration number, PDF generated immediately (`pdftotext` confirmed it correctly
      carries forward both Stage 1 and Stage 2's terms), a second upload attempt correctly
      rejected (422, locked), a member signs, PDF re-render confirmed the real signer.
    - **`regeneratePdfAfterSign` reconfirmed working across all 3 stages in this chained run**,
      not just the original isolated 3-stage-system verification — each stage's PDF, re-rendered
      after a sign, showed the correct real signer name/timestamp every time.
    - **No new bug found this pass** — both bugs fixed in the two prior verification rounds
      (`resolveConsensusViaMaq`'s missing `group_consensus` write, `regeneratePdfAfterSign`'s
      missing re-render) held correctly under the harder, previously-unexercised exclusion-trial
      path.
    - One pre-existing, unrelated-to-this-pass limitation surfaced by the minimal disposable
      seeding used for speed: the property row was inserted directly (not via the real Seller
      Listing Pipeline), so `reference_code` and seller-contact fields were never populated —
      every generated PDF correctly shows "N/A"/"-" for those fields rather than fabricating
      them. Not a code bug; a known artifact of this test's own shortcut seeding, noted for
      honesty rather than silently omitted.
    - Disposable Postgres 16 dropped and `php artisan serve` test process stopped after this run;
      `git status` confirmed clean (no new commits, no uncommitted changes) both before and after.
      The background fork from the first attempt at this task was left alone (a stop request on
      it was declined) rather than force-stopped; its outcome, if any, is unknown and unrelated
      to this synchronous result.
23. **[NEW 18 Oct 2026] MAQ exclusion methodology corrected by the owner — what's actually built
    today (the single-tier lowest-stake-objector trial described in item 15 and exercised in
    item 22) is confirmed NOT the full intended design. NOT YET REBUILT — spec recorded here,
    two open implementation questions below, before any code change.** Owner's own words, laid
    out in full:

    The process runs only as a **hypothetical trial calculation** when BATNA hasn't resolved a
    question — nobody is actually moved to reserve just from running it:
    1. Take the single lowest-stake member who voted "no" on that question. Recalculate that
       question's consensus % as (remaining aligned stake) ÷ (total stake minus that member's
       stake) — a "what if we set them aside" number only.
    2. Reaching 75% on that recalculated number is not enough by itself — the *remaining*
       (non-sidelined) members must also explicitly agree to proceed on that diluted basis for
       that specific question. If they don't agree, this candidate fails even though the math
       worked ("the above example with 20% staying with 'no' does not help consensus
       possibilities" — if the math succeeds but the remaining members don't actually agree to
       use the diluted result, nothing is resolved).
    3. Tie-break when multiple members share the same lowest stake: try them one at a time,
       ordered by whose consensus on the group's *other* questions is worst first; if still
       tied on that too, the most-recently-joined member is tried first.
    4. If no member at the lowest-stake tier produces a success, move up to the next-higher
       stake tier and repeat the same single-member trial process there, with the same
       tie-break ordering.
    5. If no tier at any stake level ever produces a success, MAQ is not viable right now —
       nobody is sidelined, nobody moves to reserve, every active member stays active. The
       group simply waits for members to change their vote, or for new stake/members to join,
       and the same trial process re-runs automatically whenever something changes.
    6. MAQ should only even be **raised to the group as a real, visible option** if this
       hypothetical trial shows a viable candidate exists somewhere (some tier where excluding
       one member reaches 75% *and* leaves remaining stake ≥50% of the original total).
       Otherwise MAQ is never surfaced — the group just continues waiting.

    **Two open questions, owner's call, before this is buildable** (asked, not yet answered as
    of this entry):
    - Is each trial always a **single-member removal** — lowest tier one-by-one, then the next
      tier one-by-one, never two-or-more members removed together in the same trial? (Read this
      way from the spec, but "iteration... to next higher share member" could in principle mean
      cumulative removal — needs explicit confirmation since it changes the algorithm.)
    - Is "all the remaining members have to agree" a literal **unanimous headcount** consent (every
      remaining member individually agrees), or is it itself stake-weighted like every other
      threshold in this engine? This would be the one place in the whole consensus engine where
      a headcount rule is deliberately different from the stake-weighted convention everywhere
      else, if that's what's meant.

    **What this replaced**: the single-tier, lowest-stake-only trial with no tier iteration, no
    remaining-member consent step, no "don't raise MAQ at all if no candidate exists" guard —
    live-working for that narrower model in items 15/20/22, now superseded by the rebuild below.

    **[DONE 18 Oct 2026, rebuilt]** Owner answered both open questions directly, after first
    rejecting a self-selection alternative that had been proposed in its place ("this approach is
    already part of KR rounds... does not anyway make[] efforts from website side to improve the
    consensus" — the website has to actively drive the resolution, not just wait for volunteers):
    - **Cumulative sidelining is allowed**, not single-member-only — add dissenters to the
      sidelined set one at a time, lowest-stake first (same tie-break order as before: worst
      consensus on the group's other questions, then most-recently-joined), stopping the moment
      the diluted threshold is reached, and never growing the set past the point where remaining
      active stake would drop below the pinned floor.
    - **Back-consent is a literal per-individual (headcount) consent, not stake-weighted** —
      owner's words: "it is not share % basis but every one individually... this is wrong
      behaviour to push change of people who are sitting and consented... you must ask and not
      force. They may in reaction leave." Every remaining (non-sidelined) active member must
      individually agree to run the question on the diluted 75% bar instead of the 90% they
      originally signed up for; a decline is never overridden, and the candidate simply stays
      unresolved (same "waiting" state as a math shortfall) rather than being forced through.

    **Built**: migration `2026_10_18_000006_create_maq_exclusion_consents_table.php` (one row
    per group/question/candidate-signature/member — the signature is the sorted, comma-joined
    sidelined-member-id list, so consents never carry over if the candidate set changes).
    `VoterController::findMaqExclusionCandidate()` (new, pure computation, no writes) builds the
    minimal cumulative sidelined set; `otherQuestionsDevianceScore()` (new) reuses the existing
    `votes.deviance_score` column for the "worst consensus on other questions" tie-break, rather
    than inventing a new scoring mechanism. `evaluateMaq()` rewritten to call the candidate
    finder and gate on full consent from every remaining member before actually reserving anyone
    or writing `group_consensus`. New `maqConsentSubmit()` endpoint (`POST
    /groups/{id}/maq/{questionId}/consent`) + route; `maq()`'s own display extended so ANY
    currently-active member (not just the original non-anchor-after-BATNA pool) sees a live
    consent prompt whenever they're a remaining member for an open exclusion candidate.
    `Groups/Maq.vue` gained the consent block (sidelined members named, live agreed-count,
    agree/decline buttons, "nobody is forced" messaging).

    **Verified live** (disposable Postgres 16, created and torn down within this build, via
    direct reflection calls against `evaluateMaq()`/`findMaqExclusionCandidate()` rather than
    full HTTP — the new logic itself was the thing under test, not the surrounding request
    plumbing, which is unchanged):
    - **Cumulative exclusion, exact worked numbers**: aligned 60% (M1 40% + M5 20%), 3 dissenters
      (M2 10%/M3 15%/M4 15%). Full pool 60% < 75% fails. Candidate finder correctly sidelines
      M2 first (lowest stake), then M3 (80% ≥ 75%, floor 75% ≥ 50% both satisfied) — and
      correctly stops there, leaving M4 (also a "no" voter, same 15% stake as M3) in the
      remaining/consenting pool rather than sidelining both tied-stake members.
    - **Consent gating, same scenario**: 1-of-3 remaining members consenting → correctly stays
      unresolved. M4 explicitly declining → correctly stays unresolved (`groups.status` stays
      `maq`, nothing forced). M4 then changing to agree + the 3rd remaining member agreeing →
      correctly resolves (`group_consensus.status='resolved'`, `majority_pct=80.00`), M2/M3
      correctly moved to `reserve_list`, **M4 correctly stays `active`** despite having voted
      "no" throughout — they were never sidelined, only asked to consent.
    - **Not-viable case**: aligned 30%, 3 dissenters whose stake can never be sidelined past the
      50% floor while reaching 75% (two can be sidelined to 53.3% remaining at 56.3% trial, a
      third would breach the floor) — candidate finder correctly returns null, nothing resolves,
      `groups.status` stays `maq` (the "MAQ raising time has not come" case).
    - **Full-pool success, unchanged**: aligned 60% + 20% MAQ-yes = 80% ≥ 75% with no exclusion
      needed at all — resolves directly as before, no consent step required (correctly, since
      nobody's stake is being set aside).
    - `npm run build` clean after the `Maq.vue` changes. Disposable Postgres dropped, service
      stopped, temp test scripts removed; `git status` confirmed only the expected files touched
      (the new migration, `VoterController.php`, `Maq.vue`, `routes/web.php`, this file).
    **[DONE 18 Oct 2026] Full HTTP/UI pass, closing the one gap above** — real `php artisan
    serve` + 5 real users registered and OTP-logged-in via the actual `/register`→`/verify-otp`
    flow (curl with per-user cookie jars for most of it, a real headless-Chromium Playwright
    session for the browser-click half), against a fresh disposable Postgres 16.
    - **Real bug found and fixed, live, not by static review**: the first real consent
      submission threw a `500` — `vote_history.response_type` is `varchar(20)`, and the new tag
      `'maq_exclusion_consent'` is 21 characters, overflowing it. Shortened to `'maq_consent'`
      (11 chars, matching the existing short-tag convention like `stake_change`/`stake_initial`).
      Re-verified clean after the fix.
    - **M1 (a remaining, aligned member with no MAQ vote of their own) GET `/groups/{id}/maq`**:
      the real Inertia page payload showed the consent block correctly — `sidelined_labels:
      ["M2","M3"]`, `trial_pct: 80`, `agreed_count: 0`, `remaining_count: 3` — confirming the
      display fix (any active member, not just the original BATNA/MAQ pool, sees a live
      candidate) works over real HTTP, not just in isolated method calls.
    - **M2 (a sidelined member) `POST .../consent`**: correctly rejected `403` — a member being
      proposed for exclusion cannot vote on their own exclusion.
    - **M1 agrees, M4 declines**: `agreed_count` stayed at 1, `group_consensus` stayed
      unresolved, `groups.status` stayed `maq` — a decline is never forced through. M4's own next
      page load correctly showed "✗ You declined this exclusion."
    - **M4 changes their mind to agree, M5 agrees**: all 3 remaining members now consenting →
      resolved live — `group_consensus.status='resolved'`, `majority_pct=80.00`,
      `groups.status` advanced to `stake_reconciliation`, M2/M3 moved to `reserve_list`, M1/M4/M5
      stayed `active`. M1's next page load correctly showed zero pending items (nothing left to
      do once resolved).
    - **Real browser pass (headless Chromium via Playwright)**: registered and OTP-logged-in as
      M4 through the actual UI (typed into the real 6-digit OTP boxes), loaded the real MAQ page,
      confirmed the rendered consent block's exact text and both members' own independent MAQ-
      vote status and the separate consent prompt appear together correctly (screenshot
      confirmed), clicked the real "AGREE" button, reloaded, and confirmed the page now showed
      "1 of 3 have agreed" and "✓ You agreed to this exclusion." Zero browser console errors.
    - Disposable Postgres dropped, `php artisan serve` stopped, all temp scripts/cookie jars
      removed. `git status` confirmed only the same 5 files touched as before this pass (the
      `response_type` fix landed in the same `VoterController.php`).
    - **[DEPLOYED]** This "Not committed/pushed" line was stale, predating even the first-ever
      EC2 deploy (item 24, same day) — the MAQ exclusion-consent rebuild has been live since
      then and is confirmed still working as of the 28 Oct 2026 deploy. (Corrected 28 Oct 2026.)
24. **[NEW 19 Oct 2026] CRITICAL — the 48hr self-correction window has never been auto-closing
    in production, found live during first-ever EC2 deploy prep this session. FIXED, not yet
    committed/pushed.** While walking the owner through their first real deploy (nothing had
    been deployed to EC2 the entire session before this), `git status` on the actual server
    surfaced a real, working `app/Console/Kernel.php` + `app/Console/Commands/{ImportKrData,
    ImportProperties}.php` that **existed only on the server, were never committed to this
    repo, and this sandbox's clone never had them** — a genuinely separate divergence from the
    "nothing deployed yet" assumption this file had carried all session. Don't assume a repo
    pull is safe without checking server-side state first — this is exactly why.
    - **The real finding, confirmed live on the actual production box, not guessed**: that
      `Kernel.php` registered `$schedule->job(new Check48hrWindow)->everyMinute()` — but this
      app's `bootstrap/app.php` (Laravel 11+/13 style) never loads `app/Console/Kernel.php` at
      all; that file's auto-discovery convention is specific to the older Laravel skeleton this
      app was never scaffolded from. Confirmed definitively on the server itself:
      `php artisan schedule:list` → *"No scheduled tasks have been defined."*, and
      `crontab -l` → *"no crontab for ubuntu"* — nothing was even calling the scheduler on a
      timer in the first place, even if the task had been registered. Net effect: **the 48hr
      self-correction window has, as far as can be determined, never once auto-closed in
      production** — every group that ever reached that stage would have sat open indefinitely
      unless someone manually intervened. `app/Jobs/Check48hrWindow.php` itself (the actual
      job logic) is real and already in this repo — only the thing that was supposed to *run*
      it on a timer was missing, and missing specifically because of the orphaned-Kernel
      mismatch above.
    - **Fixed**: `bootstrap/app.php` now registers the schedule the way this Laravel version
      actually expects, via `->withSchedule()` — `php artisan schedule:list` locally now
      correctly shows `* * * * * App\Jobs\Check48hrWindow .. Next Due: ...`. The two orphaned
      CLI commands were also recovered into the repo proper, under Laravel's standard
      `app/Console/Commands/` auto-discovery path (`php artisan list` confirms both
      `import:kr-data`/`import:properties` now register correctly) — both duplicate logic the
      real admin web UI (`DataImportController`) already runs, so they're ops-convenience CLI
      fallbacks, not load-bearing, but real work that shouldn't have been at risk of being lost.
      `npm run build` still clean (no frontend files touched).
    - **Still needed, a server config step a code deploy can't do on its own**: once this fix
      is deployed, the EC2 box's `ubuntu` crontab needs `* * * * * cd /var/www/realpro && php
      artisan schedule:run >> /dev/null 2>&1` added — without it, the now-correctly-registered
      schedule still has nothing calling it. Not yet done; deploy was paused mid-way to fix and
      document this before proceeding, per the standing rule to investigate before overwriting
      anything found on the server rather than assume a `git pull` is automatically safe.
    - **[DONE 19 Oct 2026]** Committed (`9f3932b`), pushed, and deployed live to EC2 the same
      day — the first-ever production deploy this session. The crontab entry and a Supervisor-
      managed queue worker were also set up live on the server itself (not something a code
      deploy alone could do). Live production testing straight after this deploy surfaced two
      further real findings — see item 25 below.
25. **[NEW 19 Oct 2026] Two real bugs found live, testing the just-deployed production site end
    to end as the owner walked through it personally (not a sandbox run) — both FIXED, not yet
    committed/pushed.**
    - **GroupHome.vue's PROPERTY block never recognized a group's real property.** It only ever
      checked the legacy admin-curated `property_links` table — left over from before the real
      Seller Listing Pipeline / "Want to Invest" flow existed — so every group formed the real
      way (`AdminController::approveInterest()`, which correctly sets `groups.property_id`) wrongly
      showed "No property selected yet," even though the property was genuinely attached the
      whole time. Confirmed live on the real production site: the owner registered a test user,
      submitted a real 20% interest on the real Gurgaon listing, approved it as admin, and the
      resulting group's own home page still said no property was selected. **Fixed**:
      `GroupController::show()` now falls back to the real `properties` table via
      `groups.property_id` when there's no legacy link row; `GroupHome.vue` renders it (reference
      code, city, type, price, a real "View property →" link). Verified live via real HTTP +
      a real Playwright session against disposable Postgres, reproducing the exact scenario —
      confirmed both the raw Inertia JSON payload and the rendered page now show the correct
      property instead of the empty state.
    - **Not a bug, but worth recording since it read as one during testing**: the "Pending" tag
      next to a member in the group member list is that member's own KR1 **vote status**, not a
      group-approval status — correctly showing "pending" because the group hasn't been
      permitted to start voting yet. Separately, `groups.status='forming'` after an interest is
      approved is correct, deliberate behavior: a second explicit admin action
      (`AdminController::permitGroup()`, reachable from `/admin/groups`) is required before a
      group can move to `active` and KR1 opens — this exists so admin can wait for more members
      to join (2–5 per the platform's own design) before kicking off the consensus process with
      just one. Not yet exercised this pass — the owner's live group is still sitting at
      `forming`, one member, waiting on that explicit admin "permit" action next.
    - Verified live (disposable Postgres 16, created and torn down within this pass), `npm run
      build` clean. **[DEPLOYED]** This "Not committed/pushed" line was stale, predating the
      23 Oct 2026 deploy — the `GroupHome.vue` property fallback has been live since then.
      (Corrected 28 Oct 2026.)
26. **[NEW 19 Oct 2026] Admin Panel entry point added to the Dashboard — found live during the
    owner's own production testing: an admin account logging in landed on the exact same
    member-facing `/dashboard` as any regular user, with zero indication they were an admin and
    zero link anywhere to the real admin console (`/admin/...`).** Confirmed by reading both
    `Dashboard.vue` and `AppLayout.vue` directly — neither referenced `is_admin` at all; the
    only way into any admin screen was typing the raw URL by heart, which is exactly the
    friction the owner hit. **Fixed**: `DashboardController::index()` now computes 4 live
    pending-action counts when `$user->is_admin` (pending property interests, groups needing
    permit, listings awaiting review, visit requests pending) and passes them as a new
    `adminPanel` prop; `Dashboard.vue` renders an "ADMIN PANEL" card above "Your Groups" — each
    row clickable straight to its real admin queue, plus an "Open Admin Panel →" button to
    `/admin` itself. Shown only for admin accounts; a regular member's dashboard is unchanged.
    Verified against disposable Postgres 16: `php -l` clean, all migrations ran clean, seeded
    real pending rows across all 4 categories and confirmed the direct DB counts matched
    exactly (`pending_interests=1`, `groups_needing_permit=1`, `pending_listings=2`,
    `pending_visit_requests=1`), `npm run build` clean. **[DONE 19 Oct 2026]** Committed
    (`46ac128`), pushed, and deployed live to EC2 the same day.
27. **[NEW 19 Oct 2026] A member joining a group AFTER its KR1 phase has already moved on had
    no way to ever cast a vote — a real, deeper bug than "no approve button," found tracing
    the owner's report that approving new members into an in-progress group "still missing."**
    Two compounding issues, both confirmed by reading the code, not guessed:
    - `GroupController::getNextAction()` keys purely off the group's overall `status`, never
      the individual member's own vote state. A member added via a `property_interests`
      approval after the group had already advanced past `voting` (e.g. to `goal_fired`/`kr2`/
      `batna`/`maq`) would see whatever dead-end message that stage carries (e.g. "GOAL
      Guidance sent — check WhatsApp") with zero link to cast the KR1 vote they'd never had a
      chance to cast. This is a real, supported path, not a misuse — `StakeFillController`'s
      own design explicitly allows new members to join at any point via the Property Interests
      pipeline to close a stake gap, which can happen well after KR1 has fired.
    - Worse: if that member somehow reached `/groups/{id}/vote` anyway and submitted,
      `VoteController::store()` unconditionally reset `groups.status` back to `'voting'` on
      ANY vote submission, with no check of what stage the group was actually at — this could
      have silently rewound a group's real progress and re-fired the GOAL engine a second
      time, corrupting state every other member had already moved past.
    **Fixed**: `GroupController::show()` now checks whether the current member has ever cast
    a round-1 vote; if not (and the group isn't still at `forming`), it overrides
    `next_action` to "Cast Your KR1 Vote →" regardless of the group's overall stage.
    `VoteController::store()` now only touches `groups.status`/fires the GOAL engine when the
    group is still genuinely in its initial KR1 phase (`active`/`voting`) — a late-joiner's
    catch-up vote is recorded exactly as before but no longer mutates group-wide state.
    **Verified live** (disposable Postgres 16, via direct controller calls, not guessed): a
    late-joining member on a group already at `goal_fired` correctly got "Cast Your KR1
    Vote →"; submitting it recorded their vote and left `groups.status` at `goal_fired`,
    unchanged; the normal first-vote path (fresh group, `active → voting → polis_shown →
    goal_fired`) re-confirmed unaffected. **[DONE 19 Oct 2026]** Committed (`ce4ac83`), pushed,
    and deployed live to EC2 the same day.
28. **[NEW 19 Oct 2026] A logged-in user's own identity was never shown anywhere while
    navigating the app — real gap, owner's own report: "when log in by a user and he moves on
    pages, his identity is nowhere mentioned."** Confirmed by reading `AppLayout.vue` directly
    — the sticky header shared by every page (member and admin screens alike) showed only the
    platform logo, an XP level badge, and the XP bar/badges, with zero reference to
    `auth.user.name` anywhere, even though it was already shared globally by
    `HandleInertiaRequests`. **Fixed**: added a persistent identity line directly under the
    logo on every page — "👋 {FirstName} — you're here to create value" — using the real
    logged-in user's first name. Shown for any authenticated user (member or admin); hidden on
    unauthenticated pages (Register/VerifyOtp) since `auth.user` is null there.
    **Verified live**: a real `register → OTP verify → dashboard` flow via headless Chromium
    (screenshot confirmed), showing "👋 Rajesh — you're here to create value" rendered
    correctly in the header. `npm run build` clean. **[DEPLOYED 23 Oct 2026]** Confirmed live
    on EC2 as of this session's deploy.
29. **[NEW 19 Oct 2026] Dashboard rebuilt into one merged property card per group (Option 1 of
    3 proposed), and a site-wide nav row — "Website Home" / "My Home" / "Invest" — replaced the
    Sell/Finance-agent buttons, placed inline directly below the pending-actionables content on
    every page, not as a fixed overlay.** Full detail:
    - The original "Your Actions" list and "Your Groups" list below it showed the same
      properties twice (once as an action row, once as a group card with a generic "Continue
      Quest →" button saying nothing). Owner: "not good, not smart" — asked for 3 alternatives,
      picked merging them. **Fixed**: `DashboardController::index()` now builds one `cards`
      array, one entry per property — the group's own real next action shown directly on its
      card (not a generic button), a second independent actionable on the same property (e.g.
      an accord signature needed) as a secondary line on the same card, never a duplicate card.
      `GroupController`'s `getNextAction()`/the late-joiner override were extracted into a new
      shared `app/Traits/ComputesNextAction.php` so this feed and GroupHome's own page can never
      disagree about what a given member should see for a given group.
    - Owner: "Sell a Property"/"Register as a Finance Agent"/"Browse Finance Agents" buttons on
      Dashboard are "immaterial and not required" — removed, no replacement added (a first pass
      that added a replacement "Register" button to the Finance directory was explicitly
      corrected and reverted — owner: "why are you creating finance... remove the three tabs").
      In their place: **"Website Home" (`/properties`) / "My Home" (`/dashboard`) / "Invest"**
      (routed by the member's stored `ui_flow_preference`, same rule GroupHome's own
      `browseProperties()` already used) — present on every page via `AppLayout.vue`, including
      every pending-action "portal" page (vote/BATNA/MAQ/window/etc), per the owner's own
      instruction: "the pages where he [is] to complete the pending actions... must... have
      these new tabs." First pass placed this as a `position: fixed` bottom bar; owner
      corrected again: "the three shall be just below all pending actionables" — rebuilt as an
      inline row directly under each page's own content, not floating.
    - **Real layout bug found fixing that**: placing the inline nav right after each page's
      `<slot/>` left a large empty gap on Dashboard and every portal page, because each of
      those pages' own `.screen` wrapper had `min-height: calc(100vh - 60px)` (a pre-existing
      "make short pages fill the viewport" pattern) — the nav rendered after that whole
      near-full-viewport box, not snug under the visible content. Fixed by removing that
      `min-height` from the specific pages now carrying the nav (`Dashboard.vue`,
      `GroupHome.vue`, `Vote.vue`, `Groups/Maq.vue`, `Groups/Batna.vue`,
      `SelfCorrectionWindow.vue`) — not changed site-wide, since that's the bounded set of
      pages this request actually touches.
    **Verified live** (disposable Postgres 16, real OTP register→login flow, headless Chromium,
    screenshots sent to the owner at each corrected round): the merged card layout with a
    real two-actionable property card; the nav's correct labels/destinations on Dashboard and
    on a real MAQ group's action page; the gap fix confirmed gone on both pages. `npm run build`
    clean throughout. **[DEPLOYED 23 Oct 2026]** Confirmed live on EC2 as of this session's
    deploy.
30. **[NEW 19 Oct 2026] Legal Agent flows completed — reuses the already-generic Resource
    Provider system (built 16 Oct 2026 for Finance Agent first), per the owner's own reference
    screenshots of the old RealPra legal-agent signup/profile/directory pages.** Confirmed
    first: `routes/web.php`'s resource-provider routes were already `type`-generic
    (`legal|broker|finance`), `ResourceProviderController`/`Register.vue` already had
    legal-specific service options built in (Title Verification/Documentation/Dispute
    Resolution/RERA Compliance/LLP-SPV Formation) — the backend and the registration form
    needed zero changes. The only real gap was discoverability:
    - **Admin side**: `Admin/ResourceProviders.vue`'s own nav strip had a hardcoded, always-
      active "Finance Agents" button with no way to reach the Legal queue at all except typing
      `/admin/resource-providers/legal` directly. Fixed: that button is now genuinely
      type-aware (`active` class keyed off the real `type` prop), and a real "Legal Agents"
      link was added to all 11 admin pages' nav strips (mirroring exactly how "Finance Agents"
      was already wired into each one).
    - **Public side**: added a "Register for Legal Service Provider →" button directly on
      `ResourceProviders/Directory.vue`, matching the owner's reference screenshot exactly —
      but scoped strictly to `type === 'legal'`, so it does not reappear for Finance/Broker and
      does not undo the owner's own just-made decision to leave Finance's entry points removed.
    - Deliberately not built this pass, same scope the owner's own earlier Finance build
      already deferred (Resource Providers section above): the "Agent Contact Form" query/
      consultation modal and "Fix an appointment" button shown in the reference screenshots —
      both belong to the separately-sequenced query/ticket system and visit-request flow, not
      this pass.
    **Verified live end to end** (disposable Postgres 16, real OTP register→login for both a
    registrant and an admin, headless Chromium, zero console errors at every step): a real
    legal-agent registration (company/services/areas-served/bio) saved correctly to
    `resource_providers` with `provider_type='legal'`, `status='pending'`; the new "Legal
    Agents" admin nav link correctly opened the type-aware queue; Approve correctly flipped
    status; the public `/resources/legal` directory correctly showed the approved listing
    (with the new scoped Register button); the public `/resources/legal/{id}` show page
    correctly rendered all fields. `npm run build` clean. **[DEPLOYED 23 Oct 2026]** Confirmed
    live on EC2 as of this session's deploy.
31. **[NEW 19 Oct 2026] CRITICAL — admin hit a 403 on essentially every group-scoped member
    screen, on every group, on every refresh — real root cause found and fixed, not yet
    deployed.** Owner reported "every screen on refresh or going back: 403" against
    `/groups/{id}/...` pages. Traced directly in code, not guessed: **admin is never a
    `group_members` row** (same established, deliberate design as the seller — confirmed
    elsewhere in this file) — but 9 separate `if (!$member) abort(403)` gates, in
    `GroupController::show()`, `VoteController::show()`, `WindowController::show()`,
    `PolisController::show()`/`showPositionMap()`, and `VoterController`'s `batna()`/`maq()`/
    `reserveList()`/`valuationQ()`/`purchaseVote()`/`accordCard()`, had **no admin bypass at
    all** — so any admin account clicking into any group's pages hit a hard 403 every time,
    on every group, matching "every screen" exactly. `GroupMessageController`/
    `QuestionProposalController`/`GroupDocumentController` already had the correct admin
    bypass built in (confirmed by reading each) — this gap was isolated to the other 9 read
    screens.
    - **Fixed**: added an admin bypass to all 9 GET/show gates. For `VoterController`'s 6
      screens, added a new `memberOrAdminView()` helper (admin gets a synthetic, id-less
      "viewer" row) used ONLY by the read-only screens — every submit/action method
      (`batnaSubmit`/`maqSubmit`/`maqConsentSubmit`/`valuationQSubmit`/`purchaseVoteSubmit`/
      `joinReserveList`) still uses the original strict `memberOrAbort()` unchanged, so admin
      can view any group's screens for oversight but still correctly cannot cast a vote on a
      group they don't belong to. `ComputesNextAction::resolveNextActionForMember()` updated
      to skip its late-joiner KR1-vote override when there's no real member id (admin), so
      admin doesn't wrongly see "Cast Your KR1 Vote →".
    - **Real side-effect bug caught while fixing this, not by static review**:
      `WindowController::show()` unconditionally wrote `groups.status = 'window_open'` on
      every single GET to that page — harmless for a real member's own repeat visits, but
      would have meant an admin's read-only oversight click on ANY group's 48hr-window screen
      silently forced that group's status to `window_open`, a real, unwanted side effect of
      adding the bypass. Fixed: that status write is now gated to only happen when a real
      member (not admin) is viewing.
    - **Verified live** (disposable Postgres 16, created and torn down within this fix): a
      real member, an admin, and a genuine non-member stranger all exercised directly against
      every fixed controller method. Confirmed: the real member's experience is byte-for-byte
      unchanged (including `WindowController` still correctly flipping status on their own
      visit); the admin now gets a clean response (no 403) on all 9 previously-broken
      screens; the admin's `WindowController::show()` visit correctly left `groups.status`
      at `active` (not forced to `window_open`); the admin still correctly gets a 403
      attempting `batnaSubmit` (an action, not a view); the stranger still correctly gets 403
      everywhere, confirming real access control for genuine non-members/non-admins is
      unaffected.
    - **Deliberately left unfixed, scope noted**: `GuidanceController::show()` (the per-
      question "why this option" tap-link help screen) keeps its original member-only gate —
      fixing it would require loosening `GuidanceEngine::getGuidanceForOption()`'s strictly-
      typed `string $memberId` parameter to accept null, a riskier change to a different,
      less-central screen not implicated in the reported "every screen" pattern. Flagged here
      rather than silently left out.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
32. **[NEW 19 Oct 2026] CRITICAL — full controller/security audit run proactively (owner's own
    request: "can you not run to see what are all the problems"), not waiting for the next
    production report. Found a real account-takeover path and fixed it; 2 more findings
    recorded, not yet acted on.** Read every controller in `app/Http/Controllers` plus
    `routes/web.php` looking specifically for the same CLASS of bug as item 31 (inconsistent
    access control), not just that one instance.
    - **Fixed: OTP login had zero rate limiting.** `OtpController::verify()`/`resend()` --
      this platform has no password at all; a correct 6-digit OTP IS the entire
      authentication. With no throttling, anyone who knows a registered user's phone number
      could hammer `/verify-otp` with codes until one hit within its 10-minute validity
      window and log in as that person -- a real, practical account-takeover path, not
      theoretical. Fixed: two named rate limiters in `AppServiceProvider::boot()`
      (`otp-verify`: 5/min per phone + 20/min per IP; `otp-resend`: 1/min per phone + 10/min
      per IP), applied via `throttle:otp-verify`/`throttle:otp-resend` middleware on the
      `/verify-otp` and `/resend-otp` routes. `SellerPropertyController::verifyOtpStore()`
      reuses the same `otp`/`otp_expires_at` columns but is scoped to `Auth::id()` (the
      caller's own account, already authenticated) -- not a privilege-escalation path the way
      login is, so deliberately left unthrottled rather than over-fixed.
    - **Verified live** (disposable Postgres 16 + a real `php artisan serve`, created and torn
      down within this fix): a real login with the correct OTP still succeeds on the first
      attempt; 5 wrong-OTP guesses against the same phone all correctly process (and fail,
      wrong code), the 6th-8th are correctly blocked with `429`; a 2nd `/resend-otp` call for
      the same phone within a minute is correctly blocked with `429` too.
    - **2 more findings from the same audit, not yet fixed, owner's call on priority**:
      (a) every generated legal/financial document (Consensus/Deal/Registration Record PDFs)
      and uploaded file (seller property docs, resource-provider logos) is a plain public
      `storage/app/public` URL with no login check at all -- anyone with the link, not just
      group members, can download it. Group IDs are UUIDs (not easily guessable blind), but a
      link pasted into WhatsApp/email or appearing in a server log is then wide open. (b)
      `Admin/DataImportController`'s upload handler saves files under the client-supplied
      original filename with no sanitization (path-traversal pattern) -- low real-world risk
      since it needs an already-compromised admin account and a file that passes xlsx MIME
      validation first, but worth tightening.
    - **Checked and came back clean**: every one of `AdminController`'s 45+ methods (plus
      `AccordDocumentController`/`DataImportController`) consistently gates on the same shared
      `requireAdmin()` check, no bypass found; every seller-property method verifies real
      ownership of the property it edits; `ResourceProviderController`/
      `PropertyInterestController`/`QuestionProposalController` all correctly scope to the
      logged-in user, no IDOR found; `.env` is correctly gitignored.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
33a. **[NEW 19 Oct 2026] Owner's direct challenge: "have you fixed everything including the
    pending list for every user type, his first page" — checked every user type's actual
    landing page against what it's supposed to show, not just admin's. Found and fixed 2 more
    real, confirmed gaps.**
    - **A seller admitted to a group's buy process had ZERO visibility anywhere in the app.**
      `groups.seller_user_id` is set by `admitSeller()`, but the seller is never a
      `group_members` row — Dashboard's own query only ever looked at `group_members`, so a
      seller's first page after login showed nothing about their own live deal.
      `Sell/MySell.vue` doesn't cover this either — it only tracks the seller's OWN property-
      listing submission stages (Stage 1/2/3), a completely different, earlier relationship.
      Before this fix, the only way a seller would ever discover their own deal existed was an
      admin manually sending them the group URL outside the platform. Fixed: Dashboard now
      also queries `groups.seller_user_id = this user`, builds a real card per deal with the
      correct priority action (sign Stage 1 → update/sign Stage 2 → sign Stage 3 → Open Group
      Chat once nothing is pending).
    - **Dashboard's per-member "sign this document" check only ever looked at the Stage 1
      Consensus Record** — a pending Stage 2 (Deal Record) or Stage 3 (Registration Record)
      signature silently never surfaced for ANY buyer member either, not just the seller.
      Fixed via one shared `pendingSignatureActions()` helper checking all 3 stages, used by
      both the buyer-member and the new seller-side cards so the two can never drift apart
      the way the earlier `GroupController`/`DashboardController` next-action logic once did.
    - **Also added**: a Legal/Broker/Finance provider registrant's own registration status
      (pending/approved/rejected) now shows directly on their Dashboard — same class of gap as
      admin's missing queues, just for a different user type; previously only checkable by
      navigating to their own profile page directly.
    - **Verified live** (disposable Postgres 16, created and torn down within this fix): seeded
      a seller + buyer + group with Stage 1 and Stage 2 documents generated but unsigned.
      Confirmed the seller's dashboard — previously empty — now shows a real card prioritizing
      the unsigned Consensus Record first, with the unsigned Deal Record as a secondary action;
      confirmed the buyer's dashboard now shows BOTH pending signatures (previously only
      Stage 1 was ever checked); confirmed signing both as the seller correctly collapses the
      card to "Open Group Chat →" with no pending items left. `npm run build` clean.
    - **Honest answer to "have you fixed everything"**: no — item 32's finding #3 (question
      proposals have no cross-group admin view) and the public-document-URL exposure are still
      open, both already flagged to the owner, awaiting a decision rather than silently
      shipped or silently dropped.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
33. **[NEW 19 Oct 2026] "Why are pending works not showing?" — owner's direct question,
    answered by checking the ADMIN PANEL card's own stated purpose (one-glance view of
    everything admin has pending) against what it actually covered.** It only ever queried 4
    of the app's real admin review queues. Found 2 more real ones with zero visibility there:
    - **Resource-provider registrations** (`resource_providers.status='pending'`) — confirmed
      directly relevant: the Legal Agent registration from item 30 sits in exactly this state
      and had no count anywhere on this card.
    - **Accord documents awaiting Stage 1 PDF generation** (`accord_records` rows that exist,
      meaning consensus + 100% stake both resolved, but `pdf_generated_at` still null) — a
      group can sit fully ready for its legal document and nothing tells admin to go generate
      it.
    - **Fixed**: both added to `DashboardController::index()`'s `$adminPanel` array and as two
      new clickable rows on `Dashboard.vue` (linking to the existing, already-working
      `/admin/resource-providers/legal` and `/admin/accord-documents` queues — no new pages
      needed for these two). Verified live (disposable Postgres 16): seeded one pending
      resource-provider row and one ungenerated accord-record row, confirmed the controller's
      JSON response returned `pending_providers: 1` / `pending_accord_docs: 1` exactly.
      `npm run build` clean.
    - **A 3rd, structurally different gap found in the same pass, NOT fixed — flagged rather
      than silently built or silently skipped**: group-added question proposals
      (`question_proposals.status='approved'`, waiting on `AdminController::populateProposal()`)
      have **no cross-group admin listing at all** — the only existing page
      (`AdminController::questionProposals($groupId)`) is per-group, reached only from inside
      that one group's own admin detail page. There is no way for admin to discover, from one
      screen, that ANY group across the whole platform has an approved proposal waiting to be
      populated — they'd have to check every group one by one. Fixing this properly means a
      new cross-group index page, not just adding a count to an existing one; flagged here for
      the owner's call rather than built without being asked, since it's a materially bigger
      addition than the other two.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
34. **[NEW 19 Oct 2026] First real public landing page built at `/` — this app never had one
    before (confirmed earlier, `/` rendered Register.vue directly).** Owner uploaded 3 real
    assets: the actual logo (circular "hands holding a rising city" mark, "Creating Values in
    Togetherness" tagline), a real hero banner photo (hand + green city skyline), and a
    screenshot of the old pre-rebrand "RealPra" front page as a layout reference. Same treatment
    as every other old-RealPra reference screenshot this project has used — layout/flow
    guidance only, re-skinned into this app's real dark/teal UI, not copied color-for-color.
    - **Built**: `resources/js/Pages/Landing.vue` (new) — nav (logo + wordmark, Invest/Sell/
      Services-dropdown/FAQ, Login + Get Started), a hero section using the real uploaded
      banner photo with a dark scrim for readability, a "Why invest through WeGrowTogetherr?"
      4-card section, a "Join Us" CTA, and the existing `SiteFooter.vue` reused as-is (no auth
      dependency, confirmed safe to use on a pre-login page). `routes/web.php`'s `/` now renders
      this instead of `Register` — `/login` and `/register` unchanged, confirmed only one call
      site existed for the old `home` route before changing it.
    - **Feature-card copy deliberately rewritten, not copied from the reference**: the
      reference's own 4 cards all repeated the identical filler text ("Small investment will
      turn eventually into large investment") under every heading, including under
      "Technology Advantage"/"RealPra Guarantee" — kept the 2 that map to something real
      (pooling capital, diversification) and replaced the other 2 with copy describing features
      that actually exist in this app (the structured stake-weighted consensus engine, the
      `vote_history` audit trail) rather than invented/unverifiable claims like "RealPra
      Guarantee".
    - **Assets saved to `public/images/logo.jpg` and `public/images/hero-banner.webp`** (plain
      public files, same pattern as the existing placeholder PWA icons in `public/icons/` —
      referenced directly by URL, not Vite-bundled, since they're static marketing assets, not
      user data).
    - **Verified live** (disposable Postgres 16 + a real `php artisan serve`, headless Chromium):
      zero console errors at both desktop (1280px) and mobile (390px) widths; logo/hero photo/
      feature cards/footer all render correctly; the Services dropdown opens correctly on hover;
      "Get Started" correctly navigates to the real `/register` (isolated click test, after an
      initial combined test gave a false negative from a leftover open dropdown intercepting the
      click — not a real bug, confirmed by re-testing in isolation); `/register` itself confirmed
      still rendering normally, completely unaffected by the routing change. `npm run build`
      clean.
    - **Known gap, flagged not silently fixed**: the nav's Invest/Sell/Services/FAQ links are
      hidden entirely on mobile widths (≤720px) — only the logo and Login/Get Started remain.
      No hamburger menu was built this pass; worth asking the owner whether one's wanted, given
      this app's own mobile-first PWA positioning.
    - **This is a first draft**, same review-round methodology as the Property Detail page
      mockups — real assets, but headline/subtext/feature copy and nav link choices are mine,
      not owner-dictated, and likely need correction rounds before final.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
35. **[NEW 19 Oct 2026] Full front page built out from the owner's complete 5-screenshot
    reference scroll (hero already built in item 34; this extends it with everything below).**
    Owner: "this is the total front page... build this UI, show me, then we go for build."
    Explicitly a layout-review round, not final — admin-editable content wiring is the next
    phase, per the owner's own instruction ("what text you show in UI are to editable at admin
    end").
    - **Built, with real data where it already exists**: a new `LandingController` (replacing
      the bare `Inertia::render` closure) feeds real approved+active properties into two new
      card rows ("Featured Properties"/"More Properties" — same data `PropertyController::
      browse()` already uses, not faked) and a real distinct-city list into the "New Projects
      in {city}" strip. Added sections: "Let's explore WeGrowTogetherr" (3 circles — Invest/
      Sell real, Lease dimmed/inert since it isn't built, same convention as `SiteFooter.vue`),
      "How Are We Different" (4 cards rewritten to describe this app's real mechanics — the
      consensus engine, chosen co-owners, agreed exit terms, the coordinator role — instead of
      the reference's generic phrases) + 3 buttons, a "Testimonials" section.
    - **Deliberately NOT faked, flagged instead of invented**: the reference's testimonial
      cards use the same placeholder name ("Christopher, Newport, Tennessee") 3 times with
      generic filler text — read as stock template content, not real quotes. Built the section
      shell but left it as an honest "real testimonials will appear once groups complete deals"
      placeholder rather than inventing fake reviewers.
    - **Verified live** (disposable Postgres 16, created and torn down within this build): 8
      sample properties seeded across 6 cities, confirmed both card rows and the city strip
      render real data correctly; zero console errors at 1280px. `npm run build` clean. One
      small CSS bug caught and fixed before sending the screenshot: the testimonials section's
      "Join Us" button wasn't centered like every other section's.
    - **Questions asked back to the owner, not guessed at**: the exact 7 steps for the
      reference's "Seven steps to get started" carousel (not yet built this round — proposed:
      this platform's own real flow, Register → Browse → Express Interest → Group Formed →
      Vote/Consensus → Stake Reconciliation/Seller Onboarded → Sign & Close, pending
      confirmation rather than assumed); whether the property-card rows' "Residential/
      Commercial/New/Hot Deals" sort tabs should be built now or deferred to the already-
      recorded, not-yet-built "multi-row sort bands" spec (CLAUDE.md's own earlier Front-end
      flow clarifications section) rather than building a second, competing version; whether a
      "Contact Us" footer column (phone/email/social icons, in the reference, not in the
      current 4-column `SiteFooter.vue`) should be added, and with what real contact details
      (none were invented); confirmation on the testimonials call above.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
36. **[NEW 19 Oct 2026] Full front-page correction round, owner's exact field-by-field
    feedback, plus the real admin-editable content system this whole build was waiting on.**
    Owner gave precise corrections after seeing item 35's screenshot (nav items missing, hero
    layout wrong, missing icons' theme, a whole missing section, the 7-step carousel's exact
    dictated content) and the explicit instruction: "all contents are to be written and
    editable resource in admin repository... all features shall have distinct space/location
    and independent so that they are editable/changeable by admin. build the card."
    - **Nav fixed**: added "More ▾" (left cluster, inert) and "About Us"/"What Is Unique"/"FAQ"
      (right cluster, inert) — matching the reference's exact left-to-right ordering.
    - **Hero rebuilt**: headline corrected to the brand's own intentional spelling ("Grow
      Togetherr in Real Estate", not standard "Together"); the 2-line "A new world of
      investment" subtext removed entirely (not reworded); "Learn More About Co-Investing"
      restyled as a squarish bordered button; "Get Started" moved from left to right side,
      now sitting with a new rounded-corner "Invest" button and the previously-missing
      "Innovative Ways to Invest Small and Grow Big" tagline text.
    - **Why-Invest icons re-themed** to match each card's own concept (rising-arrow chart for
      "Small To Large", a cityscape for "Diversify Investments", a ballot box for "Structured
      Consensus", a lock for "Full Record-Keeping") instead of generic icons.
    - **New "Seven Steps" carousel built** with the owner's own exact dictated content for all
      7 steps (Welcome/Please Register… → … → Earn, Grow and Exit/Create values) — interactive
      Vue-state carousel with ‹/› arrows and dot indicators, verified live to actually advance
      step-to-step. No real stair-climbing photo was supplied for this component specifically,
      so a placeholder graphic icon sits in its place — flagged, not silently assumed.
    - **New "Income/Growth/Services" 3-box section added** (previously missing entirely) —
      "Properties with Supplementing Income"/"Properties with Growth Potential" (each with an
      Invest button) and "WeGrowTogetherr Services" (with a real Services ▾ dropdown to the
      Legal/Finance/Broker directories).
    - **Testimonials rebuilt to the owner's exact 5-layer card spec** (photo/name+location →
      star rating → testimonial heading → body text → "Continue Reading" toggle) — built as a
      genuinely empty state with zero testimonials seeded (same honest-content stance as
      before), now backed by a real table admin can add to.
    - **THE BIG PIECE: a real admin-editable content system**, not hardcoded Vue text anywhere
      on this page. Built:
      - `landing_content_blocks` (migration `2026_10_19_000001`) — a generic (section,
        block_key) → value store, chosen over a column-per-string table specifically because
        this page has ~50 independent editable strings and a dedicated-column design would need
        a new migration every time a section gained a field. Seeded with every string above in
        the same migration (first-draft + the owner's own exact dictated carousel/box copy).
      - `landing_testimonials` — a real repeating-record table (reviewer name/location/photo
        URL/rating/heading/body), deliberately separate from the flat key-value store since
        testimonials are genuinely repeating records, not static copy. Seeded with zero rows.
      - `LandingController::index()` now reads active content_blocks grouped into
        `content[section][block_key]` plus active testimonials, alongside the existing real
        properties/cities.
      - `Admin/LandingContentController.php` (new) — `index()` (grouped edit screen),
        `update()` (bulk-saves every block's value/visibility in one request, matching a normal
        settings-page save pattern), plus full testimonial CRUD
        (store/update/destroy).
      - `Admin/LandingContent.vue` (new) — one editable row per content block, grouped exactly
        by the real page's own section layout (hero/why-invest/seven-steps/income-growth-
        services/how-different/testimonials-heading), each with its own "Show" toggle to hide a
        block from the live page without deleting it; a separate testimonials manager
        (add/edit/delete, 5 fields matching the card's own 5 layers). Wired into all 11 admin
        pages' nav strips as "Front Page" (`/admin/landing-content`), same discipline as every
        other admin screen this project has built.
    - **Verified live, end to end** (disposable Postgres 16, created and torn down within this
      build): migration ran clean, seeded exactly 57 content blocks; confirmed via direct
      controller calls (not guessed) that `Admin/LandingContentController::index()` returns the
      correct grouped sections and the real testimonial count; **the actual round-trip that
      matters** — edited one block's value via the real `update()` controller call, confirmed
      the database changed, then confirmed the live public front page (`curl` against the real
      running `php artisan serve`) immediately rendered the new text — proving the
      admin-editable system genuinely works, not just that the two halves separately compile.
      Reverted the test edit afterward. The 7-step carousel's arrow-click was also verified via
      a real headless-Chromium click, confirmed advancing from Step 1 to Step 2 with the
      correct new sub-line/caption and dot indicator. Zero console errors throughout.
      `npm run build` clean.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
37. **[NEW 19 Oct 2026] Second front-page correction round — taller property cards, testimonials
    rendered as genuinely distinct blocks, why-invest cards 3/4 reverted to the original
    reference concepts with a "Learn More" link on all 4, and real filter/sort wiring from every
    landing-page button into `/properties`, per the owner's own itemized link-mapping table.**
    - **Property cards made taller** (`.prop-photo` 110px → 180px), compensated against the
      rest of the page rather than changing every section. **Real bug caught while doing this,
      not by static review**: the original card used a fragile negative-margin overlay trick
      (badge positioned via `top: -110px`, body pulled up via `margin-top: -90px`) to make the
      location/price text sit over the lower part of the photo — recalculating those offsets
      for the new height produced a genuinely broken layout (the city name overlapping the
      house/building icon), confirmed via screenshot before it was caught. Fixed properly:
      `.prop-photo` is now `position: relative` with the badge truly `position: absolute`
      inside it, and `.prop-body` is normal document flow below the photo — no more offset
      arithmetic to keep in sync if the photo height ever changes again.
    - **A trailing "Go to Featured Properties" tile** added at the end of the Featured
      Properties row (a 5th, dashed-border tile with an arrow, same row, not a separate button
      below it), linking to the real `voting_started` filter below.
    - **Testimonials rendered as genuinely distinct blocks.** Owner's exact report: "Testimonials
      are the blocks (not one as shown)" — confirmed the real cause: `.testimonial-grid` was a
      3-column CSS grid, so with only 1–2 real testimonials seeded, the card(s) sat flush left
      with large dead space to the right, reading as "one" rather than distinct cards. Fixed:
      switched to a centered `flex-wrap` layout with a fixed 340px card width — verified live
      with 1 testimonial (renders as one clearly bounded, centered block) and 2 testimonials
      (renders as two separate, centered blocks with a gap between them, not stretched edge to
      edge).
    - **Why-invest cards 3 and 4 reverted** from this session's own earlier, unilateral rewrite
      ("Structured Consensus"/"Full Record-Keeping") back to the original reference's own 4
      concepts, renamed to this brand — confirmed by the owner's own link-mapping table, which
      named "Technological Advantage" and the brand's own "Guarantee" concept by their original
      names with real destinations. Card 3 is now "Technological Advantage" (💻, re-pointed at
      what's actually real: the software-driven consensus engine + its full audit trail), card
      4 is "WeGrowTogetherr Guarantee" (🛡️, re-pointed at what's actually real: admin review
      before any listing goes live, exit/distress terms agreed upfront). **All 4** why-invest
      cards gained their own admin-editable "Learn More" label + a real/inert destination per
      the owner's table: card 1 (Small to Large) → `/properties`; cards 2–4 (Diversify
      Investments → the not-yet-built "Part Sell"/Divest-Part-of-a-Property mechanism;
      Technological Advantage and WeGrowTogetherr Guarantee → FAQ) are honest dimmed/inert
      placeholders, since none of those 3 destinations exist yet — same convention as
      `SiteFooter.vue`'s own "keep the tab, no build yet" items, never a fake link.
    - **Real filter/sort support added to `PropertyController::browse()`** (previously took no
      `Request` at all) — 3 filters, each matching one of the owner's table rows exactly:
      - `?filter=voting_started&sort=bid_desc` — properties where a real `groups` row exists
        with `property_id` set and `status NOT IN ('forming','active')` (i.e. a group genuinely
        exists and has moved past initial formation), sorted by `total_bid_pct` descending
        (highest-participated first, per the owner's own stated order).
      - `?filter=on_lease` — `property_status = 'on_lease'` ("Properties With Supplementing
        Income").
      - `?filter=near_possession` — `possession_date` between now and +1 year, not yet
        possessed ("Properties With Growth Potential").
      Each returns a `filterLabel` string, now displayed as a real chip (with a "✕ Clear" link
      back to the unfiltered list) on `Properties/Browse.vue` — previously that page had zero
      filter-label display or query-param awareness at all.
    - **Every relevant landing-page button now routes to one of these real filtered URLs**
      instead of a plain `/properties`: the "Let's explore" section's "Buy a Property", the
      How-Are-We-Different section's "Buy and Invest", and the Income/Growth/Services row's two
      "Invest" buttons (box 1 → `on_lease`, box 2 → `near_possession`). The Services ▾ dropdown
      (box 3) needed no change — already correctly wired per the owner's own table.
    - **Verified live** (disposable Postgres 16, created and torn down within this round): all 3
      filters hit via real authenticated Inertia HTTP requests (real OTP register→login, not a
      bypass) against 6 seeded properties across 5 cities plus one real `groups` row at the
      `batna` stage — each filter returned exactly the expected property set and `filterLabel`,
      confirmed against direct SQL expectations. Screenshot-verified (headless Chromium, zero
      console errors) the taller property cards with no overlap, the why-invest cards' correct
      names/icons/Learn-More links (active for card 1, dimmed for 2–4), and the testimonial
      block layout at both 1 and 2 real testimonials. A standalone click test (unauthenticated
      browser) confirmed clicking "Buy a Property" correctly triggers a real navigation
      (redirected to `/login`, the expected behavior for a logged-out visitor hitting an
      auth-gated route) — proving the button's `router.visit()` wiring itself is correct,
      independent of the already-confirmed backend filter logic. **One real test-harness
      artifact encountered and resolved, not a product bug**: an end-to-end script that chained
      a fresh OTP registration/login with many further clicks in one browser session was
      unreliable (Vue's per-keystroke auto-focus-advance in the 6-box OTP input raced with
      Playwright's `.fill()`/rapid `.click()+.type()` calls); slowing the per-box interaction
      down (click, type, wait) made login succeed reliably in isolation, and a separate,
      minimal single-click reproduction confirmed the actual button/routing code was never the
      problem.
    - `npm run build` clean throughout. **[DEPLOYED 23 Oct 2026]** Committed to `origin/main`
      and confirmed live on EC2 as of this session's deploy.
38. **[NEW 20 Oct 2026] Legal Agent directory/profile rebuilt to match the owner's re-uploaded
    reference screenshots exactly — the 19 Oct Legal build (item 30) only added discoverability
    (nav links), never actually fixed the card/profile layout or the "Query/Consultation"/"Fix
    an appointment" buttons, both explicitly deferred in that same build as belonging to the
    separately-sequenced query/ticket system. Owner's direct instruction this round: "contact
    form... appointment form is also submitted in screen shot, which also is to be made. same
    be built."** Scoped narrowly to a direct provider-contact capture, NOT the bigger staff-
    routed query/ticket system described separately in CLAUDE.md's front-end clarifications
    (that one needs real Legal/Property/Finance staff accounts/roles that don't exist in this
    app yet).
    - **2 new fields on `resource_providers`** (migration `2026_10_20_000001`): `contact_name`
      (the individual "Name" shown separately from the company/practice name) and `sub_type`
      (the "Attorney"/"Law Company" pill badge under the photo — free-form per `provider_type`,
      not a fixed enum, since the options differ: legal gets Attorney/Law Company, finance
      Individual Advisor/Finance Company, broker Individual Agent/Brokerage Firm). Both added
      to `Register.vue`/`ResourceProviderController`'s register/update validation+insert.
    - **2 new tables**: `resource_provider_queries` (the "Query/Consultation" — Book
      Consultation modal: full_name/email/mobile/service/query_text, status
      pending→answered) and `resource_provider_appointments` (the "Fix an appointment" —
      Appointment Form modal: full_name/email/requested_date/requested_time/
      meeting_place_type(property_project/other_place/agent_office)/meeting_place_detail/
      google_location_url/query_text, status pending→confirmed/declined). Both `user_id`
      nullable — **deliberately public, not auth-gated**: the directory/show pages themselves
      are already public (pre-existing), and the reference forms ask for name/email/mobile from
      scratch rather than assuming a logged-in session, since a visitor browsing the directory
      may not have a platform account at all yet. **Real bug caught by live testing, not static
      review**: the two new submit routes were first placed inside the `auth` middleware group
      by mistake, which would have forced login before submitting either form — directly
      contradicting the reference's own blank-field forms; moved to the public route section
      alongside `directory()`/`show()`. `Auth::id()` is captured when the submitter happens to
      be logged in, never required.
    - **`Directory.vue` card rebuilt** to match the reference exactly: circular photo + the new
      `sub_type` pill badge beneath it; labeled Name/Mobile/E-Mail/WhatsApp rows; a social-icon
      row (reads real `social_links` JSON, dimmed/inert per-icon when that platform isn't set —
      honest, not fabricated, since the registration form never actually collects social links
      yet, a known gap flagged below); a "Field of Operations / Specialisations" bulleted list
      (reuses the existing `services` JSON array, already correctly populated); 3 action
      buttons — "More About Us" (existing, → Show page), "Query / Consultation" (opens the new
      Book Consultation modal inline), "Fix an appointment" (opens the new Appointment Form
      modal inline).
    - **`Show.vue` rebuilt** into the reference's side-by-side single-profile layout: circular
      photo + sub_type badge on the left; company name/field_of_service + 2 "dropdown-look"
      specialization boxes (display-only, not real selects — there's nothing for a visitor to
      choose there, just matching the reference's visual) + Contact Us/Fix-an-appointment
      buttons on the right; bio paragraph; full services chip list; "Our {sub_type}" (inert —
      the reference shows this as a label, not a clear link destination) + "Visit Our Site"
      (real, existing `website` link); "WE SERVE IN" area tags; a contact-details grid at the
      bottom. "Contact Us" opens the same Book Consultation modal as Directory's own button.
    - **2 new shared Vue components** — `Components/ProviderQueryModal.vue` (Book Consultation:
      Name/Email/Mobile/service dropdown/query textarea/Submit, shows the real flash
      acknowledgment "Thanks, your query has been received" per the query-system's own spec
      language) and `Components/ProviderAppointmentModal.vue` (Appointment Form: Name/Email/
      date+time pickers/a 3-way Meeting Place selector — Property Project No / Any other place
      / Agent Office, each mapping to the real `meeting_place_type` enum, with a detail input
      shown only for the two options that need one/Google-location URL paste/query textarea/
      Submit) — used identically from both Directory and Show pages so the two can never drift
      apart.
    - **Admin visibility added**, consistent with this project's standing convention that
      captured data is never left with nothing to surface it: `AdminController::
      resourceProviderQueries()` (cross-type, pending-first, new `Admin/
      ResourceProviderQueries.vue` page) plus `markQueryAnswered()`/
      `respondProviderAppointment()` (confirm/decline). Wired into all 12 admin pages' nav
      strips as "Provider Queries", deliberately not repeating this project's "built but
      unreachable" mistake. **Deliberately minimal, stated plainly**: this is submission
      visibility + a status flip, not a richer appointment-rescheduling/counter-propose
      workflow (that exists for property visit requests, `property_visit_requests`, but wasn't
      asked for here) — not built, flagged rather than silently added.
    - **Verified live** (disposable Postgres 16, created and torn down within this build): new
      migration ran clean; a real legal-agent registration correctly saved `sub_type`/
      `contact_name`; 2 approved providers seeded and directory-screenshot-confirmed matching
      the reference card layout; **both new forms submitted successfully as a genuinely
      anonymous, logged-out visitor** (confirmed via direct SQL: the anonymous submission's
      `user_id` is `NULL`, a separate logged-in submission's `user_id` is the real user id) —
      this is what caught the auth-middleware placement bug above; the admin page correctly
      listed both submissions pending-first, and `Mark Answered`/`Confirm` actions correctly
      flipped their status; the Show page's "Contact Us" button correctly opens the same Book
      Consultation modal. Screenshots confirmed the Directory, both modals (showing the real
      "Thanks, your query has been received" flash from the prior submission), and the Show
      page all visually match the reference's intent. `npm run build` clean throughout.
    - **Known gaps, flagged not silently built further**: registration still never collects
      `social_links`, so the directory card's social icons stay honestly inert for every
      provider until that's added to `Register.vue`'s own form (not asked for this round); "Our
      {sub_type}" on the Show page has no real destination (reference shows it as a styled
      label, not clearly a link) — left inert rather than guessed at; the broader staff-routed
      query/ticket system (Legal/Property/Finance staff drafting responses, admin approval
      before it reaches the query-seeker) remains separately deferred, same as before this
      build — this pass only closes the direct provider-contact-form gap the screenshots
      showed.
    - **[CORRECTED same day, 20 Oct 2026] Book Consultation / Appointment Form converted from
      in-page modals to real, distinct pages — owner's direct instruction, after seeing the
      modal build above: "Book consultaion and appoint form were to come out distinctly. at
      clear portion or new page with return migration taps."** The two modal overlay
      components built earlier the same day were the wrong UX pattern — rebuilt as standalone
      Inertia pages instead, matching the back-link/navigation convention already used
      everywhere else in this app (Directory → Show → etc.), not a floating layer on top of
      another screen.
      - New GET routes `/resources/{type}/{id}/query` and `/resources/{type}/{id}/appointment`
        (`ResourceProviderController::queryShow()`/`appointmentShow()`, both public, same
        approved-provider lookup/404 guard as `show()`) render two new pages —
        `resources/js/Pages/ResourceProviders/Query.vue` and `Appointment.vue` — each with its
        own "← {provider name}" back link returning to that provider's real Show page. The
        existing POST routes/`storeQuery()`/`storeAppointment()` handlers are unchanged; only
        the UI surface moved.
      - `Directory.vue`'s and `Show.vue`'s "Query / Consultation"/"Fix an appointment" (and
        "Contact Us") buttons now `router.visit()` straight to these new pages instead of
        toggling a modal ref. `ProviderQueryModal.vue`/`ProviderAppointmentModal.vue` (never
        committed to git) were deleted outright once confirmed, by grep, that nothing still
        referenced them.
      - **Verified live** (fresh disposable Postgres 16, created and torn down within this
        correction, real `php artisan serve` + headless Chromium): both new GET routes return
        `200`; a full click-through (Directory → Query page → submit → back-link correctly
        returns to Show → Fix an appointment → submit → back-link correctly returns to Show
        again) confirmed via direct SQL that both submissions landed correctly
        (`resource_provider_queries`/`resource_provider_appointments`, matching the same
        anonymous-`user_id`-is-NULL behavior already verified in the modal build). An isolated,
        direct-navigation screenshot of the Appointment page independently confirmed the real
        page renders correctly (back link, Name/Email row, date/time row, the 3-way Meeting
        Place selector, Google Location field, Submit) — the combined click-through script's own
        screenshot briefly mis-captured a pre-navigation frame (the same Inertia-timing artifact
        noted elsewhere in this file), not a real defect; the isolated screenshot and the direct
        SQL confirmation both independently rule that out. `php -l`/`npm run build` both clean.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
39. **[NEW 22 Oct 2026] Four pieces built from the owner's full instruction batch (FAQ content
    + spec, Sell pages 1-3 remade against re-uploaded old-RealPra references, Finance Agent
    pages, Broker/Agent pages) — delivered after the owner's explicit "all instructions...
    have been given... proceed to develop all above" signal. **[DEPLOYED 23 Oct 2026]**

    **(a) FAQ system — fully new, built from the owner's own `FAQ_Content.xlsx` + written
    spec** (also handed over as `Instruct_Claude_22Oct26.docx`, word-for-word the same text).
    Spec: 6 main fields (General/Property Related/Finance/Legal/What is Unique/Miscellaneous),
    each with its own question listing; a question's content is 1+ paragraphs shown one "page"
    at a time behind a "...more..." tab, ending in a "...back to {field}..." tab; a question can
    carry up to 2 cross-cutting tags that append it to the END of another field's own listing
    too (without leaving its home field); the tag "Why WeGrowTogetherr" has no main field of its
    own — it's what the top-nav "WHAT IS UNIQUE" bar item pulls together, landing on the exact
    same `/faq/what-is-unique` page as that field's own hub tile (no separate page needed, since
    the source file always uses "Why WeGrowTogetherr" as this one field's own tag-synonym, never
    a literal "What is Unique" tag).
    - Parsed the real xlsx directly (not guessed): 23 real questions, 84 content paragraphs,
      grouped correctly by "new row in col B starts a question, blank col B continues it."
      Normalized real source inconsistencies found during parsing (trailing spaces on
      `General `/`Finance `, `Property Queries` → `Property Related`, `legal` → `Legal`,
      the template's own leftover example row filed under General) — all flagged to the owner
      during the gather-inputs phase, now resolved via this normalization rather than left as
      live-site typos.
    - **New tables**: `faq_questions` (main_field, question, home_sequence, `secondary_tags`
      JSON — up to 2 cross-tags, confirmed real after finding 2 rows in the source that
      genuinely carry both a col-F and a col-G tag simultaneously — is_active) and
      `faq_answer_blocks` (one row per paragraph, ordered by `position`). Migration
      `2026_10_22_000001_create_faq_tables.php` seeds itself in the same `up()` (same
      convention as `landing_content_blocks`) via the new `FaqContentSeeder`, reading the parsed
      data from `database/data/faq_content_data.php` — so a plain `php artisan migrate` on
      deploy leaves the FAQ fully populated, no separate manual seed step.
    - **`FaqController`** (new) — `index()` (6-tile hub with live per-field counts),
      `field($slug)` (home questions by sequence + appended cross-tagged questions, the append-
      match tag being the field's own name for 5 of the 6 fields and "Why WeGrowTogetherr" for
      "What is Unique" specifically), `show($field, $questionId)` (one content page at a time,
      `?page=N` query param, computes `isLast` for the tab choice). New public routes
      `/faq`, `/faq/{field}`, `/faq/{field}/{questionId}` (same public placement as the
      resource-provider directory, reachable pre-login).
    - **Vue pages**: `Faq/Index.vue`, `Faq/Field.vue`, `Faq/Question.vue` (new) — dark-UI
      consistent, back-links and more/end tabs matching the spec's own navigation language
      exactly ("...more...", "...back to {field}...", "...back to FAQ...").
    - **Wired from day one**: `Landing.vue`'s previously-inert "What Is Unique"/"FAQ" top-nav
      links now route to `/faq/what-is-unique`/`/faq`; the why-invest section's cards 3/4
      "Learn More" links (previously inert, flagged as "also not yet built") now point to `/faq`
      too; `SiteFooter.vue`'s "Learning Centre"/"FAQs" links (previously inert) now both point to
      `/faq`.
    - **Verified live** (disposable Postgres 16, created and torn down within this build, real
      `php artisan serve` + headless Chromium, zero console errors throughout): migration ran
      clean, seeded exactly 23 questions / 84 blocks, matching the parsed source exactly; hub
      tile counts confirmed correct (General 14, Property Related 1, Finance 3, Legal 1, What is
      Unique 3, Miscellaneous 1); `/faq/general` confirmed showing 16 rows — 14 home + exactly
      the 2 real cross-tagged rows found in the source (one from Finance, one from What is
      Unique) — both via direct navigation and via a real click from the hub tile; a full
      8-block question ("How Does WeGrowTogetherr Work: Seven Steps To Co-Invest") paged
      correctly through all 8 "...more..." taps before showing "...back to General..." at the
      end, and that tab correctly returned to the field listing; `/faq/what-is-unique` confirmed
      showing exactly 9 rows (3 home + 6 cross-tagged by "Why WeGrowTogetherr"), matching the
      source data exactly. `npm run build` clean.
    - **Not built this pass, not asked for**: an admin content-editing screen for FAQ text (the
      owner's instructions were about the navigation/data structure itself, not an admin CMS for
      it — flagged as a reasonable future follow-up, same precedent as `landing_content_blocks`,
      not built unprompted).

    **(b) Seller Listing ("Sell") pages 1-3 — real gaps found and closed, re-checked against
    freshly re-uploaded old-RealPra reference screenshots after the owner reported "the seller
    pages are not well made... required to be remade."** Checked the real schema + the real
    `Stage1/2/3.vue` forms + `SellerPropertyController`'s own `validate()`/update lists first
    (not guessed) before changing anything — most of the reference's fields were already real,
    working columns; the genuine findings:
    - **Real, confirmed bug, not a missing-schema issue**: `year_built` and `property_condition`
      were already validated AND already written by `stage2Store()` — but **never once appeared
      in `Stage2.vue`'s own form**, so neither field could ever actually be set by a real
      seller. Same deeper gap for the entire Lease sub-section (`lease_rent_per_month`,
      `security_deposit`, `lease_total_years`, `tenant_name`, `lease_from_date`/`lease_to_date`,
      `lease_renewal_provision`, `rent_increase_on_renewal_pct`, `lease_special_notes`) and the
      entire Construction sub-section (`construction_start_date`, `expected_completion_date`,
      `construction_progress_pct`, `delay_possible`) — all real, pre-existing columns on
      `properties`, none of them ever in `stage2Store()`'s `validate()`/`$request->only([...])`
      lists OR in the Vue form at all. A seller on-lease or under-construction property could
      never have captured any of this data through the real form, despite the columns existing
      since the original Seller Pipeline v2 build.
    - **Genuinely new fields, migration `2026_10_22_000002_add_sell_flow_gap_fields_to_
      properties.php`**: `project_name`/`builder_name`/`locality` (Stage 1 — the reference's
      Property Name/Builder Name/Locality fields had no equivalent at all, distinct from the
      free-text `property_address`); `google_maps_url` (Stage 2's "Select location on map" —
      built as a pasted map-link field, the same honest-capture convention already used by the
      Finance-Agent Appointment Form's own "Insert Google Location" field, not a real
      interactive map widget, since no maps API/budget decision has been made for this app);
      `lease_escalation_terms` (the lease renewal-rate-vs-negotiate-vs-unlikely categorical
      choice, distinct from the existing numeric `rent_increase_on_renewal_pct`);
      `construction_phase`/`construction_period_text`; `has_dispute_or_court_case`/
      `dispute_case_details` (no column existed for "Cases related to property" at all);
      `minimum_price_lacs` (kept `expected_price_lacs` as-is for "Target Price" since
      `PropertyController::financials()` and others already depend on that exact column name —
      only added the separate Minimum figure the reference also asks for);
      `min_lease_potential_price_lacs`/`max_lease_potential_price_lacs`; `area_circle_rate_lacs`;
      `signing_of_sale_agreement`/`signing_of_registry_office`; `other_possible_usage`
      ("Other Information" in Stage 3 — distinct from the existing `property_categories`/
      `property_sub_type`, which describe what the property IS, not an alternate use); and
      `alternate_options_interest` (the reference's "Realpra other role" / "Want RealPra to keep
      options open other than sell" selector).
    - **`SellerPropertyController::stage1Store()`/`stage2Store()`/`stage3Store()` updated** to
      validate and persist all of the above — the genuinely-new fields AND the pre-existing-
      but-never-collected lease/construction columns, in one pass.
    - **`Stage1.vue`** gained the Property/Builder/Locality row. **`Stage2.vue`** gained: the
      map-link field; a "Cases related to property" Yes/No + detail block; Registry
      (Signing of Sale Agreement/Registry Office); Price's Minimum/Target/Area-circle-rate trio;
      a Lease sub-section shown only when `property.property_status === 'on_lease'`; a
      Construction sub-section shown only when `=== 'under_construction'`; Year of Built/
      Property Condition rating/Other Possible Usage in the Size & General section. **Stage3.vue**
      gained the "Realpra Other Role" selector. Payment Plan/Neighbourhood/Documents/Media were
      already fully built in Stage 3 (child tables + real file-upload pipeline, confirmed by
      reading `stage3Store()` directly) — the reference shows Payment Plan in its own "Step 2,"
      but relocating it would have meant touching a different, already-correct write path for no
      real benefit; left where it already works.
    - **Deliberately not changed**: the reference's single-dropdown Category→Sub-Category
      pattern was NOT reintroduced over this app's own, already-decided-and-verified multi-tick
      `property_categories` + `category_specific_data` dynamic-fields design (Still Open #19) —
      that was a deliberate earlier owner decision ("all categories now"), not a gap to regress.
    - **Verified live** (disposable Postgres 16, real OTP register→login, real HTTP, created and
      torn down within this build): a full Stage 1→OTP→Stage 2→Stage 3 submission with every new
      field populated (including the full Lease sub-section, since the test property was marked
      `on_lease`) — confirmed via direct SQL that all 17 new columns and all previously-dead
      lease/construction columns landed exactly as submitted. `npm run build` clean.

    **(c)/(d) Finance Agent and Broker/Agent pages — found already fully built, the one real
    gap closed.** Checked first, not guessed: `ResourceProviderController`/`Register.vue`/
    `Directory.vue`/`Show.vue`/`Query.vue`/`Appointment.vue` are already fully generic
    (parameterized by `type`), built once for Legal (items 30/38) on top of the original
    Finance-first design (16 Oct 2026) — so Finance and Broker already render the *exact* same
    rebuilt directory-card/profile-page/contact-form layout as Legal, with correct per-type
    `sub_type` badges (Attorney/Law Company, Individual Advisor/Finance Company, Individual
    Agent/Brokerage Firm) and per-type `services` lists, zero new code needed for parity there.
    Two real, confirmed gaps found and fixed:
    - **Directory.vue's own register hero/button was scoped to `type === 'legal'` only**
      (a deliberate narrowing from item 38, made before Finance/Broker's own reference
      screenshots existed). The owner's newly-uploaded Finance/Broker reference screenshots show
      the same hero block ("Register for Financing service provide in RealPra" / "Register for
      Agent / Broker in RealPra") on their own directory pages — extended the hero to all 3
      types with each one's own real reference copy. This is separate from, and does not
      reverse, the still-standing Dashboard-specific decision to drop the Finance-agent
      register/browse buttons there (item 29) — that was about Dashboard, not this directory
      page.
    - **Broker had no admin discoverability at all** — "Legal Agents"/"Finance Agents" nav links
      exist on all 13 admin pages (items 30/38), but no "Broker Agents" link existed anywhere;
      the only way to reach `/admin/resource-providers/broker` was typing the URL directly, the
      exact "built but unreachable" class of mistake this project has repeatedly flagged and
      avoided elsewhere. Added to all 13 admin pages (`Admin/ResourceProviders.vue`'s own
      type-aware button variant, the other 12 via the same literal-markup batch-replace
      convention used for Legal/Finance).
    - **Verified live** (disposable Postgres 16 + real `php artisan serve` + headless Chromium):
      `/resources/finance` and `/resources/broker` both render their own correct hero title/
      button text (confirmed against the owner's exact reference wording) with zero console
      errors, `/resources/legal`'s own hero confirmed unaffected; the admin's new
      `/admin/resource-providers/broker` route confirmed returning `200` for a real logged-in
      admin session; the built JS bundles for all 13 admin pages confirmed containing the new
      "Broker Agents" string. `npm run build` clean.

    **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of this
    session's deploy. All 4 pieces verified independently; disposable Postgres dropped and
    `php artisan serve` stopped after each verification pass, `git status` confirmed only the
    expected files touched.
40. **[NEW 22 Oct 2026, same day] A real gap found in how item 39 was read, not in what was
    built — `Instruct_Claude_22Oct26.docx` has a full table of landing-page TAB-link and
    content instructions that was never extracted the first time the file was read (only its
    paragraph text was pulled, not its embedded table), so none of it had been built. The owner
    caught this directly by asking "have you done the linking on the landing page TAB links...
    described in the word file" and re-attaching the same file. Read the table in full this
    time and built everything it specifies. Recorded as its own item, not folded into 39, per
    this project's own standing precedent (items 17/18) of never glossing over a real miss.**
    - **Nav/TAB fixes**: "Invest" now scrolls to this same page's own Featured Properties
      section (`#featured-properties` anchor) instead of navigating to `/properties`; "Sell"
      now goes straight to Sell Step 1 (`/sell/new`) instead of the My-Sell listing; the
      Services dropdown (both the top-nav one and the Income/Growth/Services box's own copy)
      reordered to Brokers & Agents → Legal Agents → Finance Agent and "Brokers" renamed to
      "Brokers & Agents," matching the table's explicit stated order; "Get Started" in the nav
      bar now scrolls to the `#seven-steps` carousel section instead of going to `/register`
      (scoped to the nav bar instance specifically — the hero's own separate "Get Started" CTA
      button was left untouched, since the table only names "Top BAR").
    - **"More ▾" dropdown + 4 new provider types** — Developers, Channel Partners, Financial
      Funds, Financial Institutions, each built "same format" as Legal/Finance/Broker per the
      table's own instruction. Since `ResourceProviderController`/`Register.vue`/`Directory.vue`/
      `Show.vue`/`Query.vue`/`Appointment.vue` were already fully generic (parameterized by
      `type`), this mostly meant widening what `type` is allowed to be: `resource_providers.
      provider_type` converted from a 3-value enum/CHECK constraint to a plain validated
      `varchar(30)` (migration `2026_10_22_000003_...`) — chosen over growing the CHECK
      constraint a 2nd time, same reasoning this app already applied to `sub_type` ("free-form...
      not a fixed enum, since the options differ"); every `where('type', 'legal|broker|finance')`
      route constraint widened to include `developer|channel-partner|financial-fund|
      financial-institution`; `SERVICE_OPTIONS`/`SUB_TYPE_OPTIONS` in `Register.vue` and the
      `typeLabel` maps in `Directory.vue`/`Show.vue`/`Register.vue`/`Admin/ResourceProviders.vue`
      extended with each new type's own real options (not copy-pasted from Legal — e.g.
      Developers get Residential/Commercial Projects/Plotted Development/Redevelopment, not
      Legal's Title Verification/RERA Compliance). The "More ▾" dropdown added to `Landing.vue`'s
      nav, and a nav link for all 4 new types added to all 13 admin pages (same literal-markup
      batch-replace convention used for Broker Agents).
    - **About Us** — new `/about-us` page + `LandingController::aboutUs()`, built from the
      table's own dictated content (two founder blocks — oval photo placeholder since no real
      founder photo has been supplied yet, flagged rather than invented — + a "Want to Connect"
      contact block with a real mailto link and a Home tab), seeded into `landing_content_blocks`
      under a new `about_us` section (same admin-editable-everywhere convention as the rest of
      this page, not hardcoded Vue text). Nav's previously-inert "About Us" link now routes here.
    - **Why-invest cards 1/2/4 content + all 4 cards' Learn More links corrected** per the
      table's exact dictated copy, via an UPDATE against the existing seeded
      `landing_content_blocks` rows (not a new table): card 1 renamed "Small to Big" (Learn
      More → `/faq/finance`), card 2 renamed "Diversification" (Learn More → `/faq/what-is-
      unique`, the "Why WeGrowTogetherr" FAQ field), card 3 "Technological Advantage" kept its
      name but got the table's dictated blockchain/audit-trail copy and now deep-links to page 3
      of the real "How Does WeGrowTogetherr Work: Seven Steps To Co-Invest" FAQ question, card 4
      renamed "Better Exit Strategies" (new copy, deep-links to the real exit-strategies FAQ
      question added in item 39's FAQ build). The two deep-links are computed server-side in a
      new `LandingController::faqDeepLinks()` (looked up by the question's exact text, not
      hardcoded) since `faq_questions.id` is a generated UUID that would otherwise differ across
      environments/reseeds.
    - **Featured Properties restructured** into the table's own 4-vertical layout (Commercial /
      Residential / New / Hot Properties, one real property shown under each heading, matching
      "it is the main row heading after which the four type of Properties listing in a row") —
      new `LandingController::featuredVerticals()`, reusing the same "voting underway" +
      stake-weighted total_bid_pct logic `PropertyController::browse()`'s own `voting_started`/
      `bid_desc` filter already uses (duplicated, not shared, matching this controller's own
      already-documented decoupling from the auth-gated `PropertyController`). "View all
      properties" still goes to the same real filtered/sorted list as before.
    - **"Let's explore" Buy a Property** now also scrolls to `#featured-properties` instead of
      navigating to `/properties` (Sell a Property was already `/sell/new`, already matching the
      corrected top-bar Sell tab once that was fixed above, so no further change needed there).
    - **Verified live** (disposable Postgres 16, created and torn down within this round, real
      `php artisan serve` + headless Chromium, zero console errors throughout): all 5 migrations
      ran clean on a fresh database; the `provider_type` column confirmed converted to
      `varchar(30)`; the 8 updated/inserted `landing_content_blocks` rows confirmed holding the
      table's exact dictated text; a full real registration for the new `developer` type
      (OTP register→login, a real POST to `/resources/developer/register`) confirmed landing
      correctly in `resource_providers` with `provider_type='developer'`; the admin's new
      `/admin/resource-providers/developer` queue confirmed returning `200` for a real admin
      session; Playwright confirmed (after working around the same Inertia click-timing race
      noted elsewhere in this file, by re-checking with explicit waits) the Services dropdown's
      corrected order, the "About Us" page rendering both founder blocks and the real contact
      email, and — the two most load-bearing checks — card 1's Learn More landing exactly on
      `/faq/finance`, and card 3's/card 4's Learn More landing exactly on page 3 of the real
      Seven-Steps question and on the real exit-strategies question respectively, with the
      correct real body text confirmed on each. `npm run build` clean.
    - **[Same day, stricter re-check] Owner asked directly "have you done all the development
      of each line/work/actionable in the word file" — re-audited line by line rather than just
      re-confirming the summary above, and found 2 more real, small gaps, both fixed:**
      - Broker's `sub_type` options never included "Property Consultant" — the table's own
        correction ("the screen pages at some places use attorney but we have to write 'Property
        Consultant'") was read as already satisfied (no literal "Attorney" ever leaks into
        Broker's pages, since the system is type-keyed), but the table's intent was a real,
        selectable sub-type option, not just an absence of the wrong word. Added
        `'Property Consultant'` to `broker`'s `SUB_TYPE_OPTIONS` in `Register.vue`.
      - 3 of the 4 why-invest cards' "Learn More" deep-links explicitly ask for "a return tab to
        Home"/"back to home page screen" once the FAQ content is reached — the FAQ pages
        (`Faq/Field.vue`/`Faq/Question.vue`) had no such link at all, only a "back to field"/
        "back to FAQ" tab; since the FAQ pages are public/pre-login, `AppLayout`'s own bottom-nav
        "Website Home" button (auth-only) can't cover this for a logged-out visitor. Added a
        real "🏠 Home" tab (→ `/`) to all 3 FAQ pages (`Index`/`Field`/`Question.vue`) for
        consistency across the page family, not just the two the table named directly.
      - **Honestly flagged, not silently built or silently skipped**: the table's "'View all
        properties' shall take it to sorting properties table, screen shot attatched" line
        names a screenshot that was never actually included in this round's uploads — reused the
        existing real filtered/sorted properties list (`?filter=voting_started&sort=bid_desc`,
        already linked from "View All Properties") rather than inventing a new dedicated
        sorting-table UI from a description alone. This is the one line from the table not built
        to a confirmed, seen spec; everything else was.
      - **Verified live** (disposable Postgres 16, created and torn down within this round, real
        `php artisan serve` + headless Chromium): the Home tab confirmed present and correctly
        navigating to `/` on both `Faq/Field.vue` and `Faq/Question.vue`; `Property Consultant`
        confirmed present in the built `Register-*.js` bundle. `npm run build` clean.
    - **[Same day, owner demanded literal word-for-word compliance, not just "did you cover the
      intent"] Re-read every table cell against the actual stored copy, character by character
      — found 2 real literal mismatches (both silent paraphrases made while first building this,
      never flagged) and 1 real behavioral ambiguity, surfaced rather than guessed at.**
      - **Fixed, migration `2026_10_22_000004_...`**: card 1's text had "terms and conditions"
        where the table's own cell literally says "term and conditions" (an unasked grammar
        correction); card 3's text restructured the back half of the sentence
        ("chronologically recorded via blockchain technology") where the table's own cell
        literally says "chronologically block chain technology records" — only the one harmless
        typo fix ("non-tamper able" → "non-tamperable") was ever actually claimed as a change;
        the rest should have stayed verbatim and didn't. Both corrected to the table's exact
        wording, verified via direct SQL after a fresh migrate.
      - **Surfaced, not silently built or silently ignored — a real reading ambiguity in Card
        3's "Learn More" cell**: the table's exact words are "...Question 'How Does
        WeGrowTogetherr Work: Seven Steps To Co-Invest' > Step 3 then '...More...' > Step 5'
        then '...More...' > Step 6' with TAB back to home page screen" — read completely
        literally, this asks for a non-sequential jump (Step 3 → Step 5, skipping Step 4) and a
        "back to Home" tab appearing specifically at Step 6, not at the question's real last
        page (Step 8). What's actually built (and was built this same session, under item 40)
        is a normal sequential deep-link: lands on Step 3, then the FAQ's own generic
        "...more..." tab advances one step at a time (3→4→5→6→7→8), ending in a tab back to the
        General field listing — with a generic Home tab now also present on that same page (from
        this round's broader fix), but not specifically gating the flow at Step 6. Not changed
        further without confirming which reading is meant, since either a literal skip-step
        special case or a stated simplification are both real possibilities, not something to
        guess at silently.
      - **Also noted, not corrected since it's the source file's own inconsistency, not a build
        gap**: row 1's cell ("Residential, Commercial, New, Hot Properties") and row 20's cell
        ("Commercial, Residential, New, Hot Properties") give the 4 verticals in a different
        order from each other. Built matching row 20's order (the more detailed row describing
        the section itself) — flagged here rather than silently picked without saying so.
      - Re-confirms the one item already flagged as not built to a literal spec in the entry
        above: "View all properties... sorting properties table, screen shot attached" — no such
        screenshot was ever actually included in any upload this round; still reusing the real
        existing filtered/sorted list rather than inventing a new table UI from a description.
      - **Honest final answer to "word for word compliance, check and confirm"**: every line of
        the table is now built and verified live except the 2 items named directly above (the
        Step-3→5→6 non-sequential reading, and the sorting-table screenshot that was never
        supplied) — both are genuine open questions for the owner's call, not gaps quietly left
        unmentioned. Everything else, including the two literal-text corrections, is now
        word-for-word accurate against the source file.
    - **[Same day — owner answered both open questions directly, with a screenshot for the
      3rd]: "Step 3 to 5 to 6 as literally written, do it"; confirmed Featured Properties'
      vertical order and asked "Hot Properties" renamed "Active Co-Ownership Properties"; and
      posted the real sorting/filter page "View all properties" needs to reach. All 3 built.**
      - **Card 3's FAQ deep-link, built completely literally**: `FaqController::show()` now
        special-cases this ONE question's id (matched by exact question text, not hardcoded by
        a reseed-fragile UUID) — from page 3, "...more..." jumps straight to page 5 (skipping
        page 4); from page 5 it jumps to page 6; at page 6 there is no "more" tab at all, only
        a "...back to home..." tab (→ `/`), never reaching the question's real last page
        (page 8) or a "back to field" tab for this specific flow. Every other FAQ question, and
        this same question reached by any other path, keeps the normal sequential pagination —
        the override is keyed purely on this question's id and the current page number, not on
        referrer, so it's a property of the question's own navigation from page 3 onward, not a
        one-off landing-page-only branch.
      - **Featured Properties vertical order** — already matched the owner's confirmed order
        (Commercial, Residential, New, Hot Properties) from the original build; no change
        needed there. **Renamed** the 4th vertical's label from "Hot Properties" to "Active
        Co-Ownership Properties" in `Landing.vue`.
      - **The real sorting/filter properties page** — `Properties/Browse.vue` rebuilt from a
        bare unfiltered list into the owner's own reference screenshot: a real sidebar (Location
        checklist with search, built from the real distinct-cities query; Property Type
        checkboxes against the real `property_type` values this app actually has —
        residential/commercial/industrial/others, not force-fit to the reference's 3; a price
        range filter), a Sort By dropdown (Default/Leased Property/Lease Period Remaining/
        Price/Rent, each wired to a real column — `expected_price_lacs`, `lease_rent_per_month`,
        `lease_to_date`, `currently_on_lease`), and a grid/list view toggle. Cards rebuilt to
        match the reference's own layout (type badge, a wishlist heart icon that is honestly
        decorative/inert — no backing table, not a real feature, same "don't fabricate"
        convention as every other inert element in this app — photo overlay label, Location/
        Price row, Status, star rating, "Fraction Sold Out X%" from the real `total_bid_pct`,
        a "See Details" button). `PropertyController::browse()` extended with real `cities[]`/
        `types[]`/`price_min`/`price_max`/`sort` query params, plus 2 fields
        (`lease_rent_per_month`, `lease_to_date`) that existed on `properties` but weren't in
        the card's base data set before now.
      - **Verified live** (disposable Postgres 16, created and torn down within this round,
        real `php artisan serve` + real OTP login via curl + headless Chromium): the literal
        Step 3→5→6→Home flow confirmed exactly via real clicks (`?page=3` → `?page=5` →
        `?page=6`, correct real body text at each step, "...back to home..." tab present with
        no "more" tab left, clicking it correctly lands on `/`); the Featured Properties
        headings confirmed rendering `Commercial, Residential, New, Active Co-Ownership
        Properties`; `/properties?sort=price` (real authenticated HTTP against 3 seeded
        properties) returned them correctly ordered ₹60L→₹85L→₹120L; `/properties?
        cities[]=Pune&types[]=residential` correctly returned exactly the 1 matching property.
        `npm run build` clean.
      - **With this, the owner's own closing instruction is met**: "complete the build
        including date fields, db structure, coding, migration and live working fitness" — all
        4 migrations from today (`2026_10_22_000001` through `000004`) ran clean on a fresh
        database this round, every new field confirmed by direct SQL or a real authenticated
        HTTP round-trip, every landing-page link/content item from the owner's table confirmed
        live via Playwright, with zero console errors throughout.
    - **Committed and pushed** per the owner's own explicit "commit and push" instruction,
      together with the previously-built, still-uncommitted Legal Agent Query/Appointment pages
      from the prior session — see `session.md`'s own 22 Oct entry and the real git log for the
      exact commit hash. **[DEPLOYED 22 Oct 2026]** This batch was in fact deployed to EC2
      shortly after — item 41 below is the production bug report that surfaced right after
      that deploy, which is direct evidence this item's own code was already live at that
      point. (Corrected 23 Oct 2026: this line originally said "EC2 deploy not touched this
      round," which was already stale by the time item 41 was written just below it.)
41. **[NEW 23 Oct 2026] First post-deploy production bug report — item 40's "View all
    properties" still landed logged-out visitors on `/login`, not the real sorting page.
    FIXED, not yet committed/pushed.** Owner's own live-site screenshot + report, right after
    the 22 Oct deploy went out: `GET /properties`/`GET /properties/{id}` had been inside the
    `auth` middleware group the entire time (unchanged since Checkpoint 1, 14 Oct 2026) — item
    40's own Playwright check had actually caught this exact redirect-to-`/login` behavior and
    logged it as *expected* ("the expected behavior for a logged-out visitor hitting an
    auth-gated route"), which was the real miss: a public real-estate listing page should never
    have been gated behind login at all, the same way the FAQ/resource-provider/About Us pages
    already aren't.
    - **Fixed**: both routes moved to the public section of `routes/web.php`, alongside FAQ/
      resource-providers/About Us. Only the *actions* on a property — expressing interest
      (`POST .../interest`) and requesting a visit (`POST .../visit-request`) — stay in the
      `auth` group; browsing is now public, acting still requires login (confirmed safe:
      `PropertyController::show()` already null-guarded every `Auth::user()` call for
      `existing_interest`/`my_visit_requests`, so nothing needed to change there).
    - **Filter bar rebuilt to the owner's exact re-supplied spec**, replacing the 22 Oct
      vertical sidebar with a horizontal dropdown bar (Location / Property Type / Filter by
      price / More), matching the reference screenshot's actual layout:
      - **Location** — changed from a live distinct-city query to a fixed, curated list per the
        owner's literal instruction ("fill as All, New Delhi, Gurgaon, Noida, Mumbai") — these
        are the platform's real target markets, not derived from whatever cities happen to be
        seeded. A property in a city outside this list still shows under "All Location", just
        isn't offered as its own quick filter.
      - **Property Type** — reordered to "All, Commercial, Residential, Others" per the owner's
        exact order. The real `property_type` column still has 4 values (residential/commercial/
        industrial/others, unchanged since the 19 Oct Seller Pipeline build) — "Others" in the
        UI now matches BOTH `industrial` and `others` server-side, so an industrial listing is
        never invisible under every checkbox just because it isn't one of the 3 named UI
        categories. Flagged here rather than silently dropping industrial listings from the page.
      - **Filter by price** — unchanged dual-handle slider, moved into a dropdown panel instead
        of a static sidebar box.
      - **More** — genuinely new, built from the owner's spec: On Lease / Completion Stage /
        Completion in 1 Year / Completion > 1 Year, single-select, applies immediately on click.
        Maps to real columns: On Lease → `property_status='on_lease'`; Completion Stage →
        `property_status='under_construction'`; the two Completion-vs-1-Year options →
        `possession_date` bounded above/below `now()+1 year`, reusing the same date-range logic
        the landing page's own `near_possession` filter already uses.
    - **Verified live** (disposable Postgres 16, created and torn down within this fix, real
      `php artisan serve` + headless Chromium, zero console errors throughout): a genuinely
      unauthenticated Playwright session (no reused cookies) hit `/properties` and
      `/properties/{id}` directly and both returned the real page, not a login redirect; the
      same guest session clicked the Landing page's actual "View All Properties" button and
      landed on `/properties?filter=voting_started&sort=bid_desc` with the filter bar rendered
      — the exact click path the owner's own report described, now fixed; the Location/
      Property-Type dropdowns rendered the exact fixed lists/order from the spec; selecting
      "Others" correctly returned both a real `others`-type and a real `industrial`-type seeded
      property (2 of 4 seeded); each of the 4 "More" options returned exactly the expected
      seeded property via both a real dropdown click and direct URL/query-param hits; the price
      filter (`price_min=50&price_max=65`) correctly returned only the one matching property.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` and confirmed live on EC2 as of
      this session's deploy — `php artisan migrate:status` on the server showed every
      migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      confirmed the resulting pages serve correctly.
42. **[NEW 23 Oct 2026] Full 20-item landing-page/Sell-Lease correction batch, sent itemized
    one-by-one with an explicit "do not start till all instructions are given," then built in
    one pass once the owner confirmed all 20 were sent and asked for a full live run-through
    before any commit/push request.** Not yet committed/pushed. One clarifying question was
    asked before starting (items 8/10's "log in page popped" mechanism) — owner's answer, in
    full: a fresh page is fine (not a non-navigating modal), AND whatever the guest filled must
    still be captured even if they never log in, the same way an abandoned-cart/lead tracker
    works ("site tracker picks the mail/mobile... marketing team... chases for joining").
    - **Item 1** — hero headline `.hero-headline` font-size 38px→30px, `.hero-text` max-width
      480px→620px (not forced `nowrap`, so it still wraps gracefully rather than overflowing at
      mobile widths) — confirmed live via bounding-box height (~34px, one line, not ~70px+).
    - **Items 2/3** — nav "Invest"/"Get Started" corrected from in-page scrolls (item 40's own
      choice, now superseded) to the real Sorting Properties page (`/properties`).
      `Properties/Browse.vue` gained a persistent "← Back to Home" link to `/#why` (the
      existing "Why Invest" section anchor) per item 3's own return-path instruction.
    - **Items 4/5** — all 4 why-invest "Learn More" links now carry `?wi=<card-slug>`
      (`small-to-big`/`diversification`/`technological-advantage`/`better-exit-strategies`).
      `FaqController::field()`/`show()` read and forward it; `Faq/Field.vue` gains an extra
      "...back to Why Invest WeGrowTogetherr ({card})..." tab (→ `/#why`) alongside the
      existing "...back to FAQ..." one; `Faq/Question.vue` shows a 3-tab breadcrumb (back to
      field / back to FAQ / back to Why Invest) on **every** page of that question, not just
      the last, per the owner's literal "the bottom of any page with '..more..'" wording —
      carried forward through every "...more..." click via the same query param. The one
      question reached via card 3's own literal, previously-dictated Step-3→5→6 override
      (item 40) was deliberately NOT given the 3-tab breadcrumb — its single existing
      "back to home" tab was instead relabeled/retargeted to "back to Why Invest
      WeGrowTogetherr (Technological Advantage)" → `/#why`, preserving the exact navigation
      shape the owner dictated word-for-word last round rather than layering new tabs onto it.
    - **Item 6** — FAQ body copy `.body` 13.5px→15.5px (line-height 1.8→1.85); `Faq/Field.vue`'s
      question-list rows 13px→15px.
    - **Item 7** — `Register.vue` (also serves `/login`, same component) gained a "← Back to
      Home" link above the title.
    - **Items 8/10 — the big one: Sell/Lease Stage 1 made public, guest leads captured, a new
      Lease flow reusing the real Sell pages.**
      - `GET /sell/new` and the new `GET /lease/new` moved to the public route section
        (`routes/web.php`) — a visitor can now view and fill the entire Stage 1 form without an
        account. Only the Submit decides what happens next.
      - New migration `2026_10_23_000001_add_listing_intent_and_guest_lead_to_properties.php`
        — `properties.listing_intent` varchar(10) default `'sale'` (the Sell-vs-Lease flag,
        read by Stage 1/2/3 for heading/field differences) and `properties.is_guest_lead`
        boolean default `false`.
      - `SellerPropertyController::stage1Store()` branches on `Auth::check()`: logged in →
        unchanged original behavior (create row, fire the seller-mobile-verification OTP,
        continue straight through). Logged out → the property row is still inserted in full
        (`seller_user_id=null`, `is_guest_lead=true`) — this row already carries
        `seller_name`/`seller_email`/`seller_phone`, i.e. exactly the "mail/mobile" the owner
        wants captured even if the visitor never completes anything else — then
        `session(['pending_guest_property_id' => $id])` and a redirect to a new public gate
        page, `GET /listing/{id}/continue` → new `Sell/GuestContinue.vue` ("Thanks, {name} —
        your details are saved... For submitting your property for Sale/Lease, you may log in
        please"), with two buttons: "Log In to Continue →" (`/register`) and "← Back to Home"
        (`/`) — neither clears the session draft, so the lead is captured either way.
      - `OtpController::verify()` — right after a successful login (new or existing user,
        before the profile-setup/dashboard redirect, so resuming the actual thing the visitor
        came to do isn't blocked on an unrelated step), checks
        `session('pending_guest_property_id')`; if that row is still unclaimed
        (`seller_user_id IS NULL`), claims it (`seller_user_id = $user->id`,
        `is_guest_lead = false`), fires the real seller-mobile OTP, and redirects straight into
        `sell.verify-otp` for that property — the visitor lands exactly where they would have
        if they'd been logged in from the start, with nothing to re-type.
      - **New Lease flow** — `stage1Show(string $intent = 'sale')` renders `Sell/Stage1.vue`
        with a `listingIntent` prop; the new `/lease/new` route calls the same method with
        `'lease'` via a closure (`fn () => app(SellerPropertyController::class)
        ->stage1Show('lease')`), avoiding a second controller for what's genuinely the same
        form. `Stage1.vue`'s heading and `submit()`'s target URL (`/sell/new` vs `/lease/new`)
        both switch on this prop; a hidden `listing_intent` field rides along in the POST so
        `stage1Store()` persists it. Per item 9's "same fields except following changes":
        - (a) Heading on all 3 stages: "Sell Your Property" → "Offer Your Property for Lease"
          when `listing_intent==='lease'` (Stage2.vue/Stage3.vue read it straight off the real
          `property` prop they already receive).
        - (b) Stage 2's free-text `price_basis` input converted to a real `<select>` for both
          variants (closer to the owner's own reference screenshot), with a distinct 3-option
          set for lease ("Valuation got done" / "Basis of price of property" / "Similar
          Property on lease") vs. the existing 4-option sale set.
        - (c) Stage 3's entire Payment Plan section (and its dynamic stage-name/percent rows)
          is wrapped in `v-if="property.listing_intent !== 'lease'"` — genuinely absent from
          the rendered page for a lease listing, not just hidden by CSS.
      - New top-nav "Lease" tab (`Landing.vue`, between Sell and Services ▾) → `/lease/new`;
        "Let's explore" section's previously-inert "Lease a Property" tile now points there
        too; `SiteFooter.vue`'s "Lease Properties"/"Lease" items (previously inert/null)
        likewise now point to `/lease/new`.
      - **Verified live, full real HTTP + real browser, both paths**: (i) guest path — POST
        Stage 1 unauthenticated → confirmed via direct SQL the property row landed with
        `seller_user_id` empty, `is_guest_lead=true`, real name/phone captured; GET the
        `/listing/{id}/continue` gate → confirmed `Sell/GuestContinue` renders with the right
        props; registered + OTP-verified in the **same** session → confirmed redirected to
        `sell.verify-otp` for that exact property, and via direct SQL that `seller_user_id` now
        matches the new user and `is_guest_lead` flipped to `false`. (ii) authenticated path,
        proven unchanged — a logged-in user POSTing `/lease/new` goes straight to
        `sell.verify-otp`, no gate page, exactly as the pre-existing Sell flow always has. (iii)
        a full real-browser run (register → OTP-typed-into-the-real-boxes → Lease Stage 1 →
        seller-OTP → Stage 2 → Stage 3) confirmed in the live DOM: Stage 2's title "Offer Your
        Property for Lease — Step 2 of 3", the price-basis dropdown showing exactly the 3 lease
        options, Stage 3's title correct, and `PAYMENT PLAN` genuinely absent from Stage 3's
        rendered section list. Zero console errors throughout.
    - **Item 9's own (b)/(c) option text was independently confirmed present in the built JS
      bundle** (`grep` on `public/build/assets/Stage2-*.js` for the exact lease option string)
      as a second, build-level check alongside the DOM-level one above.
    - **Items 11/12/13** — "How Are We Different" section: "Buy and Invest" simplified from a
      pre-filtered `?filter=voting_started&sort=bid_desc` link to the plain Sorting Properties
      page (`/properties`), matching items 2/3's own un-filtered destination; "Offer to Sell
      Property" was already correctly pointed at `/sell/new` (no change needed — the button's
      destination already matched item 12, only its admin-editable label text might differ);
      "Services" converted from a dead `inert` button to a live dropdown identical to the top
      nav's (Brokers & Agents / Legal Agents / Finance Agent) — confirmed live via hover.
    - **Items 14/15** — Income/Growth boxes: "Properties with Supplementing Income"'s Invest
      button changed from the landing page's own separate `?filter=on_lease` param to
      `/properties?more=on_lease` so the real Sorting page's own "More" dropdown shows "On
      Lease" as the active selection (matching item 14's literal "more 'on Lease' option,
      sorted landing page" wording) — confirmed live both via a real dropdown click and a
      direct URL hit. "Properties with Growth Potential"'s button changed from the real
      `?filter=near_possession` condition to a plain, unfiltered `/properties` link, since item
      15's literal spec is "Location all properties, Price all range, more 'all' option" —
      flagged here as a deliberate downgrade from the previously-real near-possession filter,
      since the literal instruction asks for no filter at all; easy to restore if that reading
      turns out to be wrong. The duplicate "Client Testimonials → Join Us" item (also numbered
      15 in the owner's own list) was built separately: that one Join Us button now scrolls to
      the "Let's explore WeGrowTogetherr" section (`#explore`, a new anchor id) instead of using
      the shared `joinCta` register/dashboard destination every other Join Us button still uses.
    - **Items 16/17/18/19/20 — the full footer rewrite.** `SiteFooter.vue`'s 4 columns rebuilt
      item-by-item against the owner's own exact mapping table; items marked "shall show scroll
      options"/"hover" in the owner's own wording became real hover-dropdown menus (new
      `.footer-dropdown`/`.footer-dropdown-menu` CSS, same pattern as the top nav's own
      Services/More dropdowns) rather than a single link guessed from several listed options:
      - **Our Products**: Buy Properties → `/properties`; Sell Properties → `/sell/new`; Lease
        Properties → `/lease/new`; Agent and Brokers → `/resources/broker`; Become an Affiliate
        → dropdown (Developers/Channel Partners/Financial Funds/Financial Institutions); 
        Restructured Sale and Divest Part of a Property → both `/sell/new` per the owner's own
        literal instruction (neither has its own dedicated flow built yet — this just gives them
        a real entry point into the generic Sell flow for now).
      - **About Us**: What We Do → `/faq/what-is-unique`; Our Team → dropdown (Legal Agents/
        Brokers & Agents/Finance Agent); Our Partners → dropdown (same 4 provider types as
        Become an Affiliate).
      - **Resources**: How It Works → `/faq/general`; Portfolio Investments → `/faq/finance`;
        Learning Centre → `/faq`; Financing → `/resources/financial-fund` (that directory page
        specifically also gained a "Go to Financial Institutions →" cross-link at its own
        bottom, scoped to `type === 'financial-fund'` only, per item 19(iv)'s own instruction);
        Bring Your Own Property → dropdown, **labeled exactly as the owner's own table literally
        states** (Invest→`/properties`, Buy→`/sell/new`, Lease→`/lease/new`) — flagged here since
        pairing the label "Buy" with a Sell-flow destination reads like it could be a source
        typo (perhaps meaning "Sell"), but built to the literal wording rather than silently
        reinterpreted; Fund Partners → dropdown (Financial Funds/Financial Institutions); FAQs
        → `/faq` (already correct).
      - **Services**: Legals → `/resources/legal`; Property Loans → `/resources/finance`;
        Agent/Brokers → `/resources/broker`; Lease → `/lease/new`; Valuation →
        `/resources/finance`; Innovative Financing → `/resources/finance` (previously pointed
        at `/dashboard`).
      - **Verified live**: every dropdown's exact item set confirmed via a real Playwright
        hover (Become an Affiliate, Our Partners, Our Team, Bring Your Own Property, Fund
        Partners all returned the correct options); "What We Do" click confirmed landing on
        `/faq/what-is-unique`; the Financial-Fund directory's cross-link confirmed present and
        correctly navigating to `/resources/financial-institution`.
    - **Verified live overall** (disposable Postgres 16, created and torn down within this
      build, real `php artisan serve` + real OTP registration/login via both curl cookie jars
      and a real headless-Chromium session typing into the actual OTP boxes, zero console
      errors throughout every check): the new migration ran clean; `php -l` clean on every
      touched PHP file; `npm run build` clean (130 PWA precache entries, up from 128 — the new
      `GuestContinue.vue` page). This is the full run-through the owner explicitly asked for
      before any commit/push request.
    - **2 items flagged as literal-but-possibly-worth-a-second-look** — both resolved by the
      owner directly, same day:
      - Item 15's "more 'all' option" — owner confirmed directly: "the sorting page... results
        into listing of all properties... all selection windows means that only... scroll boxes
        are available to filter. That is how it is planned." The plain, unfiltered `/properties`
        link is correct as built; no change needed.
      - "Bring Your Own Property"'s literal 3-item Invest/Buy/Lease dropdown — owner corrected
        directly: "'bring your property' is for two purposes: Sell or Lease... hovering...
        shall show two dropdown: 'Sell' or 'Lease'." **Fixed**: rebuilt as a 2-item dropdown
        (Sell → `/sell/new`, Lease → `/lease/new`), the earlier literal 3-item version removed.
      - **Real duplicate-tab bug found and fixed during this re-verification pass, not by
        static review**: card 4's (Better Exit Strategies) single-page question showed
        "...back to General..." twice — once from `Faq/Question.vue`'s own normal nav-row
        fallback, once from the new items-4/5 breadcrumb row sitting right below it, since both
        independently render a "back to field" tab whenever a question's very first page is
        also its last. Fixed: the nav-row's plain "back to field" tab is now suppressed
        whenever `wiLabel` is present (the breadcrumb row covers it instead) — re-verified live
        that card 4 now shows exactly 3 unique tabs, card 1's multi-page question still shows
        the breadcrumb correctly alongside "...more..." on a non-last page, card 3's special
        flow is unaffected (still exactly 1 tab), and normal FAQ browsing with no `wi` param
        still shows exactly its original single "back to field" tab (the new breadcrumb
        correctly never leaks in without it).
    - **Full item-by-item re-verification run** (fresh disposable Postgres 16, real
      `php artisan serve`, real headless-Chromium Playwright, zero console errors): items 1-7,
      11-15, and the full footer dropdown set were all re-confirmed live in one consolidated
      pass after the owner's direct answers above, plus a final guest-lead-capture spot-check
      (items 8/10) confirmed still working correctly after the rebuild.
    - **[DEPLOYED 23 Oct 2026]** Committed to `origin/main` (as `e31c6f1`) and confirmed live
      on EC2 as of this session's deploy — `php artisan migrate:status` on the server showed
      every migration through `2026_10_23_000001` as `Ran`, and the deploy's own HTTP checks
      (`/faq`, `/lease/new`, `/properties` all returning real content over HTTPS) confirmed
      the resulting pages serve correctly. This item sits on top of, and does not conflict
      with, item 41's own `/properties` public-route + filter-bar-rebuild fix from earlier the
      same day — both landed in the same commit and were deployed together.
43. **[NEW 23 Oct 2026] Full EC2 deploy of everything through `e31c6f1` (items 28–42), plus a
    correction to this file's own stale per-item deploy-status lines.** Walked the owner through
    the standard sequence on the real production box (`git status` check first, discard the
    known-cosmetic `package-lock.json` diff, `git pull`, `composer install --no-dev
    --optimize-autoloader`, `php artisan migrate --force`, `npm install && npm run build`,
    `php artisan storage:link`, cache clears, `sudo supervisorctl restart realpro-worker:*`,
    nginx sanity check), verifying each step's raw pasted output before advancing — no step
    skipped, no output assumed.
    - **Real finding, not guessed**: the pre-pull `git status`/`git pull` output showed the
      server was already sitting at commit `5f787c1` — i.e. a prior deploy pass earlier in this
      same overall session had already pushed the server through everything from `46ac128`
      (item 26) up to `5f787c1` (the npm-audit-fix commit, covering items 27–40's actual code).
      This meant this file's own "Not yet deployed to EC2" / "Not yet committed/pushed" language
      scattered across items 28–41 was stale and inaccurate at the moment this deploy began —
      confirmed directly via `php artisan migrate:status` on the server (every migration through
      `2026_10_23_000001` showed `Ran`), not assumed from the git history alone. Corrected every
      one of those stale lines in this file as part of this item, per this project's own standing
      precedent (items 17/18) of never leaving a known factual inaccuracy sit uncorrected.
    - **This deploy's own pull** (`5f787c1..e31c6f1`) brought the server the rest of the way
      current — item 42's 20-item Sell/Lease/footer batch plus the public `/properties`/
      `/lease/new`/`/faq` routes.
    - **Verified live on the real production server** (not a disposable sandbox this time):
      `composer install` clean (confirming `barryvdh/laravel-dompdf` registers correctly),
      migration ran clean, `npm run build` produced 130 PWA precache entries, `storage:link`
      correctly reported "already exists," caches cleared, the Supervisor-managed queue worker
      restarted, nginx confirmed active. Direct HTTPS checks against the real domain (via
      `--resolve` to the box's own loopback, since this sandbox has no outbound path to
      `wegrowtogetherr.com` at all): `/faq` returned real rendered HTML, `/lease/new` and
      `/properties` both returned `200` — confirming the new public Sell/Lease/browsing flow and
      the FAQ system are genuinely live for real visitors, not just present in the repo.
    - **Not touched this round**: no new migrations beyond `2026_10_23_000001` were pending: no
      code changes were made to the app itself, only this file's own status corrections above.
44. **[DONE 23 Oct 2026, pushed `8079ebf`] Two of Still Open #32's security findings closed —
    private document downloads, upload filename sanitization. No migration, no frontend
    changes.**
    - **(a) Legal/financial PDFs and seller ownership documents moved off the public disk.**
      `accord-documents/{groupId}/...` (all 3 stages' PDFs, the company-registration doc, the
      government registration-proof upload, written by `Admin\AccordDocumentController` and
      `GroupDocumentController`) and `seller-uploads/{propertyId}/documents/...` (the seller's
      own uploaded ownership/title papers, written by `SellerPropertyController`) now write to
      the **private** `local` disk (`storage/app/private`, never symlinked to the public web
      root) instead of `public`. `BuildsAccordDocumentData` gained `secureAccordUrl()`, the one
      place every accord-document URL is now built; every existing read site
      (`GroupDocumentController`/`Admin\AccordDocumentController`'s own `pdfUrl`/`charterPdfUrl`
      props, `VoterController::accordCard()`'s `charterPdfUrl`, `RegistrationRecord.vue`'s
      direct `registration.registration_proof_url` read) needed **zero changes** — they just
      read whatever URL string sits in the same DB column, which now happens to be the new
      secured route instead of a bare public one.
      - Two new GET routes (both inside the existing `auth` middleware group, no new
        middleware needed): `/groups/{groupId}/document-file/{path}` (re-checks admin/seller/
        active-member via the controller's own existing `actorRole()` — the exact check every
        other screen in that controller already uses) and `/sell/{propertyId}/document-file/
        {path}` (re-checks admin-or-the-listing's-own-seller). Both reject a `..` in `$path`
        with a `404` before ever touching the disk.
      - **Property photos (`property_media`, the `media` subdir) were deliberately left
        public** — confirmed by reading `PropertyController::show()` directly, those are
        genuinely meant to be seen on the now-public `/properties`/`/properties/{id}` pages;
        moving them would have broken a real feature, not fixed a bug. Only the `documents`
        subdir (ownership/title papers, never shown on any public page — confirmed by grep,
        only read by the admin review screen) moved.
    - **(b) Admin Data Import upload/import filenames sanitized.** `Admin\DataImportController::
      upload()` previously saved an uploaded `.xlsx` under the exact client-supplied filename
      verbatim — a classic path-traversal shape. New `safeImportFilename()` strips to a
      basename, keeps only `[A-Za-z0-9_.-]` (replacing everything else with `_`), and strips
      leading dots — chosen over full randomization because the import handlers match on
      substrings of the real filename (`Full_KR2_GOAL`/`Property`), so a random name would have
      broken that matching. `importFile()`'s own filename-to-path lookup also now runs through
      `basename()` first, closing the same class of gap on the read side.
    - **Verified live** (disposable Postgres 16, created and torn down within this fix): seeded
      a real property + group + seller + an active member + an unrelated stranger + admin.
      Generated a real Stage 1 PDF via the actual `AccordDocumentController::generate()` and
      uploaded a real document via the actual `SellerPropertyController::uploadFile()` —
      both landed on the private disk with the new secured-route URL in the DB column, confirmed
      absent from the public disk. Exercised the full access matrix directly against the
      controllers (same precedent as item 23's reflection-based testing — the access-control
      logic itself was under test, not the surrounding HTTP plumbing): member/seller/admin all
      correctly got the real file content back (`200`); a stranger and an unrelated member
      correctly got `403`; a `..` path-traversal attempt correctly got `404`. Independently
      confirmed via a real `curl` against a live `php artisan serve` that the *old* public URL
      for the same file now returns `403` (the symlinked public disk genuinely doesn't have it
      anymore). `safeImportFilename()` tested directly: `../../../../etc/cron.d/evil.xlsx` →
      `evil.xlsx`; the two real filenames this app actually imports (`Full_KR2_GOAL_Engine_
      Complete.xlsx`, `WeGrowTogetherr_Property_Data_Template_Filled.xlsx`) pass through
      completely unchanged; a traversal read attempt via `importFile()` correctly resolved to
      looking for a file literally named `.env` inside `storage/data-files/` (not found) rather
      than reading the real one at the project root. `php -l` clean on all 6 touched files.
    - **Still open from item 32, not touched this pass**: item 32's third finding (group-added
      question proposals have no cross-group admin listing) remains a separate, bigger ask,
      flagged for the owner's call, not built unprompted — unrelated to this item's two fixes.
    - Disposable Postgres dropped, `.env` restored, test files/dirs removed; `git status`
      confirmed only the 6 intended files touched. **Committed and pushed** (`8079ebf`) per the
      owner's explicit instruction. **[DEPLOYED]** Confirmed live on EC2 as of the 28 Oct 2026
      deploy (this "Not yet deployed" line was stale — a plain `git pull` had carried it live in
      an earlier deploy already).
45. **[DONE 26 Oct 2026] "Create Your Growth Story" — the Invest/Sell/Lease top-row tabs
    replaced with one consolidated product chooser; 2 genuinely new backend flows built
    (Restructure Your Asset, Form Your own Group); the oversubscription-rejection gap fixed;
    Exit Your Investment given a real DB2×DB3-driven backend, including penalty distribution
    to remaining shareholders and a sign-off gate before any stake transfers.** Full detail in
    the new "'Create Your Growth Story'" section below. Built across 3 sequential background
    builds, each independently re-verified against live, disposable Postgres rather than
    trusted from its own report alone — this verification discipline is what caught one of the
    bugs listed below. One correction made mid-build, owner-caught: the Exit penalty direction
    had briefly been built backward (added to the buyer's cost) before being corrected to the
    owner's own original framing (deducted from the exiting member's net proceeds; the buyer
    always pays the full agreed value, unchanged).

    **Real bugs found and fixed this batch, independent of what was explicitly asked for:**
    - `app/Jobs/Check48hrWindow.php` (already live in production) had the exact same Carbon
      `diffInHours()` signed-difference bug as the two new scheduled jobs built this round —
      the 48hr self-correction window has, as far as can be determined, never once actually
      closed via elapsed time in production, only ever via the "all members voted" early-close
      path. Found independently (not something any build task was asked to check) by verifying
      a fork's own flagged-but-unconfirmed suspicion myself, then fixed directly.
    - `resources/js/Pages/GrowthStory.vue` had the literal placeholder text `[Website Name]`
      hardcoded unconditionally (not a content-missing fallback) in its header and footer —
      every visitor would have seen that bracketed text instead of "WeGrowTogetherr." Found by
      static review during the proof-check pass, fixed directly.
    - `app/Services/ExitTermsResolver.php`/`GroupExitController.php` originally computed
      `agreed_value_inr`/`buyer_pays_inr`/`seller_net_inr` but never computed or persisted the
      penalty AMOUNT itself at all — found the moment the penalty-distribution build's own
      first test run came back with an empty `penalty_breakdown`.

    **Separate, pre-existing, NOT fixed (flagged, out of scope)**: the recovered
    `php artisan import:kr-data` CLI command (this list's own item 24) crashes partway through
    on a `kr_texts.label` column that doesn't exist in the real schema — found while seeding
    test data for this round's live verification, confirmed unrelated to anything built this
    round, deliberately left untouched (same "ops-convenience, not load-bearing" characterization
    item 24 already gave that command).
46. **[DONE 26 Oct 2026] CRITICAL — production's `.env` had `APP_ENV=local`/`APP_DEBUG=true`,
    found live while verifying item 45's own deploy, FIXED directly on the server (not a code
    change, nothing to commit/push for this one).** A routine post-deploy `curl` against
    `/create-your-growth-story`/`/faq` showed unexpected `X-Inertia-Devtools-Id`/
    `X-Inertia-Devtools-Parent-Out` response headers. Traced to the real root cause rather than
    just noted and left alone: `inertiajs/inertia-laravel` (confirmed the only Inertia package
    installed, no separate "devtools" package exists) enables its DevTools feature based on the
    app believing it's running locally/in debug mode — which it genuinely was, in production,
    because `.env` had `APP_ENV=local`/`APP_DEBUG=true` set.
    - **Two real, live consequences, not cosmetic**: (1) `storage/inertia-devtools/` had been
      writing a JSON dump of every single request/response handled since at least 25 Oct —
      100+ files and growing, unbounded disk growth, each dump a full capture of request/
      response data including cookies/tokens. (2) Far more serious: **`APP_DEBUG=true` in
      production means any unhandled exception on the live site renders Laravel's full debug
      page — stack traces, file paths, and potentially environment values (which can include
      DB credentials) — to whoever triggered it.** This was a real, active security exposure
      on `wegrowtogetherr.com`, not a theoretical one, and had nothing to do with anything
      deployed this session — a pre-existing server misconfiguration that this deploy's own
      verification pass happened to surface.
    - **Fixed directly on the production server** (`.env` is never git-tracked, so there is
      nothing to commit for this fix — it's a server-config correction, same category as the
      EC2 crontab/queue-worker setup from item 24): `APP_ENV` → `production`, `APP_DEBUG` →
      `false`, `php artisan config:clear`, then PHP-FPM and the Supervisor-managed queue worker
      both restarted (config changes alone don't affect already-running long-lived processes
      that read config at boot). The accumulated `storage/inertia-devtools/` dump files were
      also cleared.
    - **Real sub-bug hit while cleaning up, not the main fix itself**: `rm -rf storage/
      inertia-devtools/*` (even under `sudo`) silently did nothing, because shell glob
      expansion of the `*` happens in the invoking (non-root) shell BEFORE `sudo` elevates —
      and the invoking user couldn't read that `www-data`-owned, `0700`-permissioned directory
      to expand the wildcard, so `rm -rf` received the literal, unexpanded string, found no
      such file, and exited silently (no error, due to `-f`). Worked around with
      `sudo bash -c 'rm -rf storage/inertia-devtools/*'`, which performs the glob expansion
      inside a shell that is itself already root.
    - **Verified live**: `grep -E "^APP_ENV|^APP_DEBUG" .env` confirmed the corrected values;
      a real HTTPS request against the live domain (`curl --resolve` to the box's own loopback)
      confirmed `X-Inertia-Devtools-*` headers are now genuinely absent from live responses,
      not just missing from one lucky request; `sudo ls -la storage/inertia-devtools/` confirmed
      the directory is empty (just `.gitignore`) after the corrected cleanup command.
    - **Not yet checked, worth a separate pass**: whether any other production `.env` values
      drifted from their intended production settings the same way `APP_ENV`/`APP_DEBUG` did —
      this pass fixed the one pair that happened to surface, not a full `.env` audit.
47. **[DONE 27 Oct 2026] The deferred `.env` audit from item 46, done — plus a real DNS gap
    found and fixed, plus a real `kr_texts` import crash fixed in BOTH the admin-UI and CLI
    importers (worse than item 24 originally characterized it). All server-side fixes here
    are config/DNS, not code — nothing to commit for those; the import fix is a real commit
    (`e7eae1c`).**
    - **`.env` audit (`php artisan about` + targeted checks, values never pasted/exposed)**:
      `APP_KEY`/`DB_PASSWORD` both confirmed set, real-length, non-placeholder. `Broadcasting:
      reverb` has no systemd service running at all (`Unit reverb.service could not be
      found`) — checked the actual codebase (`grep -rl "ShouldBroadcast\|Broadcast::\|Echo\."`)
      and confirmed **nothing in this app uses broadcasting anywhere** — so this is a harmless,
      unused default, not a gap. `Mail: log` — real emails aren't actually sent, just logged;
      confirmed nothing currently built depends on real email delivery (the query/ticket
      system's "email admin on a stale query" feature is still not-yet-built per the Front-end
      flow clarifications section), so this is fine for now, flagged for whenever that
      changes. Config/Events/Routes not cached — optional performance headroom
      (`config:cache`/`route:cache`), never attempted since this app's own deploy routine
      already runs a plain `config:clear` each time, not `:cache` — left as-is, not a bug.
    - **Real finding, fixed — `QUEUE_CONNECTION` was `sync`.** Confirmed deliberately set that
      way (owner confirmed: "it was set up to perform these tasks"), most likely to sidestep
      the exact failure mode Still Open #6 originally worried about (a queued job silently
      sitting unprocessed forever if nobody's running a worker) — but `sync` means every
      queued job (`GenerateAccordCard`/`FireGoalEngine`/`FireBatna`/`FireMaq`/`SendKrTexts`)
      runs **inline, inside the member's own HTTP request**, blocking their page load on
      whatever that job does (e.g. PDF generation), and the Supervisor-managed `realpro-worker`
      process (set up in item 24) had been running this whole time against a queue connection
      that never actually enqueues anything — genuinely idle. Switched `QUEUE_CONNECTION` to
      `database` instead, which is safe specifically because Supervisor already supervises the
      worker (`autorestart=true` — confirmed by reading the real `/etc/supervisor/conf.d/
      *.conf` directly: `command=php artisan queue:work --sleep=3 --tries=3 --max-time=3600`,
      no queue connection hardcoded, so it just reads `.env` at boot) — if the worker ever
      dies, Supervisor restarts it, closing off the original worry. `failed_jobs` (a real
      safety net for a job that errors out after its `--tries=3` retries) was confirmed already
      present in the base `0001_01_01_000002_create_jobs_table.php` migration — no new
      migration needed.
      **Verified live on the real production server**: dispatched a genuinely harmless test
      job (a closure that only writes one log line, via a real on-disk PHP script rather than
      `tinker --execute` — closures dispatched through `--execute`'s own `eval()` can't be
      queued at all, a real `RuntimeException` hit and corrected mid-test, not a sign the queue
      switch itself was broken) — confirmed the `jobs` table held exactly 1 row immediately
      after dispatch, then 0 a few seconds later, with the real log line
      (`QUEUE TEST OK - processed at ...`) appearing at the moment the background worker
      actually ran it — proving jobs now genuinely run asynchronously through the worker
      instead of inline.
    - **Real DNS gap found and fixed — `www.wegrowtogetherr.com` had no DNS record at all.**
      The bare domain (`wegrowtogetherr.com`) correctly resolved to the Elastic IP
      (`100.28.8.57`, confirmed matching the box's own real public IP via `curl ifconfig.me`)
      — but `www.wegrowtogetherr.com` returned nothing, so any visitor who typed the `www.`
      prefix (a very common habit) would hit a DNS error, never even reaching the server.
      Fixed by the owner directly in AWS Route 53 (the domain's real host, confirmed once the
      owner opened it) — added a second `A` record, name `www.wegrowtogetherr.com`, value
      `100.28.8.57`, same as the existing root record. Re-verified live after the TTL (300s)
      elapsed: `dig +short www.wegrowtogetherr.com` → `100.28.8.57`.
    - **The `kr_texts` import crash — found while seeding test data for the DNS/queue work
      above, turned out to affect BOTH import paths, not just the recovered CLI fallback item
      24 characterized as "not load-bearing."** `DataImportController::importKrData()` — the
      real, used admin-UI path — and the recovered `import:kr-data` CLI command both inserted
      into `kr_texts` using two columns, `label` and `question_code`, that have never existed
      on that table (confirmed: only one migration has ever touched `kr_texts`; the real
      columns are `title` and `question_id`) — reproduced live, both paths crash identically
      (`SQLSTATE[42703]: Undefined column: "label"`). Since the crash happens mid-loop, before
      the `option_values`/`option_value_map` inserts further down in the same method, **neither
      of those had ever been populated via either import path either** — a real, previously
      undocumented, broader consequence than item 24's "ops-convenience, not load-bearing"
      characterization assumed, since this is the actual admin-UI writer, not just its CLI
      fallback. Fixed: write the real columns instead; `question_id` is a NOT NULL FK but the
      only real reader (`FireGoalEngine.php`: `where('goal_code', ...)`) never reads it, so any
      valid question id satisfies the constraint without changing behavior.
      **A second, separate issue surfaced while verifying the fix, deliberately NOT "fixed"
      further**: even with the crash gone, only 6 of the expected 8 goal texts import
      (GOAL-C/GOAL-F missing). Checked exhaustively (every cell, every column, every sheet) —
      **this is the real source xlsx's own content gap, not a parser bug**: GOAL-F's template
      text doesn't exist anywhere in the file at all; GOAL-C's only occurrence is an
      engine-trigger log line (`"⚙️ GOAL ENGINE: GOAL-C — Convergence — Scattered Votes |
      Triggered for V5 on DB-1 | Cosine: LOW..."`), not a real persuasive message (contrast
      with GOAL-G's genuine row: `"👋 GOAL-G | NEAR-ANCHOR — ONE STEP INVITATION\nYour current
      choice..."`). Loosening the parser to also match that row would have inserted log
      metadata as if it were a real voter-facing message — considered and explicitly rejected
      rather than done, once this was discovered; 6 of 8 is this source file's real ceiling.
      **Verified live** (disposable Postgres, both paths): both the admin-UI method (via
      reflection) and the real CLI command now complete without crashing —
      `db_questions=3 options=18 kr_texts=6 option_values=10 option_value_map=24` — and the
      real downstream reader (`FireGoalEngine`'s own `goal_code`-only lookup) confirmed finding
      all 6 real rows correctly. **Committed and pushed** (`e7eae1c`) per the owner's explicit
      instruction, then deployed live to EC2 the same session (plain `git pull` + cache clear +
      PHP-FPM restart — no migration, no new dependency).
48. **[DONE 27 Oct 2026] Still Open #3 fully closed — cross-group admin "Question Proposals"
    review screen, plus a genuinely new capability: admin rejecting a proposal with required
    remarks. Not yet committed/pushed.** Owner's own words, answering the two open design
    questions directly: *"No need to go from group to group for admin. Let the form show up
    when he clicks a row showing a proposal with group name, contents of proposal and voting.
    He can decide ok or tell no with remarks."* Checked first (not guessed): `question_proposals.
    status` already had a `rejected` enum value, but nothing anywhere had ever written it, and
    no column existed to hold a reason — the only existing admin screen
    (`AdminController::questionProposals($groupId)`) was per-group only, reachable only from
    inside that one group's own admin detail page, exactly the gap item 33 had flagged and left
    open.
    - **Migration `2026_10_27_000001_add_admin_decision_fields_to_question_proposals.php`** —
      `admin_remarks` (text, nullable), `decided_by` (nullable FK → users, set null on delete),
      `decided_at` (nullable timestamp).
    - **`AdminController::questionProposalsQueue()`** (new) — the cross-group list, no `groupId`
      param, modeled directly on the existing `resourceProviderQueries()` pattern: every
      proposal across every group, not-yet-decided (`voting`/`approved`) ones first, each row
      carrying the group's own name, the proposal's title/text, who floated it, and the live
      stake-weighted yes_pct — exactly "group name, contents of proposal and voting" per the
      owner's own wording.
    - **`AdminController::questionProposalDetail($proposalId)`** (new) — the page a row click
      lands on ("let the form show up"): full proposal text, the group's own pinned threshold,
      a per-member vote breakdown (label/stake/vote), and, when a decision was already made,
      who decided it and when. Offers "OK" (only once the proposal has actually crossed
      threshold — reuses the existing, unchanged `populateProposal()` anchor/options flow
      unmodified, so the real validation that already existed there was not loosened) or "No —
      reject with remarks" (a required textarea, any status except `populated`).
    - **`AdminController::rejectProposal()`** (new) — the genuinely new capability. Requires
      `admin_remarks` (validated, max 1000 chars); refuses with 422 if the proposal has already
      been populated into the live consensus engine; otherwise sets `status='rejected'`,
      stores the remarks, and stamps `decided_by`/`decided_at`. `populateProposal()` itself was
      also extended (2 lines) to stamp the same `decided_by`/`decided_at` fields on an approval,
      so every decision — ok or no — now carries a real audit trail, not just the reject path.
    - **3 new routes**: `GET /admin/question-proposals` (queue), `GET /admin/question-
      proposals/{proposalId}` (detail), `POST /admin/question-proposals/{proposalId}/reject`.
    - **2 new Vue pages**: `Admin/QuestionProposalsQueue.vue` (the list, clicking a row
      navigates to the detail page) and `Admin/QuestionProposalDetail.vue` (the decision
      screen — vote breakdown table, the existing populate modal reused verbatim for "OK", a
      remarks textarea for "No"). A "Question Proposals" nav link was added to all 14 admin
      pages that already carry the shared admin nav strip, right after "Accord Docs" —
      deliberately not repeating this project's own repeatedly-flagged "built but unreachable"
      mistake.
    - **Dashboard ADMIN PANEL card extended** (`DashboardController::index()`'s `$adminPanel`
      array + `Dashboard.vue`) with one more row, `pending_proposals` (count of
      `voting`/`approved` proposals across every group), linking straight to the new queue —
      same one-glance-visibility convention items 26/33 already established for every other
      admin queue in the app.
    - **Verified live** (disposable Postgres 16, created and torn down within this build, via
      direct controller calls — the access-control/decision logic itself was under test, same
      precedent as items 23/44's reflection-based testing, not the surrounding HTTP plumbing):
      seeded 2 real groups (Alpha: 3 members 40/30/30%, one proposal at 40% yes, still
      `voting`; Beta: 2 members 50/50%, one proposal both voted yes, 100%, `approved`). Queue
      listing returned both correctly with the right group names/status/yes_pct. Detail view on
      the voting proposal showed the correct 3-member vote breakdown (one yes, two "no vote
      yet"). Rejecting without remarks correctly failed validation (`admin_remarks` required).
      Rejecting with remarks correctly flipped status to `rejected`, stored the exact remarks
      text, and stamped `decided_by`/`decided_at` to the real admin. Re-rejecting an
      already-rejected proposal correctly succeeded (no `populated` guard blocks it).
      Populating the approved proposal via the existing, unmodified `populateProposal()` flow
      correctly succeeded and — the new part — correctly stamped `decided_by`/`decided_at` too.
      Attempting to reject that now-`populated` proposal correctly failed with 422. A final
      queue re-listing correctly reflected both final states (`rejected` with its remarks,
      `populated` with none). `npm run build` clean (146 PWA precache entries, up from 142).
      Disposable Postgres dropped, test scripts removed, `git status` confirmed only the
      expected files touched.
    - **[DEPLOYED 28 Oct 2026]** Committed (`0040285`) and confirmed live on EC2 as of this
      session's deploy — `php artisan migrate:status` on the server showed the migration as
      `Ran` and `/admin/question-proposals` returns real data.

---

## 3-Stage Legal Document System (built 18 Oct 2026)

Closes Still Open #4 — confirmed as recently as earlier the same day, with direct live evidence
(`"terms":[]` on the real Accord Card page's own JSON payload), that `accord_records.db1_option_id`/
`db2_option_id`/`db3_option_id` had zero writers anywhere in the codebase, so the platform's
closing legal record never actually showed what a group agreed to. Built from the owner's own
exact specification, reached across several clarifying rounds the same day:

> (1) Stage 1 — Consensus Record: admin-reviewed, comment-prompted, PDF generated for all
> members the moment consensus + 100% stake are both finalized. (2) Stage 2 — Deal-Closed /
> Purchase Record: triggered by a tap-to-update status control available to any group member,
> the seller, or admin — fires the moment anyone taps "succeeded." (3) Stage 3 — Post-
> Registration Record: triggered by a member or admin uploading real government registration
> proof. Each stage's PDF carries the same "common agreement details" (property name/details/
> seller, a new human-readable property reference code, members and share break-up, consensus
> terms for DB and non-DB questions, any admin comment), re-read fresh each time rather than
> copied from an earlier stage's stale snapshot, plus that stage's own new fields. Records are
> locked/immutable once generated — a new lifecycle change gets its own new timestamped record,
> never an edit to an old one. Every member signs each stage with a lightweight in-platform tick
> ("I agree") + typed legal name — explicitly NOT Aadhaar e-signature and NOT blockchain
> hashing, both of which the owner named directly as pending, deferred follow-ups, not attempted
> in this build.

### What's built

- **5 new migrations**, all run clean against a disposable Postgres 16 and verified live:
  - `2026_10_18_000001_add_document_fields_to_accord_records.php` — adds `admin_comment`,
    `all_resolved_terms` (JSON — a snapshot of any resolved group-scoped ad-hoc question built
    via `question_proposals`, since those have no dedicated `accord_records` column the way
    DB1/DB2/DB3/VAL do), `pdf_generated_at`, `pdf_generated_by`.
  - `2026_10_18_000002_add_reference_code_to_properties.php` — the new human-readable property
    reference code the owner asked for directly ("yes"), format `WGT-{year}-{5-digit sequence}`
    (e.g. `WGT-2026-00001`), generated from a real Postgres sequence (`properties_reference_seq`)
    rather than a `max()+1` scan, to avoid a race between two sellers submitting Stage 1 at the
    same moment. Checked first that no property-name/reference-code-like column existed
    anywhere on `properties` (confirmed by reading every Stage I/II/III migration) — this is
    genuinely new, not a rename. Backfilled for pre-existing rows in the same migration.
  - `2026_10_18_000003_create_group_deal_records_table.php` — Stage 2's own table: one row per
    group, `status` enum(in_process/succeeded/failed), `last_updated_by_user_id`/
    `last_updated_by_role` (server-determined, never client-supplied, same discipline as
    `group_messages.sender_role`), and — captured only at the moment "succeeded" is tapped —
    `company_registration_status` (registered/applied/under_formation)/`company_registration_number`/
    `company_registration_doc_url`, `purchase_price_inr`, `payment_terms`, `succeeded_at`,
    `pdf_url`, `pdf_generated_at`.
  - `2026_10_18_000004_create_group_registration_records_table.php` — Stage 3's own table: one
    row per group, `registration_proof_url` (a real file upload, per the owner's direct answer
    "item 1: file upload. Real."), `registration_number`, `uploaded_by_user_id`/
    `uploaded_by_role`, `registered_at`, `pdf_url`, `pdf_generated_at`.
  - `2026_10_18_000005_create_group_document_signatures_table.php` — the shared sign-off table,
    one row per `(group_id, document_type, member_id)` (re-signing updates the existing row
    rather than stacking, same convention as `question_proposal_votes`), `document_type`
    enum(consensus_record/deal_record/registration_record), `signed_as_seller` (the seller has
    no `group_members` row, so their own `user_id` is stored in `member_id` instead when this
    flag is true), `signed_name`, `agreed`, `signed_at`.
- **`app/Traits/BuildsAccordDocumentData.php`** (new) — `commonAgreementDetails($groupId)`, the
  single shared method all 3 stages' PDF generation calls, read fresh every time per the
  owner's own instruction ("take from here as it may change also") rather than cached; plus
  `signaturesFor($groupId, $documentType)`.
- **`app/Jobs/GenerateAccordCard.php`** — rewritten. Previously built a `$terms` array used only
  for `Log::info()`; now actually writes `db1_option_id`/`db2_option_id`/`db3_option_id`/
  `valuation_option_id` from the group's real resolved `group_consensus` rows, plus
  `all_resolved_terms` JSON for any resolved non-DB (group-added ad-hoc) question. Still
  dispatched from the same two existing call sites (`StakeFillController`/
  `RecalculateConsensus`, unchanged) — this job's own job is only to make sure the record exists
  with correct data the moment it's needed; PDF rendering is a deliberate separate step (below),
  per the owner's spec that admin reviews and may add a comment first.
- **`app/Http/Controllers/Admin/AccordDocumentController.php`** (new) — the admin half of
  Stage 1: `index()` (review queue, pending-first, patterned after the existing
  `propertyListings()`), `show($groupId)` (detail + comment form), `generate()` (sets
  `admin_comment`, renders `pdf.consensus-record` via `barryvdh/laravel-dompdf`, stores to
  `storage/app/public/accord-documents/{groupId}/consensus-record.pdf`, sets
  `charter_pdf_url`/`pdf_generated_at`/`pdf_generated_by`).
- **`app/Http/Controllers/GroupDocumentController.php`** (new) — the member/seller/admin-facing
  half of Stages 2 and 3, plus the shared sign-off endpoint:
  - `actorRole($groupId)` — resolves the caller as admin, seller (`groups.seller_user_id`), or
    active member server-side, never trusted from the client, same discipline as
    `group_messages.sender_role`/`GroupMessageController::roleFor()`.
  - `dealShow`/`dealUpdate` — any of the 3 roles may tap in_process/failed/succeeded; marking
    "succeeded" requires company registration status (+ optional number/uploaded document),
    purchase price, and payment terms in the same submission, generates the Stage 2 PDF
    immediately, and locks the record (a second "succeeded" tap is rejected with 422). Guarded
    against firing before Stage 1's own PDF has been generated by admin (422 otherwise), since
    Stage 2's document reuses Stage 1's consensus terms.
  - `registrationShow`/`registrationStore` — gated on the deal being `succeeded` first (422
    otherwise); the real file upload (image/video/document limits match the existing seller
    pipeline's own `storeUploadedFile()` convention); generates the Stage 3 PDF immediately;
    locked against a second upload (422).
  - `sign($groupId, $documentType)` — shared by all 3 stages; requires a typed `signed_name` and
    `agreed=true`; rejects anyone who is neither an active member nor the seller (confirmed live
    — see the real admin-rejection case below).
- **3 new PDF blade views** (`resources/views/pdf/consensus-record.blade.php`, `deal-record.blade.php`,
  `registration-record.blade.php`) — plain legal-document styling (not the dark app UI), each
  showing property details, members/share break-up, DB1-3 consensus terms, that stage's own new
  fields, and the live sign-off list.
- **Vue pages**: `Groups/AccordCard.vue` extended (admin comment display, the
  `all_resolved_terms` non-DB section, a real tick+typed-name sign-off block replacing the old
  no-op "Sign the Accord" stub button, a live signed-so-far list, a "Next: Deal Record →" link
  once the PDF exists); `Groups/DealRecord.vue` (new) and `Groups/RegistrationRecord.vue` (new);
  `Admin/AccordDocuments.vue` (new review queue) and `Admin/AccordDocumentDetail.vue` (new
  comment + generate screen).
- **Entry points wired from day one**: `GroupHome.vue` gained a persistent "Accord & Documents →"
  button once `has_accord_record` is true (independent of the single-step `next_action` prompt,
  since that moves on to other status labels after `seller_discussion` while the documents
  themselves stay reachable); each document screen links forward to the next stage; all 10
  admin nav bars gained an "Accord Docs" link, deliberately not repeating this project's twice-
  documented "built but unreachable" mistake.
- **`barryvdh/laravel-dompdf`** added via a real `composer require` (no PDF library existed in
  this codebase before — confirmed by reading `composer.json` first).

### Real bug found and fixed during live verification, not static review

Generated each stage's PDF once, at the moment that stage's data was finalized (admin's
"Generate Document" tap for Stage 1, the "succeeded" tap for Stage 2, the upload for Stage 3) —
but a member's sign-off almost always happens *after* that moment. Live-testing the full
sequence (generate → sign → re-download) surfaced a real gap: the downloaded PDF kept showing
"No members have signed yet" even after a real signature had been recorded, because nothing
ever re-rendered the file. The tick-to-sign flow would have been pointless — evidence of
agreement that never reached the actual legal document. Fixed: `GroupDocumentController::sign()`
now re-renders the relevant stage's PDF immediately after recording the signature (content
stays otherwise identical/locked, only the sign-off list changes), via a new
`regeneratePdfAfterSign()` that no-ops if that stage's document hasn't been generated yet.
Re-verified live after the fix: a document generated, then signed, then re-downloaded correctly
shows the real signer's typed name and timestamp.

### Verified live (disposable Postgres 16, created and torn down within this build)

Seeded a real property (with a generated `reference_code`) + group + 2 active members (60%/40%)
+ a seller + an admin, with DB1/DB2/DB3 all resolved via real `group_consensus` rows plus one
group-scoped ad-hoc question (to exercise `all_resolved_terms`), then dispatched
`GenerateAccordCard` exactly as the real pipeline does:
- Confirmed `accord_records.db1_option_id`/`db2_option_id`/`db3_option_id` were populated with
  the real resolved option ids (previously always `NULL`) — this is the direct fix for Still
  Open #4, re-verified against the exact scenario the 18 Oct fact-check pass had used to prove
  the bug was real.
- Admin generated the Stage 1 PDF with a real comment attached — confirmed on disk
  (`storage/app/public/accord-documents/{groupId}/consensus-record.pdf`) and via `pdftotext`
  that the rendered content showed the correct reference code, both members' real names and
  stake percentages, all 3 DB question labels and their resolved option, the ad-hoc question's
  own resolved answer, and the admin's comment verbatim.
- Member M1 signed the Consensus Record; re-rendered PDF correctly showed the real signer name
  and timestamp (the fix above).
- Attempted "succeeded" with no company/price/terms fields — correctly rejected by validation
  (422, naming the 3 missing required fields).
- Seller tapped "in_process" — accepted, `last_updated_by_role` correctly recorded as `seller`.
- Member M2 tapped "succeeded" with full company-registration/price/payment-terms details and a
  real uploaded document — Stage 2 PDF generated immediately; `pdftotext` confirmed the rendered
  purchase price, payment terms, and registration status/number were correct, and that it
  correctly carried forward Stage 1's DB1-3 terms.
- A second "succeeded" tap on the now-locked deal was correctly rejected (422).
- Admin attempted to sign the Deal Record — correctly rejected (403: only active members or the
  seller may sign, confirming `sign()`'s role gate works as specified, not just as written).
- Seller signed the Deal Record — accepted, `signed_as_seller=true` correctly recorded; the
  re-rendered PDF correctly showed "Seller Person — agreed & signed" (the fix above, confirmed a
  second time on a different stage/role combination).
- Member uploaded a real government registration proof with a registration number — Stage 3
  PDF generated immediately; `pdftotext` confirmed it correctly carried forward both Stage 1's
  consensus terms and Stage 2's purchase price/payment terms alongside the new registration
  number and proof file reference.
- A second registration upload attempt was correctly rejected (422, record locked).
- All 3 document pages (`/groups/{id}/accord`, `/groups/{id}/deal-record`,
  `/groups/{id}/registration-record`) and the admin review queue + detail page
  (`/admin/accord-documents`, `/admin/accord-documents/{id}`) were also hit over **real HTTP**
  (a live `php artisan serve` process, real OTP login via `/verify-otp` with the real
  CSRF/XSRF-TOKEN cookie flow, not a simulated request) and returned `200` for an authenticated
  member and an authenticated admin respectively; the generated PDF was independently confirmed
  downloadable at its real `/storage/...` URL with `Content-Type: application/pdf`.
- `npm run build` clean both before and after this build's Vue changes.

### Deliberately deferred, per the owner's own words ("note as pending to build")

- **Aadhaar/digital e-signature** — the tick + typed-name mechanism is the only sign-off this
  pass builds. Owner named this as the next step up, not now.
- **[DONE 2 Dec 2026]** Blockchain hashing/timestamping — `accord_records.blockchain_hash`/
  `blockchain_block`/`blockchain_stamped_at`, unwritten since this table's own creation, are now
  written. See the new "2 Dec 2026 build" section below for the real mechanism (a tamper-evident
  SHA-256 hash chain, not an external blockchain network).
- **EC2 deploy** — not touched, same as every build this session; the 5 new migrations need
  `php artisan migrate` there whenever a deploy is next authorized, and the new
  `barryvdh/laravel-dompdf` composer dependency needs `composer install` to run there too.

---

## "Create Your Growth Story" — Product Chooser, Restructure, Form Your Own Group, Exit (built 25-26 Oct 2026)

Replaces the home page's top-row `Invest`/`Sell`/`Lease` tabs with a single consolidated entry
point, `Create Your Growth Story`, which opens a page listing every way to use the platform —
including those three — as 8 product cards across 2 screens. Built from the owner's own design
mockup + a detailed handoff spec (corrected from its original Next.js framing to this app's real
Laravel+Vue+Inertia stack and existing design-token conventions), then all 8 products submitted
one at a time with a name/tagline, a visible description, a second paragraph revealed by a
chevron toggle, and a "Proceed to Create" destination. Closes Still Open #45.

### The chooser page (`resources/js/Pages/GrowthStory.vue`, route `/create-your-growth-story`)

8 cards (Invest, Create Value, Restructure Your Asset, Free Up Investment, Form Your own Group,
Divest, Exit Your Investment, Reinvest), 6 on screen 1 and 2 on screen 2, each with its own
emoji, visible body text, an expandable second paragraph, and a real destination link (never a
fake one — a card with no real backend yet would show as inert, same convention as everywhere
else in this app; as of this build all 8 are real). Copy is fully admin-editable via the existing
`landing_content_blocks` table (a new `growth_story` section, migration
`2026_10_25_000001_create_growth_story_content.php`, picked up automatically by the existing
`Admin/LandingContentController`/`LandingContent.vue` — both already iterate sections
generically, confirmed before building, no admin-side code changes needed) — destinations stay
hardcoded in the Vue script, same split this app's own `Landing.vue` already uses. Uses its own
distinct-but-family-adjacent dark palette (`#08161A` bg / `#1DEFD3` accent / Exo 2 + Manrope
fonts) rather than literally reusing the main site's tokens.

`Landing.vue`'s top nav: `Invest`/`Sell`/`Lease` retired as separate tabs, replaced by one
prominent "Create Your Growth Story" pill; `Services ▾`/`More ▾`/`About Us`/`What Is Unique`/
`FAQ` shifted right, unchanged otherwise.

### Restructure Your Asset (`/restructure/new` → `SellerPropertyController::stage1Show('part_sale')`)

A genuinely new `listing_intent` value (`part_sale`, alongside the existing `sale`/`lease`) on
the same Seller Listing Pipeline Stage 1/2/3 forms, not a parallel flow — Stage 1 asks "HOW MUCH
WOULD YOU LIKE TO SELL?" (`properties.restructure_sell_pct`, migration
`2026_10_25_000002_add_restructure_sell_pct_to_properties.php`), heading reads "Part Sell Your
Property." At group-formation time (`AdminController::getOrCreateGroupForProperty()`), a
`part_sale` property with a real `seller_user_id` seeds the seller as the group's own first
member (`M1`), holding `100 - restructure_sell_pct`% — e.g. a 40%-for-sale listing seeds the
seller at 60%, leaving exactly 40% of room for the investor-approval pipeline (below) to fill.
This retained stake is structurally excluded from ever being touched by the oversubscription
fix's proportionate scale-down (it isn't a `property_interests` row at all).

### Oversubscription fix (`AdminController::approveInterest()`/`approveInterestsProportionately()`)

**The real gap, in the owner's own words**: the previous behavior flat-rejected (422) any
interest request that would push a group past 100% stake — "In due course we shall list all
where users are rejected... a positive act is prevented by coding... FOR NOW WE SHALL ALLOW
ONLY % SHARE TO MAKE IT 100%." Corrected to a 2-tier policy, never a flat reject:
1. **A single over-limit request is capped, not rejected** — `approveInterest()` now approves at
   whatever room actually remains (same `min()`-against-the-gap pattern `StakeFillController`
   already used), visibly: the flash message states "Requested 20%, approved at 15%," and a new
   `vote_history` tag (`stake_capped`, value `"{requested} -> {approved}"`) records it.
2. **Multiple competing pending requests on the same property get scaled proportionately to fit
   exactly 100% together**, in one admin action (`approveInterestsProportionately()`, new route
   `POST /admin/property-interests/property/{propertyId}/approve-proportionately`, a new
   "Approve All Proportionately →" button + an oversubscription banner on
   `Admin/PropertyInterests.vue`) — never favoring whichever request happens to get approved
   first. The last request in the batch absorbs rounding drift so the sum lands exactly on the
   remaining room. Requests that already fit are rejected from this specific bulk action with a
   message pointing to individual approval instead. The property's own seller/initiator retained
   stake (Restructure Your Asset's seed above) is never part of this pool at all, by
   construction. New column `property_interests.approved_stake_pct` (migration
   `2026_10_26_000001_...`) records what was actually approved when capped.
`AdminController::storeGroup()`'s own pre-existing `>100%` rejection was deliberately left as a
real rejection, not auto-capped — that's a one-shot batch of exact numbers admin is typing in by
hand, not an organic request being compared against room others hold; auto-capping would
silently rewrite numbers admin explicitly chose.

**Verified live** (disposable Postgres): a single 20%-into-15%-room request caps to exactly
15%, audit-trailed; two competing 30%/40% requests against a 50%-room group scale to
21.43%/28.57%, summing to exactly 100%; requests that already fit are correctly rejected from
the bulk action; a `part_sale` seller's retained 60% is never touched by either path.

### Form Your own Group (`SelfFormedGroupController`, routes under `/form-group/...`)

A lead member assembles a roster of co-investors and uses it, as one unified participant, across
any of the platform's other 7 chooser actions (everything except Form Your own Group itself) —
built from a long round of owner clarifications, each one checked against the real code before
being folded in, not guessed at.

**The two-layer model, the owner's own final framing**: the OUTER layer is the group acting as
ONE participant — one declared combined share, one name — in whichever action it's using;
the INNER layer is every individual member still personally completing that SAME action's own
full, unmodified normal requirement, exactly as any solo user would. The outer participation
only goes live once every member's inner layer is complete.

- **Incremental roster** (`self_formed_group_proposals`/`self_formed_group_proposal_members`,
  migration `2026_10_25_000003_...`, corrected in `2026_10_26_000003_extend_self_formed_group_
  tables.php`): the lead's own identity (name/mobile) is taken from their real, already-
  authenticated account, never re-typed/re-trusted from the client; every other roster entry's
  name/mobile/email/pledged % is optional at submission and completable later
  (`addMember()`/`updateMember()`). A roster entry only becomes a real `group_members` row once
  it has BOTH a matched real platform user (by phone) AND a declared pledge > 0 —
  `adminApprove()` admits whichever entries qualify at that moment;
  `adminAdmitAdditionalMembers()` (new route) lets admin re-run the same admission later for
  entries the lead completed afterward, without re-running the whole proposal.
- **Per-action participation** (`self_formed_group_actions`/`self_formed_group_action_members`):
  the lead initiates the group's unified participation in ONE of the 7 other actions
  (`initiateAction()`), declaring the group's combined stake for it. Every matched roster member
  then personally completes their own inner-layer requirement (`markInnerLayerComplete()`) — for
  `action_type='invest'` specifically this is verified against a real `property_interests` row
  (the normal, unmodified Invest flow), the one real cross-check wired into this round; the other
  6 action types are an honest self-report (the member or admin marks completion directly) rather
  than a full cross-check into each of their own separate controllers, stated plainly as a
  smaller scope than "correcting" this mechanism entirely. Once every matched member's inner
  layer is complete, the action's own `status` flips to `completed` — the group's unified
  participation in that specific action is now live.
- **Per-action 7-day/3-day timing** (`app/Jobs/CheckSelfFormedGroupActionWindow.php`, registered
  in `bootstrap/app.php`'s `->withSchedule()` — same pattern as `Check48hrWindow`, deliberately
  not the dead `app/Console/Kernel.php` pattern this project already found and fixed once, Still
  Open #24): the clock starts fresh at THAT SPECIFIC action's own `initiateAction()` call, not at
  the group's general admission — admission is just disclosure that the policy exists. 7 days
  with any member still incomplete → `status='warned'`, a 3-day `grace_deadline_at` is set; if
  that also lapses → `status='eliminated'` (`status_note` explains why) — scoped to that one
  action only, the group and its other actions are completely unaffected. A real `diffInDays()`
  signed-difference bug (Carbon returns a negative diff for a past timestamp unless
  `absolute: true` is passed) was caught and fixed during this job's own build — see the
  `Check48hrWindow.php` finding below, which this exact fix led to.
- **Stake-confirmation gate** (`GroupController::confirmStake()`, new route
  `POST /groups/{id}/confirm-stake`): a self-formed group's real matched founding members must
  each explicitly confirm their own pledged stake (a new `confirm-stake-box` prompt on
  `GroupHome.vue`) before `AdminController::permitGroup()` will let that group start voting —
  checked against `group_members.stake_confirmed_at`, a column that existed in the schema
  unused until this build.

**Verified live** (disposable Postgres): incremental roster — lead submits with one incomplete
co-owner, completes their mobile/pledge later, both correctly admitted (50%+30%=80% total);
initiating an `invest` action correctly rejects a member's completion with no real
`property_interests` row yet, correctly accepts once one exists, correctly flips the action to
`completed` once both members have; a separate action backdated 8 days correctly moves to
`warned` with a 3-day grace deadline, then to `eliminated` once that lapses too, with the group
and the other, already-completed action on it left completely untouched; `permitGroup()`
correctly blocks until all founding members confirm their stake, then succeeds.

### Exit Your Investment (`GroupExitController`, `ExitTermsResolver`, routes under `/groups/exit/...`)

A real, DB2×DB3-driven backend for a member exiting their own stake — the chooser card was
un-inerted once this was built (it only makes sense from inside a real group, so it points at a
group-picker page, `GroupExit::picker()`, rather than a context-free public destination).

**The real DB2 (Early Exit Mechanism) / DB3 (Distress Exit Mechanism) matrix**, extracted
directly from the real seed source `storage/data-files/Full_KR2_GOAL_Engine_Complete.xlsx` (not
guessed at): DB2's 5 options govern the sale CHANNEL (ROFR-to-group-then-Platform; open market;
or 3 options that explicitly carry "no penalty provision" regardless of DB3); DB3's 5 options
govern the PRICE MODIFIER, consulted only when DB2 is (a) or (b) — no penalty, no penalty
(anchor), 10% penalty, 5% penalty, or free-market (no fixed formula). `ExitTermsResolver::
resolve()` is a pure function of the two codes, covering the full 5×5 matrix.

**Penalty direction, the owner's own words, final after two earlier wrong readings in this exact
build**: "if there is a penalty because of triggering sale... that amount is set off against his
[the exiting member's] value... When any group owner proposes to buy... it shall be the value on
which disposal is planned and no penalties." **A DB3 penalty is always deducted from the EXITING
member's own net proceeds — never added to what the buyer pays.** The buyer (whoever ends up
with the vacated stake) always pays the full, normal, agreed/planned disposal value, unchanged.
Worked example: agreed value ₹50,00,000, 10% penalty → buyer pays ₹50,00,000 in full, exiting
member nets ₹45,00,000.

**Where the ₹5,00,000 penalty difference actually goes — the real architecture, also the
owner's own words, built as a direct follow-up the same day**: it is not lost. It is owed BY the
exiting member TO the remaining existing shareholders (every active member other than the
exiting one, as they stood immediately before the exit), split proportionately to THEIR OWN
pre-exit stake percentages — e.g. remaining members at 30%/20% split a ₹5,00,000 penalty as
₹3,00,000/₹2,00,000. This holds **regardless of who ends up buying** the vacated stake (a single
claimer, a proportionate auto-distribution among all remaining members, or in principle an
outside/Platform buyer under DB2(b)'s open-market channel — only the first two mechanisms
actually exist in this codebase). **A remaining shareholder who is also the buyer still collects
their own proportionate penalty cut** on top of whatever they pay to buy — the penalty split
depends only on who held stake before the exit, never on who's buying.

**The buyer-determination mechanisms** (both pre-existing, now feeding the penalty split too):
- `claim($groupId, $exitId)` — any other active member can claim the FULL vacated stake first,
  paying the full agreed value for it.
- `runDistribution()` (shared by the admin's early-trigger `distributeProportionately()` and the
  automatic `autoDistribute()`) — splits the vacated stake proportionately among ALL remaining
  members by their existing relative stake, each owing a proportionate slice of the agreed value
  for their own absorbed portion. The automatic path fires from a new 7-day claim window
  (`app/Jobs/CheckExitClaimWindow.php`, registered in `bootstrap/app.php`'s own schedule) —
  deliberately compares the stored `claim_deadline_at` directly against `now()` rather than any
  `diffIn*()` call, to avoid reintroducing the exact sign bug this session already caught twice
  elsewhere.
- Neither mechanism touches `group_members` immediately anymore — see the sign-off gate below.

**"Minutes of sale" — a genuine 4th stage in the existing 3-stage legal document system** (see
that section above): the owner's own instruction, once the gap was raised — "an answer, not a
guess" wasn't possible here since the owner was asked directly and gave 4 explicit decisions
(penalty always distributed regardless of buyer; a buying remaining-shareholder still gets their
cut; the record becomes a 4th document stage; a real signature gate before the transfer
executes). `claim()`/`runDistribution()` now only DETERMINE the terms (who owes what, who
receives what) and generate an unsigned PDF (`resources/views/pdf/exit-sale-record.blade.php`,
reusing `BuildsAccordDocumentData::commonAgreementDetails()` for the shared property/member/DB-
term boilerplate, same as the other 3 stages) — the actual stake transfer is deferred to:
- **`signExitRecord()`** (new route `POST /groups/{id}/exit/{exitId}/sign`) — every required
  signer (the exiting member + everyone appearing in the buyer breakdown + everyone appearing in
  the penalty breakdown, deduplicated — a member who is both signs once, covering everything that
  applies to them) must tick "I agree" + type their legal name (same mechanism as the other 3
  stages, new table `group_exit_signatures`, one row per `(exit_id, member_id)`). The PDF
  re-renders after every signature (`regeneratePdfAfterSign()`'s own precedent, re-applied here
  deliberately — this exact gap was a real bug caught once already in the original 3-stage
  build and must not be reintroduced). The moment the LAST required signer signs, one atomic
  transaction executes: the exiting member's row flips to `status='exited'`; each buyer's
  `stake_pct` increases by their own absorbed portion; `stake_transferred_at` is set; the PDF
  renders one final time reflecting the completed state; a group chat message confirms the real
  numbers.
- `Groups/Exit.vue` shows the full buyer and penalty breakdowns as real tables (not just the two
  summary figures), the current viewer's own combined obligation, the live signed-so-far list,
  and — once `stake_transferred_at` is set — the final confirmed state.

**Verified live, the owner's exact worked example, reproduced independently twice (once by the
build itself, once by a separate verification pass)**: property ₹1 crore, exiting member at
50% (agreed value ₹50,00,000), DB2(a)+DB3(c) → 10% penalty. M2 (a 30% remaining member) claims
the vacated 50%: `penalty_amount_inr`=₹5,00,000 exactly; `penalty_breakdown` gives M2 ₹3,00,000
and M3 (20%) ₹2,00,000 exactly; M2 (the claimer) correctly owes ₹50,00,000 as buyer AND
separately collects their own ₹3,00,000 penalty cut; before any signatures, `group_members` is
completely untouched (M1 still `active`, M2 still 30%); after 2 of 3 required signers, still
untouched; only once the 3rd (the exiting member themselves) signs does the transfer execute
atomically — M1→`exited`, M2→80%, M3 stays 20% (cash only, no stake change), total exactly 100%.
The `autoDistribute()` path (both remaining members absorbing a proportionate slice as buyers
AND both receiving their penalty cut) and the no-penalty case (DB2 options (c)/(d)/(e), where
`penalty_breakdown` is correctly empty and the required-signer set shrinks accordingly) were also
verified. Guard rails confirmed: a non-member of the group is rejected outright; signing an
already-`completed` exit is rejected.

**A group with no resolved DB2/DB3 at all** (`store()`): rather than inventing a fallback
mechanism, the member's stake is routed straight into Restructure Your Asset instead — "list it
... to find new co-owners" — reusing an existing real flow rather than building a second one for
an edge case.

### Real bugs found and fixed this batch, beyond what was explicitly asked for

- **`app/Jobs/Check48hrWindow.php` (already live in production)** had the exact same Carbon
  `diffInHours()` signed-difference bug independently found in the two new scheduled jobs this
  round — confirmed with a live `php -r` sign test against this project's actual Carbon version,
  then fixed directly (added the missing `absolute: true` argument). Net effect before the fix:
  the 48hr self-correction window has, as far as can be determined, never once actually closed
  via elapsed time in production — only ever via the separate "all members voted" early-close
  path. Found independently of any build task, by verifying a fork's own flagged-but-unconfirmed
  suspicion rather than taking it on faith.
- **`resources/js/Pages/GrowthStory.vue`** had the literal placeholder text `[Website Name]`
  hardcoded unconditionally (not a content-missing fallback — a real template literal) in its
  header and footer. Found by static review during the session's own proof-check pass, fixed to
  "WeGrowTogetherr."
- **`ExitTermsResolver.php`/`GroupExitController.php`** originally computed the buyer/seller
  figures but never computed or persisted the penalty AMOUNT itself — surfaced the moment the
  penalty-distribution build's own first live test came back with an empty `penalty_breakdown`.

### Separate, pre-existing, NOT fixed — flagged, explicitly out of scope

The recovered `php artisan import:kr-data` CLI command (Still Open #24) crashes partway through
seeding `kr_texts` on a `label` column that doesn't exist in the real schema (the real column is
`title`) — found while seeding DB2/DB3 test data for this round's verification, confirmed
unrelated to anything built this round. Not touched, consistent with item 24's own
characterization of these recovered commands as "ops-convenience... not load-bearing" (the real
admin web UI's `DataImportController` is the actual, correct writer and is unaffected).

### Verification discipline this round

Every one of the 3 sequential builds above was dispatched as a background fork, then
independently re-verified — not trusted from its own report — against a fresh, disposable
Postgres 16 database (migrations run clean, `php -l` on every touched file, `npm run build`
clean, live reproductions of the owner's own exact worked numbers via direct controller calls).
This discipline is what caught the `Check48hrWindow.php` production bug (a fork flagged it as a
suspicion but didn't confirm or fix it; independent verification confirmed and fixed it) and the
`GrowthStory.vue` placeholder bug (neither fork's own report mentioned it; found by reading the
rendered template directly). All disposable databases dropped and scratch test files removed
after each pass; nothing committed until the owner's own explicit review and go-ahead.

### Deliberately deferred / explicitly out of scope this round

- No real payment/escrow rails exist anywhere in this app (Still Open #7, unchanged) — every
  rupee figure in the Exit flow (buyer pays, seller nets, penalty shares) is informational/
  display-only, matching this app's existing honesty convention elsewhere, not a claim that real
  money moves automatically.
- **[DONE 2 Dec 2026]** Form Your own Group's inner-layer verification, for all 6 remaining
  action types beyond `invest` — see the new "2 Dec 2026 build" section below.
- **[DONE 2 Dec 2026]** An outside/Platform buyer for Exit Your Investment — see the new
  "2 Dec 2026 build" section below.

---

## Right Partners Hero + Seven Steps swipe deck (built, deployed 27–28 Oct 2026)

- **Right Partners Hero** — a new landing-page section (`RightPartnersHero.vue` +
  `landing_content_blocks` sections `right_partners_hero`/`market_comparison`) built from several
  rounds of owner mockup review: an opening narrative on Gen Z/millennials being priced out of
  real estate, a two-line headline, 3 "how it happens" paragraphs, Get Started/Learn More CTAs,
  and a 4-row "Who Really Owns the Asset?" market comparison (REIT/SM-REIT/FOP promoter model vs.
  this platform's own direct-LLP-co-ownership model). Inserted just below the hero banner, before
  "Why invest through WeGrowTogetherr." Also fixed the same day: the mobile nav's tabs were fully
  hidden (`display:none`) below 720px — rebuilt as a horizontally-swipeable, hidden-scrollbar
  strip instead.
- **Seven Steps swipe deck** — the old text carousel replaced with `StepsToGrowDeck.vue`, a
  phone-frame card stack ported from an Artifact mockup built against a user-supplied Next.js
  design handoff (re-implemented in Vue, not copied): drag/tap/keyboard swipe, progress pips,
  counter pill, a wiggling hashtag sticker per step, and a rupee-note rain finale on the last
  card with a pulsing "Congratulations!" button. A migration swaps the step_5/step_6 content
  values (Blockchain Record now at position 5, Create Values/Own the Asset at position 6, per
  the owner's own correction) and adds a `step_N_tag` block per step (Step 1 renamed "Let's
  start," no "#" prefix, per the owner's exact wording).
- **Further landing-page corrections, same round**: hero tagline top-aligned with the headline
  (was vertically centered); the hero's own "Invest" button removed; "About Us"/"Get Started"
  removed from the top nav bar (both already exist elsewhere); the remaining tabs restructured
  into one right-aligned cluster — What Is Unique, FAQ, Services▾, More▾, Login, in that order;
  the Right Partners Hero's narrative/headline widened to ~1040px so each headline line fits on
  one line; its market-comparison block given a subtle separating border/background and larger
  body/tag font sizes.
- Two open items flagged to the owner, not silently decided: whether the "Create Your Growth
  Story" nav pill (not named in the owner's own "remaining tabs" list) should also be removed;
  and whether "Get Started" connecting "below the headline" meant repositioning the CTA
  structurally above the 3 explain paragraphs, or was confirming the existing wiring (read as
  the latter — no reposition made).
- **Verified live** (disposable Postgres 16, `npm run build` clean, real `php artisan serve` +
  headless-Chromium screenshots at each step of the deck including the swapped steps 5/6 and the
  rupee-rain finale, zero console errors throughout).
- **[DEPLOYED 28 Oct 2026]** Committed (`e56fa8d`, `a009cb8`, `8c24d38`) and pushed, then
  deployed to EC2 together with the full backlog that had built up since the last confirmed
  deploy (`e31c6f1`, 23 Oct) — 11 new migrations in total: the Create Your Growth Story/
  Restructure Your Asset/Form Your own Group/Exit Your Investment tables (item 45), the Question
  Proposals admin-decision fields (item 48), `right_partners_hero`/`market_comparison` content,
  and the Seven Steps swap. `php artisan migrate:status` on the server confirmed all 11 as
  `Ran`; `schedule:list` confirmed the two new scheduled jobs (`CheckExitClaimWindow`,
  `CheckSelfFormedGroupActionWindow`) registered correctly; the Supervisor-managed queue worker
  was restarted; live HTTPS checks against `/`, `/faq`, `/properties`, `/lease/new`, and
  `/create-your-growth-story` all returned `200`. One real pre-existing server artifact found
  and cleared before this deploy, unrelated to anything built this session: a leftover backup
  directory (`app/Console.old-server-only-backup/`, the original `Kernel.php`/CLI commands
  renamed aside rather than deleted during item 24's 19 Oct fix) was moved out of the repo
  folder to `~/console-old-backup-19oct2026` on the server rather than deleted, since it was
  untracked and this file's own rule is to investigate before removing anything not created this
  session.
- **This same deploy also caught up a backlog of earlier "Not committed/pushed"/"Not yet
  deployed" notes elsewhere in this file that had simply gone stale** (items 21, 23, 25, 44, 48,
  and the 18 Oct footer build) — each was re-checked against the real git log and the live
  server before being corrected in place, rather than left to accumulate further. Same
  stale-note discipline as items 17/18/43.

---

## Deadline-Driven Consensus Closure Chain (KR2/BATNA/MAQ) — built 25 Nov 2026

Closes the gap this session's own design discussion surfaced: before this build, a group could
sit indefinitely at any point past the 48hr window with zero further automatic action — BATNA
and MAQ both required a human admin to manually click a button, with no deadline on either, and
a MAQ shortfall simply stayed open forever. Built from the owner's own stage-by-stage
specification, agreed across several design-only rounds before any code was written:

**The chain**: 48hr window closes → **3-day wait** → **KR2** (a genuinely separate, real GOAL-
engine round, not the window's own round-2 revision it had been conflated with before) → **3-day
KR2 response window** → **3-day wait** → **BATNA** → **5-day BATNA response window** → **MAQ**
(fires immediately, no further wait). Any single active member may pull KR2 or BATNA forward
early via a "Request Now" tab, skipping the wait; every activation notifies the whole group
in-chat ("an effort via X is being tried to attempt consensus") and is logged to a new
`consensus_timeline_events` audit table, matching this app's existing `vote_history` convention.

**MAQ failure, the owner's own framing**: at the response deadline, anyone who hasn't accepted
majority governance (an explicit "no," or simply never responding) is read as rigid — but only
forcibly moved to Reserve List if the remaining stake would still clear the existing
`min_consensus_bloc_pct` floor (reused from the original MAQ design, not reinvented), so a small
rigid bloc can never dictate to a majority by being reserved past that point. If removing the
rigid bloc resolves the question, the group proceeds normally into stake reconciliation — the
existing Share Increase mechanism is what closes the resulting gap, same as any other stake
shortfall in this app. If the rigid bloc is too large to reserve at all, that's the genuine
stall: the group enters `consensus_stalled`, and a transparent "consensus is not succeeding"
notice — naming exactly where each DB question stands — goes out to **active and reserve-listed
members alike** (not just the active pool), re-firing every 7 days for as long as the group
stays stuck, never sent once and forgotten.

**Concept (i)/(ii)** — the proactive sub-coalition self-fund invitation discussed and agreed this
session: once ≥40% of the property's stake has been tendered, every recompute also checks
whether any mutually-aligned bloc holds ≥60% combined stake — the full set (Concept i), or after
hypothetically dropping one unresolved DB question, one active member, or both together (Concept
ii) — and fires a notification + logged `concept_trigger_events` row for every qualifying hit.
Deliberately **not deduplicated** — a repeated hit on a later recompute is its own distinct
logged/notified event every time, per the owner's own explicit instruction ("That shall be
another event offer. We shall send that also with event detailing.").

**New config** (`config/consensus.php`, same admin-editable convention as `maq_threshold_pct`):
`kr2_wait_days`/`kr2_response_days` (3/3), `batna_wait_days`/`batna_response_days` (3/5),
`maq_response_hours` (72 — no explicit number was ever given for MAQ's own response period,
defaults to the owner's own stated general fallback rule), `stall_notice_interval_days` (7),
`concept_min_tendered_pct`/`concept_aligned_pct` (40/60).

**New tables** (migration `2026_11_25_000001`): `consensus_timeline_events`,
`concept_trigger_events`, plus `groups.stage_entered_at` (stamped every real stage transition,
never read from `updated_at`, which churns for unrelated reasons) and 3 new `groups.status`
values (`kr2_pending`, `batna_pending`, `consensus_stalled`).

**4 new scheduled jobs** (`CheckKr2Window`, `CheckBatnaWindow`, `CheckMaqWindow`,
`CheckConsensusStall`), registered in `bootstrap/app.php` the same way `Check48hrWindow` already
is — needs nothing beyond the existing EC2 cron entry once deployed.

### Follow-up integration pass, same day — real bugs found, KR2/BATNA/MAQ firing cut into the new build

A deliberately adversarial second pass, checked by the owner's own repeated, pointed questioning
rather than left at the first "looks consistent" pass — found real bugs the first pass missed,
consistent with this project's own standing discipline (see items 17/18/43's "never gloss over a
correction" precedent):

- **A genuine data-destruction bug**: KR2's own GOAL firing and BATNA's own firing both wrote to
  `goal_assignments` keyed at `round=3` — the same `(group,member,question,round)` row. Since
  BATNA always fires after KR2 in the real chain, BATNA's own write silently overwrote and
  destroyed KR2's stored message every time. Moved BATNA to `round=2` (confirmed free by
  grepping every `goal_assignments.round` reference in the app).
- `VoterController::batna()`'s own "member's current position" read was still hardcoded to the
  OLD `votes.round=2` (the window revision) — a member who revised during KR2's own round=3
  response window had that revision silently ignored. Fixed to read the real latest current
  vote, same definition `ConsensusEngineService::tally()` already uses everywhere else.
- The live, per-response MAQ resolution path (`VoterController::evaluateMaq()`) had no
  `min_consensus_bloc_pct` floor check at all, unlike the new deadline-forced path — added the
  same floor to both, so there's one rule, not two.
- KR2's response-window countdown was computed from the member's own page-load time instead of
  the real `stage_entered_at`, showing a fresh, wrong countdown on every visit. Anchored to the
  real deadline.
- **4 independent status-label maps** (`DashboardController::statusLabel()`, `GroupHome.vue`,
  `Admin/Dashboard.vue`, `Admin/GroupDetail.vue` — the last two byte-for-byte identical copies of
  each other) were all missing the 3 new statuses, found by grep, not assumed. `GroupHome.vue`'s
  own progress stepper was worse than cosmetic: its fallback silently **reset the display back
  to "Setup"** for any status it didn't recognize, which a group sitting in a mid-chain state
  would have hit every time. All 4 fixed; the stepper's fallback now finds the furthest real
  stage actually reached instead of resetting.
- Admin's manual KR2/BATNA/MAQ trigger buttons fired unconditionally from ANY group status,
  completely bypassing the new timed sequencing — gated to the exact same precondition the
  automatic clock and member early-request already require, verified live both directions
  (blocked when out of sequence, fires correctly when the state is legitimate).
- The 18 Oct MAQ exclusion-consent route (`POST /groups/{id}/maq/{questionId}/consent`,
  `VoterController::maqConsentSubmit()`) was still fully live and reachable despite its own
  neighbouring comment already claiming the mechanism was retired — `maq()`'s own display had
  stopped populating the `consent` key that `Groups/Maq.vue`'s "BACK-CONSENT NEEDED" block
  depends on, so the UI was inert, but the backend route would still execute the full legacy
  trial computation and write real rows to `maq_exclusion_consents` if hit directly. Parked for
  real: the route stays registered (same convention as everything else retired in this app), the
  handler now refuses every call. Verified live: a direct call writes zero rows.
- `FireBatna`'s own `SendKrTexts::dispatch()` call was left reading the old round after the
  round-2/3 fix above, meaning BATNA's own messages would never have been marked dispatched at
  all; its "bundle prior GOAL messages" query also included its own round, which would have
  bundled a member's own prior BATNA message into itself on any re-fire. Both fixed.
- **A stale-timestamp bug in `StakeFillController`'s own stall-recovery fix** (added the same
  day): it flipped status to `'maq'` without restamping `stage_entered_at` before re-checking
  resolution — if the fill didn't fully resolve things, the group would sit at `'maq'` with a
  days-old timestamp, and `CheckMaqWindow`'s very next run would treat the response window as
  already expired and immediately re-run forced reservation a second time. Fixed by removing the
  unnecessary intermediate status flip entirely (simpler and more correct than restamping).
- **A real, pre-existing production-crash bug** (from the 24 Nov restoration, not introduced by
  this build, but exposed by this build's own much more frequent recompute):
  `group_consensus.mass_position` is `varchar(60)`, but `driverDecision()`'s own `MAJORITY_PUSH`
  message ("Majority leads anchor by X% — social proof of majority is the primary lever") is
  ~83 characters — any real group whose majority diverges from anchor by more than 30 points
  would have crashed on recompute. Reproduced live, widened to 160 via migration
  `2026_11_25_000002`.

**Architecture change, per the owner's own explicit instruction** ("copy or cut that into new
build since you are using... park the old"): `ConsensusTimelineService::fireKr2GoalEngine()`/
`fireBatnaDialogue()`/`fireMaqNotice()` now contain the full, literal content cut from
`FireGoalEngine`/`FireBatna`/`FireMaq`'s own `handle()` methods, rather than dispatching those
job classes — KR2's own copy is hardcoded to `round=3`/`basket='DB'` since it's never anything
else. `FireBatna.php` and `FireMaq.php` are now **parked**: confirmed by grep to have no
remaining caller anywhere in the app, kept in place only as reference, same "never delete"
convention as every other retired mechanism in this project. `FireGoalEngine.php` itself is
unchanged in behaviour and still serves KR1 (`round=1`, via `AllMembersVoted`→
`TriggerGoalEngine`) and MH/MI's own `round=1` firing — neither of which is part of this build,
so neither was touched or duplicated.

**Verified live** (disposable Postgres 16, created and torn down repeatedly across this build
and every fix in the follow-up pass): 5 distinct scenarios, each re-run after every subsequent
fix — the full chain end to end (window close → kr2_pending → KR2 → batna_pending → BATNA → MAQ
→ reserved → resolved), a genuine stall where the rigid bloc exceeds the floor (nobody reserved,
stall notice fires, re-fires correctly after 7 days and not before), the Concept (i)/(ii) engine
(exact worked stake numbers, non-deduplicated event logging confirmed by firing it twice),
`VoterController::batna()`'s display directly exercised through the real controller (confirmed a
KR2 revision correctly overrides a stale KR1 position), and the stale-timestamp stall-recovery
fix (confirmed `CheckMaqWindow` correctly ignores a `consensus_stalled` group it has no business
touching). `npm run build` clean after every round. `php -l` clean on every touched file.

**Committed and pushed** (`65075b9`, then the full integration-fix/cut-to-new-build follow-up as
`6304484`) — **not yet deployed to EC2**. Both new migrations (`2026_11_25_000001`,
`2026_11_25_000002`) need `php artisan migrate` there; the deploy's own cache-clear/queue-worker
restart would then pick up the 4 new scheduled jobs (no new crontab entry needed, same
`schedule:run`-every-minute entry already covers them).

---

## Three flagged gaps closed — 2 Dec 2026 build (not yet committed/pushed)

Owner's own explicit 3-part build instruction, closing three items this file had itself
flagged as deliberately deferred across the "Create Your Growth Story" and "3-Stage Legal
Document System" sections above (both now corrected in place to point here).

### (1) Form Your own Group — real verification for all 7 action types

`SelfFormedGroupController::markInnerLayerComplete()` previously cross-checked only
`action_type='invest'` (against a real `property_interests` row); the other 6 were an honest
self-report with zero verification. Closed: `reinvest` reuses the exact same `property_interests`
check as `invest` (re-investing elsewhere is the same real flow). The remaining 5 each check for
a real `properties` row matching `action->target_property_id`, owned by the member
(`seller_user_id = member->user_id`), tagged with the matching `listing_intent` — `create_value`→
`lease`, `restructure`→`part_sale`, `free_up`→`sale`, `divest`→`divest`, `exit`→`exit_share`
(the same tags `SellerPropertyController::stage1Show()`'s own routes already use for each of
these flows). A member can no longer mark their inner layer complete for any of these 7 actions
without a real record behind it.

### (2) Blockchain hashing/timestamping of the Accord Record

`accord_records.blockchain_hash`/`blockchain_block`/`blockchain_stamped_at` had existed, unwritten,
since the table's original migration (comment: "blockchain stamp after all signatures") — the
frontend (`Groups/AccordCard.vue`) and `VoterController` already had full display wiring for
these three fields, confirmed by grep before writing anything; only the write path was missing.
This app's own established framing of "blockchain" elsewhere (Seven Steps Step 6's illustration,
why-invest card 3's "chronologically recorded... non-tamperable") is a tamper-evident hash
chain, not an external blockchain network — built that way, not assumed: a new
`GroupDocumentController::stampBlockchainIfComplete()`, called from `sign()` immediately after a
Consensus Record signature, checks whether every ACTIVE member has now signed that document
specifically (not Deal/Registration Record — Stage 1 is the one carrying the resolved DB/MH/MI
terms this hash is meant to lock in); once true, computes `blockchain_hash = SHA-256(previous
block's own hash + this record's full agreed content + every real signature + a timestamp)` and
a sequential `blockchain_block` number (chained across every group's own Consensus Record — one
shared ledger, not one per group), writes all 3 fields, posts a group-chat notice, and never
re-stamps once set (an append-only entry). Run BEFORE `regeneratePdfAfterSign()` in the same
request, so the one PDF render that completes the signature set already shows the stamp rather
than needing a second sign to catch up; `consensus-record.blade.php`'s own footer updated to
state the real stamp (block number, hash prefix, timestamp) once present, instead of the old
unconditional "not yet active on this document" line.

### (3) Exit Your Investment — real outside/Platform-buyer relisting

Owner's own exact spec: the vacated stake "shall request admin and the property shall be
approved as any property with % as not to be sold/retained and only % to be sold shall be
reflected in listing" (i.e. the existing Restructure Your Asset/`part_sale` shape, reused rather
than inventing a parallel one) "with only difference that the seller options/choices become
first select to be accepted by any new user as response to DB, MH and MI as fixed as filled by
Seller" (the new investor accepts the group's own already-resolved terms, no fresh vote,
for a window), "if there is no success in 14 days then user may open to vote by new voters."

**Built**:
- Migration `2026_12_02_000001_add_exit_relisting_to_outside_buyers.php` — `properties.
  relisting_of_exit_id` (nullable FK → `group_member_exits`, marks a listing as a clone created
  specifically to offer one exit's vacated stake to an outside buyer) and 7 new columns on
  `group_member_exits` (`relisting_status` requested/approved/rejected, `relisting_requested_by`/
  `_at`, `relisting_decided_by`/`_at`, `relisted_property_id`, `fixed_terms_deadline_at`).
- `GroupExitController::requestRelisting()` (new route `POST /groups/{id}/exit/{exitId}/
  request-relisting`) — the exiting member (or admin) asks admin to consider an outside buyer,
  on an exit still genuinely `open_for_claim`. Pure request step, per "it shall request admin" —
  never automatic.
- `Admin\AdminController::exitRelistingQueue()`/`approveExitRelisting()`/`rejectExitRelisting()`
  (new routes under `/admin/exit-relistings`, new `Admin/ExitRelistings.vue` page, linked from a
  new Dashboard ADMIN PANEL row, same one-glance-visibility convention every other admin queue
  in this app already uses) — approving **clones the group's own property row** (generic
  array-copy, drop `id`/`reference_code`, generate a fresh one from the same
  `properties_reference_seq` every other reference code uses) into a standalone listing:
  `listing_intent='part_sale'`, `restructure_sell_pct = ` the exit's own vacated `stake_pct`
  (never the whole property — the rest stays owned by the group's remaining members, untouched),
  `seller_user_id` = the exiting member's own user id, admin-approved outright (this property is
  already known/live, not a fresh seller submission needing Stage 1-3 review), and a 14-day
  `fixed_terms_deadline_at` window.
- `GroupExitController::admitRelistingBuyer()` (public method, called from a new
  `AdminController::approveRelistingInterest()` branch inside `approveInterest()` — detected by
  the property's own `relisting_of_exit_id`, which skips the normal new-group-or-existing-
  group-by-`property_id` logic entirely and resolves the REAL existing group straight from the
  exit row instead) — admits the outside investor as a **brand-new** `group_members` row
  (`stake_pct` starts at `0`, since they were never in this group before) rather than reusing
  `claim()`'s existing-member path; builds the exact same single-buyer `buyer_breakdown` (full
  vacated %) and pre-exit-stake-proportionate `penalty_breakdown` `claim()` already builds,
  flips the exit to `pending_signatures`, and deactivates the now-filled relisted listing. Zero
  changes needed to `signExitRecord()` — its own existing update-loop (`stake_pct += their
  portion`) lands the new member at exactly the vacated % once every required signer (the
  exiting member + the new buyer + every pre-exit penalty recipient) has signed, the same
  tick+typed-name Minutes of Sale mechanism already built for the internal claim/distribute
  paths. **Fixed-terms acceptance**: while `now() <= fixed_terms_deadline_at`, every currently-
  resolved `group_consensus` row (DB, MH, and MI baskets alike — not filtered by basket) gets a
  real `votes` row auto-cast for the new member at the resolved majority option, round 1,
  tagged in `concern_text`, logged via `vote_history` (`exit_fixed_terms`) — no fresh vote on
  anything already resolved. After the window lapses, a later joiner on the same still-open
  listing just votes normally, like any other late-joining member (item 27, unchanged).
- `GroupExitController::deactivateRelistingIfAny()` (shared helper, called from `claim()`,
  `runDistribution()`, and `admitRelistingBuyer()` alike) — whichever of the 3 paths (internal
  claim, internal proportionate distribution, outside relisting) takes the vacated stake first,
  the other two are no longer live: the relisted listing (if any) is deactivated, and
  `admitRelistingBuyer()`/`claim()`/`runDistribution()` all re-check `status === 'open_for_claim'`
  before acting, so a race between an internal claim and an outside admission can't double-grant
  the same vacated stake.
- `Groups/Exit.vue` — a "Request an Outside Buyer (needs admin approval) →" button on the
  exiting member's own open exit (shown only while no relisting request exists yet), plus a
  live status line (requested/approved-with-deadline/rejected).

**Real bug found and fixed during live verification, not static review**: the first pass's
`admitRelistingBuyer()` logged the new member's initial `0`% stake to `vote_history` with the
value `'0 (pending exit transfer)'` — `vote_history.response_value` is `varchar(20)`, and that
string is 26 characters, so the very first live test threw a real `SQLSTATE[22001]` truncation
error on the actual insert, not a hypothetical. Shortened to `'0'` (the real % lands only once
`signExitRecord()` executes the transfer, already logged separately there via its own
`stake_change` entry) — same discipline this app already applied once before to the
`maq_consent` tag for the identical reason. The new `exit_relisting_fixed_terms` tag (27 chars)
had the same latent issue, caught the same way before it was ever exercised with a value long
enough to trip it; shortened to `exit_fixed_terms`.

**Verified live** (disposable Postgres 16, created and torn down across 3 separate runs within
this build): Part 1 — a `restructure` action correctly verified against a real `part_sale`
listing seeded by the member, and a `create_value` action correctly rejected (422) against that
same listing (wrong `listing_intent`). Part 2 — two separate groups' Consensus Records each
correctly stamped the moment their last active member signed, with block numbers chaining
sequentially across groups (`#1`, then `#2`) as a single shared ledger. Part 3, full chain —
exit created → relisting requested → admin-approved (cloned listing confirmed `part_sale`,
exactly the vacated %, seeded from the exiting member, `is_active`) → a genuinely outside
investor's `property_interests` approved straight into the EXISTING group (not a new one, at
the exact vacated %) → a brand-new `group_members` row at `stake_pct=0` → auto-cast fixed-term
votes confirmed on both resolved questions → relisted listing deactivated → all 3 required
signers (exiting member, new buyer, remaining member) signed, the first 2 correctly leaving it
`pending_signatures`, the 3rd correctly executing the atomic transfer (buyer → exactly the
vacated %, exiting member → `exited`). Separately, the full penalty-distribution path with a
real 10% DB3 penalty: `penalty_amount_inr` computed correctly (₹5,00,000 on a ₹50,00,000 agreed
value), the full penalty correctly credited to the one pre-exit remaining member (never the new
outside buyer, who held no stake before the exit), and the same 3-signer gate confirmed again.
A separate negative-path run confirmed an internal `claim()` winning the race correctly
deactivates a still-pending outside relisting, and `admitRelistingBuyer()` correctly refuses
(422) once that's happened. `npm run build` clean (148 PWA precache entries). Disposable
Postgres dropped, scratch test scripts removed, `git status` confirmed only the expected files
touched.

**Not yet committed/pushed** — per the standing rule, awaiting the owner's explicit go-ahead.

---

## Onboarding v2 — mobile OTP + password + role (built 15 Dec 2026, local only, not deployed)

Owner's spec: sign-up verifies the mobile by OTP once, then the user creates a password and
picks a role; later logins are mobile + password; forgot password re-verifies the same
registered mobile by OTP, shown masked as `9*******98` (first digit + last two).

- Login ID is the **mobile number**, not the name (owner chose this after it was pointed out
  that names aren't unique).
- **One main role per user**, `users.role` (migration `2026_12_15_000001`, also adds
  `password` and `phone_verified_at`, all nullable). Roles live in `config/roles.php`; the
  service/partner keys match `resource_providers.provider_type`.
- **FUTURE (owner's instruction): every role gets its own dashboard for its own activities.**
  Not built — today all roles land on the same `/dashboard`. `users.role` is shared to the
  frontend as `auth.user.role` so the dashboard can branch on it when that work starts.
- Pre-password users keep their account: login tells them to verify once via Forgot password,
  then `EnsureRoleChosen` sends anyone without a role (admins exempt) to `/onboarding/role`.
- OTP provider is switchable: `OTP_PROVIDER=server` (SmsOtpSender) or `firebase` (Firebase
  Phone Auth; `FirebaseTokenVerifier` checks the ID token). No user row is created until the
  number is verified and a password is set. The old OTP-only `/verify-otp` login is retired.
- Not yet switched to this: the seller listing "verify your mobile" OTP (Sell flow).
- Fixed test OTP (`TEST_OTP_PHONES` / `TEST_OTP_CODE`) works on `local` **and `staging`**
  (16 Dec 2026, owner chose this so staging can be tested before Firebase Blaze is on). It
  never applies in production. Staging's `.env` must list only dummy numbers (9999900001,
  9999900002) -- staging holds a copy of real users, so a real user's or admin's number there
  would let anyone log in as them. Firebase needs the Blaze plan for phone auth
  (`BILLING_NOT_ENABLED` on the free plan); India is allowed in its SMS region policy.
- Sign-up order changed 17 Dec 2026 (owner): details (name, mobile, city) -> OTP -> "I am
  joining as" role -> password. The role is sent with the password to `/register/complete`
  and validated there; `/register/otp` no longer takes a role. `auth.user.is_admin` is now
  shared to the frontend so AppLayout's Admin link actually shows for admins.

## Admin login + roles & permissions (built 19 Dec 2026, local only, not deployed)

- Admins log in at `/admin/login` with an **Admin ID** (`users.username`, case-insensitive)
  and password -- no OTP. Logged-out visitors of `/admin/*` are sent there; everyone else to
  `/login`. Rate limit `admin-login` (5/min per ID, 15/min per IP).
- `users.is_admin` still means "active admin" (every older is_admin check keeps working;
  deactivating sets it false). `users.admin_role_id` -> `admin_roles`; roles hold
  `admin_permissions` via `admin_role_permission`. The `super-admin` role always has
  everything. The migration gave every existing admin the Super Admin role.
- Permission keys and the route-name -> permission map live in
  `config/admin_permissions.php`; `AdminAccessMiddleware` (alias `admin`) checks them on
  every `/admin` route. An admin route missing from the map is Super Admin only. New key:
  add it there, then `php artisan admin:sync-permissions`.
- Screens: `/admin/staff` (Admin users), `/admin/roles` (Roles & Permissions),
  `/admin/audit-log` (`admin_audit_logs`: logins, failed logins, staff and role changes).
  Safety rules: no self-deactivation, the last active Super Admin can't be demoted or
  deactivated, only a Super Admin can give the Super Admin role or edit a Super Admin.
- Set an admin's ID/password from the server (password on stdin, never on the command line):
  `printf '%s' '<password>' | php artisan admin:credentials 919873426767 PSS --super`
- Owner's admin: P SS, mobile 9873426767, Admin ID `PSS` (password not recorded here).

---

## Admin > Marketing: SEO, traffic, Google tracking & listing (built 19 Dec 2026, local only, not deployed)

One admin page at `/admin/marketing` (sidebar "Marketing > SEO & Traffic"), 4 tabs:
- **Traffic**: built-in, cookie-free visit counter (`page_views` table, written by
  `TrackPageView` middleware → `Marketing::track()` after the response). Stores no IP; the
  visitor id is a 16-char hash that changes daily, so "visitors" = unique visitors per day added up.
  Skips bots, admins, private paths (dashboard/admin/groups etc.), non-200 and Inertia partial
  requests. Source = referrer domain, falling back to `utm_source` (WhatsApp/apps send no referrer).
  KPI tiles, daily visitors bar chart (with table view), top pages, sources, UTM campaigns,
  devices/browsers. Sign-ups and contact enquiries for conversion.
- **SEO pages**: `seo_pages` table, title/description/share image/noindex/sitemap per public
  path, with a Google result preview and length counters. Property pages build their own title
  and description from the listing (`Marketing::meta()`).
- **Tracking & Google**: GA4, Search Console verification, GTM, Bing, Meta Pixel IDs
  (`marketing_settings` key/value). Snippets go in `app.blade.php` on public pages only, never admin.
- **Google listing**: health checklist + organisation details (JSON-LD on the home page) +
  step-by-step Google Business Profile / Search Console guide.

`/sitemap.xml` and `/robots.txt` are now routes (`public/robots.txt` removed). **Anything other
than APP_ENV=production is kept out of search engines** (robots `Disallow: /` and every page
`noindex`), so staging never gets indexed. Page `<title>` is rendered server-side and updated on
Inertia navigation from the shared `seoTitle` prop (`app.js`), so pages no longer need `<Head title>`.

Permissions: `view_traffic` (view page), `manage_seo` (save anything). New default role
**Marketing Manager** (`view_traffic`, `manage_seo`, `view_analytics`). Migration
`2026_12_19_000002_create_marketing_tables` (run locally). Saves are written to the audit log
as `marketing.*`.

To go live: deploy, run the migration and `php artisan admin:sync-permissions`, then add the
GA4 ID + Search Console code in the Tracking tab on production, verify in Search Console, and
submit `https://wegrowtogetherr.com/sitemap.xml`.
