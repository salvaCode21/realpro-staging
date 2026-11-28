<?php

namespace App\Services;

// "Exit Your Investment" -- 26 Oct 2026, penalty direction CORRECTED 26 Oct 2026.
//
// Derives the applicable sale channel + net-proceeds terms for a member exiting their stake,
// from the group's own resolved DB6 (Early Exit Mechanism) and DB3 (Distress Exit Mechanism)
// answers.
//
// CORRECTED AGAIN 27 Nov 2026 -- this file's channel question was built against question code
// "DB2" on 26 Oct 2026, back when DB2 really was "Early Exit Mechanism" (the pre-restoration
// 3-question set). The 24 Nov 2026 restoration replaced DB1-3 wholesale with a different,
// later-authoritative 5-question basket in which DB2 now means "Ownership Structure" -- and no
// code in the restored basket carried the channel-governing question forward at all. Confirmed
// real by re-reading group_consensus for DB2 after the restoration: it returns an Ownership-
// Structure option code ('i'/'ii'/'x'/'ix'/'vii'/'d'), which this file's old DB2_CHANNELS map
// (keyed 'a'-'e') would never match -- silently returning "Unknown DB2 option" and, worse,
// $priceGoverned=false for every real case, meaning DB3's penalty was always skipped regardless
// of the group's real channel answer. Owner's direct decision: restore the channel question as
// a genuine 6th DB-basket item (migration 2026_11_27_000006) rather than drop the channel axis.
// The real option content below (letters, deviance scores, anchor) is unchanged from the
// original 26 Oct 2026 build -- only the question code it's read against moved, DB2 -> DB6.
//
// CORRECTION, owner's own words, final and definitive after two earlier wrong readings in this
// same build: "if there is a penalty because of triggering sale... that amount is set off
// against his [the exiting member's] value because he has put to sale. When any group owner
// proposes to buy then it shall be the value on which disposal is planned and no penalties... "
// i.e. a DB3 penalty is ALWAYS deducted from the EXITING member's own net proceeds -- never
// added to what the buying group member pays. The buyer (whether a group member or an outside
// Platform buyer) always pays the full, normal, agreed/planned disposal value, unchanged.
// Worked example the owner gave directly: agreed value X, 10% penalty -> buyer pays X in full,
// seller nets 0.9X.
//
// This superseded TWO earlier wrong interpretations, both in this exact file's own prior
// versions this session: (1) an early paraphrase that implicitly had the buyer paying less
// (seller nets X-10%X, read as the buyer's price), and (2) the immediately-preceding version,
// which read the xlsx's own narrative text ("penalises group members MORE than outside buyers")
// completely literally and had a group-member buyer paying X+10% -- i.e. MORE, not less, which
// is the opposite error. Neither matches the owner's own final framing. This version is built
// to that final framing specifically, not to a literal re-reading of the xlsx text, which the
// owner's correction explicitly overrides for this mechanism.
//
// Real DB6 (Early Exit Mechanism) options, anchor = (b) -- governs the sale CHANNEL/sequence,
// never the price:
//   a) ROFR to group members first, then Platform. Rate "per Consensus Agreement" -- DB3's
//      resolved net-proceeds rule governs.
//   b) ANCHOR: open market + Platform + all platforms (no ROFR sequencing), with a defined
//      valuation mechanism upfront -- DB3's resolved net-proceeds rule still governs.
//   c) Open for sale, explicitly "NO penalty provision or reduction in rate" -- DB3 is moot;
//      the exiting member nets the full agreed value regardless of who buys.
//   d) Platform + group members simultaneously (no ROFR priority), explicitly "NO penalty
//      provision" -- same as (c), DB3 is moot.
//   e) Unrestricted market, "no group rate or penalty" at all -- DB3 is moot.
//
// Real DB3 (Distress Exit Mechanism) options, anchor = (b) -- only consulted when DB2 is (a)
// or (b), since (c)/(d)/(e) explicitly override any price modifier. Under the corrected model,
// every rule's own percentage (where one exists) is a deduction from the EXITING member's net
// proceeds, never a surcharge on the buyer:
//   a) No penalty -- the exiting member nets the full agreed value.
//   b) ANCHOR, no penalty -- the exiting member nets the full agreed value.
//   c) 10% penalty -- the exiting member nets 90% of the agreed value. Buyer still pays the
//      full agreed value in full.
//   d) 5% penalty -- the exiting member nets 95% of the agreed value. Buyer still pays the
//      full agreed value in full.
//   e) Free market -- the exiting member quotes their own rate to everyone; no fixed formula,
//      so no computed penalty/multiplier either.
class ExitTermsResolver
{
    private const CHANNELS = [
        'a' => 'ROFR to group members first, then Platform (rate per Consensus Agreement)',
        'b' => 'Open market + Platform + all platforms (pre-agreed valuation mechanism)',
        'c' => 'Open for sale -- no penalty/reduction mechanism (DB3 is moot)',
        'd' => 'Platform + group members simultaneously -- no penalty provision (DB3 is moot)',
        'e' => 'Unrestricted market -- no group rate or penalty at all (DB3 is moot)',
    ];

    private const DB3_RULES = [
        'a' => [
            'rule' => 'no_penalty',
            'seller_net_multiplier' => 1.0,
            'seller_net_label' => 'No penalty -- you net the full agreed value for your stake.',
        ],
        'b' => [
            'rule' => 'no_penalty_uniform',
            'seller_net_multiplier' => 1.0,
            'seller_net_label' => 'No penalty -- you net the full agreed value for your stake.',
        ],
        'c' => [
            'rule' => 'penalty_10',
            'seller_net_multiplier' => 0.90,
            'seller_net_label' => '10% penalty -- deducted from YOUR net proceeds, never added to what the buyer pays.',
        ],
        'd' => [
            'rule' => 'penalty_5',
            'seller_net_multiplier' => 0.95,
            'seller_net_label' => '5% penalty -- deducted from YOUR net proceeds, never added to what the buyer pays.',
        ],
        'e' => [
            'rule' => 'free_market',
            'seller_net_multiplier' => null,
            'seller_net_label' => "Free market -- you quote your own rate; no fixed formula, so no computed penalty either.",
        ],
    ];

    private const BUYER_PRICE_LABEL = 'The buyer (group member or Platform) always pays the full, normal, agreed/planned disposal value for this stake -- unchanged by any DB3 penalty.';
    private const NO_PENALTY_LABEL = 'No penalty -- you net the full agreed value for your stake.';

    /**
     * Resolve the channel + net-proceeds rule for a given DB6 (channel)/DB3 (penalty)
     * combination. Pure function of the two codes -- covers all 25 real combinations, not just
     * one example.
     */
    public function resolve(string $channelCode, string $db3Code): array
    {
        $channelLabel = self::CHANNELS[$channelCode] ?? 'Unknown channel option';
        $priceGoverned = in_array($channelCode, ['a', 'b'], true);

        if (!$priceGoverned) {
            return [
                'channel_option_code' => $channelCode,
                'db3_option_code' => $db3Code,
                'channel_label' => $channelLabel,
                'price_governed_by_db3' => false,
                'buyer_price_label' => self::BUYER_PRICE_LABEL,
                'seller_net_rule' => 'no_penalty',
                'seller_net_label' => self::NO_PENALTY_LABEL." Channel({$channelCode})'s own terms explicitly rule out any penalty provision.",
                'seller_net_multiplier' => 1.0,
            ];
        }

        $rule = self::DB3_RULES[$db3Code] ?? ['rule' => 'unknown', 'seller_net_multiplier' => null, 'seller_net_label' => 'Unknown DB3 option'];

        return [
            'channel_option_code' => $channelCode,
            'db3_option_code' => $db3Code,
            'channel_label' => $channelLabel,
            'price_governed_by_db3' => true,
            'buyer_price_label' => self::BUYER_PRICE_LABEL,
            'seller_net_rule' => $rule['rule'],
            'seller_net_label' => $rule['seller_net_label'],
            'seller_net_multiplier' => $rule['seller_net_multiplier'],
        ];
    }

    /** Full 5x5 matrix, for display/documentation purposes (e.g. the build report). */
    public function fullMatrix(): array
    {
        $matrix = [];
        foreach (array_keys(self::CHANNELS) as $channel) {
            foreach (array_keys(self::DB3_RULES) as $db3) {
                $matrix["{$channel}x{$db3}"] = $this->resolve($channel, $db3);
            }
        }
        return $matrix;
    }
}
