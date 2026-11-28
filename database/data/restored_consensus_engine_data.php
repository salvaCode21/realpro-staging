<?php

// Restored 24 Nov 2026 from the original pre-Claude-Code design files the owner uploaded
// this session (CoBuy_ConsensusMatrix_V6.xlsx "3 — Pivot & KR Engine" sheet for anchor
// options/rationale/domain labels; the 26Apr26 "V15 Cosine working" workbook's "DB —
// Complete Consensus Cycle" sheet for DB1-5's non-anchor option sets/deviance scores and
// tier labels). Every anchor option + rationale below is copied verbatim from those files.
// Non-anchor options are assembled from the real alternative options those same files show
// buyers actually voting for -- not invented filler. Where a question's source material
// only showed 2-4 real options (not a full 7-tier spread), that's genuinely all that
// survived in the source; nothing was padded out to force a uniform tier count.
//
// basket: DB (100% threshold) | MH (70%) | MI (70%, gated behind the precipitation trigger
// -- see ConsensusEngineService::basketIsActive()). deviance_score follows the source
// files' own scale: Anchor=+3, Most Positive=+2, More Positive=+1, Neutral=0,
// Next Negative=-1, More Negative=-2, Most Negative=-3.

return [
    // ───────────────────────── DB BASKET — 100% threshold ─────────────────────────
    [
        'code' => 'DB1', 'basket' => 'DB', 'label' => 'Financial Commitment', 'threshold' => 100,
        'question_text' => 'Are your funds for this purchase fully secured, with no contingency?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Yes — fully funded, no contingency', 'dev' => 3,
                'desc' => 'Full funding confirmation without contingency is the non-negotiable standard for co-buy registration. Any personal finance contingency is a deal-breaker risk. Source: Industry co-buy agreements, India 2024-25.'],
            ['code' => 'iii', 'name' => 'Positively meet the timelines', 'dev' => 2,
                'desc' => 'Strong positive intent — one step from definitive confirmation.'],
            ['code' => 'ii', 'name' => 'No — subject to finance approval', 'dev' => -3,
                'desc' => 'Finance approval pending = contingent = deal risk for all buyers.'],
        ],
    ],
    [
        'code' => 'DB2', 'basket' => 'DB', 'label' => 'Ownership Structure', 'threshold' => 100,
        'question_text' => 'How should the co-ownership be legally structured?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'LLP — willing', 'dev' => 3,
                'desc' => 'LLP is the most operationally efficient and legally clean structure for co-buy in India 2024-25, offering liability protection, pass-through taxation, and ease of exit. Source: MCA filings data, Knight Frank India 2025.'],
            ['code' => 'ii', 'name' => 'LLP-SPV — willing', 'dev' => 2,
                'desc' => 'LLP-SPV: functionally equivalent to LLP with SPV separation — near-anchor.'],
            // 27 Nov 2026 -- marked indeterminate (not merely non-anchor): a vote for this
            // option is an ambiguous "unspecified" answer, not a genuine competing position --
            // see ConsensusEngineService::tally()'s has_indeterminate_vote flag.
            ['code' => 'x', 'name' => 'Any other', 'dev' => 1, 'indeterminate' => true,
                'desc' => 'Unspecified — platform requests clarification.'],
            ['code' => 'ix', 'name' => 'Individual', 'dev' => 0,
                'desc' => 'Individual title: parallel deeds — complex exit and succession.'],
            ['code' => 'vii', 'name' => 'Co-ownership', 'dev' => -2,
                'desc' => 'Co-ownership is a description, not a registered structure.'],
            // 27 Nov 2026 -- dev corrected -3 -> +4, per the owner's real source file
            // (Consensus_Engine_v2_SingleAnchor.xlsx's own "Vote Matrix + Dev Scores" sheet,
            // where self-ownership scores +4 -- ABOVE the anchor's own +3, not negative. This
            // option never triggers the normal GOAL-A..G deviance chain at all (GOAL-D's own
            // code-based check short-circuits it first), so this value only affects how a
            // self-ownership voter's stake is classified in the GROUP-LEVEL cosine/driver math
            // used to persuade the OTHER members -- +4 correctly reads them as a decisive,
            // not-negotiating position, not as ordinary dissent.
            ['code' => 'd', 'name' => '100% self-ownership', 'dev' => 4,
                'desc' => 'Full individual ownership — triggers an immediate New Group pathway offer rather than persuasion.'],
        ],
    ],
    [
        // 27 Nov 2026 -- DB3 replaced back to its real "Distress Exit Mechanism" definition
        // (owner's direct instruction), per Consensus_Engine_v2_SingleAnchor.xlsx's own
        // "Vote Matrix + Dev Scores" sheet (option text/dev scores) cross-checked against
        // ExitTermsResolver.php's own already-built DB3_RULES penalty semantics (which this
        // app had coded months ago but never had matching live question data for, since the
        // 24-Nov restoration's own "Exit Mechanism" yes/no DB3 didn't carry any penalty
        // concept at all). The two sources agree exactly on what each option means.
        'code' => 'DB3', 'basket' => 'DB', 'label' => 'Distress Exit Mechanism', 'threshold' => 100,
        'question_text' => 'What happens if a member faces financial distress and must exit urgently before the agreed hold period?',
        'anchor_code' => 'b',
        'options' => [
            ['code' => 'b', 'name' => 'Purchase rate to group AND platform (both at cost)', 'dev' => 3,
                'desc' => 'Uniform cost-price exit to both the group and the platform — no penalty, maximum group protection against an unknown buyer entering at distress pricing.'],
            ['code' => 'a', 'name' => 'Purchase rate to group; quoted rate on platform', 'dev' => 2,
                'desc' => 'No penalty to the group, but the platform-side rate is separately quoted rather than fixed at cost.'],
            ['code' => 'e', 'name' => 'Distress seller quotes own rate — all channels', 'dev' => -1,
                'desc' => 'Free market — the exiting member sets their own rate with no fixed formula; removes cost-price protection for the group.'],
            ['code' => 'c', 'name' => '10% penalty to group; market rate on platform', 'dev' => -3,
                'desc' => 'A 10% penalty deducted from the exiting member\'s own net proceeds — the buyer still pays the full agreed value in full.'],
            ['code' => 'd', 'name' => '5% penalty to group; market rate on platform', 'dev' => -3,
                'desc' => 'A 5% penalty deducted from the exiting member\'s own net proceeds — the buyer still pays the full agreed value in full.'],
        ],
    ],
    [
        'code' => 'DB4', 'basket' => 'DB', 'label' => 'Regulatory Compliance', 'threshold' => 100,
        'question_text' => 'Are you fully compliant with FEMA / IT Act / source-of-funds regulations for this purchase?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Yes — fully compliant', 'dev' => 3,
                'desc' => 'Full regulatory compliance (FEMA, IT Act, source of funds) is non-negotiable. Non-compliance exposes all co-buyers to legal risk. Source: FEMA 1999, IT Act 2000, RBI circular on co-investment.'],
            ['code' => 'iv', 'name' => 'Will abide by FEMA if applicable', 'dev' => 1,
                'desc' => 'Conditional positive — FEMA applicability needs confirmation but intent is compliant.'],
            ['code' => 'iii', 'name' => 'Not in my knowledge', 'dev' => -2,
                'desc' => 'Indeterminate with negative signal — buyer unaware of compliance position.'],
            ['code' => 'ii', 'name' => 'No', 'dev' => -3,
                'desc' => 'Non-compliance: exposes all co-buyers to regulatory scrutiny — deal-breaker.'],
        ],
    ],
    [
        'code' => 'DB5', 'basket' => 'DB', 'label' => 'Exit Strategy — Holding Period', 'threshold' => 100,
        'question_text' => 'What is your preferred minimum holding period before exit?',
        'anchor_code' => 'iii',
        'options' => [
            ['code' => 'iii', 'name' => '4 Years', 'dev' => 3,
                'desc' => '4-year holding avoids STCGT, aligns with typical property appreciation cycle in Tier-1 cities, and maintains exit liquidity. 2yr triggers STCGT; 5yr+ reduces buyer pool at exit. Source: Knight Frank India 2025, JLL India 2025.'],
            ['code' => 'iv', 'name' => '5 Years', 'dev' => 1,
                'desc' => '5yr: LTCGT applies but exit liquidity narrows as buyer pool changes.'],
            ['code' => 'i', 'name' => '2 Years', 'dev' => -3,
                'desc' => '2yr: triggers STCGT, captures less of the appreciation cycle.'],
        ],
    ],

    [
        // 28 Nov 2026 -- added here, not just left to the separate migration
        // (2026_11_27_000006_restore_early_exit_mechanism_as_db6.php) that creates the real
        // db_questions/options rows. KrTextsSeeder::run() deletes and regenerates EVERY
        // kr_texts row purely from this file -- DB6 being absent from here meant any reseed
        // (e.g. a disposable test DB rebuilt with `db:seed`) silently wiped the kr_texts rows a
        // one-off migration had inserted directly, even though db_questions/options for DB6
        // were untouched. Found live: a full 4-member KR2 firing produced goal_assignments for
        // DB1-5 but zero for DB6, on every member, despite real votes/tally/anchor all correct
        // -- traced to selectKrText('E', db6_question_id, 'b') returning null because the
        // kr_texts table held zero rows for DB6's question_id at all. Content/dev scores below
        // are the exact same real option set from that migration's own doc-comment (itself
        // sourced from Consensus_Engine_v2_SingleAnchor.xlsx's "Vote Matrix + Dev Scores" sheet,
        // rows 18-25) -- not re-invented, just made a permanent part of the one generator this
        // app's own design already says is the single source of truth.
        'code' => 'DB6', 'basket' => 'DB', 'label' => 'Early Exit Mechanism', 'threshold' => 100,
        'question_text' => 'If a member wishes to voluntarily exit their stake before the agreed hold period ends — not due to financial distress — how should the sale be channeled?',
        'anchor_code' => 'b',
        'options' => [
            ['code' => 'b', 'name' => 'Open market + Platform + all platforms (pre-agreed valuation mechanism)', 'dev' => 3,
                'desc' => 'No ROFR sequencing — the stake lists on the open market, the Platform, and all other platforms simultaneously, at a valuation mechanism the group agreed upfront.'],
            ['code' => 'a', 'name' => 'ROFR to group members first, then Platform (rate per Consensus Agreement)', 'dev' => 2,
                'desc' => "Existing group members get a right-of-first-refusal window at the group's own agreed rate before the stake goes to the Platform-wide listing."],
            ['code' => 'd', 'name' => 'Platform + group members simultaneously — no penalty provision', 'dev' => 2,
                'desc' => 'Group members and the Platform listing see the stake at the same time, with no ROFR priority for either — no penalty provision applies.'],
            ['code' => 'c', 'name' => 'Open for sale — no penalty/reduction mechanism', 'dev' => -2,
                'desc' => "Open listing with no penalty or rate reduction for exiting early — DB3 (Distress Exit Mechanism)'s own penalty rules never apply under this channel."],
            ['code' => 'e', 'name' => 'Unrestricted market — no group rate or penalty at all', 'dev' => -3,
                'desc' => 'Fully open market — no group-specific rate and no penalty of any kind.'],
        ],
    ],

    // ───────────────────────── MH BASKET — 70% threshold ─────────────────────────
    [
        'code' => 'MH1', 'basket' => 'MH', 'label' => 'Rental Strategy — Gross Yield', 'threshold' => 70,
        'question_text' => 'What gross rental yield do you expect from this property?',
        'anchor_code' => 'iv',
        'options' => [
            ['code' => 'iv', 'name' => '4%–5%', 'dev' => 3,
                'desc' => 'Gross rental yield of 4–5% is the achievable industry benchmark for Tier-1 co-buy residential in India 2024-25. Expectations above 6% are generally unrealistic for stabilised residential assets.'],
            ['code' => 'v', 'name' => '5%–6%', 'dev' => 1, 'desc' => 'Slightly above benchmark.'],
            ['code' => 'iii', 'name' => '3%–4%', 'dev' => -1, 'desc' => 'Slightly below benchmark.'],
            ['code' => 'ii', 'name' => '2%–3%', 'dev' => -2, 'desc' => 'Below the realistic benchmark.'],
            ['code' => 'i', 'name' => '2%', 'dev' => -3, 'desc' => 'Well below the realistic benchmark for this asset class.'],
        ],
    ],
    [
        'code' => 'MH2', 'basket' => 'MH', 'label' => 'Rental Strategy — Net Yield', 'threshold' => 70,
        'question_text' => 'What net rental yield (after vacancy, maintenance, management) do you expect?',
        'anchor_code' => 'iii',
        'options' => [
            ['code' => 'iii', 'name' => '3%–4%', 'dev' => 3,
                'desc' => 'Net yield after vacancy allowance, maintenance and management fees is typically 1–1.5% below gross yield. 3–4% net is the realistic anchor for Tier-1 residential. Source: ANAROCK Property Management Survey 2024.'],
            ['code' => 'iv', 'name' => '4%–5%', 'dev' => 1, 'desc' => 'Slightly above the realistic net anchor.'],
            ['code' => 'v', 'name' => '5%–6%', 'dev' => -1, 'desc' => 'Optimistic for a net figure.'],
            ['code' => 'i', 'name' => '2%', 'dev' => -3, 'desc' => 'Well below the realistic net anchor.'],
        ],
    ],
    [
        'code' => 'MH3', 'basket' => 'MH', 'label' => 'Capital Expenditure Threshold', 'threshold' => 70,
        'question_text' => 'What spend level should trigger a mandatory group vote before proceeding?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Up to 1% of property value', 'dev' => 3,
                'desc' => 'Industry norm for routine maintenance without a group vote is ≤1% of property value per year. Amounts above 1% constitute significant capital decisions requiring collective consent. Source: RICS India Property Management Guidelines.'],
            ['code' => 'ii', 'name' => '1%–3%', 'dev' => -1, 'desc' => 'Above the routine-maintenance norm.'],
            ['code' => 'iii', 'name' => '3%–4%', 'dev' => -2, 'desc' => 'Well above the routine-maintenance norm.'],
            ['code' => 'iv', 'name' => '4%–5%', 'dev' => -2, 'desc' => 'Well above the routine-maintenance norm.'],
            ['code' => 'v', 'name' => '5%–6%', 'dev' => -3, 'desc' => 'Far above the routine-maintenance norm — effectively no real cap.'],
        ],
    ],
    [
        'code' => 'MH4', 'basket' => 'MH', 'label' => 'Vacancy Response', 'threshold' => 70,
        'question_text' => 'After how long of vacancy should the group take corrective action?',
        'anchor_code' => 'ii',
        'options' => [
            ['code' => 'ii', 'name' => '6 Months', 'dev' => 3,
                'desc' => '6-month vacancy trigger for corrective action is the industry standard, balancing reasonable re-letting time with protecting group returns. Under 3 months is operationally unrealistic; over 12 months is a yield risk.'],
            ['code' => 'iv', 'name' => '12 Months', 'dev' => -1, 'desc' => 'Longer than the standard trigger window.'],
            ['code' => 'vi', 'name' => 'Will hold for property value increase', 'dev' => -2, 'desc' => 'Open-ended — no real trigger at all.'],
            ['code' => 'vii', 'name' => 'Any co-owner may propose after 6 months non-occupancy', 'dev' => -1, 'desc' => 'Procedurally different route to the same timeframe.'],
            ['code' => 'v', 'name' => 'Will vote after 6 months', 'dev' => -1, 'desc' => 'Defers the decision itself rather than committing to a response.'],
        ],
    ],
    [
        'code' => 'MH5', 'basket' => 'MH', 'label' => 'Major Decision Governance', 'threshold' => 70,
        'question_text' => 'What approval threshold should govern major (non-routine) group decisions?',
        'anchor_code' => 'ii',
        'options' => [
            ['code' => 'ii', 'name' => '2/3rd numbers and shares', 'dev' => 3,
                'desc' => '2/3 supermajority (by both numbers and shares) is the most widely adopted governance threshold in Indian co-buy agreements — it prevents single-buyer veto while protecting minority stakeholders.'],
            ['code' => 'i', 'name' => 'More than 50% in numbers and shares', 'dev' => -2,
                'desc' => 'A simple majority is a materially lower bar than the industry-standard supermajority.'],
        ],
    ],
    [
        'code' => 'MH6', 'basket' => 'MH', 'label' => 'Price Discovery at Exit', 'threshold' => 70,
        'question_text' => 'How should the exit sale price be determined?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Average of valuations from any 3 selected brokers', 'dev' => 3,
                'desc' => 'Average of 3 independent broker valuations is the most defensible and legally robust method for dispute avoidance. It is the standard in co-ownership exit clauses. Source: IVS India 2025.'],
            ['code' => 'iv', 'name' => 'Average of top-10 listings on 99acres / accepted portal', 'dev' => -1,
                'desc' => 'Listing prices, not transacted/valued prices — a weaker, more volatile proxy.'],
            ['code' => 'ii', 'name' => 'Group-appointed valuator report', 'dev' => -1,
                'desc' => 'A single valuator, rather than an averaged panel, reintroduces single-point dispute risk.'],
        ],
    ],
    [
        'code' => 'MH7', 'basket' => 'MH', 'label' => 'Tenant Selection', 'threshold' => 70,
        'question_text' => 'What approval threshold should govern routine tenant selection?',
        'anchor_code' => 'ii',
        'options' => [
            ['code' => 'ii', 'name' => 'More than 50% in shares', 'dev' => 3,
                'desc' => 'Simple majority by ownership share (>50%) is the standard for routine tenant approval — it reflects economic interest and avoids deadlock. Supermajority requirements create operational delays.'],
            ['code' => 'i', 'name' => '50% or more in numbers', 'dev' => -1, 'desc' => 'Headcount-based rather than stake-based — misaligns voice with economic interest.'],
            ['code' => 'iii', 'name' => '2/3rd shares', 'dev' => -2, 'desc' => 'A supermajority for a routine, low-risk decision — operationally slower than needed.'],
            ['code' => 'iv', 'name' => '3/4th shares', 'dev' => -2, 'desc' => 'An even higher bar for a routine decision — further operational delay.'],
        ],
    ],
    [
        'code' => 'MH8', 'basket' => 'MH', 'label' => 'Dispute Resolution', 'threshold' => 70,
        'question_text' => 'What should happen when a dispute arises between members?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Stay — accept outcome of group vote as per consensus', 'dev' => 3,
                'desc' => 'Accepting group vote outcome as first resort preserves group integrity and is the lowest-cost resolution mechanism. Exit protocols and forced acquisitions are second/third resort.'],
            ['code' => 'ii', 'name' => 'Exit protocol under DB-3 terms', 'dev' => -1, 'desc' => 'A real fallback, but one that exits the dissenting member rather than resolving the dispute in place.'],
            ['code' => 'iii', 'name' => 'Forced acquisition by majority', 'dev' => -3, 'desc' => 'Third-resort only — a forced buyout is the most disruptive and costly resolution path.'],
        ],
    ],

    // ───────────────────────── MI BASKET — deferred, 70% threshold ─────────────────────────
    [
        'code' => 'MI1', 'basket' => 'MI', 'label' => 'Property Type Preference', 'threshold' => 70,
        'question_text' => 'What type of property should the group target?',
        'anchor_code' => 'ii',
        'options' => [
            ['code' => 'ii', 'name' => 'Residential spaces', 'dev' => 3,
                'desc' => 'Residential co-buy is the dominant and most liquid category in India 2024-25. Commercial and industrial carry higher vacancy risk and require specialised management. Source: ANAROCK Q1 2025, Knight Frank India 2025.'],
            ['code' => 'i', 'name' => 'Commercial spaces', 'dev' => -2, 'desc' => 'Higher vacancy risk, specialised management needed.'],
            ['code' => 'iii', 'name' => 'Industrial spaces', 'dev' => -2, 'desc' => 'Higher vacancy risk, specialised management needed.'],
        ],
    ],
    [
        'code' => 'MI2', 'basket' => 'MI', 'label' => 'Location Preference', 'threshold' => 70,
        'question_text' => 'Which city should the group target?',
        'anchor_code' => 'iv',
        'options' => [
            ['code' => 'iv', 'name' => 'Hyderabad', 'dev' => 3,
                'desc' => 'Hyderabad showed strongest co-buy ROI in 2024-25 due to sustained IT sector demand, infrastructure growth, and relatively affordable entry points versus Mumbai. Source: Knight Frank India 2025, JLL India 2025.'],
            ['code' => 'i', 'name' => 'Mumbai', 'dev' => -1, 'desc' => 'Strong demand but materially higher entry price, compressing yield.'],
            ['code' => 'ii', 'name' => 'Pune', 'dev' => 0, 'desc' => 'Reasonable alternative, less data-supported than the anchor city.'],
            ['code' => 'iii', 'name' => 'Bengaluru', 'dev' => 0, 'desc' => 'Reasonable alternative, less data-supported than the anchor city.'],
        ],
    ],
    [
        'code' => 'MI3', 'basket' => 'MI', 'label' => 'Property Management — Existing PMC', 'threshold' => 70,
        'question_text' => 'Do you have reservations about the property\'s existing, developer-mandated PMC?',
        'anchor_code' => 'ii',
        'options' => [
            ['code' => 'ii', 'name' => 'No — I have no reservations', 'dev' => 3,
                'desc' => 'Acceptance of existing complex-level PMC is the practical standard — developer-mandated PMCs cannot be changed and resistance blocks participation in otherwise suitable properties.'],
            ['code' => 'i', 'name' => 'Yes — I have reservations', 'dev' => -3,
                'desc' => 'A reservation here blocks participation in an otherwise-suitable property, since the PMC cannot be changed.'],
        ],
    ],
    [
        'code' => 'MI4', 'basket' => 'MI', 'label' => 'Property Management — Day to Day', 'threshold' => 70,
        'question_text' => 'How should day-to-day property management be handled?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Select from market availability', 'dev' => 3,
                'desc' => 'Professional property management reduces buyer friction, improves tenant retention, and is standard for co-buy properties. Self-management creates operational risk when buyers are geographically dispersed.'],
            ['code' => 'ii', 'name' => 'Self-managed by a nominated member', 'dev' => -2, 'desc' => 'Operational risk when buyers are geographically dispersed.'],
        ],
    ],
    [
        'code' => 'MI5', 'basket' => 'MI', 'label' => 'Renovation Before Letting', 'threshold' => 70,
        'question_text' => 'Should the property be renovated before first letting?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Yes', 'dev' => 3,
                'desc' => 'Pre-letting renovation spend of 1–2% of property value is typical to maximise initial yield and attract quality tenants. Non-renovation typically results in lower initial yield and longer vacancy.'],
            ['code' => 'ii', 'name' => 'No', 'dev' => -2, 'desc' => 'Typically results in lower initial yield and longer vacancy.'],
        ],
    ],
    [
        'code' => 'MI6', 'basket' => 'MI', 'label' => 'Insurance', 'threshold' => 70,
        'question_text' => 'Should the group take comprehensive building and landlord liability insurance?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Yes', 'dev' => 3,
                'desc' => 'Comprehensive building and landlord liability insurance is the standard practice and in many cases a lender/developer requirement. Absence exposes all co-buyers to uninsured liability. Source: IRDAI guidelines 2024.'],
            ['code' => 'ii', 'name' => 'No', 'dev' => -3, 'desc' => 'Exposes all co-buyers to uninsured liability.'],
        ],
    ],
    [
        'code' => 'MI7', 'basket' => 'MI', 'label' => 'Communication Protocol', 'threshold' => 70,
        'question_text' => 'How should group decisions be formally recorded?',
        'anchor_code' => 'ii',
        'options' => [
            ['code' => 'ii', 'name' => 'Platform blockchain time-stamped minutes', 'dev' => 3,
                'desc' => 'Blockchain time-stamped platform records provide tamper-proof, legally admissible documentation under IT Act 2000. Self-drawn minutes are vulnerable to dispute.'],
            ['code' => 'iii', 'name' => 'Group discusses in Platform Group Chat Box', 'dev' => 1, 'desc' => 'Platform-recorded, but not independently time-stamped/tamper-proofed.'],
            ['code' => 'i', 'name' => 'Self-drawn minutes circulated by email', 'dev' => -2, 'desc' => 'Vulnerable to dispute — no tamper-proof record.'],
        ],
    ],
    [
        'code' => 'MI8', 'basket' => 'MI', 'label' => 'Reserve Fund', 'threshold' => 70,
        'question_text' => 'Should the group maintain a reserve fund for unexpected maintenance?',
        'anchor_code' => 'i',
        'options' => [
            ['code' => 'i', 'name' => 'Yes', 'dev' => 3,
                'desc' => 'A reserve fund of 5–10% of gross rent is the standard in professional property management for handling unexpected maintenance without cash calls to buyers. Source: RICS India Property Management Guidelines 2023.'],
            ['code' => 'ii', 'name' => 'No', 'dev' => -3, 'desc' => 'Leaves the group exposed to ad-hoc cash calls on every unexpected repair.'],
        ],
    ],
    [
        'code' => 'MI9', 'basket' => 'MI', 'label' => 'Group Discussion Mechanism', 'threshold' => 70,
        'question_text' => 'Where should the group discuss matters before a formal vote?',
        'anchor_code' => 'iii',
        'options' => [
            ['code' => 'iii', 'name' => 'Group discusses in Platform Group Chat Box', 'dev' => 3,
                'desc' => 'Structured platform-based discussion before voting improves convergence rates and maintains an auditable decision trail. WhatsApp and email have no formal record admissible under IT Act 2000.'],
            ['code' => 'i', 'name' => 'WhatsApp group', 'dev' => -2, 'desc' => 'No formal record admissible under IT Act 2000.'],
            ['code' => 'ii', 'name' => 'Email thread', 'dev' => -1, 'desc' => 'A record exists but is not a structured, auditable platform trail.'],
        ],
    ],
    [
        'code' => 'MI10', 'basket' => 'MI', 'label' => 'Future Buyers — Exit & Replacement', 'threshold' => 70,
        'question_text' => 'How should a departing member\'s replacement buyer be found?',
        'anchor_code' => 'iii',
        'options' => [
            ['code' => 'iii', 'name' => 'Reposting the property on platform', 'dev' => 3,
                'desc' => 'Platform re-posting ensures transparent, vetted buyer selection consistent with the original co-buy process. Open sale or unvetted agent sale increases group conflict risk on replacement buyer compatibility.'],
            ['code' => 'i', 'name' => 'Open market sale', 'dev' => -2, 'desc' => 'Unvetted — increases group conflict risk on replacement buyer compatibility.'],
            ['code' => 'ii', 'name' => 'Agent-sourced sale', 'dev' => -1, 'desc' => 'Less consistent vetting than the platform\'s own process.'],
        ],
    ],
];
