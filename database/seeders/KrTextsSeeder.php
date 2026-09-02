<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KrTextsSeeder extends Seeder
{
    public function run(): void
    {
        $questions = DB::table('db_questions')->get()->keyBy('code');
        $db1 = $questions['DB1']->id;
        $db2 = $questions['DB2']->id;
        $db3 = $questions['DB3']->id;
        $val = $questions['VAL']->id;

        $texts = [];

        // ── GOAL-A: Move to Anchor ─────────────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'A',
            'question_id' => $db3,
            'option_code' => 'e',
            'title' => 'GOAL-A — Move to Anchor — DB3 Shared Concern Response',
            'template_text' => "MOVE TO ANCHOR — DB3 | SHARED CONCERN RESPONSE\nYour concern: '[VOTER_CONCERN]'\n\nIMPORTANT: [SHARED_VOTERS] — [COMBINED_STAKE_PCT]% combined stake — have all chosen option (e) citing the same concern: market rates have risen and they want to quote market rate.\n\nTHIS IS A SHARED INTEREST, NOT A CONFLICT:\nThe anchor (a) and anchor-compatible (b) do NOT prevent you from charging market rate. Read carefully:\n• Option (a): Purchase rate to GROUP MEMBERS only. To platform — your QUOTED RATE applies.\n• Option (b): Purchase rate to BOTH group and platform.\n\nIf market rate has risen, option (a) actually gives you MORE upside than (e): you get market rate on the platform while only offering cost price to the group. Option (e) gives full market rate but removes group protection — meaning your own buyout from the group is also exposed to market pricing.\n\nNET EFFECT OF (a) vs (e) at property cost ₹[PROPERTY_COST], your [STAKE_PCT]% stake (₹[STAKE_INR]):\n• Option (a): If market rate = cost + 20%, you get ₹[UPSIDE_INR] from platform. Group gets cost = ₹[STAKE_INR]. YOU CHOOSE which buyer to sell to.\n• Option (e): Market rate from all buyers — but if you need to buy someone ELSE's share, you also pay market rate. Option (a) gives asymmetric advantage TO sellers.\n\nINVITE: Reconsider option (a) — it protects your UPSIDE on platform while maintaining group loyalty.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'Critical KR for DB3. Mathematical reframe showing anchor gives MORE seller upside. Most important KR in the library.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-A: Move to Anchor — DB1 ──────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'A',
            'question_id' => $db1,
            'option_code' => null,
            'title' => 'GOAL-A — Move to Anchor — DB1',
            'template_text' => "MOVE TO ANCHOR — DB1\n[VOTER_NAME], the group anchor for ownership structure is LLP-SPV (c).\n\nCurrent group position: [GROUP_VOTES]\nWeighted consensus: [CONSENSUS_PCT]% | Gap to 90%: [GAP_PCT]%\n\nYour current choice has a key limitation for group co-buy. The LLP-SPV (c) adds a financial firewall specific to THIS property — your other assets are fully protected from any liability arising from this investment.\n\nAt your [STAKE_PCT]% stake (₹[STAKE_INR] at property cost ₹[PROPERTY_COST]), the SPV firewall provides protection worth multiples of its annual compliance cost (approximately ₹3,000–₹5,000/year additional).\n\nINVITE: Moving to (c) closes the DB1 gap and protects your personal assets.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'General GOAL-A for DB1 when voter is not at anchor.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-A: Move to Anchor — DB2 ──────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'A',
            'question_id' => $db2,
            'option_code' => null,
            'title' => 'GOAL-A — Move to Anchor — DB2',
            'template_text' => "MOVE TO ANCHOR — DB2\n[VOTER_NAME], the group anchor for early exit is option (b) — open market with defined valuation mechanism.\n\nCurrent group position: [GROUP_VOTES]\nWeighted consensus: [CONSENSUS_PCT]% | Gap to 90%: [GAP_PCT]%\n\nOption (b) gives you full market exposure while ensuring the valuation method is pre-agreed — preventing disputes when you or another member exits.\n\nAt your [STAKE_PCT]% stake (₹[STAKE_INR]), a pre-agreed valuation formula protects your exit value from being disputed by remaining members.\n\nINVITE: Moving to (b) gives you market freedom AND valuation certainty.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'General GOAL-A for DB2.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-B: Advise Inefficiency ────────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'B',
            'question_id' => $db2,
            'option_code' => 'c',
            'title' => 'GOAL-B — Advise Inefficiency — DB2 Negative Choice',
            'template_text' => "ADVISE INEFFICIENCY — DB2\n[VOTER_NAME], your current choice on DB2 — option (c) open sale with no penalty — creates a risk for the entire group including yourself.\n\nWithout a penalty clause:\n• Any member can exit at any time with no financial consequence to them\n• Remaining members bear the full cost of finding a replacement buyer\n• Unknown buyers can enter the co-ownership without group vetting\n\nAt your [STAKE_PCT]% stake (₹[STAKE_INR] at property cost ₹[PROPERTY_COST]), if another member exits under option (c) you may be forced to either buy their share or accept an unknown co-owner.\n\nOption (b) — the anchor — gives you market freedom AND protects you from poorly timed exits by others.\n\nINVITE: Option (b) costs you nothing extra and protects everyone including you.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-B for DB2 option (c) — no penalty clause.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-C: Convergence — Scattered ───────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'C',
            'question_id' => $db1,
            'option_code' => null,
            'title' => 'GOAL-C — Convergence — Scattered Votes — DB1',
            'template_text' => "CONVERGENCE NEEDED — DB1\n[VOTER_NAME], the group votes on DB1 are currently spread across multiple options:\n[GROUP_VOTES]\n\nWeighted consensus: [CONSENSUS_PCT]% | Gap to 90%: [GAP_PCT]%\n\nWith votes scattered this way, no single option has a clear majority. The GOAL Engine has identified that the anchor LLP-SPV (c) is the most commonly chosen option among groups with similar profiles.\n\nKey facts about LLP-SPV (c):\n• Limited liability — your personal assets are protected\n• Tax efficiency — depreciation benefit applies to your [STAKE_PCT]% stake\n• Designated partner management — clear decision-making authority\n• Financial firewall — risks of THIS property cannot affect your other investments\n\nAt ₹[STAKE_INR] investment, the annual compliance cost difference between LLP and LLP-SPV is approximately ₹600–₹1,000 per year — a small price for the additional firewall.\n\nINVITE: Review option (c) as your KR2 vote.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-C for scattered DB1 votes.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-D: Self-Ownership Query ───────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'D',
            'question_id' => $db1,
            'option_code' => 'd',
            'title' => 'GOAL-D — Self-Ownership Query — DB1',
            'template_text' => "SELF-OWNERSHIP QUERY — DB1\n[VOTER_NAME], your selection of 100% Self Ownership (d) requires clarification before proceeding.\n\nQUERY 1: Are you a single 100% buyer for this property — purchasing the full asset alone?\nQUERY 2: Do you have a known private group with whom you intend to purchase as a 100% group?\n\nIF SINGLE BUYER: Your vote of (d) is structurally valid. However, this platform is designed for group co-buy. Please confirm you wish to proceed as a sole buyer. Your case will be processed separately.\n\nIF GROUP BUYER WITH KNOWN MEMBERS: Please provide their contact details to the Platform. They will be onboarded and your group will form a separate co-buy consensus. Your current vote will be held in reserve as a backup buyer position.\n\nYour concern noted: '[VOTER_CONCERN]'\n\nNO ACTION ON CONSENSUS UNTIL CLARIFICATION RECEIVED. Please respond to the Platform with your answer.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'Special case — GOAL-D triggers admin review. No auto-dispatch. Admin must personalise and send.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-E: Reinforce — At Anchor ─────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'E',
            'question_id' => $db1,
            'option_code' => 'c',
            'title' => 'GOAL-E — Reinforce At Anchor — DB1',
            'template_text' => "REINFORCE — DB1\n[VOTER_NAME], your selection of LLP-SPV (c) — the group anchor — is confirmed and valued.\n\nFor the record: LLP-SPV provides a financial firewall specific to this property (your [STAKE_PCT]% stake = ₹[STAKE_INR] at property cost ₹[PROPERTY_COST]), liability protection, tax efficiency through depreciation, and MCA-registered documentation.\n\nCurrent group DB1 consensus: [CONSENSUS_PCT]% | Gap to 90%: [GAP_PCT]%\n\nYour position anchors the group consensus. No change required on DB1.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-E for DB1 — voter at anchor. Reinforcement message.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'E',
            'question_id' => $db2,
            'option_code' => 'b',
            'title' => 'GOAL-E — Reinforce At Anchor — DB2',
            'template_text' => "REINFORCE — DB2\n[VOTER_NAME], your position on DB2 is at or compatible with the group anchor.\n\nGroup DB2 consensus: [CONSENSUS_PCT]% | Gap to 90%: [GAP_PCT]%\n\nYour continued support on this question is noted. No change required.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-E for DB2 — voter at anchor.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'E',
            'question_id' => $db3,
            'option_code' => 'b',
            'title' => 'GOAL-E — Reinforce At Anchor — DB3',
            'template_text' => "REINFORCE — DB3\n[VOTER_NAME], your position on DB3 is at the group anchor — maximum group protection.\n\nGroup DB3 consensus: [CONSENSUS_PCT]% | Gap to 90%: [GAP_PCT]%\n\nYour position is the strongest protection for all group members. No change required.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-E for DB3 — voter at anchor.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-F: Negative Movement Alert ───────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'F',
            'question_id' => $db1,
            'option_code' => null,
            'title' => 'GOAL-F — Negative Movement Alert — DB1',
            'template_text' => "NEGATIVE MOVEMENT ALERT — DB1\n[VOTER_NAME], your KR2 vote on DB1 has moved AWAY from the anchor compared to your KR1 position.\n\nKR1 vote: [KR1_OPTION]\nKR2 vote: [KR2_OPTION]\n\nThis movement increases the gap to consensus. Current group DB1 consensus: [CONSENSUS_PCT]%\n\nPlease review your concern: '[VOTER_CONCERN]'\n\nThe Platform would like to understand what specific concern drove this change. Please contact the admin with your reasoning so we can address it directly.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-F — triggered when voter moves backward. Admin must review and respond personally.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-G: Near-Anchor Invitation ─────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'G',
            'question_id' => $db1,
            'option_code' => 'a',
            'title' => 'GOAL-G — Near-Anchor Invitation — DB1',
            'template_text' => "NEAR-ANCHOR — ONE STEP INVITATION — DB1\n[VOTER_NAME], your current choice is one step from the group anchor LLP-SPV (c).\n\nThe specific difference between your position and anchor:\n• Your option: good but without the SPV financial firewall.\n• Anchor (c) LLP-SPV: adds a property-specific firewall so risks of THIS asset cannot affect your other assets. The additional compliance cost is minimal (₹3,000–₹5,000/year more).\n\nAt ₹[STAKE_INR] stake ([STAKE_PCT]% of ₹[PROPERTY_COST]), the SPV firewall provides protection worth multiples of its annual cost.\n\nCurrent group DB1 consensus: [CONSENSUS_PCT]% | Gap to 90%: [GAP_PCT]%\n\nINVITE: One step to anchor is available. Moving to (c) closes the DB1 gap significantly.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-G for DB1 — voter one step from anchor.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // ── GOAL-V: Valuation Question ─────────────────────────
        $texts[] = [
            'id' => Str::uuid()->toString(),
            'goal_code' => 'V',
            'question_id' => $val,
            'option_code' => null,
            'title' => 'GOAL-V — Valuation Question Guidance',
            'template_text' => "VALUATION QUESTION — GOAL GUIDANCE\n[VOTER_NAME], the group is deciding how the property will be valued when any member exits or the group sells.\n\nCurrent group VAL consensus: [CONSENSUS_PCT]% | Threshold: 80%\n\nGroup votes: [GROUP_VOTES]\n\nThe most common choice among comparable groups is an Independent Valuer (b) — a professional appointed by mutual agreement. This removes subjectivity and prevents valuation disputes at exit.\n\nAt your [STAKE_PCT]% stake (₹[STAKE_INR] at property cost ₹[PROPERTY_COST]), the valuation method directly determines how much you receive if you exit.\n\nKey consideration: A pre-agreed method means no disputes. No method means negotiation at the worst possible time — when someone needs to exit urgently.\n\nINVITE: Review option (b) as your VAL vote.",
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'GOAL-V for valuation question. Threshold is 80% not 90%.',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('kr_texts')->insert($texts);
        $this->command->info('KR Texts seeded: ' . count($texts));
    }
}
