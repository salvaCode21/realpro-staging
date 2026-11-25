<?php

// Admin-tunable consensus-engine settings. max_group_members starts at 20
// per the owner's 14 Oct 2026 call -- "a admin controlled number which in
// today build is upto 20... will change as the site starts getting better
// response." Env-overridable so it never needs a migration to change.
// maq_threshold_pct (75) and min_consensus_bloc_pct (50) added 14 Oct 2026
// per the owner's MAQ/BATNA rebuild -- both are "variables which admin may
// be changing from time to time," not hardcoded, same reasoning as
// max_group_members. maq_threshold_pct is the compromise bar MAQ resolves
// a DB question at (separate from each question's own 90% consensus_threshold
// column). min_consensus_bloc_pct is the floor: the aligned+yes bloc must
// hold at least this much stake before a lowest-stake objector can be
// excluded via the Phase 3 trial.
return [
    'max_group_members' => (int) env('MAX_GROUP_MEMBERS', 20),
    'maq_threshold_pct' => (float) env('MAQ_THRESHOLD_PCT', 75),
    'min_consensus_bloc_pct' => (float) env('MIN_CONSENSUS_BLOC_PCT', 50),

    // 25 Nov 2026 -- the deadline-driven closure chain, owner-agreed: window closes -> 3-day
    // wait -> KR2 (its own GOAL round) -> 3-day KR2 response window -> 3-day wait -> BATNA ->
    // 5-day BATNA response window -> MAQ (fires immediately, no further wait). Any single
    // active member may request KR2/BATNA early via their own group tab, skipping the wait.
    // maq_response_hours has no explicit owner-given number (MAQ's own response period was
    // never stated) -- defaults to the owner's own general fallback rule stated earlier this
    // phase ("72 hours for remaining where timelines are not set").
    'kr2_wait_days' => (int) env('KR2_WAIT_DAYS', 3),
    'kr2_response_days' => (int) env('KR2_RESPONSE_DAYS', 3),
    'batna_wait_days' => (int) env('BATNA_WAIT_DAYS', 3),
    'batna_response_days' => (int) env('BATNA_RESPONSE_DAYS', 5),
    'maq_response_hours' => (int) env('MAQ_RESPONSE_HOURS', 72),

    // Once MAQ fails (rigid members reserved) and no share-increase closes the resulting
    // gap, the group gets a transparent "consensus is not succeeding" notice -- re-fired on
    // this cadence for as long as the group stays stuck, never sent once and forgotten.
    'stall_notice_interval_days' => (int) env('STALL_NOTICE_INTERVAL_DAYS', 7),

    // Concept (i)/(ii) -- the proactive sub-coalition self-fund invitation, checked on every
    // recompute once this much of the property's stake has actually been tendered (below
    // this floor a "60% aligned" reading is noise, not a real signal). concept_aligned_pct is
    // the combined-stake bar a mutually-aligned bloc must clear to qualify for the invitation.
    'concept_min_tendered_pct' => (float) env('CONCEPT_MIN_TENDERED_PCT', 40),
    'concept_aligned_pct' => (float) env('CONCEPT_ALIGNED_PCT', 60),
];
