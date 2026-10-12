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
3. **Minimum viable group check, full detail in `Minimum_Viable_Group_Guard.xlsx`** (delivered
   directly, not committed) — `purchaseVoteSubmit()`/`valuationQSubmit()` compute their 75%/80%
   thresholds only against members/voters CURRENTLY active, never against the group's ORIGINAL
   total stake. A group that shrinks from 5 members to 2 (through exits) could still force a
   100%-looking GO vote representing only a fraction of the real original ownership. The
   existing `groups.total_stake_allocated` column (migration comment: "sum of member stakes %")
   is never written or read anywhere -- it looks designed for exactly this guard but is unused.
   Decision needed: add the guard (recommended) or not; same issue as the MAQ-file-flagged gap
   below (not two separate issues).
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
     not guessed at here.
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
5. `groups.status` enum gap, re-scoped per owner's 12 Oct 2026 clarification: Valuation is NOT a
   platform-facilitated stage at all -- it's an external act (member sources a valuer from the
   website or the open market, same as sourcing legal counsel), and once done, the member shares
   the valuation report in a group chat box and it's logged into the property group's
   chronological history. The missing `'valuation'` enum value was never really the gap. The
   REAL gap: **no group chat box and no chronological property-group history/document-log exist
   anywhere in this schema or codebase** (confirmed -- no messages/chat/history/document table
   of any kind among the 20 tables documented above). Sharing a valuation report the way the
   owner describes cannot happen on the platform today. Needs a scoped decision before building:
   at minimum a group-scoped message/document table (sender, body/file, timestamp) and a feed UI
   -- not attempted here without that decision, since it's new scope, not a bug fix.
6. **[DONE]** Queue-worker infra question, found while investigating item 4: `QUEUE_CONNECTION=
   database` (`.env.example`/`config/queue.php`'s own default) -- every `ShouldQueue` job in
   this app (`GenerateAccordCard`, `FireGoalEngine`, `FireBatna`, `FireMaq`) only ever actually
   runs if a persistent `php artisan queue:work` process (or Supervisor-managed equivalent) is
   running on EC2. Nothing in CLAUDE.md records whether one exists. If it doesn't, EVERY queued
   job in the app -- not just the ones audited today -- silently sits in the `jobs` table
   forever and nothing in the GOAL-engine/Accord-card pipeline ever actually fires in
   production. Needs confirming on the EC2 box directly (`sudo systemctl status <worker
   service>` or equivalent), not something checkable from a sandbox.
7. `escrow_records` — migration builds a genuinely well-designed schema (Razorpay order/payment
   ids, a `dormant→pending→held→release_requested→released/refunded/referred_back` status
   workflow, requester/approver/remarks) but has ZERO code anywhere reading or writing it
   (confirmed by repo-wide grep) -- a fully designed, fully unbuilt payment-escrow feature. If
   going live means real money actually changing hands through this platform, this is a large
   missing piece, not a small one.
8. `vendor/` incomplete in this cloud sandbox by default — resolved for this session by
   installing the exact decided stack locally (PHP 8.3.6, PostgreSQL 16, Laravel 13.30.1 via a
   real `composer install`) and verifying every fix above against it directly; this sandbox has
   no persistent disk, so a future session starting fresh will need to redo that setup (or work
   from EC2/locally) before `php artisan` works again here.
9. Full project history before 2026-10-11 not captured — older sessions need separate review
   before this file is complete.
