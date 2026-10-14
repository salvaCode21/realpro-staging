<?php

// Admin-tunable consensus-engine settings. max_group_members starts at 20
// per the owner's 14 Oct 2026 call -- "a admin controlled number which in
// today build is upto 20... will change as the site starts getting better
// response." Env-overridable so it never needs a migration to change.
return [
    'max_group_members' => (int) env('MAX_GROUP_MEMBERS', 20),
];
