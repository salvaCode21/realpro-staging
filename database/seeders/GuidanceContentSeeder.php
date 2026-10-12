<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Pre-choice guidance content for DB1/DB2/DB3 -- distinct from kr_texts (post-choice,
// personalised). Built from the real Guidance Matrix + KR2 source files, corrected
// across several review rounds with the project owner. See CLAUDE.md / session.md
// for the full history of what changed and why.
//
// condition_type conventions used below:
//   always               -- shown to everyone viewing this option's guidance
//   registration_profile -- condition_value is a Profile_Tags-style code checked
//                           against the member's own users row (liquidity_tier,
//                           investment_interest, joint_preference, entity_type)
//   vote_history         -- condition_value is "option=(x)" -- has this member EVER
//                           selected option (x) on this question, at any point
//   comparison_context   -- condition_value is "{current_letter}_{this_row_option}"
//                           e.g. "e_b" on a row stored under option_code='b' means:
//                           show this LLP fact when the voter's CURRENT (latest, not
//                           "ever") selection is (e) Pvt Ltd. Used ONLY where a fact
//                           lives under the stronger/target option and is meant to
//                           nudge a voter currently on a weaker option toward it --
//                           not for a fact that merely mentions a comparison number
//                           while living under its own (weaker) option; those are
//                           `always`, since they are informational regardless of who
//                           is reading them.
class GuidanceContentSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('guidance_content')->delete();

        foreach ($this->db1() as $row) $this->insertOption('DB1', $row);
        foreach ($this->db2() as $row) $this->insertOption('DB2', $row);
        foreach ($this->db3() as $row) $this->insertOption('DB3', $row);
    }

    private function insertOption(string $questionCode, array $option): void
    {
        [$optionCode, $domains] = $option;
        foreach ($domains as $domain) {
            [$domainCode, $heading, $displayRule, $facts] = $domain;
            $seq = 1;
            foreach ($facts as $fact) {
                [$class, $text, $condType, $condValue] = $fact;
                DB::table('guidance_content')->insert([
                    'id'                  => Str::uuid()->toString(),
                    'question_code'       => $questionCode,
                    'option_code'         => $optionCode,
                    'domain_code'         => $domainCode,
                    'heading'             => $heading,
                    'content_class'       => $class,
                    'sequence'            => $seq++,
                    'fact_text'           => $text,
                    'condition_type'      => $condType,
                    'condition_value'     => $condValue,
                    'display_rule_prose'  => $displayRule,
                    'is_active'           => true,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }
        }
    }

    // ===================== DB1 -- Legal Ownership Structure =====================
    private function db1(): array
    {
        return [
            ['a', [
                ['Legal', 'Co-ownership deed -- critical risks the platform flags', 'Always shown', [
                    ['general', "No separate legal entity created. Each owner's name on the title deed = unlimited personal liability.", 'always', null],
                    ['general', "Any creditor of one member can potentially create a lien on the property.", 'always', null],
                    ['general', "Transfer of stake requires a fresh registered sale deed for the fraction being transferred. Stamp duty applies: 5-7% in most states on transfer value. On a Rs.24L stake = Rs.1.2L-1.68L stamp duty per transfer.", 'always', null],
                    ['general', "Partition suit risk: under Section 44 of the Transfer of Property Act, any co-owner can file a court suit for partition of jointly-owned property. Court can order a sale -- potentially at distressed valuation.", 'always', null],
                    ['specific', "Co-ownership deed has historically suited only 2-member groups with high mutual trust, a short holding horizon, small transaction value, and independent legal advice for both parties confirming the risks are accepted.", 'vote_history', 'option=(a)'],
                    ['specific', "Succession without a will: goes through intestate succession requiring probate, court orders, and 1-3 years of legal proceedings. LLP nominee registration avoids this entirely.", 'vote_history', 'option=(a)'],
                    ['specific', "Probate cost: typically 2-5% of estate value in legal and court fees. On a Rs.24L stake, succession through court could cost Rs.48,000-Rs.1,20,000 in legal fees.", 'vote_history', 'option=(a)'],
                ]],
            ]],
            ['b', [
                ['Legal', 'Limited liability -- what it means in practice', 'Always shown -- foundational point', [
                    ['general', "Each partner's exposure is strictly limited to their capital contribution under LLP Act 2008, Section 26. A creditor of the LLP cannot pursue personal assets of any partner beyond their invested amount.", 'always', null],
                    ['general', "The property deed is registered in the LLP's name -- not in each individual member's name.", 'always', null],
                    ['general', "Transfer of stake = amendment to LLP deed, NOT a fresh property registration.", 'always', null],
                    ['general', "Saves stamp duty on every transfer.", 'always', null],
                    ['general', "LLP is a separate legal entity that can own property, sue and be sued, open bank accounts, and enter contracts in its own name.", 'always', null],
                    ['general', "Members are insulated from the LLP's legal actions.", 'always', null],
                    ['general', "Succession: on a partner's death, their LLP interest passes to their nominee without probate proceedings. The LLP continues operating uninterrupted -- critical for a co-ownership group.", 'always', null],
                    ['specific', "Contrast with co-ownership deed: any one member's personal financial difficulty (loan default, court order) can create a lien on the property. LLP structure prevents this entirely.", 'vote_history', 'option=(a)'],
                ]],
                ['CA/Tax', 'Pass-through taxation -- the core financial advantage', 'Show when comparing with Pvt Ltd', [
                    ['general', "LLP income is taxed directly in each partner's hands at their personal IT slab. No corporate tax at entity level. No Dividend Distribution Tax (DDT). One layer of tax only.", 'comparison_context', 'e_b'],
                    ['general', "Example calculation (Rs.72,000/month gross rent, 7% reserve, 30% stake): Distributable = Rs.66,960/month. Annual share = Rs.2,40,816. Tax in 20% slab = Rs.48,163. Net = Rs.1,92,653. Under Pvt Ltd same scenario: after 25% corporate tax and 10% dividend TDS, net = approx Rs.1,55,000. Difference = Rs.37,653/year.", 'comparison_context', 'e_b'],
                    ['general', "Capital gains on property sale: LLP partners pay LTCG at 20% with indexation benefit (Section 112). No additional corporate tax layer. Indexation on a 5-year hold can reduce effective tax rate to 8-12%.", 'always', null],
                    ['general', "GST: LLP can register for GST and claim input credit on platform fees, professional fees, and maintenance costs incurred for business purposes.", 'always', null],
                    ['general', "TDS compliance: LLP distributing profit to partners does NOT require TDS deduction. Pvt Ltd must deduct TDS at 10% on dividends above Rs.5,000 (Section 194).", 'comparison_context', 'e_b'],
                    ['general', "Alternate Minimum Tax (AMT): LLP is subject to AMT at 18.5% of adjusted total income if normal tax is lower. For most rental income LLPs with deductions, normal tax exceeds AMT threshold.", 'always', null],
                ]],
                ['Financial', 'Net yield comparison -- LLP vs other structures', 'Show to all buyers evaluating yield', [
                    ['general', "Current benchmark: RBI repo rate 6.5% (March 2025). FD yield ~7-7.5%. PPF ~7.1%. Equity mutual fund long-term average ~11-13%. Commercial property gross yield 7-10% (Tier-1 cities).", 'always', null],
                    ['general', "Net yield after LLP structure costs (reserve 7% + CA + platform fee): typically 5.8-7.5% for well-located operational shops.", 'always', null],
                    ['general', "LLP compliance cost per member (5-member group, Rs.1Cr property): formation Rs.15,000 one-time + Rs.4,000-6,000/year annual. Over 5 years per member: Rs.35,000-45,000 on a Rs.20L investment = 0.17-0.22%/year.", 'always', null],
                    ['general', "Commercial property in Tier-1 locations appreciated 8-14% CAGR over 2020-24 (Knight Frank India, JLL India data). Combined yield + appreciation = 14-21% gross returns for patient holders.", 'always', null],
                    ['general', "Commercial property co-ownership through LLP carries lower volatility than equity, higher yield than FD, and better liquidity than direct property ownership.", 'registration_profile', 'INCOME_FOCUSED'],
                    ['specific', "LLP's yield over the hold period is calculated as [YIELD_DIFF_LLP_COOWNERSHIP]% higher than Co-ownership (Tenancy-in-Common), based on this property's own yield comparison.", 'comparison_context', 'a_b'],
                    ['specific', "LLP's yield over the hold period is calculated as [YIELD_DIFF_LLP_PVTLTD]% higher than Private Limited Company, based on this property's own yield comparison.", 'comparison_context', 'e_b'],
                ]],
                ['Market', 'Industry adoption -- LLP as the de-facto fractional ownership vehicle', 'Always shown', [
                    ['general', "Over 65% of fractional commercial property co-ownerships registered in India 2023-24 used LLP or SPV-LLP structure (MCA registration data).", 'always', null],
                    ['general', "All major fractional ownership platforms in India (hBits, Strata, PropertyShare, AltDRX) use SPV-LLP as their primary vehicle for sub-Rs.50Cr properties.", 'always', null],
                    ['general', "SEBI SM REIT Regulations (March 2024 amendment) explicitly recognise SPV structure for scheme assets.", 'always', null],
                    ['general', "International precedents: UK Tenancy in Common, US LLC, Singapore Private Property Trust all use pass-through tax structures equivalent to Indian LLP.", 'always', null],
                    ['general', "Bank lending: LLP can borrow against property (mortgage). SBI, HDFC Bank, and major NBFCs have specific products for LLP property loans.", 'always', null],
                ]],
                ['Platform', 'LLP and SM REIT migration -- Day 1 compatibility', 'Show to buyers with long-term horizon or multi-property interest', [
                    ['specific', "SEBI SM REIT: minimum scheme asset Rs.50Cr, 200+ investors, Rs.10L minimum ticket. Individual property SPV-LLPs are the exact unit that gets pooled into an SM REIT scheme.", 'registration_profile', 'GROWTH_FOCUSED'],
                    ['specific', "Platform growth path: Tier 1 (now) = SPV co-ownership. Tier 2 (Year 1-2) = AIF Category II fund. Tier 3 (Year 2-3) = SM REIT listing.", 'registration_profile', 'GROWTH_FOCUSED'],
                    ['specific', "Converting from Pvt Ltd to LLP later attracts stamp duty (0.5-3% of asset value) and is treated as a transfer -- a potential capital gains tax event.", 'comparison_context', 'e_b'],
                    ['general', "SEBI IA compliance: the platform provides data, not advice, on structure choice; licensed professionals are available separately for personalised guidance.", 'always', null],
                ]],
            ]],
            ['c', [
                ['Legal', 'SPV ring-fencing -- why one LLP per property matters', 'Always shown for SPV voters', [
                    ['general', "SPV = Special Purpose Vehicle. A separate LLP formed exclusively for this one property with no other assets.", 'always', null],
                    ['general', "Cross-contamination risk without SPV: if a group holds two properties in one LLP and one property has a major liability, both properties are at risk.", 'always', null],
                    ['general', "Each SPV has its own PAN, bank account, GSTIN, and annual filings -- clean, property-specific financial records.", 'always', null],
                    ['general', "Bank financing: a bank financing one property in an SPV looks only at that property's financials, with no exposure to other group properties or members' other investments.", 'always', null],
                ]],
                ['Financial', 'SPV cost vs benefit analysis', 'Show to cost-conscious buyers', [
                    ['specific', "Formation cost per SPV-LLP: Rs.10,000-18,000 (MCA registration + deed drafting + stamp duty). One-time cost.", 'registration_profile', 'BUDGET_SENSITIVE'],
                    ['specific', "Annual compliance: ROC annual return + IT return + GST (if applicable) = Rs.20,000-35,000/year total. Per member (5 members) = Rs.4,000-7,000/year.", 'registration_profile', 'BUDGET_SENSITIVE'],
                    ['general', "Complete legal ring-fencing: each property is a clean, self-contained investment. Easier to transfer SPV partner interests than to transfer an undivided property share.", 'always', null],
                    ['general', "For platform scale: 10 properties in 10 SPVs = 10 clean, independent vehicles, and SM REIT migration is cleaner when each property already sits in its own SPV.", 'always', null],
                ]],
            ]],
            ['d', [
                ['Legal', "What '100% Self Ownership' actually means -- and why it sits outside the group vote", 'Show only if the voter selects (d) directly, with a notice that this removes them from the group co-ownership structure', [
                    ['general', "100% Self Ownership means one buyer holds the entire property alone -- no fractional co-ownership, no LLP-SPV, no partner deed.", 'always', null],
                    ['general', "It is listed among the eight lettered DB1 choices because a voter can technically answer that co-ownership should not happen at all. The deviance score of +4 (above the LLP-SPV anchor's +3) reflects that it is more concentrated and controlling than the anchor, not safer.", 'always', null],
                    ['general', "For a group of 2 or more co-owners who have already agreed to pool capital for one property, this option is structurally incompatible with the premise of the vote.", 'always', null],
                ]],
                ['Platform', 'Why this option exists on the ballot, and when it actually applies', 'Always shown with a group-exit notice, not counted as an ordinary consensus vote', [
                    ['general', "Retained on the ballot for two scenarios: (1) a voter signals they would rather buy out the entire property alone than co-own it; (2) a later buyout event (one member acquiring all others' shares under DB2/DB3) results in 100% self-ownership as an END state of an existing group, not a starting structure chosen at DB1.", 'always', null],
                    ['general', "If one or more voters in an active multi-member group select (d), the platform flags this to Coordinator rather than counting it toward ordinary DB1 consensus math.", 'always', null],
                ]],
                ['Financial', 'Capital concentration -- the real cost of going alone', 'Show to all buyers for comparison', [
                    ['general', "On a Rs.1Cr property, a voter who would otherwise hold a 20% stake (Rs.20L) via LLP-SPV would need to commit the full Rs.1Cr to buy alone -- 5x the capital, concentrated in one asset.", 'always', null],
                    ['general', "No reserve-sharing, no co-owner cost-splitting on maintenance, legal, or platform fees -- all carried solely by the one owner.", 'always', null],
                ]],
                ['Buyer', 'Who this option is genuinely right for', 'Show only if the voter selects (d) directly', [
                    ['general', "Appropriate only for a buyer who has the full capital for the property and no interest in fractional diversification.", 'always', null],
                    ['general', "This is not a judgment on solo property ownership generally -- it is a structural flag: if this is the voter's real intent, a direct non-group purchase, not this group vote, is the applicable path.", 'always', null],
                ]],
            ]],
            ['e', [
                ['CA/Tax', 'Double taxation -- the decisive financial argument against Pvt Ltd', 'Always shown when Pvt Ltd is selected -- primary counsel', [
                    ['general', "Pvt Ltd pays corporate income tax at 25% (Section 115BAA, turnover <Rs.400Cr) on net income BEFORE any distribution to shareholders.", 'always', null],
                    ['general', "Remaining profit distributed as dividend is again taxed in shareholder hands: Section 56(2)(i). TDS at 10% deducted by company (Section 194) on dividends >Rs.5,000.", 'always', null],
                    ['general', "Effective combined tax: 25% corporate + 10% TDS + final slab liability = roughly 38-42% effective rate for a 30% IT bracket shareholder vs ~30% under LLP.", 'always', null],
                    ['general', "Annual income difference on Rs.72,000/month rent, 30% stake: LLP delivers approximately Rs.1,90,000-2,00,000 net; Pvt Ltd delivers Rs.1,50,000-1,60,000 net -- a difference of Rs.35,000-45,000/year.", 'always', null],
                    ['general', "Over a 5-year investment: Rs.1,75,000-2,25,000 additional tax cost per 30% stake holder under Pvt Ltd vs LLP.", 'always', null],
                ]],
                ['Legal', 'When Pvt Ltd becomes structurally relevant -- narrow cases', 'Shown where the member is itself a Pvt Ltd company, or has opted Pvt Ltd for this question', [
                    // OR-condition: entity_type=pvt_ltd OR option=(e) -- two rows, same fact, deduped at render time
                    ['specific', "Corporate co-investor: if a company (not an individual) is one of the co-investors, it cannot be an LLP partner (LLP Act 2008, Section 5). Pvt Ltd accommodates corporate shareholders.", 'registration_profile', 'ENTITY_PVT_LTD'],
                    ['specific', "Corporate co-investor: if a company (not an individual) is one of the co-investors, it cannot be an LLP partner (LLP Act 2008, Section 5). Pvt Ltd accommodates corporate shareholders.", 'vote_history', 'option=(e)'],
                    ['specific', "Bank pledge requirement: shares in a Pvt Ltd can be pledged as loan collateral; an LLP partner interest cannot be pledged the same way.", 'registration_profile', 'ENTITY_PVT_LTD'],
                    ['specific', "Bank pledge requirement: shares in a Pvt Ltd can be pledged as loan collateral; an LLP partner interest cannot be pledged the same way.", 'vote_history', 'option=(e)'],
                    ['specific', "Formal governance requirement: if a member is a listed company or regulated entity requiring audited accounts and statutory compliance, Pvt Ltd provides this formal structure.", 'registration_profile', 'ENTITY_PVT_LTD'],
                    ['specific', "Formal governance requirement: if a member is a listed company or regulated entity requiring audited accounts and statutory compliance, Pvt Ltd provides this formal structure.", 'vote_history', 'option=(e)'],
                    ['general', "Minimum 2 directors requirement: Companies Act 2013 mandates at least 2 directors at all times -- a governance point to be aware of for a small group.", 'always', null],
                ]],
            ]],
            ['f', [
                ['Legal', 'AOP -- no liability shield, unlike LLP', 'Shown once the member has opted AOP for this question', [
                    ['specific', "An Association of Persons has no separate legal personality with a liability cap. Members are jointly and severally liable for the AOP's obligations.", 'vote_history', 'option=(f)'],
                ]],
                ['CA/Tax', 'Maximum marginal rate risk -- the core tax disadvantage', 'Shown once the member has opted AOP for this question', [
                    ['specific', "Under Section 167B of the Income Tax Act, an AOP is taxed at the maximum marginal rate (30% plus surcharge and cess) on its entire income.", 'vote_history', 'option=(f)'],
                    ['specific', "No equivalent to LLP's clean pass-through: members may lose the benefit of their own lower personal tax slab.", 'vote_history', 'option=(f)'],
                ]],
                ['Financial', 'Net yield impact -- AOP vs LLP side by side', 'Always shown', [
                    ['general', "On the same Rs.72,000/month gross rent example used for LLP: a member in the 20% slab loses roughly 10 percentage points of distributable income to MMR taxation that LLP's pass-through would not have cost them.", 'always', null],
                    ['general', "AOP carries no established market mechanism for clean exit or transfer of a member's interest.", 'always', null],
                ]],
                ['Market', 'Industry adoption -- essentially none as a deliberate choice', 'Always shown', [
                    ['general', "No major Indian fractional-ownership platform (hBits, Strata, PropertyShare, AltDRX) uses AOP as its ownership vehicle.", 'always', null],
                    ['general', "AOP is not on any path to SEBI SM REIT compatibility; the platform's Tier 1 to 2 to 3 growth path has no AOP-based migration route.", 'always', null],
                ]],
            ]],
            ['g', [
                ['Legal', 'JV structure -- when it applies and when it does not', 'Show when JV is selected', [
                    ['general', "Unincorporated JV (contractual): no separate legal entity -- effectively similar to co-ownership deed in terms of liability exposure.", 'always', null],
                    ['general', "Incorporated JV (company or LLP): essentially a Pvt Ltd or LLP with a specific JV agreement overlay -- choosing LLP or Pvt Ltd directly removes this extra layer.", 'always', null],
                    ['general', "JV is most applicable when: (a) one party brings the property and another brings the capital with asymmetric rights, OR (b) the investment has a defined exit event, OR (c) a corporate entity is one of the parties.", 'always', null],
                    ['general', "For fractional rental income co-ownership among individual investors, JV adds drafting complexity and cost without a structural advantage over LLP.", 'always', null],
                ]],
            ]],
            ['h', [
                ['Legal', "OPC's one-member rule -- a hard legal disqualifier for a group", 'Always shown with a disqualification notice the moment the group has more than one active member', [
                    ['general', "Under the Companies Act 2013 and Rule 3 of the Companies (Incorporation) Rules 2014, a One Person Company may have exactly ONE member/shareholder at all times.", 'always', null],
                    ['general', "For any group of 2 or more co-owners, OPC is statutorily incompatible with having more than one owner -- its deviance score (+1) does not capture that the option cannot be implemented once a second member exists.", 'always', null],
                ]],
                ['Platform', 'Why OPC appears on the ballot despite being disqualifying for groups', 'Always shown with a disqualification notice', [
                    ['general', "OPC is included among the eight lettered DB1 choices for completeness, matching the original question's full option set.", 'always', null],
                    ['general', "The moment a group has 2+ active members, OPC should be flagged as a disqualified choice rather than counted toward DB1 consensus math, the same way (d) is flagged.", 'always', null],
                ]],
                ['Market', 'Where OPC is actually used -- small solo incorporation, not co-ownership', 'Always shown', [
                    ['general', "OPC is used almost exclusively by solo entrepreneurs incorporating a small business under one name.", 'always', null],
                    ['general', "If ever relevant for an actual single buyer, OPC carries the same corporate double-taxation profile as Pvt Ltd (Section 115BAA) with no offsetting benefit over simply holding the property individually.", 'always', null],
                ]],
            ]],
        ];
    }

    // ===================== DB2 -- Early Exit Mechanism =====================
    private function db2(): array
    {
        return [
            ['a', [
                ['Legal', 'ROFR -- what the sequencing means', 'Always shown', [
                    ['general', "ROFR (Right of First Refusal) means an exiting member must first offer their stake to existing group members at the pre-agreed consensus rate, before offering it to the open Platform market.", 'always', null],
                    ['general', "This sequencing gives existing members the first opportunity to absorb an exiting member's stake and keep the group composition stable before any outside buyer is considered.", 'always', null],
                    ['specific', "Open market sale of the full property will face more difficulty and take longer than selling one member's stake, since open-market buyers typically prefer to bid for a complete 100% sellout by all members, not a partial replacement stake.", 'vote_history', 'option=(b)'],
                ]],
                ['Financial', 'Price certainty from a pre-agreed internal rate', 'Show to all buyers', [
                    ['general', "Because the internal rate is fixed by the group's own Consensus Agreement rather than negotiated at the moment of exit, the price is known in advance and does not depend on market timing.", 'always', null],
                ]],
            ]],
            ['b', [
                ['Legal', 'The anchor mechanism -- defined valuation, open market access', 'Always shown for anchor voters', [
                    ['general', "A pre-agreed, defined valuation mechanism is fixed at the outset, and exit is open to the Platform and any other market channel (external platforms, not only this platform) rather than restricted to group members first.", 'always', null],
                    ['general', "Because the valuation method is agreed before any specific exit event, it avoids a dispute over the property's value at the moment someone actually wants to leave.", 'always', null],
                    ['specific', "A member selling their share this way will need to obtain a current market valuation at their own expense before the sale can proceed.", 'vote_history', 'option=(b)'],
                ]],
                ['Financial', 'Market exposure with structured pricing', 'Show to all buyers', [
                    ['general', "Full market exposure on exit combined with a pre-agreed valuation formula removes the two most common exit disputes: disagreement on price, and disagreement on which market the stake can be sold into.", 'always', null],
                ]],
            ]],
            ['c', [
                ['Legal', 'What removing the penalty clause changes', 'Always shown', [
                    ['general', "No penalty clause means a member can exit at any time with no financial consequence attached to the timing or circumstances of their exit.", 'always', null],
                ]],
                ['Consensus', 'Cost shift onto remaining members', 'Always shown', [
                    ['general', "Removing the penalty provision shifts the cost of finding a replacement buyer and vetting an unknown incoming co-owner onto the remaining members -- a cost the anchor's defined valuation mechanism does not create, since it retains a structured process.", 'always', null],
                ]],
            ]],
            ['d', [
                ['Legal', 'A partial combination, missing the defining mechanism of either neighbour', 'Always shown', [
                    ['general', "Combines (a)'s offer-to-group-members idea with (b)'s Platform market access, but without (b)'s defined valuation mechanism and without (a)'s ROFR sequencing.", 'always', null],
                    ['general', "The deviance score (+2) sits close to the anchor, but the option is missing the specific mechanism -- ROFR or a defined valuation formula -- that makes (a) or (b) structurally complete.", 'always', null],
                ]],
            ]],
            ['e', [
                ['Legal', 'No group-agreed rate, no entry restriction', 'Always shown', [
                    ['general', "No group-agreed rate and no restriction on who can buy -- any outside buyer can enter the co-ownership structure through an exiting member's sale, with no group vetting step.", 'always', null],
                ]],
                ['Financial', "Loses the anchor's pricing certainty", 'Always shown', [
                    ['general', "Removes the pricing certainty the anchor's defined valuation mechanism provides -- every exit becomes its own market negotiation, for both the exiting member and the remaining group.", 'always', null],
                ]],
            ]],
        ];
    }

    // ===================== DB3 -- Distress Exit Mechanism =====================
    private function db3(): array
    {
        return [
            ['a', [
                ['Legal', 'Dual-rate structure on distress exit', 'Always shown', [
                    ['general', "A distressed member sells to existing group members at a fixed purchase rate, while any sale to the Platform (outside the group) can be quoted at the member's own rate.", 'always', null],
                ]],
                ['Financial', 'Who is protected, and who keeps upside', 'Show to all buyers', [
                    ['general', "Group members are protected from paying above the agreed purchase rate when absorbing a distressed member's stake, while the exiting member retains full market-rate upside if they instead sell to the Platform.", 'always', null],
                ]],
            ]],
            ['b', [
                ['Legal', 'One consistent rate, no dual-pricing', 'Always shown for anchor voters', [
                    ['general', "The same fixed purchase rate applies whether the distressed member's stake is bought by existing group members or by the Platform -- one consistent rate, no dual-pricing.", 'always', null],
                ]],
                ['Financial', 'Trade-off vs option (a)', 'Always shown', [
                    ['general', "Compared to (a), this sacrifices some of the exiting member's potential market-rate upside on a Platform sale, in exchange for a simpler, single-rate mechanism and stronger group-wide price protection.", 'always', null],
                ]],
            ]],
            ['c', [
                ['Legal', 'Penalty applies only on the group side', 'Always shown', [
                    ['general', "A 10% penalty is deducted when the distressed member sells to existing group members, while a Platform sale is still at the member's own quoted rate.", 'always', null],
                ]],
                ['Financial', 'Direction of the asymmetry vs the anchor', 'Always shown', [
                    ['general', "The penalty applies specifically to group members absorbing the distressed stake, not to outside Platform buyers -- the reverse of the group-protection direction the anchor (b) is built around: it is financially worse for the group to help a distressed member than for an outside buyer to do the same.", 'always', null],
                ]],
            ]],
            ['d', [
                ['Legal', 'Same asymmetry as (c), smaller penalty', 'Always shown', [
                    ['general', "Same structure as (c) with a smaller penalty (5% instead of 10%), but the same asymmetry remains: group members pay more than an outside Platform buyer would for the same stake.", 'always', null],
                ]],
            ]],
            ['e', [
                ['Legal', 'No fixed purchase-rate protection at all', 'Always shown', [
                    ['general', "A distressed member can quote their own rate to any buyer, including the group itself and any external Platform channel -- there is no fixed purchase-rate protection for group members at all.", 'always', null],
                ]],
                ['Financial', 'Same structural risk as DB2 option (e)', 'Always shown', [
                    ['general', "Removes the cost-price protection the anchor (b) gives the group; unknown buyers could enter the co-ownership structure through this exit path with no group vetting -- the same structural risk as DB2's option (e).", 'always', null],
                ]],
            ]],
        ];
    }
}
