<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 28 Nov 2026 -- pure content revision, per the owner's own word file
// (Text_Modified_28Nov26.docx, a 3-column Place/existing/replace-with table). Owner's explicit
// instruction: "no changes in UI or link or any programming" for this part -- every row below
// is a straight text swap against the already-live FAQ answer paragraphs
// (faq_questions/faq_answer_blocks, seeded by the 22 Oct 2026 FAQ build) and landing-page
// content blocks (landing_content_blocks, seeded by the 19/27/28 Oct 2026 builds), matched by
// the EXACT text currently stored, never by position -- several of the docx's own "existing"
// cells are a question's or section's title/heading used only as a location label, with the
// real target being one specific paragraph among several; matching on exact old text (not on
// which paragraph number it happens to be) is what keeps this correct even where the docx skips
// a paragraph that isn't being changed (e.g. "There is no commission charged from buyers
// (investors)." on the "Differs From Others" question, and the how_different section's own
// card_3/card_4, both left untouched since the docx's own old/new cells for them are
// byte-identical).
//
// Every update is matched AND counted -- if a count comes back 0, that row's old text no
// longer matches what's actually stored (a real mismatch worth surfacing, not silently
// skipped) and is logged rather than guessed at.
return new class extends Migration
{
    public function up(): void
    {
        $this->updateFaqQuestionTitles();
        $this->updateFaqBlocks();
        $this->updateLandingBlocks();
    }

    private function updateFaqQuestionTitles(): void
    {
        $titles = [
            'What is new in WeGrowTogetherr !' =>
                "A New Way to Own Together\nCo-Ownership, Reimagined",
            'Why need for a New Product: WeGrowTogetherr !' =>
                'Why the Market Needs WeGrowTogetherr !',
            'What Are The Strong Business Incentives To explore WeGrowTogetherr ?' =>
                'The Business Case for WeGrowTogetherr!',
            'How Does WeGrowTogetherr Capture the True Values of Investments?' =>
                'How You Get the Full Value (Not the Leftovers) 💯',
            'Powers Of Users : Vote To Gain On Economy Of Scales' =>
                'Squad Power: Vote Together, Win Bigger 🗳️',
            'Customized products by WeGrowTogetherr' =>
                'Your Deal, Your Way! Customize!',
        ];

        foreach ($titles as $old => $new) {
            $count = DB::table('faq_questions')->where('question', $old)->update(['question' => $new]);
            if ($count !== 1) {
                \Illuminate\Support\Facades\Log::warning("28 Nov text revision: faq_questions title update matched {$count} rows (expected 1) for: {$old}");
            }
        }
    }

    private function updateFaqBlocks(): void
    {
        $replacements = [
            // How Does WeGrowTogetherr Differs From Others (8 of its 9 paragraphs -- "There is
            // no commission charged from buyers (investors)." is deliberately left untouched,
            // it is not in the docx at all)
            'Distinct from the typical buy - sell platforms of real estate for end-users or single or few investors WeGrowTogetherr redefines investment space for small investors in self-co-ownerships.' =>
                'Unlike typical Real Estate platforms built for end-users or individual investors, WeGrowTogetherr redefines the investment space—within reach of small investors through structured self-co-ownership.',
            'It is only is a facilitating platforms where like-minded small investors meet and join together.' =>
                'We are a facilitation platform where like-minded small investors connect and invest together.',
            'All current fractional ownership opportunities come to public for fund support, only after the sponsors or developers have concluded on all critical decisions in property acquisition in isolation from prospective investors. As separate from this WeGrowTogetherr proposes novel concept where co-investors decide all critical decisions of investment.' =>
                'In most fractional ownership offerings today, sponsors or developers make every critical acquisition decision on their own. Only then do they open the deal to the public for funding, and investors have no say. WeGrowTogetherr works differently: the co-investors make every critical investment decision themselves.',
            'Unlike other fractional ownerships products, WeGrowTogetherr provides a way to invest in direct title holder ownerships. This is to safeguards from the “Threats of Unknowns”.' =>
                'Other platforms sell you a share. WeGrowTogetherr puts your name on the title. No middlemen, no unknowns.',
            'WeGrowTogetherr provides unique platform for investors’ ingenuities and vision to play in structuring any investment to better yields.' =>
                'WeGrowTogetherr is a unique platform where investors use their own ideas and vision to structure investments for better returns.',
            'WeGrowTogetherr helps investors redefine their investment objectives in terms of host of parameters.' =>
                "With WeGrowTogetherr, you set your investment goals your way, whether that's budget, location, risk, holding period, or expected returns.",
            'Worst disputes arise on breach of an agreed point by any owner member which often tend to be long and protracted legal battle.  WeGrowTogetherr formulations lead to unlikelihood of disputes and even if it occurs several alternatives are inbuilt for immediate resolutions.' =>
                "In co-ownership, the worst disputes arise when one owner breaks an agreed term, and these often turn into long, drawn-out legal battles. WeGrowTogetherr's framework is designed to make disputes unlikely. If one does arise, several built-in options allow it to be resolved quickly.",
            'Finally WeGrowTogetherr creates association of like - minded and aligned buddies who survive rough weathers.' =>
                'Finally, WeGrowTogetherr builds a community of like-minded, aligned partners who stand together through tough times.',

            // Window of Customizing Investments: Illustration (all 3 paragraphs)
            'An illustration: Buddy’Z’, a salaried GenZ, wanted to stay in an aspirational high end area which showed price appreciation potential also. Buddy’Z’ was willing to own but the price was far beyond means. WeGrowTogether smart systems facilitated few Buddies who saw good investment opportunity to come together. The investment was structured to generate recurring income with consensus to sell any opportune time after two years when price appreciation profit would be 20% or more. Buddies could also sell earlier if all unanimously agreed to sale.' =>
                "**An example**\nBuddy Z is a salaried Gen Z professional who wanted to live in a sought-after, upmarket neighbourhood with strong potential for price growth. Z wanted to own a home there, but the price was far out of reach.\n\nWeGrowTogetherr's smart matching brought Z together with a few other Buddies who also saw a good investment opportunity there. Together, they structured the deal to earn a regular income. They agreed in advance to sell at any good moment after two years, once the property's value had risen by 20% or more. They could also sell earlier if every co-owner agreed.",
            'The property was purchased and registered with title of all six co-owners in it, where Buddy’Z’ was a 15% co-owner with other 5 co-investors meeting the rest 85%. The fair rent paid by Buddy’Z’ was regularly distributed to gain of all. This was dream come true for Buddy’Z’ and a win-win for all.' =>
                "The property was bought and registered in the names of all six co-owners. Buddy Z held a 15% share, and the other five co-investors held the remaining 85%. Z paid a fair rent, which was shared regularly among all the co-owners. For Buddy Z, it was a dream come true. For everyone, it was a win-win.",
            'The horizon for customization of structuring investment and divestment is unending and runs as far as user aspirations go.' =>
                "Buddy Z's story is just one example. There's no limit on how you can structure an investment, or an exit. The options go as far as your goals or imaginations go.",

            // What are are the Exit Startegies ?
            'The alogarithm driven consensus amongst all property group members on the exit strategies are agreed even before the property is purchased. These pre-agreed terms and conditions lead the exit in clear and definite ways. The exit possibilities are :  (i) sell share within the group members at defined valuation method  (ii) Sell of share on the WeGrowTogetherr to satisfaction and pricing of the seller member  (iii) There is no restriction on bringing of a new member laterally (iv) sale on any public websites (v) Any method agreed by the co-owner members.' =>
                "**Your exit, agreed before you enter.**\nEvery group settles its exit rules before buying, using our consensus algorithm. Then you choose your route:\n\n- Sell to fellow co-owners at a pre-agreed valuation\n- Sell on WeGrowTogetherr at your own price\n- Bring in a new co-owner\n- List on public property websites\n- Any other method the group agrees on",

            // What is new in WeGrowTogetherr ! (all 4 paragraphs)
            'For small ticket investors current real estate products are limited mainly to fractional ownerships and REITs. Fractional Ownership Platforms(FOP) through Special Purpose Vehicles (SPVs) have lately been under regulatory concerns and Government regulations rule that any fractional ownership is now only through REIT ( Real Estate Investment Trust)  or SM-REIT( Small & Medium Real Estate Investment Trust) .' =>
                'For small-ticket investors, real estate options today are mostly limited to fractional ownership and REITs. Fractional Ownership Platforms (FOPs), which usually work through Special Purpose Vehicles (SPVs), have recently come under regulatory scrutiny. Under current rules, these platforms must now operate as a REIT (Real Estate Investment Trust) or an SM REIT (Small and Medium Real Estate Investment Trust).',
            'Investor with few lakhs faces ticket size entry barrier or risk – reward mismatch. Current fractional offerings often are from lesser known, recently grown promoters or developers with perceived risks of performance. Due to apprehensions, even after years of presence, part ownership models have not become a viable alternative and this space yearns for suitable products.' =>
                "An investor with just a few lakhs faces two problems: the minimum investment is too high, or the risk doesn't match the reward. Many current fractional offerings also come from lesser-known or newly established promoters and developers, which raises doubts about how they will perform. Because of these concerns, part-ownership models still haven't become a real alternative after years in the market, and investors are still waiting for the right product.\n\nThe market needs something better!",
            'Well aware of the challenges and hesitancy in fractional or part ownerships we offer complete solution with unique intelligent processes .We enable members to evolve common objectives and rules of engagement which go a long way towards sustainable relationships.' =>
                "We understand the challenges, and the hesitation, that come with fractional and part ownership. That's why we offer a complete solution built on unique, intelligent processes. We help members agree on shared goals and clear rules from the start, which builds strong, lasting relationships.",
            'WeGrowTogetherr provides a platform where small investors are direct owners with all decision making to minimize risks and maximize profits. There is no loss of value or profit due to agency or intermediary losses and returns are open ended at par with market or better.' =>
                "On WeGrowTogetherr, small investors are direct owners and make every decision themselves, so they can manage risk and pursue the best returns. There's no middleman taking a cut, so none of your value or profit is lost to agency fees or intermediary costs. Your returns aren't capped, and they follow the market.",

            // Why need for a New Product: WeGrowTogetherr ! (all 4 paragraphs)
            'Current real estate products are yet to appeal to investors, who otherwise invest profusely in other regulated options of shares, funds and tradable instruments. Gen-X, Gen-Z, millennials and small ticket investors comprising over 30% of investors at large, are absent from Real estate investment. Today typically the investors in properties are the end-users or the sophisticated investors with money to tunes of 25 lakhs (about 33k USD) and above.' =>
                'Real estate products have yet to win over many investors who already put money into regulated options like shares, mutual funds and other tradable instruments. Gen X, millennials, Gen Z and small-ticket investors make up over 30% of all investors, yet they are largely missing from real estate. Today, property investors are typically either end-users or experienced investors with ₹25 lakh (about US$26,000) or more to put in.',
            'Real estate today faces huge supply and missing demand gap. The end users are drying up and large value investors are missing. With very high property cost, product uncertainties and suppressed sale prices the sector is not attracting common investors.' =>
                'Real estate today faces a big gap between supply and demand. End-user buyers are fewer, and large investors are staying away. With high property prices, uncertainty about projects and weak resale values, the sector is failing to attract ordinary investors.',
            'New activity centers in existing metros and big cities, Tier-II, Tier-III cities are the next growth centers. This will produce huge investment opportunities in residential, commercial, offices and all possible real estate forms. However unless the sector develops new business models, the investor struggle will continue as usual.' =>
                'The next wave of growth will come from new hubs within existing metros and big cities, as well as Tier-II and Tier-III cities. This will create huge investment opportunities across residential, commercial, office and every other kind of real estate. But unless the sector adopts new business models, investors will keep struggling as before.',
            'In a market where most of fractional ownership products are not generating enough traction, WeGrowTogetherr brings a self - deterministic co-ownership model to fill this vacuum by eliminating the fears of unknowns.' =>
                "Fractional ownership hasn't caught on, because investors don't like what they can't see or control. WeGrowTogetherr changes that. Co-owners decide everything themselves, so nothing is left unknown.",

            // What Are The Strong Business Incentives To explore WeGrowTogetherr ? (all 12)
            'We provide an opportunity to small investors for a safe, direct and rewarding real estate experience.' =>
                'WeGrowTogetherr offers small investors a secure, direct and rewarding route into real estate.',
            'We help you grow buddies, acquaintances and like-minded associates as your reliable life time investment partners.' =>
                'Your friends, your crew, your people, now your investment squad. Build together, level up together!',
            'We show you the path to own your aspirational properties or assets.' =>
                "That place you've been eyeing? It's not a someday thing anymore. Let's make it yours. ✨",
            'We provide a platform where your small investment has same or better return as individual investor experiences in real estate.' =>
                "Why should smaller investments earn less? With WeGrowTogetherr, your share works the same way a full property owner's does. You get the same rent, the same value growth, in proportion to what you own. 📈",
            'There is no loss of gain associated with agency issue or value loss caused by intermediaries. So as a co-owner you still get what you get as an individual investor with added benefit that now you can participate with few lakhs.' =>
                'No middlemen taking a slice. You get the full-owner deal, for a few lakhs instead of a few crores. 💸',
            'The gains are much higher than typical buy - sell platforms where you create synergy values otherwise taken away by intermediaries in existing supply chains.' =>
                'Every middleman takes a bite. We skip them, so the value stays with you and your crew. 🔗✂️',
            'It is direct title ownership at true market values unlike downsides experiences for investors in existing products.' =>
                'Your name is on the title, and you buy at the real market price. No markups, no hidden layers, none of the usual drawbacks of other fractional products.',
            'You are decision making individuals with WeGrowTogetherr unlike distant, indirect, unit holders with no say in what your money is doing.' =>
                'Your money, your call. No more sitting on the sidelines while someone else decides. 🎯',
            'We show you alternative of direct title ownership different from associated threats in existing part ownership models with asset title in else’s name.' =>
                "In most part-ownership models, the title is in someone else's name, usually a company or trust, and you just hope it's managed well. With WeGrowTogetherr, the title is in *your* name.",
            'We help you decode your business objectives, target returns and growth profiles.' =>
                "Not sure what your money goals are? We'll help you figure out what you want and how to get there !",
            'We help you diversify your small investments into a safer and better yielding bouquet.' =>
                "Why go all-in on one? Split your money across a few properties and build a portfolio that actually slaps. 🏘️",
            'We help you align your co-ownership terms with investment objectives to avoid dispute situations.' =>
                "Most co-owner disputes start when people want different things. We make sure everyone's goals and terms line up from day one, so there's less to argue about later.",

            // How Does WeGrowTogetherr Capture the True Values of Investments? (both paragraphs)
            'WeGrowTogetherr understands that value loss is majorly agency related phenomenon. The more the agencies like Real Estate Trust, FOP ( Fractional Ownership Platforms)  SPVs or different forms of indirect ownerships, larger is the value loss for the investors.' =>
                'Every layer between you and your property takes something: a fee, a margin, a management cut. REITs, fractional platforms and SPVs all add layers. The more layers there are, the less you keep.',
            "WeGrowTogetherr processes capture and create values and gains directly for the co-owners at all major stages in real estate investments, typically:\n\n(i)Acquisition stage purchase price ( quoted v/s. real value ) assessment and negotiations.\n(ii)More buying power of members to yield favorable price with scale dynamics.\n(iii)Compounding due-diligence by more members for property related cost, legal issues and risk assessments.\n(iv)Checks inflated return projections risks crafted by market for appeal to investors.\n(v)Transparency of recurring expenditures and net returns.\n(vi)Safeguard siphoning of earned revenues to wrong heads by agencies.\n(vii)The exit due-diligence and true sale price." =>
                "🔍 **Buying:** We check if the price is legit, use squad power to negotiate, and dig into every detail together.\n👀 **Owning:** See every rupee in and out. No shady leaks.\n💰 **Selling:** Get the real price, not a lowball.",

            // Powers Of Users : Vote To Gain On Economy Of Scales (all 3)
            'Today individuals with small surplus cannot single handedly think to invest in real estate due to high costs.' =>
                'At current price levels, individuals with modest savings are unable to invest in real estate independently.',
            'WeGrowTogetherr offers a vision where buddies together pooling participants and funds can strike better deals for direct future gains.' =>
                "Solo, you're priced out. As a squad, you've got real buying power. Pool up, deal better, win together. 🚀",
            'As a start WeGrowTogetherr floats such proposals and seeks vote for expression of interest. Once critical level of interest is received detailed investment proposals may be floated.' =>
                'Spotted a place you love? Pitch it. We drop ideas too. Enough hands up? The full plan goes live. 🙋‍♀️🏠',

            // Customized products by WeGrowTogetherr (both)
            'Window of Customizing Investments :                                                                                                                                  Typically investment in real estate properties means a straight buy or fractional buy. WeGrowTogetherr believes that underlying value of real estate investment can be customized to large bouquet of products. This will bring the much needed flexibility and products to suit small investors. Through new structures WeGrowTogetherr provides its investors a unique opportunity to craft their visions to reality.' =>
                "**Beyond \"buy it all\"**\n\nUntil now, your real estate choices were simple: buy the whole thing or buy a fraction. We think there's far more you can do. With WeGrowTogetherr, you and your co-owners can shape a deal around what you actually want, whether that's how you earn, how long you hold or how you exit.",
            'Recall as a child we fancied Rolls Royce simply for it could customize and build Buyer’s own signature Rolls Royce from buyer’s pure inspirations. Likewise instead of limited rigid products available off the shelf, WeGrowTogetherr creates aspiration driven distinct own world of investments for buyers.' =>
                "Remember dreaming about a Rolls-Royce as a child? Part of the magic was that every buyer could design their own, built entirely around their own taste. WeGrowTogetherr brings that idea to real estate. Instead of rigid, off-the-shelf products, you create an investment that's distinctly yours, shaped by your own goals.",
        ];

        foreach ($replacements as $old => $new) {
            $count = DB::table('faq_answer_blocks')->where('body', $old)->update(['body' => $new]);
            if ($count !== 1) {
                \Illuminate\Support\Facades\Log::warning('28 Nov text revision: faq_answer_blocks update matched ' . $count . ' rows (expected 1) for old text starting: ' . mb_substr($old, 0, 60));
            }
        }
    }

    private function updateLandingBlocks(): void
    {
        $updates = [
            ['right_partners_hero', 'narrative',
                'Property prices keep climbing, and for most Gen Z and millennials, owning real estate has quietly slipped out of reach. WeGrowTogetherr changes that story. Meet like-minded partners, agree on your terms through our proprietary Consensus Engine, and buy as a group. Unlike other co-ownership models, what you own is real: a legal share, in your name, on the title. Everyone earns from the rent, and everyone shares in the growth as the property gains value.'],
            ['right_partners_hero', 'para_spot',
                'Spot your investment opportunity, and find the like-minded partners to make it happen.'],
            ['right_partners_hero', 'para_wegrow',
                'WeGrowTogetherr brings investors together to co-own property.'],
            ['right_partners_hero', 'para_every',
                "Every key decision, from ownership structure to exit rules, is agreed by all co-owners through our built-in Consensus Engine. Unlike other products on the market, your share and title are direct, legal and real."],

            ['market_comparison', 'row1_market',
                "**The Market Way**\nREITs = buying a tiny slice of a giant property pool on the stock market. Easy? Sure. But it's not *your* property, and you're not calling the shots. 📉"],
            ['market_comparison', 'row1_ours',
                "**The WeGrowTogetherr Way**\nYou choose the exact property you want to co-own, not a slice of someone else's portfolio. And you choose your partners too, instead of trusting a fund manager you've never met."],
            ['market_comparison', 'row2_market',
                "**The Market Way: Fractional Platforms**\nSomeone else picks the property, wraps it in a company, sets the price, and sells you a piece. You never actually own the place. Regulators noticed, and now the rules are changing."],
            ['market_comparison', 'row2_ours',
                "**The WeGrowTogetherr Way**\nNo middleman, no indirect company wrapper. You and your crew own the actual place. Period. 🔑"],
            ['market_comparison', 'row3_market',
                "**The Market Way: Fractional Platforms**\nThe promoter runs the SPV. You hold a claim on the outcome, but the decisions, and how value is created or lost, are in their hands, not yours."],
            // row3_ours deliberately not listed -- the docx's own old/new cells for it are
            // byte-identical, so there's nothing to change.
            ['market_comparison', 'row4_market',
                "**The Market Way: SM REITs**\nRegulated, sure. But it's ₹10 lakh minimum, ₹50 crore+ deals and 200+ strangers in the same pool. Big-league stuff, not built for you. 🏢"],
            ['market_comparison', 'row4_ours',
                "**The WeGrowTogetherr Way**\nBuilt for the opposite: a small group of partners instead of 200+ investors, one property you chose instead of a ₹50 crore scheme, and an entry sized to what you can invest, starting from a few lakhs."],

            ['why_invest', 'card_2_title', 'Diversify'],
            ['why_invest', 'card_2_text', 'Why go all-in on one? Split your money across a few and stay chill if one has a slow year.'],
            ['why_invest', 'card_3_title', 'Technology Advantage'],
            ['why_invest', 'card_3_text', 'Our real-time, algorithm-driven Consensus Engine runs online and gives members direct control. Every decision is recorded in a complete digital audit trail, time-stamped, tamper-proof and stored in order on a blockchain.'],
            ['why_invest', 'card_4_title', 'Easy Exits 🚪'],
            ['why_invest', 'card_4_text', "Want out early? The exit plan's already agreed. No drama, no waiting around, no delay and no deadlock."],

            ['how_different', 'card_1_text',
                "A real three-stage consensus process settles every deal-breaker question before a single rupee moves:\n\n1. First voting round: each member votes independently.\n\n2. Dialogue (Best Alternative to a Negotiated Agreement): members weigh what happens if they don't agree, which helps close the gaps.\n\n3. The Acceptance: Where the members and group reach its final decision."],
            ['how_different', 'card_2_title', 'Your Crew, Your Pick 👯'],
            ['how_different', 'card_2_text', 'Few people you actually vibe with. Matched, approved, no randoms.'],
            // card_3/card_4 deliberately not listed -- byte-identical old/new in the docx.
        ];

        foreach ($updates as [$section, $key, $value]) {
            $count = DB::table('landing_content_blocks')
                ->where('section', $section)->where('block_key', $key)
                ->update(['value' => $value]);
            if ($count !== 1) {
                \Illuminate\Support\Facades\Log::warning("28 Nov text revision: landing_content_blocks update matched {$count} rows (expected 1) for {$section}.{$key}");
            }
        }
    }

    public function down(): void
    {
        // Deliberately a no-op -- this is a content revision, not a reversible schema/data
        // operation with a clean inverse (the "old" text itself may already have been a prior
        // revision of something else). Same convention as the other content-seeding migrations
        // in this file (e.g. 2026_10_22_000004_fix_why_invest_card_copy_word_for_word.php).
    }
};
