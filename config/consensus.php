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
];
