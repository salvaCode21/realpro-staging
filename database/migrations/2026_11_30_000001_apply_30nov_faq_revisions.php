<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// 30 Nov 2026 -- the owner's second FAQ content pass (Text_Modified_30Nov26.docx), following
// the same discipline as the 28 Nov revision: every replacement matched by exact existing text
// and counted, never guessed. Scope this time is larger -- most FAQ questions got their title
// AND their content rewritten, one duplicate question is retired, 29 brand-new Finance/Legal
// questions are added, and 2 questions (Seven Steps, Disputes) are restructured (a step
// inserted mid-sequence, a comparison table inserted mid-answer) rather than swapped 1:1 -- so
// those two are replaced wholesale (title + the full ordered block set) instead of matched
// block-by-block, since the source document's own "existing" column for those two is itself an
// intermediate draft that was never actually live in this database (confirmed by diffing
// against the real stored text before writing this migration).
//
// Two small, obviously unintended typos in otherwise-new content were corrected rather than
// published verbatim: "case oof any" -> "case of any" (one of the new Legal questions).
return new class extends Migration
{
    public function up(): void
    {
        $this->deleteDuplicateQuestion();
        $this->renameTitles();
        $this->replaceBlocks();
        $this->wholesaleReplaceSevenSteps();
        $this->wholesaleReplaceDisputes();
        $this->insertNewQuestions();
        $this->renameMiscellaneousField();
    }

    private function deleteDuplicateQuestion(): void
    {
        // Owner's own words: "This is duplicate of earlier What is WeGrowTogetherr? So the
        // title is to be removed" / "Remove this question". Soft-deleted (is_active=false),
        // not hard-deleted -- same "never truly delete retired content" convention as every
        // other retired item in this project.
        $count = DB::table('faq_questions')->where('question', 'What is WeGrowTogetherr !')->update(['is_active' => false]);
        if ($count !== 1) {
            Log::warning("30 Nov FAQ revision: duplicate-question delete matched {$count} rows (expected 1)");
        }
    }

    private function renameTitles(): void
    {
        $titles = [
            "A New Way to Own Together\nCo-Ownership, Reimagined" => 'A New Way to Own Together',
            'How Do Members Invest through WeGrowTogetherr ?' => 'How to Invest with WeGrowTogetherr?',
            // Seven Steps and Disputes deliberately NOT listed here -- their own wholesale-
            // replace methods below rename their title themselves, as part of the same
            // operation that replaces their blocks. Listing them here too would rename the
            // title first and make the wholesale methods' own lookup-by-old-title fail
            // (confirmed live: exactly this bug, caught before this migration was finalized --
            // the title alone had changed while the old 7/8-block content silently survived
            // underneath it).
            'What Are The Charges And Fees For Use By WeGrowTogetherr?' => 'What Does WeGrowTogetherr Cost?',
            'How are properties selected for Listing by WeGrowTogetherr !' => 'How Do Properties Get Listed?',
            'Does WeGrowTogetherr Own The Listed Properties?' => 'Does WeGrowTogetherr Own the Listed Properties?',
            'What is aspirational asset ?' => 'What Is an Aspirational Asset?',
            'Current market risks in fractional co-ownership products' => 'The Risks Nobody Tells You About 👀',
            'Your Deal, Your Way! Customize!' => 'Customise every term to fit your goals.',
            'What are are the Exit Startegies ?' => 'What Are the Exit Strategies?',
            'What are the “Threats of Unknowns” in fractional Ownership Products?' => 'What Are the "Threats of Unknowns" in Fractional Ownership Products?',
        ];

        foreach ($titles as $old => $new) {
            $count = DB::table('faq_questions')->where('question', $old)->update(['question' => $new]);
            if ($count !== 1) {
                Log::warning("30 Nov FAQ revision: faq_questions title update matched {$count} rows (expected 1) for: {$old}");
            }
        }
    }

    private function replaceBlocks(): void
    {
        $blocks = [
            'WeGrowTogetherr is a platform that lets a small group of investors (2-5 people) co-own a single income-generating property together, with a structured process to agree on ownership structure, exit terms, and decision-making before buying.' => 'WeGrowTogetherr is a unique co-ownership platform for people with modest savings and big ambitions. Join 2few like-minded partners and buy a property together, one that earns regular rent, has strong potential to grow in value, or both.
Before a single rupee moves, its proprietary Consensus Engine helps your group decide on everything that matters: which property to buy, who owns what share, how decisions are made, how long to hold, and exactly how and when anyone can exit.
Your name goes on the title. Your group makes the calls. And everyone shares in the rent and the growth.
Own together. Decide together. Grow togetherr.',
            'For small-ticket investors, real estate options today are mostly limited to fractional ownership and REITs. Fractional Ownership Platforms (FOPs), which usually work through Special Purpose Vehicles (SPVs), have recently come under regulatory scrutiny. Under current rules, these platforms must now operate as a REIT (Real Estate Investment Trust) or an SM REIT (Small and Medium Real Estate Investment Trust).' => 'For small-ticket investors, real estate options today are mostly limited to fractional ownership and REITs. REITs require a minimum asset value of ₹500 crore. Fractional Ownership Platforms (FOPs), which usually operate through Special Purpose Vehicles (SPVs), have recently come under regulatory scrutiny. SEBI has since brought them under its REIT framework, through the new SM REIT (Small and Medium Real Estate Investment Trust) category introduced in 2024. Both mean owning units, not property. WeGrowTogetherr offers direct path.',
            'An investor with just a few lakhs faces two problems: the minimum investment is too high, or the risk doesn\'t match the reward. Many current fractional offerings also come from lesser-known or newly established promoters and developers, which raises doubts about how they will perform. Because of these concerns, part-ownership models still haven\'t become a real alternative after years in the market, and investors are still waiting for the right product.

The market needs something better!' => 'An investor with just a few lakhs faces a double bind: either the minimum investment is out of reach, or the risk isn\'t worth the reward. Many fractional offerings also come from newer, less established promoters, which makes investors uneasy about how they\'ll perform. As a result, even after years in the market, part ownership hasn\'t become a real alternative, and investors are still waiting for the right product.

The market needs something better. That\'s why WeGrowTogetherr!',
            'We understand the challenges, and the hesitation, that come with fractional and part ownership. That\'s why we offer a complete solution built on unique, intelligent processes. We help members agree on shared goals and clear rules from the start, which builds strong, lasting relationships.' => 'We understand the challenges, and the hesitation, that come with fractional and part ownership. That\'s why we built WeGrowTogetherr around our proprietary Consensus Engine. It helps members agree on shared goals and clear rules from the very start, and that\'s the foundation of strong, lasting partnerships.',
            'WeGrowTogetherr lists properties on website under different categories with projections of recurring incomes and growth potentials. Users identify a property aligned with their business goals and convey intended level of investment or percentage ownership.' => 'WeGrowTogetherr lists properties across categories, each with projections of rental income and growth potential. Members select a property aligned with their investment objectives and indicate their intended investment or ownership percentage. Members may also propose a property or investment of their own choosing and invite others to partner with them.',
            'Similarly other like-minded users with interest in same property convey their investment levels.' => 'Like-minded members interested in the same property share how much they\'d like to invest, and your group starts to take shape.',
            'These members also convey their investment objectives, preferred terms and conditions and likely ways for dispute free co-ownership.' => 'Everyone shares their goals, their must-haves and how they\'d keep things drama-free. No guessing, no surprises for dispute free co-ownership.',
            'The unique smart business process of WeGrowTogetherr facilitates the group members to arrive at consensus in major protocols for all stages from acquisition to sell.' => 'Our Consensus Engine takes everyone\'s wants and finds the deal that works for all, from buying to cashing out. Everyone\'s on the same page.',
            'WeGrowTogetherr does not charge any commission for purchase by investor(s).' => 'No commission. No brokerage. WeGrowTogetherr doesn\'t take a cut when you buy a property, whether you buy on your own or as a group.',
            'However in future, it intends charging nominal subscription service fee for use of the platform. This also is intended for KYC ( Know Your Customer ) requirements and bona fides of users  and to prevent unscrupulous use of platform. However all users who join before We charge subscription fee will be exempt from it.' => 'All support and services from WeGrowTogetherr, including your group\'s dedicated coordinator, is free of charge.',
            'WeGrowTogetherr facilitation and guidance service is without any charges.' => 'For your convenience, WeGrowTogetherr hosts a directory of real estate service providers, such as lawyers, valuers and agents, who are registered under applicable law. Using them is entirely optional, and our standard disclaimers apply.',
            'WeGrowTogetherr hosts list of related real estate service providers registered as per the law of land for convenience of users, with stated disclaimers.' => 'WeGrowTogetherr charges investors no commission on any property purchase, whether you buy on your own or as a group.
In the future, we plan to introduce a small subscription fee for using the platform. It will also support KYC (Know Your Customer) checks, so every user is genuine and the platform can\'t be misused.
Join early, pay nothing. Everyone who signs up before the subscription fee is introduced will be exempt from it.',
            'WeGrowTogetherr data analytics methods go into property features , revenue profiles, future growth potential and exit challenges.' => 'How Do Properties Get Listed?
WeGrowTogetherr works like any online property marketplace, with one extra filter. Before any property goes live, whether it\'s listed by a seller or brought in by a member, we check it for appropriateness. Every property meets the same standard, whoever brings it.
Every listing comes with a full data profile. Our analytics cover the property\'s features, income profile, future growth potential and possible exit challenges, with a focus on what matters most: reliable rent to earn, and strong market demand to grow.
Please note: our checks and data are an added layer of information, not a guarantee or recommendation. As on any marketplace, responsibility for due diligence rests with you and your group.
We provide the filter and the data. You make the call.',
            'Recurring lease prospects and reliable revenue streams are perceived as major back bone of earn and grow story. Synergies with market demands drive the selection process for value appreciation in the supply chain.' => 'What We Look At Before Listing: Earn and Grow
Every property is checked against two tests before it goes live.
Earn: strong lease prospects and reliable rental income, the backbone of co-ownership.
Grow: real market demand, the key driver of rising value.
Both are shown in every listing\'s data profile, so your group sees the full picture before deciding.',
            'WeGrowTogetherr lists selected properties from market to appeal the co-investors. It does not own properties and deals in hands off environment. WeGrowTogetherr in its commitment to transparency shall disclose any financial holding in listed products.' => 'No. We list market properties, never own them and stay fully hands-off.',
            'The properties come from various sources e.g. listed in public domain, offered for sale by owners, offered by brokers & agents, Developers. Due diligence before listing is done by WeGrowTogetherr for suitability. Due-diligence and full freedom is with the users.' => 'Listings come from many sources: public property listings, owners selling directly, brokers and agents, and developers. Every property passes our suitability check before it\'s listed. Final due diligence, and every decision, stays with you.',
            'Ambition to own or invest in a real estate property far way beyond self-reach. It appeals investors due to its rational financial outlook. Aspirational asset are majorly in developed area, bright development outlook, symbolic of niche and acclaimed, regulated authorized assets. Such assets give better yields in form of rental, occupancy, rapid appreciation, frequent requests for better lease and sale and quickest exits.' => 'An aspirational asset is a property you\'d love to own but couldn\'t afford on your own. It\'s typically in a well-developed or fast-growing area, with a strong reputation and full legal approvals. Investors value these properties for sound financial reasons: they tend to attract steady tenants, high occupancy, strong demand from buyers and renters, and easier exits. With WeGrowTogetherr, you can co-own one with like-minded partners, as a real, registered share in your name.',
            'It makes good business sense to invest in such properties as opposed to low quality properties with risks and likely exit losses.' => 'Cheap places can be tempting, but they\'re often harder to rent and harder to sell. 😬 Quality usually wins in the long run.',
            'What Are The Perceived Risks By Investors In Part Ownership Methods?                                                                                                                 Part ownerships come mostly in form of SPV, Trusts or similar structures created by funds, equities and loans. The risks increase when creating entities are lesser known firms, unlisted firms and parachuted sponsor funds without proven performance history. Large old real estate companies are yet to come in fractional ownership space.                                                                                                              The risks grow with lesser known developers where threats exist of losing money due to asset quality, purchase price, inflated return projections, non-viability, poor transparency, financial health, lack of ethics for creation of shareholder (fraction owners or unit holders) wealth, large operation and transaction expenditures. Continued depletion leads to collapse and loss of even principal money with difficult exits.                                                                                Lately there have been several global instances of misdirected use of fund or syphoning by sponsors putting investor money at risk.' => 'Most part-ownership products are built on SPVs, trusts or similar structures, set up and funded by sponsors. Investors\' concerns grow when the sponsor is a lesser-known or unlisted firm with no proven track record. The common worries :
Asset quality and purchase price: was the property worth what investors paid?
Inflated projections: returns promised to attract investors that the property can\'t deliver.
Poor transparency: limited visibility into the sponsor\'s finances and decisions.
High costs: operating and transaction expenses that eat into returns.
Misuse of funds: money diverted away from the investment.
Difficult exits: in the worst cases, losses that reach the original investment, with no easy way out.
With WeGrowTogetherr? No sponsor, no mystery. Your crew picks the place, checks the price, sees every rupee and sets the exit. It\'s all in your hands. 🙌',
            '**Beyond "buy it all"**

Until now, your real estate choices were simple: buy the whole thing or buy a fraction. We think there\'s far more you can do. With WeGrowTogetherr, you and your co-owners can shape a deal around what you actually want, whether that\'s how you earn, how long you hold or how you exit.' => 'Beyond "Buy It All" 🏠
Old options: buy the whole place solo, or grab units in a Fractional Ownership Platform (FOP), Real Estate Investment Trust (REIT) or Small and Medium REIT (SM REIT). New option: co-own the real thing and build the deal your way, with how you earn, how long you stay in and when you cash out. Your crew decides. 🎛️',
            'Current investment opportunities come mainly in form of fractional ownership products sponsored by High Net Worth Individuals (HNIs), Alternate Investment Fund (AIF), Crowd funding and Real Estate Investment Trust (REIT) and SM-REIT ( Samll & Medium Real Estate Investment Trust) .' => 'Right now, your options are: fractional platforms, deals run by High Net Worth Individuals (HNIs), Alternative Investment Funds (AIFs), crowdfunding, Real Estate Investment Trusts (REITs) or Small and Medium REITs (SM REITs). Lots of names, but in every case someone else runs the show. 🎭',
            '**Your exit, agreed before you enter.**
Every group settles its exit rules before buying, using our consensus algorithm. Then you choose your route:

- Sell to fellow co-owners at a pre-agreed valuation
- Sell on WeGrowTogetherr at your own price
- Bring in a new co-owner
- List on public property websites
- Any other method the group agrees on' => 'Your Exit, Agreed Before You Enter
Every group settles its exit rules before buying, through the Consensus Engine. So when it\'s time to leave, you already know your options:
Sell to fellow co-owners at a pre-agreed valuation.
Sell your share on WeGrowTogetherr to a new, verified buyer at your price.
Bring in a new co-owner under the terms your group agreed.
List on public property websites.
Use any other method your group agrees on.
Why this is better: the traditional route, selling the whole property together, is always still there. WeGrowTogetherr adds several more routes on top. You can exit your own share without forcing anyone else to sell, and without waiting for the whole group to agree on a full sale. More routes mean faster, more flexible exits, and no one is ever stuck.',
            'In most of the existing methods of fractional ownerships, the investment hinges completely on the project sponsors & developer team. The project is conceived by them, purchased by them and managed by them. For the investor it is like a black box. They get to know what and how as told by the project company created by sponsors.                                                                                                                               
Since the investor has no choice in sponsor selection of project from other than available projects, the investor barely has any voice.                                                                                               
The mistrust of investors is genuine when price in property market is non-fixed, highly negotiable with host of title issues and legalities.' => 'The black box. In most fractional products, the sponsor does everything: picks the property, buys it and runs it. You see only what they choose to show, and you can only choose from what they offer. In a market of negotiable prices and tangled titles, that\'s a lot of trust to hand over.',
            'Also the true market value of project asset is not discovered in knowledge of investors. As often the assets are bought not by public tender or auctions for price discovery.  The investors has to fund against informed cost of project which at times is astonishingly higher.  End users while buying real estate assets have often found it lower by 10-20% or even more w.r.t. quoted price depending on market sentiments, demand and seller’s distress.' => 'The hidden price. You never see how the price was set. Properties are bought in private deals, not open auctions, so their true value is never tested. You fund the figure you\'re given, and buyers negotiating for themselves often pay well below the asking price.',
            'The real estate purchases are fraught with real ownership documents, litigation or fraudulent sales. This risk is most often not part of disclosures. Investors always mistrust and perceive a risk of any back- hand deal between project sponsor and sellers. This may eventually bring the property to NIL value resulting in total loss of invested capital.' => 'The title risk. Bad titles, pending court cases and fraudulent sales are real risks in property, and they aren\'t always disclosed. Add the worry of unseen side deals between sponsor and seller, and a single flaw can wipe out the property\'s value, along with your capital.',
            'Lately even regulated mature markets  have witnessed losses and defrauding in REITs and fractional ownerships with sponsor enriching himself, draining money from SPV or REITs to another where the sponsor is a beneficiary, sponsor caused series of losing transactions, same asset repeatedly sold and fooled investors by false and misleading statements. Any reliable search engine would readily flash these instances for the benefit of intended investors.' => 'The track record. Even mature, regulated markets have seen investors in property trusts and fractional schemes lose money through misused funds, bad deals and misleading claims. Always research a sponsor before you invest.',
            'To ward off the threat of these unknowns self engaging Co-ownership models have to evolve.' => 'The answer: no unknowns. With WeGrowTogetherr, there\'s no sponsor to depend on. You choose the property, negotiate the price, check the title with your own lawyers, and hold it in your own name. Nothing is hidden, because every decision is yours.',
        ];

        foreach ($blocks as $old => $new) {
            $count = DB::table('faq_answer_blocks')->where('body', $old)->update(['body' => $new]);
            if ($count !== 1) {
                Log::warning('30 Nov FAQ revision: faq_answer_blocks update matched ' . $count . ' rows (expected 1) for old text starting: ' . mb_substr($old, 0, 60));
            }
        }
    }

    // Seven Steps -- the source document inserts a brand-new Step 4 mid-sequence (confirmed by
    // its own literal note: "Step 4 : Missing . so add this before Step 5."), so every step
    // after it renumbers. The document's own "existing" text for the renumbered steps is an
    // intermediate draft, not what's actually stored here -- replaced wholesale (title + full
    // ordered block set) rather than matched block-by-block.
    private function wholesaleReplaceSevenSteps(): void
    {
        $newQuestion = 'How WeGrowTogetherr Works: Steps to Co-Invest';
        $blocks = [
            'Step 1: Find an Investment Opportunity
Browse our listed properties and pick one that fits your goals, or propose a property of your own and find co-owners for it on the platform.
Then sign in to participate to become a co-investing member with your terms. It\'s free and comes with no commitment. You can also invite friends or like-minded buddies to co-own the property with you.',
            'Step 2: Set Your Stake and Share Your Goals
Enter how much you\'d like to invest. Nothing is fixed yet: you can adjust your share as the group forms, as long as it stays at 10% or more. Then record your preferred terms.
Property group members align using their own knowledge, market intelligence, tax benefits and expected returns. Only those who reach consensus go ahead with the purchase.
Real, verified members. Full privacy. Every member is verified upfront. Everything you share stays confidential, and matched members remain anonymous until the agreed members reach 100% and agree on the purchase terms.',
            'Step 3: Reach Consensus with the Consensus Engine
Using WeGrowTogetherr\'s proprietary Consensus Engine, co-investors work through every key decision together, from the terms of investment to the exit strategy. Along the way, they capture value that would normally be lost to promoters and intermediaries: a better purchase price, transparent costs and terms that suit everyone.',
            'Step 4: Commit, Verify and Acquire
Once your group reaches 100% and agrees on terms, identities are revealed and members formally commit.
The platform then connects your group directly with the seller. Your group carries out its own due diligence on the property, covering legal checks, costs and risks, and negotiates the price with the seller as one, using its combined buying power.
We stay hands-off. WeGrowTogetherr is a SaaS platform, not a broker. We charge no brokerage, take no commission on the deal, and there\'s no middleman holding your money. You pay the seller directly, just as you would on any marketplace.
No broker. No commission. No one touching your money. We just provide the platform.',
            'Step 5: Legal Documentation of Title and Agreements
Your ownership papers are real, registered and in your name.
We know this is the biggest worry in co-ownership, so here is exactly what happens.
1. Sale deed registered in all co-owners\' names
The property is bought through a registered sale deed at the government Sub-Registrar\'s office, the same way you would register a property bought on your own. Every co-owner is named on the deed, along with their exact ownership share (for example, 15%, 25%).
2. Revenue records updated in your names
After registration, the property is mutated in the government revenue and municipal records, so every co-owner is recorded as a legal owner.
3. Co-ownership agreement signed by all
All co-owners sign a written agreement that records everything the group agreed on the platform: ownership shares, decision rules, rental income sharing, exit options and dispute resolution.
4. Lease and income agreements
If the property is rented out, the lease agreement is signed with the tenant, and how the rent is shared among co-owners is set out in writing.
5. Every co-owner gets the documents
Each co-owner receives copies of the registered sale deed, the co-ownership agreement and the lease. No document is held only by one person or by the platform.
6. Your lawyers, your choice
We don\'t interfere in choosing legal experts. Your group appoints any lawyer, consultant or agent it trusts, at its own cost.
WeGrowTogetherr never holds your title, your papers or your money. The platform simply keeps a complete, secure backup record of every document for your group.🔐',
            'Step 6: Tamper-Proof Digital Records and Direct Rent Payments
Extra legal proof of your ownership, locked in and always up to date. ⛓️
1. Your ownership, digitally locked
Once the property is registered, each co-owner\'s share is turned into a digital record on the platform. Every record is time-stamped, secured with a unique cryptographic hash and stored on an unbroken digital chain. No edits, no deleting, no faking.
2. Extra legal proof, on top of your deed
This digital record works alongside your government-registered sale deed as an additional, legally recognised proof of your ownership. Indian law accepts electronic records as evidence, so your digital record backs up your paper documents rather than replacing them.
3. Every change, instantly recorded
Buy more, sell some, trade within the group or exit, and a new tamper-proof, time-stamped record drops every time. The full history stays visible to every co-owner. That\'s more flexibility than any other way of owning property.
4. Rent straight to you, through your own escrow or bank
Your group picks its own escrow service and bank. Options in India include RazorpayX Escrow+, Castler, Escrowpay, Escrow India and Escrow Bharat, or an escrow account with your own bank. Rent flows from the tenant into your chosen account and on to each co-owner\'s share, just like any normal bank transfer you\'d make on your own.
We stay hands-off. Your escrow, your bank, your call. Your money never passes through WeGrowTogetherr. 💸',
        ];

        $q = DB::table('faq_questions')->where('question', 'How Does WeGrowTogetherr Work: Seven Steps To Co-Invest')->first();
        if (!$q) {
            Log::warning('30 Nov FAQ revision: Seven Steps question not found for wholesale replace');
            return;
        }
        DB::table('faq_questions')->where('id', $q->id)->update(['question' => $newQuestion]);
        DB::table('faq_answer_blocks')->where('faq_question_id', $q->id)->delete();
        foreach ($blocks as $i => $body) {
            DB::table('faq_answer_blocks')->insert([
                'id' => (string) Str::uuid(), 'faq_question_id' => $q->id,
                'position' => $i + 1, 'body' => $body,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    // Disputes -- a new comparison table ("Where Disputes Usually Start, and How They're
    // Resolved") is inserted mid-answer, between the 2nd and 3rd existing paragraphs, so block
    // positions shift. Replaced wholesale (title + full ordered block set), same reasoning as
    // Seven Steps. The table itself (a nested table inside the source .docx, not visible via a
    // naive text extraction -- found only by checking every cell for a nested table) is
    // rendered as plain text, matching this FAQ system's existing white-space:pre-line
    // rendering convention (no markdown table support exists, and none is being added here).
    private function wholesaleReplaceDisputes(): void
    {
        $newQuestion = 'Disagreements: How are they Handled?';
        $nestedTableBlock = 'Where Disputes Usually Start, and How They\'re Resolved

1. Co-owners\' goals don\'t match — How WeGrowTogetherr resolves it: Members are matched by goals (rent, growth, holding period) before a group forms, and the Consensus Engine aligns them before anyone invests. Why it\'s better: In informal co-buying, goals are often assumed rather than discussed. In fractional products, the sponsor\'s goals decide.

2. Exit points aren\'t agreed — How WeGrowTogetherr resolves it: Every exit route, timing and valuation method is agreed before buying. Why it\'s better: Elsewhere, exits are usually worked out only when someone wants to leave, which is exactly when disputes flare up.

3. The property\'s use is undecided — How WeGrowTogetherr resolves it: The group decides upfront whether to lease it out, have one co-owner live in it at a fair rent, or hold it for growth. Why it\'s better: Without a written agreement, "what do we do with it?" becomes a fight after purchase.

4. No rules for a new co-owner joining — How WeGrowTogetherr resolves it: Entry rules are agreed in advance, such as co-owners\' first right to buy and the conditions a newcomer must meet. All newcomers are KYC-verified. Why it\'s better: In most arrangements, a share can pass to someone the others never chose.

5. No basis for money decisions — How WeGrowTogetherr resolves it: Rules for repairs, reserves, rent changes and shared costs are set in the co-ownership agreement, and every expense is visible to all. Why it\'s better: Elsewhere, costs are often decided case by case, and the spending isn\'t clear to everyone.

6. Anything unexpected — How WeGrowTogetherr resolves it: New issues are put to a vote using the rules the group set at the start, and every decision is recorded on a tamper-proof trail. Why it\'s better: Without agreed voting rules, a stalemate can end up in court.

Most co-ownership disputes come from what wasn\'t agreed upfront. WeGrowTogetherr makes sure the big questions are settled before a single rupee moves.';

        $blocks = [
            'Whenever several people own something together, each with their own goals, some disagreement is natural. The best protection is to spot the likely areas of conflict early and agree how each will be resolved before anyone invests. That\'s exactly what your group does through the Consensus Engine.
And when something new comes up that nobody planned for, the group votes on it using the rules it set at the start. Every stage of ownership has a clear path to a resolution, and the framework adapts as your group\'s needs change, built on trust and agreed rules.',
            'Great partnerships start with clear rules. Before buying, your group signs one agreement that covers shares, roles, decisions, returns and exits. Everyone knows where they stand from day one.',
            $nestedTableBlock,
            'The best legal protection? Prevent the dispute before it starts. Your group agrees the terms upfront, and they\'re signed into a legally binding co-ownership agreement.',
            'Not everyone who\'s interested makes the final group. Only members who share the group\'s goals and agree with every term go ahead and buy, so the group is aligned from day one.',
        ];

        $q = DB::table('faq_questions')->where('question', 'How Likely Co-Ownership Disputes Taken Care Of With WeGrowTogetherr !')->first();
        if (!$q) {
            Log::warning('30 Nov FAQ revision: Disputes question not found for wholesale replace');
            return;
        }
        DB::table('faq_questions')->where('id', $q->id)->update(['question' => $newQuestion]);
        DB::table('faq_answer_blocks')->where('faq_question_id', $q->id)->delete();
        foreach ($blocks as $i => $body) {
            DB::table('faq_answer_blocks')->insert([
                'id' => (string) Str::uuid(), 'faq_question_id' => $q->id,
                'position' => $i + 1, 'body' => $body,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    // 29 brand-new questions from the docx, classified into Finance/Legal by content (the
    // source gave no field label for this batch -- clear money/tax/cost/rent/loan topics went
    // to Finance, clear fraud/inheritance/dispute/regulatory/trust topics went to Legal).
    // Sequence numbers continue after each field's existing live max (Finance was at 3, Legal
    // at 1, confirmed before writing this). Idempotent: skipped if a question with this exact
    // text already exists (safe to re-run).
    private function insertNewQuestions(): void
    {
        $newQuestions = [
            ['main_field' => 'Finance', 'sequence' => 4, 'question' => 'What happens to my money if the group doesn\'t reach 100%, or the deal falls through?', 'answer' => 'Nothing is lost. Until your group reaches 100% and agrees on terms, you only record your interest; no money moves. Once the group commits, funds go into Your group joint escrow account your group chose, not to WeGrowTogetherr. If the purchase doesn\'t complete, the escrow releases your money back to you under the escrow agreement'],
            ['main_field' => 'Finance', 'sequence' => 5, 'question' => 'Can I get a refund if I change my mind before purchase?', 'answer' => 'Yes, at any point before your group reaches 100% and consensus on terms, you can withdraw at no cost, because no money has moved. After the group decides to purchase and you sent your fund to group joint escrow account,  withdrawal follows the exit and refund terms your group agreed upfront through the Consensus Engine'],
            ['main_field' => 'Finance', 'sequence' => 6, 'question' => 'What if another member backs out or doesn\'t pay at the last minute?', 'answer' => 'Your group agrees upfront what happens if a member defaults. Typically the remaining members can take up the backed out share, a new verified member can be matched to fill it, or the deal is paused and funds are returned from escrow till the group again reaches 100% with consensus on terms. Any penalty for a member who backs out after committing is also agreed in advance.'],
            ['main_field' => 'Finance', 'sequence' => 7, 'question' => 'What are all the costs on top of the property price, and who pays what?', 'answer' => 'The same costs when one buys its own property, now shared by each co-owner in proportion to their share on: stamp duty and registration as fixed by State Governments, legal fee as per the Lawyer you choose and escrow fees directly to Bank. If property is listed by a Property Agent then Broker fee directly payable may be applicable.  WeGrowTogetherr takes zero commission.'],
            ['main_field' => 'Finance', 'sequence' => 8, 'question' => 'Are there hidden or future fees?', 'answer' => 'No hidden fees. WeGrowTogetherr charges no commission on purchases. In future, a small subscription fee may be introduced for platform use and KYC verification, but members who join as of now will be exempt for life time.'],
            ['main_field' => 'Finance', 'sequence' => 9, 'question' => 'Who pays ongoing costs like property tax, maintenance, society charges and repairs?', 'answer' => 'All co-owners share ongoing costs in proportion to their shares, as recorded in the co-ownership agreement. If the property is leased, some costs may be paid by the tenant under the lease. If a co-owner lives in the property, the group agrees upfront which costs that co-owner covers. Every expense is visible to all co-owners on the platform.'],
            ['main_field' => 'Finance', 'sequence' => 10, 'question' => 'What happens if the property is empty or the tenant stops paying?', 'answer' => 'Vacancy and non-payment are real risks in any rental property, and your group plans for them before buying. Through the Consensus Engine, co-owners agree how ongoing costs are covered during a vacancy, whether to keep a shared reserve fund, and how a new tenant is found. In brief, the event is same as for a solo owner in real estate but better handled by consensus process at start itself.'],
            ['main_field' => 'Legal', 'sequence' => 2, 'question' => 'What happens to my ownership and records if WeGrowTogetherr shuts down?', 'answer' => 'Your ownership doesn\'t depend on us. Your property is registered in your name with the government, through a registered sale deed, and every co-owner holds the documents. Your co-ownership agreement, lease and escrow account are all in your group\'s name, not ours, and your money never passes through WeGrowTogetherr. If the platform closed tomorrow, you would still own your share, still receive your rent, retain your account with escrow bank and still be able to sell.'],
            ['main_field' => 'Legal', 'sequence' => 3, 'question' => 'Is WeGrowTogetherr regulated? Does it need SEBI registration?', 'answer' => 'WeGrowTogetherr is a SaaS ( Software as a Service) platform, not any type fund, fund manager, broker or investment adviser. It doesn\'t pool money, issue units, hold property or handle payments. It is not a REIT or SM REIT to require SEBI\'s registration.
WeGrowTogetherr groups have few members, deciding based on their due-diligence, applicable laws and market available intelligence and owning a direct, registered share of the property, under permitted form of ownership under Company Act 2013, as amended from time to time. Every purchase is registered under state property law, and every member is KYC-verified.'],
            ['main_field' => 'Finance', 'sequence' => 11, 'question' => 'How is my rental income taxed?', 'answer' => 'Because your share is clearly defined, your ownership structure is decided and accordingly in proportion to your share, rent is taxed "income from house property" in your own hands or under the company structure adopted respectively.'],
            ['main_field' => 'Finance', 'sequence' => 12, 'question' => 'How is capital gains tax worked out when I sell my share?', 'answer' => 'Under the Income-tax Act, 2025, effective FY 2026–27), capital gains tax depends on the underlying asset class and holding period.
It depends on how long you held your share. Sell after more than 24 months, and the gain is long-term, taxed at 12.5%. Sell within 24 months, and the gain is short-term, taxed at your normal slab rate. The gain is your sale price minus your cost, including your share of stamp duty, registration and improvement costs.'],
            ['main_field' => 'Finance', 'sequence' => 13, 'question' => 'Is TDS deducted on the purchase, the rent or the sale, and who files it?', 'answer' => 'On a purchase, if the price or stamp duty value is ₹50 lakh or more, the buyers must deduct 1% TDS and deposit it. The ₹50 lakh test uses the total paid by all buyers, so co-owners buying a share in a larger property are covered even if their own share is smaller. Each co-buyer deducts on their own portion, and the new rules let the whole transaction be reported on one unified form. On rent, TDS may apply depending on who the tenant is and how much rent is paid. When you sell your share, the buyer deducts TDS from what they pay you. Your lawyer or CA, not WeGrowTogetherr, handles these filings.'],
            ['main_field' => 'Finance', 'sequence' => 14, 'question' => 'Do I get tax benefits as a co-owner, like home-loan deductions?', 'answer' => 'Yes, in proportion to your share. If you take a home loan for your share and are a co-borrower, you can claim interest deductions on your portion. For a property you live in, each eligible co-owner can claim up to ₹2 lakh of interest a year under the old tax regime. For a let-out property, interest reduces your rental income. Which benefits apply depends on the tax regime you choose.
Sources: Income Tax Department on house property and co-owners, TaxGuru on capital gains under the 2025 Act, TaxGuru on property TDS from April 2026, Taxmann on TDS for joint buyers, ClearTax on home loans for joint owners.'],
            ['main_field' => 'Finance', 'sequence' => 15, 'question' => 'Where does my money go when I commit, and who holds it until purchase?', 'answer' => 'Into the escrow account your group chooses, with a provider such as RazorpayX Escrow+, Castler or Escrowpay, or your own bank. The escrow holds the money and releases it to the seller only when the agreed conditions are met, such as the sale deed being registered. WeGrowTogetherr never holds or handles your money.'],
            ['main_field' => 'Finance', 'sequence' => 16, 'question' => 'Whose name is the escrow account in?', 'answer' => 'The escrow arrangement is set up by your group with the provider it chooses, with the co-owners and the seller as parties to the escrow agreement. WeGrowTogetherr is not a party and has no access to the funds'],
            ['main_field' => 'Finance', 'sequence' => 17, 'question' => 'What if a broker listed the property? Do I pay brokerage then?', 'answer' => 'WeGrowTogetherr never charges commission. But if a property is listed by a broker or agent, that broker may charge their own fee. Any such fee is shown clearly on the listing before you commit, so you always know the full cost upfront.'],
            ['main_field' => 'Finance', 'sequence' => 18, 'question' => 'How is rent collected and shared, and how often?', 'answer' => 'The tenant pays rent into the escrow or bank account your group chose. It\'s then split among co-owners according to their shares, on the schedule your group agreed, usually monthly. Every payment is recorded on the platform, so each co-owner can see what came in and what they received. WeGrowTogetherr never handles the rent.'],
            ['main_field' => 'Finance', 'sequence' => 19, 'question' => 'Are the projected rent and growth figures reliable? Who makes them?', 'answer' => 'The figures on each listing come from WeGrowTogetherr\'s data analytics, based on current market data for similar properties. They are estimates, not guarantees, and actual rent and growth can be higher or lower. Use them as a starting point, check them with your own due diligence, and decide as a group.'],
            ['main_field' => 'Finance', 'sequence' => 20, 'question' => 'Can I lose money? What\'s the worst case?', 'answer' => 'Yes. Like any property investment, values can fall, the property can stay empty, and selling can take longer than planned. In the worst case, you could sell your share for less than you paid. WeGrowTogetherr reduces risks that come from other people\'s decisions, because you own directly, see every cost and agree every term. It can\'t remove market risk. Invest only what you can leave in for the long term.'],
            ['main_field' => 'Finance', 'sequence' => 21, 'question' => 'Can I take a home loan for my share?', 'answer' => 'Possibly, but it depends on the lender. Banks usually lend against a whole property, and many ask all co-owners to be co-applicants. Lending against a single co-owner\'s share is less common. Check with your bank before committing, and tell your group, because a loan can affect how the purchase is completed.'],
            ['main_field' => 'Finance', 'sequence' => 22, 'question' => 'What if another co-owner defaults on their own loan?', 'answer' => 'If each co-owner borrows separately against only their own share, a default affects that co-owner\'s share, not yours. But if a lender holds the whole property as security, a default could affect everyone. That\'s why your group agrees upfront, through the Consensus Engine, how loans are allowed and what happens if a member defaults, for example a right for others to buy that member\'s share first.'],
            ['main_field' => 'Finance', 'sequence' => 23, 'question' => 'Can I pledge my share as security for a loan?', 'answer' => 'Your share is registered property, so in principle it can be pledged, if a lender accepts it. Your co-ownership agreement should say whether pledging is allowed and whether other co-owners must be told or agree first. This protects everyone in the group'],
            ['main_field' => 'Finance', 'sequence' => 24, 'question' => 'How quickly can I sell my share, and what if no buyer is found?', 'answer' => 'There\'s no fixed timeline, because it depends on finding a buyer. But now you have more routes than a typical market place: sell to fellow co-owners at the pre-agreed valuation, sell your share on WeGrowTogetherr, bring in a new co-owner, list on public property sites, or sell the whole property together. If no outside buyer is found, your group\'s pre-agreed terms decide what happens next, for example a right for co-owners to buy your share first.'],
            ['main_field' => 'Finance', 'sequence' => 25, 'question' => 'Who decides the valuation when I sell to fellow co-owners?', 'answer' => 'Your group does, before buying. Through the Consensus Engine, co-owners agree the valuation method in advance, for example an independent valuer\'s report or a market-price formula. When you exit, that method sets the price, so there\'s no last-minute haggling.'],
            ['main_field' => 'Finance', 'sequence' => 26, 'question' => 'What if the property\'s value falls?', 'answer' => 'Like market place, your share is worth less, as with any property you own. You can hold and wait for the market to recover, since there\'s no forced sale date unless your group agreed one. Rental income continues while you wait, and your group\'s exit terms still apply if you need to sell.'],
            ['main_field' => 'Legal', 'sequence' => 4, 'question' => 'WeGrowTogetherr is new, with no track record. Why should I trust it?', 'answer' => 'You don\'t have to trust us with your money or your property, because we never hold either. Your title is registered with the government in your name. Your money moves only through the escrow and bank your group chooses. Your lawyers are your own choice, and every member is KYC-verified. Our job is the software: matching, the Consensus Engine and tamper-proof records. The parts that carry risk stay in your hands, and the law protects them, not our track record.'],
            ['main_field' => 'Legal', 'sequence' => 5, 'question' => 'How are co-owners protected from fraud by another member?', 'answer' => 'In several ways. Every member is KYC-verified before joining. Identities are revealed to the group before anyone commits money. All payments go through escrow and are released only when agreed conditions are met. Every co-owner signs the registered documents and a co-ownership agreement, and every change is recorded on a tamper-proof digital trail. No single member can sell or change the property without following the group\'s agreed terms.'],
            ['main_field' => 'Legal', 'sequence' => 6, 'question' => 'What happens to my share in case of any untoward happening?', 'answer' => 'Your share is your property, so it passes to your legal heirs or to whoever you name in your will, just like any property you own alone. Your group\'s co-ownership agreement sets out how an heir joins the group or sells the share, for example with co-owners getting the first right to buy it. Keeping a will and nominating your heirs makes this smoother.'],
            ['main_field' => 'Legal', 'sequence' => 7, 'question' => 'What if a co-owner\'s share gets caught up in a divorce, debt or legal dispute?', 'answer' => 'A dispute over one co-owner\'s personal affairs affects that co-owner\'s share, not the whole property or the other co-owners\' shares. Your co-ownership agreement should set out what happens if a share is claimed by someone else, for example the other co-owners\' right to buy it first and the conditions for any new person to join. This keeps the group stable.'],
        ];

        foreach ($newQuestions as $nq) {
            if (DB::table('faq_questions')->where('question', $nq['question'])->exists()) continue;
            $id = (string) Str::uuid();
            DB::table('faq_questions')->insert([
                'id' => $id, 'main_field' => $nq['main_field'], 'question' => $nq['question'],
                'home_sequence' => $nq['sequence'], 'secondary_tags' => null, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('faq_answer_blocks')->insert([
                'id' => (string) Str::uuid(), 'faq_question_id' => $id,
                'position' => 1, 'body' => $nq['answer'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    // Owner's own instruction: "Miscellaneous" -> "Other Stuff You Might be curious About !".
    // FaqController::FIELDS maps a URL slug to a name used BOTH as the display label and as
    // the exact main_field match key -- so the DB rows' own main_field value must be renamed to
    // match, not just the label. Done as a plain string rename, not a schema change.
    private function renameMiscellaneousField(): void
    {
        $count = DB::table('faq_questions')->where('main_field', 'Miscellaneous')->update(['main_field' => 'Other Stuff You Might be curious About !']);
        if ($count === 0) {
            Log::warning('30 Nov FAQ revision: Miscellaneous field rename matched 0 rows');
        }
    }

    public function down(): void
    {
        // Deliberately a no-op -- same reasoning as the 28 Nov revision's own migration: this
        // is a content revision with inserts, deletes-via-flag and wholesale block
        // replacements, not a reversible schema operation with a clean inverse.
    }
};
