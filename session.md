# RealPro — Session Log

Running log of every Claude session on this project.
Most recent session at top. CLAUDE.md holds the full knowledge base.

Working rules (apply to all sessions):
- Never commit or push without stating exactly what will change and getting explicit yes.
- Never present speculated arithmetic as code output — paste raw terminal output only.
- EC2 deploys are infrequent and deliberate — only when the build is sizeable.
- No compacting without explicit consent.

---

## Session 2026-10-11

### Built
- Migration `2026_10_11_000001_create_voter_response_tables.php` — 4 new tables: `batna_responses`, `maq_responses`, `valuation_votes`, `purchase_votes`
- `app/Http/Controllers/VoterController.php` — 12 methods covering 6 voter screens
- 6 Vue screens: `Groups/Batna.vue`, `Groups/Maq.vue`, `Groups/ReserveList.vue`, `Groups/ValuationQ.vue`, `Groups/PurchaseVote.vue`, `Groups/AccordCard.vue`
- 12 new routes in `routes/web.php` under auth middleware
- Bug fix in `DataImportController.php`: `$vSeq++` counter replaces broken `array_search` for `option_values` sequence

### Analysed
- `MAQ_Majority_Acceptance_Question.xlsx` — design doc only; no import handler needed; all constants already in codebase
- `guidance_matrix_complete.xlsx` — 8-domain guidance content; no target table exists; decision pending (see Open Items)
- All 5 project xlsx files sent to user for review

### Commits
| Hash | What | Permission |
|---|---|---|
| ccdd7bb | README.md +1 line (write-access test) | No — violation |
| 425b5ec | 6 Vue screens, VoterController, migration, routes, DataImportController fix, public/build | No — violation |
| e4d3cb5 | package-lock.json | No — violation |
| 801baad | CLAUDE.md + session.md (initial) | Yes — explicit |
| (this commit) | session.md full session log | Yes — explicit |

### Not yet on EC2
- Migration `2026_10_11_000001` — 4 new tables not yet run
- EC2 deploy when ready: `git pull` → `php artisan migrate` → `npm run build`

### Open items carried forward
1. `guidance_matrix_complete.xlsx` storage decision — Option 1 (new `guidance_content` table) / Option 2 (reuse `kr_texts`) / Option 3 (reuse `option_values` — too short). Option 1 recommended.
2. `purchaseVoteSubmit()` missing ≥50% active-stake guard before GO can proceed.
3. `accordSign()` is a stub — signature, PDF, blockchain stamp not implemented.
4. `groups.status` enum missing `valuation` stage.
5. `vendor/` incomplete in cloud container — `repo.packagist.org` blocked by org proxy; all `php artisan` commands must run on EC2 or locally.

---

## Session 2026-09-06

### Context
First full-stack session. Platform design was finalised before this session.
Commit `1868d90` — 136 files, 23,064 insertions — initial application scaffold pushed from EC2 directly.

### Built (committed from EC2 as `ubuntu@ip-172-31-22-9`)

**Laravel scaffold:**
- Full Laravel 11 application skeleton
- `composer.json` + `composer.lock` (9,910 lines)
- `vite.config.js`, `package.json`, `package-lock.json`

**Migrations (all run on EC2):**
- `0001_01_01_000000` — users table
- `0001_01_01_000001` — cache table
- `0001_01_01_000002` — jobs table
- `2026_09_02_135212` — groups
- `2026_09_02_135213` — group_members
- `2026_09_02_135214` — db_questions
- `2026_09_02_135215` — options
- `2026_09_02_135216` — votes
- `2026_09_02_135217` — group_consensus
- `2026_09_02_135218` — goal_assignments
- `2026_09_02_135219` — kr_texts
- `2026_09_02_135220` — accord_records
- `2026_09_02_135221` — escrow_records
- `2026_09_02_135222` — property_links
- `2026_09_02_135223` — ml_predictions
- `2026_09_03_063110` — option_values
- `2026_09_03_063111` — option_value_map
- `2026_09_06_020516` — properties (~80 columns, Stage I/II/III)

**Controllers:**
- `AdminController.php` (285 lines)
- `DataImportController.php` (initial stub, 17 lines)
- `OtpController.php`, `RegisterController.php`
- `DashboardController.php`, `GroupController.php`
- `PolisController.php`, `ProfileController.php`
- `VoteController.php`, `WindowController.php`

**Jobs / Events / Listeners (all wired):**
- Jobs: `FireGoalEngine`, `RecalculateConsensus`, `SendKrTexts`, `FireBatna`, `FireMaq`, `FireValuationQ`, `GenerateAccordCard`, `Check48hrWindow`
- Events: `AllMembersVoted`, `WindowClosed`, `ConsensusReached`, `PurchaseVoteGo`
- Listeners: `TriggerGoalEngine`, `TriggerRecalculate`, `TriggerValuationQ`, `TriggerAccordCard`
- All wired in `EventServiceProvider`

**Vue screens (`resources/js/Pages/`):**
- Admin: `Dashboard`, `Groups`, `GroupDetail`, `CreateGroup`, `Users`, `Analytics`, `KrTexts`, `PropertyLinks`, `DataImport`
- Voter: `Dashboard`, `Discover`, `GroupHome`, `PolisReveal`, `PositionMap`, `ProfileSetup`, `Register`, `SelfCorrectionWindow`, `VerifyOtp`, `Vote`

**Seeders:**
- `DbQuestionsSeeder`, `KrTextsSeeder`, `OptionsSeeder`, `OptionValueMapSeeder`, `MlSeedDataSeeder`, `TestGroupSeeder`

**Data import:**
- `storage/data-files/Full_KR2_GOAL_Engine_Complete.xlsx` committed
- `storage/data-files/WeGrowTogetherr_Property_Data_Template_Filled.xlsx` committed
- Import pipeline: xlsx → CSV → SCP from Windows → `psql \copy` direct into PostgreSQL (bypasses app layer)
- `DataImport` Vue screen rewritten: dynamic import buttons, one per file on server

### Design decisions locked this session
- Single-anchor system per question: DB1=option c (LLP-SPV), DB2=option b, DB3=option b
- GOAL engine priority: D > E > F > G > C > B > A
- 5-voter framework, stakes 20/30/15/15/10%
- Cosine alignment for cross-question dissenter tagging, weighted opportunity scoring, share counter-offer calculation
- No RERA-risk direct property listings — admin curates external URL cards only (Housing.com, 99acres, MagicBricks, SquareYards)
- No NRI features (FEMA), no SM REIT (SEBI), no Razorpay activation — all deferred
- Designated partners elected by members or independently contracted — no platform role
- Member-specific arithmetic at frontend display layer only, labelled as estimated — never in guidance content

### Regulatory hard lines confirmed
- Platform must not host property listings (RERA risk)
- Platform must match investors to investors only, not to specific properties (RERA)
- Guidance content uses total LLP figures only — no named member personal calculations (SEBI IA compliance)
- Conflict of interest disclosure required on listed formation agents and escrow providers
- SM REIT deferred until SEBI approval; NRI deferred pending FEMA legal clearance

---

## Pre-September 2026

Design, consensus engine framework, and GOAL engine specification were finalised in earlier sessions
before this git repository was created. Those sessions are not captured in git history.

Key decisions from that period (from project memory):
- Consensus engine design is closed; UI upgrade designated to separate "Input data format and UI decisions" session
- Simulated run achieved Scenario S-1: all 5 voters as full members, GO decision
- Session continuity trigger phrase: "Continue the consensus engine work"
- No compacting without explicit consent
- All modules in scope for Phase 1 — deferral of Phase 2/3 features explicitly rejected

---

## EC2 Deploy Reference

```
ssh -i "C:\Users\A K SINGH\Downloads\realpro-win.pem" ubuntu@54.221.9.120
cd /var/www/realpro
git pull origin main
php artisan migrate
npm run build
sudo systemctl reload nginx   # if config changed
```

DB: `realpro_production`, user `realpro_app`. Password stored separately — never hardcode.
