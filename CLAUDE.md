# RealPro — Project Knowledge Base

Laravel 13.30.1 · Vue 3 · Inertia.js · PostgreSQL 16 · PHP 8.3.6
(corrected 12 Oct 2026: this line previously said "Laravel 11" -- stale/wrong, confirmed
against composer.lock's actual locked version and the installed vendor/ copy; never a real
version this repo ran.)
GitHub: `Realpra/realpro-app` · EC2: `ubuntu@54.221.9.120` `/var/www/realpro`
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

KR1 → Pol.is → Doodle → 48hr window → KR2 → BATNA → MAQ → Valuation Q → Purchase Vote → GO → Accord Card

| Stage | Round | Who receives | Threshold | groups.status value |
|---|---|---|---|---|
| KR1 | 1 | All voters | — (GOAL engine fires) | voting / goal_fired |
| 48hr self-correction | 2 | All voters | — | window_open |
| KR2 | 2 | All voters | 90% weighted | goal_fired |
| BATNA | 3 | Non-anchor voters | — (positive direction check) | batna |
| MAQ | 4 | BATNA non-movers only | 75% of cast votes | maq |
| Valuation Q | — | All active members | 80% weighted by stake | (not in enum — gap) |
| Purchase Vote | — | All active members | 75% of active group | purchase_vote |
| Accord Card | — | All | — | agreement |

MAQ does NOT fire when:
- Voter already at anchor (GOAL-E handles)
- Voter showed positive direction movement in BATNA
- Voter is on DB1 option (d) self-ownership (GOAL-D pathway)
- Voter already answered MAQ=YES on that question in a prior round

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
- status enum(14): forming, active, voting, polis_shown, doodle_shown, window_open, goal_fired, batna, maq, purchase_vote, seller_discussion, agreement, complete (note: valuation missing — gap)
- total_stake_allocated decimal(5,2) default 0
- creation_permitted bool default false
- permitted_at timestamp nullable
- permitted_by UUID nullable

### group_members
UUID PK. One row per user per group.
- group_id UUID FK → groups
- user_id UUID FK → users
- stake_pct decimal(5,2)
- stake_inr decimal(12,2) nullable
- stake_inr_input decimal(12,2) nullable
- stake_entered_as_inr bool default false
- anonymous_label varchar(10) — M1/M2/M3/M4/M5
- status enum: active, waiting_list, reserve_list, exited
- waiting_list_questions JSON nullable
- maq_accepted JSON nullable
- joined_at timestamp
- Unique: (group_id, user_id), (group_id, anonymous_label)

### db_questions
UUID PK. Seeded via xlsx import.
- code varchar(10) unique — DB1/DB2/DB3/VAL/PUR
- label varchar(100)
- question_text text
- anchor_option_code varchar(5)
- consensus_threshold decimal(5,2) default 90.00
- sequence smallint
- is_active bool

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

### escrow_records, property_links, ml_predictions
UUID PKs. Created September 2. Key columns not yet documented in this session.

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
UUID PK. unique(group_id, member_id). vote enum(go/no). reason text nullable.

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
| guidance_matrix_complete.xlsx | 8-domain guidance content | ✗ Decision pending |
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

Still needed before building: the exact per-question hover/help schema, and the exact rule for
mapping a user's registration answers (`liquidity_tier`/`investment_interest`/
`joint_preference`) to which `option_values` they'd likely prioritize — owner's call, not
guessed at.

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

1. **Guidance Matrix build** — confirmed direction is a new `guidance_content` table + new
   per-question hover/help UI (pre-choice, re-shown at review/change). Schema not yet designed.
2. **Registration → option_values mapping** — new logic needed to turn a user's
   `liquidity_tier`/`investment_interest`/`joint_preference` into a personal slice of the
   `option_values` catalog for guidance personalization. Exact mapping rule is owner's decision,
   not guessed at.
3. Minimum viable group check — `purchaseVoteSubmit()`/`valuationQSubmit()` do not enforce the
   ≥50% active-stake guard. Decision: add it?
4. `accordSign()` stub — signature, PDF generation, blockchain stamp not implemented.
5. `groups.status` enum gap — `'valuation'` stage missing from the enum.
6. `vendor/` incomplete in this cloud sandbox — `php artisan` cannot run here (confirmed again
   this session). `php -l` (syntax only) is all this sandbox can verify; real migration runs and
   `composer`-dependent checks must happen on EC2 or locally.
7. Full project history before 2026-10-11 not captured — older sessions need separate review
   before this file is complete.
