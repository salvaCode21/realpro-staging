<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\FirebaseAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RoleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\PolisController;
use App\Http\Controllers\WindowController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\VoterController;
use App\Http\Controllers\GuidanceController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyInterestController;
use App\Http\Controllers\SellerPropertyController;
use App\Http\Controllers\ResourceProviderController;
use App\Http\Controllers\GroupDocumentController;
use App\Http\Controllers\Admin\AccordDocumentController;
use App\Http\Controllers\FaqController;
use Inertia\Inertia;

// ── PUBLIC ────────────────────────────────────────────────
// Found 19 Oct 2026: this app had no separate public marketing landing page at all -- "/"
// rendered Register.vue directly (confirmed by grep, flagged in CLAUDE.md's SiteFooter note).
// Built from the owner's own uploaded logo/hero-banner assets + an old RealPra reference
// layout, re-skinned into this app's dark/teal UI -- Register now reachable via "Get
// Started"/"Login" instead of being the first thing shown. Moved to a real controller 19 Oct
// 2026 (full front-page build) so real property cards/cities can be fed in, not just a bare
// Inertia::render.
Route::get('/', [\App\Http\Controllers\LandingController::class, 'index'])->name('home');
Route::get('/about-us', [\App\Http\Controllers\LandingController::class, 'aboutUs'])->name('about-us');
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
// Onboarding v2 (15 Dec 2026): sign-up = details + role -> mobile OTP -> create password;
// login = mobile + password; forgot password = OTP to the same registered mobile -> new
// password. Replaces the OTP-only login (where a correct OTP was the whole authentication).
// OTP sends are throttled per phone + IP ('otp-resend'); OTP checks per session + IP
// ('phone-otp-verify'); password logins per phone + IP ('login'). See AppServiceProvider.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register/otp', [RegisterController::class, 'sendOtp'])->middleware('throttle:30,1')->name('register.otp');
    Route::post('/register/verify', [RegisterController::class, 'verifyOtp'])->middleware('throttle:phone-otp-verify')->name('register.verify');
    Route::post('/register/complete', [RegisterController::class, 'complete'])->middleware('throttle:20,1')->name('register.complete');

    Route::get('/forgot-password', [PasswordResetController::class, 'show'])->name('password.forgot');
    Route::post('/forgot-password/otp', [PasswordResetController::class, 'sendOtp'])->middleware('throttle:30,1')->name('password.otp');
    Route::post('/forgot-password/verify', [PasswordResetController::class, 'verifyOtp'])->middleware('throttle:phone-otp-verify')->name('password.verify');
    Route::post('/forgot-password/complete', [PasswordResetController::class, 'complete'])->middleware('throttle:20,1')->name('password.complete');

    // Firebase Phone Auth (only when OTP_PROVIDER=firebase): verifies Firebase's signed ID
    // token and marks the session's pending number as verified for register/reset.
    Route::post('/auth/firebase', [FirebaseAuthController::class, 'store'])->middleware('throttle:phone-otp-verify')->name('auth.firebase');
});
// Old OTP-only login screen: links/bookmarks to it now go to the password login.
Route::redirect('/verify-otp', '/login');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
// 24 Dec 2026 -- a member acknowledges a warning sent by an admin (allowed even when restricted).
Route::post('/notices/{id}/read', function (string $id) {
    \Illuminate\Support\Facades\DB::table('user_warnings')->where('id', $id)->where('user_id', auth()->id())
        ->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
    return back();
})->middleware('auth')->name('member.warnings.read')->whereUuid('id');

// Resource Providers -- public directory + profile (legal/broker/finance; only Finance Agent
// has a real nav entry point so far, 16 Oct 2026 -- see CLAUDE.md). {id} is UUID-constrained
// so it can never collide with the authed /resources/{type}/register|profile|settings routes
// below, regardless of registration order.
Route::get('/resources/{type}', [ResourceProviderController::class, 'directory'])
    ->name('resource.provider.directory')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');
Route::get('/resources/{type}/{id}', [ResourceProviderController::class, 'show'])
    ->name('resource.provider.show')
    ->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution')
    ->where('id', '[0-9a-fA-F-]{36}');
// "Query / Consultation" and "Fix an appointment" -- built 20 Oct 2026 from the reference
// screenshots, then corrected the same day from in-page modals to real, distinct pages (each
// with a "← back" link) per the owner's direct instruction. Public, same as directory()/show()
// above: the reference forms ask for name/email/mobile from scratch rather than assuming a
// logged-in session, since the whole directory is meant for a visitor who may not have an
// account yet. user_id is captured when the submitter happens to be logged in (Auth::id() is
// nullable-safe here), never required.
Route::get('/resources/{type}/{id}/query', [ResourceProviderController::class, 'queryShow'])
    ->name('resource.provider.query.show')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution')->where('id', '[0-9a-fA-F-]{36}');
Route::post('/resources/{type}/{id}/query', [ResourceProviderController::class, 'storeQuery'])
    ->name('resource.provider.query')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution')->where('id', '[0-9a-fA-F-]{36}');
Route::get('/resources/{type}/{id}/appointment', [ResourceProviderController::class, 'appointmentShow'])
    ->name('resource.provider.appointment.show')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution')->where('id', '[0-9a-fA-F-]{36}');
Route::post('/resources/{type}/{id}/appointment', [ResourceProviderController::class, 'storeAppointment'])
    ->name('resource.provider.appointment')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution')->where('id', '[0-9a-fA-F-]{36}');

// FAQ -- built 22 Oct 2026 from the owner's own FAQ_Content.xlsx + written spec. Public, same
// as the directory above -- reachable pre-login from Landing.vue's own top nav. {field} is
// constrained to the 6 known slugs so it can never collide with another top-level route.
Route::get('/faq', [FaqController::class, 'index'])->name('faq.index');
Route::get('/faq/{field}', [FaqController::class, 'field'])
    ->name('faq.field')->where('field', 'general|property-related|finance|legal|what-is-unique|miscellaneous');
Route::get('/faq/{field}/{questionId}', [FaqController::class, 'show'])
    ->name('faq.show')
    ->where('field', 'general|property-related|finance|legal|what-is-unique|miscellaneous')
    ->where('questionId', '[0-9a-fA-F-]{36}');

// Property browse + detail -- found 23 Oct 2026, owner's own live-site report: "View all
// properties" on the Landing page's Featured Properties section was landing on /login, not the
// real sorting page. Root cause: these two GET routes were inside the auth group below, so any
// logged-out visitor hit the login wall before ever seeing a listing. Browsing is now public
// (same as the FAQ/resource-provider/About Us pages above) -- only the *actions* on a property
// (express interest, request a visit) still require login, and stay in the auth group below.
Route::get('/properties', [PropertyController::class, 'browse'])->name('properties.browse');
Route::get('/properties/{id}', [PropertyController::class, 'show'])->name('properties.show');

// Sell/Lease Stage 1 -- made public 23 Oct 2026 (owner's items 8/10): a visitor is actively
// discouraged from hitting a login wall before they've committed any real effort ("asking to
// log in upfront often develop allergic to web sites") -- Stage 1 is reachable and fully
// fillable without an account; only tapping Submit (stage1Store) decides whether to continue
// straight through (if already logged in) or capture the data as a real lead + offer a login
// gate (if not), per the owner's explicit answer. Stage 2/3 (property edit, file upload) stay
// auth-gated below -- those require being the real, logged-in owner of the listing.
Route::get('/sell/new', [SellerPropertyController::class, 'stage1Show'])->name('sell.stage1.show');
Route::post('/sell/new', [SellerPropertyController::class, 'stage1Store'])->name('sell.stage1.store');
Route::get('/lease/new', fn () => app(SellerPropertyController::class)->stage1Show('lease'))->name('lease.stage1.show');
Route::post('/lease/new', [SellerPropertyController::class, 'stage1Store'])->name('lease.stage1.store');
// Restructure Your Asset -- 25 Oct 2026: a part-sale listing, same Stage 1 pages as Sell/Lease,
// 'part_sale' intent variant (keeps 100-X%, finds co-owners for the remaining X%).
Route::get('/restructure/new', fn () => app(SellerPropertyController::class)->stage1Show('part_sale'))->name('restructure.stage1.show');
Route::post('/restructure/new', [SellerPropertyController::class, 'stage1Store'])->name('restructure.stage1.store');
// Divest ("Divest Your Group Property") -- 28 Oct 2026: whole-group-owned sale, same Stage 1/2/3
// pages, 'divest' intent variant with a WeGrowTogetherr-property lookup/auto-fill for a real
// group member.
Route::get('/divest/new', fn () => app(SellerPropertyController::class)->stage1Show('divest'))->name('divest.stage1.show');
Route::post('/divest/new', [SellerPropertyController::class, 'stage1Store'])->name('divest.stage1.store');
// Exit Your Investment ("Sell Your Share") -- 28 Oct 2026, owner's own literal spec: a logged-in
// member exiting wants to "Sell" their share, so this reuses the same Stage 1/2/3 pages, heading
// only -- no WeGrowTogetherr-property lookup/auto-fill and no separate Your Share % field (owner:
// "(b) and (c) were not to be built"). The real in-group exit mechanism (GroupExitController,
// claim/distribute/penalty/sign) is untouched and reachable exactly as it already is -- "activation
// in his property group is his [own] activity independent for site as of now."
Route::get('/exit-share/new', fn () => app(SellerPropertyController::class)->stage1Show('exit_share'))->name('exit-share.stage1.show');
Route::post('/exit-share/new', [SellerPropertyController::class, 'stage1Store'])->name('exit-share.stage1.store');
Route::get('/listing/{propertyId}/continue', [SellerPropertyController::class, 'guestContinueShow'])->name('sell.guest.continue');

// "Create Your Growth Story" product chooser -- 25 Oct 2026, replaces the old separate
// Invest/Sell/Lease top-row tabs with one consolidated entry point listing every way to use
// the platform. Public, same placement as /faq, /about-us.
Route::get('/create-your-growth-story', [\App\Http\Controllers\LandingController::class, 'growthStory'])->name('growth-story');

// ── VOTER ─────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/onboarding/role', [RoleController::class, 'show'])->name('onboarding.role');
    Route::post('/onboarding/role', [RoleController::class, 'store'])->name('onboarding.role.store');
    Route::get('/profile-setup', fn() => Inertia::render('ProfileSetup'))->name('profile.setup');
    Route::post('/profile-setup', [ProfileController::class, 'store'])->name('profile.setup.store');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/records', [DashboardController::class, 'records'])->name('dashboard.records');
    Route::get('/dashboard/saved', [\App\Http\Controllers\MemberAreaController::class, 'saved'])->name('dashboard.saved');
    Route::get('/dashboard/statement', [\App\Http\Controllers\MemberAreaController::class, 'statement'])->name('dashboard.statement');
    Route::get('/dashboard/history', [\App\Http\Controllers\MemberAreaController::class, 'history'])->name('dashboard.history');
    Route::get('/dashboard/roles', [\App\Http\Controllers\MemberAreaController::class, 'roles'])->name('dashboard.roles');
    Route::post('/properties/{id}/save', [\App\Http\Controllers\MemberAreaController::class, 'toggleSave'])->name('properties.save')->whereUuid('id');
    // 22 Dec 2026 -- member testimonials (shown on the front page only after admin approval)
    Route::get('/dashboard/testimonial', [\App\Http\Controllers\TestimonialController::class, 'index'])->name('dashboard.testimonial');
    Route::post('/dashboard/testimonial', [\App\Http\Controllers\TestimonialController::class, 'store'])->middleware('throttle:10,1')->name('dashboard.testimonial.store');
    Route::post('/dashboard/testimonial/{id}', [\App\Http\Controllers\TestimonialController::class, 'update'])->middleware('throttle:10,1')->name('dashboard.testimonial.update')->whereUuid('id');
    Route::delete('/dashboard/testimonial/{id}', [\App\Http\Controllers\TestimonialController::class, 'destroy'])->name('dashboard.testimonial.delete')->whereUuid('id');
    Route::get('/dashboard/financials', [DashboardController::class, 'financials'])->name('dashboard.financials');
    Route::post('/dashboard/groups/{groupId}/change-vote', [DashboardController::class, 'changeVote'])->name('dashboard.change-vote')->whereUuid('groupId');
    Route::get('/discover', [PropertyController::class, 'discover'])->name('discover');

    // Property interest + visit-request (Checkpoint 1 — 14 Oct 2026). browse()/show() moved to
    // the public section above 23 Oct 2026 -- only the actions here still require login.
    Route::post('/properties/{id}/interest', [PropertyInterestController::class, 'store'])->name('properties.interest');
    Route::post('/properties/{id}/visit-request', [PropertyController::class, 'requestVisit'])->name('properties.visit.request');

    // Form Your own Group -- 25 Oct 2026: scoped to "forming a group for investing" (the
    // "already have a property spotted" variant stays out of scope). Auth-gated from the
    // start -- a guest clicking in is redirected to log in first (standard Laravel auth
    // redirect), then lands on the real property-picker + roster form; simpler than the
    // Sell/Lease guest-draft-capture pattern and a deliberate scope call for this first pass.
    Route::get('/form-group/new', [\App\Http\Controllers\SelfFormedGroupController::class, 'create'])->name('self-group.create');
    Route::post('/form-group/new', [\App\Http\Controllers\SelfFormedGroupController::class, 'store'])->name('self-group.store');

    // Form Your own Group — incremental roster + multi-action, 26 Oct 2026
    Route::get('/form-group/{proposalId}', [\App\Http\Controllers\SelfFormedGroupController::class, 'showMine'])->name('self-group.show');
    Route::post('/form-group/{proposalId}/members', [\App\Http\Controllers\SelfFormedGroupController::class, 'addMember'])->name('self-group.members.add');
    Route::post('/form-group/{proposalId}/members/{memberId}', [\App\Http\Controllers\SelfFormedGroupController::class, 'updateMember'])->name('self-group.members.update');
    Route::post('/form-group/{proposalId}/actions', [\App\Http\Controllers\SelfFormedGroupController::class, 'initiateAction'])->name('self-group.actions.store');
    Route::post('/form-group/actions/{actionId}/members/{memberId}/complete', [\App\Http\Controllers\SelfFormedGroupController::class, 'markInnerLayerComplete'])->name('self-group.actions.complete');
    Route::post('/groups/{id}/confirm-stake', [GroupController::class, 'confirmStake'])->name('groups.confirm-stake');

    // Seller Listing Pipeline v2 — 15 Oct 2026 (full 3-stage seller form). Stage 1 (show+store)
    // moved to the public section above 23 Oct 2026 -- everything from here on still requires
    // being the real, logged-in owner of the listing.
    Route::get('/sell', [SellerPropertyController::class, 'mySell'])->name('sell.my');
    Route::get('/sell/{propertyId}/verify-otp', [SellerPropertyController::class, 'verifyOtpShow'])->name('sell.verify-otp');
    Route::post('/sell/{propertyId}/verify-otp', [SellerPropertyController::class, 'verifyOtpStore'])->name('sell.verify-otp.store');
    Route::get('/sell/{propertyId}/stage2', [SellerPropertyController::class, 'stage2Show'])->name('sell.stage2');
    Route::post('/sell/{propertyId}/stage2', [SellerPropertyController::class, 'stage2Store'])->name('sell.stage2.store');
    Route::get('/sell/{propertyId}/stage3', [SellerPropertyController::class, 'stage3Show'])->name('sell.stage3');
    Route::post('/sell/{propertyId}/stage3', [SellerPropertyController::class, 'stage3Store'])->name('sell.stage3.store');
    Route::post('/sell/{propertyId}/upload', [SellerPropertyController::class, 'uploadFile'])->name('sell.upload');
    Route::post('/sell/queries/{queryId}/reply', [SellerPropertyController::class, 'replyQuery'])->name('sell.query.reply');
    // Still Open #32(a), 23 Oct 2026 -- secured download for a seller's uploaded ownership/
    // legal documents (never the public photos/media); gated to admin-or-owner inside the
    // controller itself, re-checked on every request.
    Route::get('/sell/{propertyId}/document-file/{path}', [SellerPropertyController::class, 'downloadDocument'])
        ->where('path', '.*')->name('sell.documents.file');

    // Resource Providers -- registration/profile/settings (16 Oct 2026, Finance Agent first)
    Route::get('/resources/{type}/register', [ResourceProviderController::class, 'registerShow'])
        ->name('resource.provider.register')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');
    Route::post('/resources/{type}/register', [ResourceProviderController::class, 'registerStore'])
        ->name('resource.provider.register.store')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');
    Route::get('/resources/{type}/profile', [ResourceProviderController::class, 'profileShow'])
        ->name('resource.provider.profile')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');
    Route::post('/resources/{type}/profile', [ResourceProviderController::class, 'profileUpdate'])
        ->name('resource.provider.profile.update')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');
    Route::get('/resources/{type}/settings', [ResourceProviderController::class, 'settingsShow'])
        ->name('resource.provider.settings')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');
    Route::post('/resources/{type}/settings/delete', [ResourceProviderController::class, 'deleteAccount'])
        ->name('resource.provider.settings.delete')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');

    // Group
    // Exit Your Investment — 26 Oct 2026 (above groups.show: a 2-segment literal path, never
    // matched by it, but kept above for clarity since it's a group-PICKER, not a group page).
    Route::get('/groups/exit/new', [\App\Http\Controllers\GroupExitController::class, 'picker'])->name('exit.picker');

    Route::get('/groups/{id}', [GroupController::class, 'show'])->name('groups.show');

    // Stake Fill — 14 Oct 2026 (used for formation shortfall + post-MAQ reconciliation)
    Route::post('/groups/{id}/stake-fill', [\App\Http\Controllers\StakeFillController::class, 'store'])->name('stake.fill');

    // Exit Your Investment — 26 Oct 2026
    Route::get('/groups/{id}/exit', [\App\Http\Controllers\GroupExitController::class, 'show'])->name('exit.show');
    Route::post('/groups/{id}/exit', [\App\Http\Controllers\GroupExitController::class, 'store'])->name('exit.store');
    Route::post('/groups/{id}/exit/{exitId}/claim', [\App\Http\Controllers\GroupExitController::class, 'claim'])->name('exit.claim');
    Route::post('/groups/{id}/exit/{exitId}/distribute', [\App\Http\Controllers\GroupExitController::class, 'distributeProportionately'])->name('exit.distribute');
    Route::post('/groups/{id}/exit/{exitId}/sign', [\App\Http\Controllers\GroupExitController::class, 'signExitRecord'])->name('exit.sign');
    // 2 Dec 2026 -- outside/Platform-buyer relisting request (admin approval required before
    // the vacated stake is offered to non-group-member investors).
    Route::post('/groups/{id}/exit/{exitId}/request-relisting', [\App\Http\Controllers\GroupExitController::class, 'requestRelisting'])->name('exit.request-relisting');

    // Group Chat — 14 Oct 2026
    Route::get('/groups/{id}/chat', [\App\Http\Controllers\GroupMessageController::class, 'index'])->name('group.chat');
    Route::post('/groups/{id}/chat', [\App\Http\Controllers\GroupMessageController::class, 'store'])->name('group.chat.store');

    // Group-Added Questions — 15 Oct 2026
    Route::get('/groups/{id}/proposals', [\App\Http\Controllers\QuestionProposalController::class, 'index'])->name('proposals.index');
    Route::post('/groups/{id}/proposals', [\App\Http\Controllers\QuestionProposalController::class, 'store'])->name('proposals.store');
    Route::post('/groups/{id}/proposals/{proposalId}/vote', [\App\Http\Controllers\QuestionProposalController::class, 'vote'])->name('proposals.vote');

    // Stage 1 — KR1 Vote
    Route::get('/groups/{groupId}/vote', [VoteController::class, 'show'])->name('vote.show');
    Route::post('/groups/{groupId}/votes', [VoteController::class, 'store'])->name('vote.store');

    // 24 Nov 2026 -- MH (Must-Have, 70%) and MI (lifecycle, precipitation-gated) baskets,
    // restored per the owner's original 3-basket design. Reuses the same Vote.vue screen,
    // basket-parameterized; MI is a parallel track, not gated behind groups.status.
    Route::get('/groups/{groupId}/vote/{basket}', [VoteController::class, 'show'])
        ->name('vote.basket.show')->where('basket', 'mh|mi');
    Route::post('/groups/{groupId}/votes/{basket}', [VoteController::class, 'store'])
        ->name('vote.basket.store')->where('basket', 'mh|mi');

    // Pre-choice Guidance (distinct from KR Texts) — shown before/alongside voting
    Route::get('/groups/{groupId}/guidance/{questionCode}', [GuidanceController::class, 'show'])->name('guidance.show');

    // Stage 1A — Pol.is
    Route::get('/groups/{groupId}/polis', [PolisController::class, 'show'])->name('polis.show');
    Route::post('/groups/{groupId}/polis-seen', [PolisController::class, 'markSeen'])->name('polis.seen');

    // Stage 1B — Position Map
    Route::get('/groups/{groupId}/position-map', [PolisController::class, 'showPositionMap'])->name('position.map');
    Route::post('/groups/{groupId}/position-map-seen', [PolisController::class, 'markPositionMapSeen'])->name('position.map.seen');

    // Stage 1C — 48hr Window
    Route::get('/groups/{groupId}/window', [WindowController::class, 'show'])->name('window.show');
    Route::post('/groups/{groupId}/window-submit', [WindowController::class, 'submit'])->name('window.submit');

    // 25 Nov 2026 -- the deadline chain's member-early-request routes: any active member may
    // pull KR2/BATNA forward instead of waiting out the 3-day clock. See
    // ConsensusTimelineController/ConsensusTimelineService.
    Route::post('/groups/{groupId}/request-kr2', [\App\Http\Controllers\ConsensusTimelineController::class, 'requestKr2'])->name('kr2.request');
    Route::post('/groups/{groupId}/request-batna', [\App\Http\Controllers\ConsensusTimelineController::class, 'requestBatna'])->name('batna.request');

    // 24 Nov 2026 -- MH's own "KR2" revision round, restored. basket='mh' here.
    Route::get('/groups/{groupId}/window/{basket}', [WindowController::class, 'show'])
        ->name('window.basket.show')->where('basket', 'mh');
    Route::post('/groups/{groupId}/window-submit/{basket}', [WindowController::class, 'submit'])
        ->name('window.basket.submit')->where('basket', 'mh');

    // Stage 3 — BATNA (V10)
    Route::get('/groups/{groupId}/batna', [VoterController::class, 'batna'])->name('batna.show');
    Route::post('/groups/{groupId}/batna', [VoterController::class, 'batnaSubmit'])->name('batna.submit');

    // Stage 4 — MAQ (V11)
    Route::get('/groups/{groupId}/maq', [VoterController::class, 'maq'])->name('maq.show');
    Route::post('/groups/{groupId}/maq', [VoterController::class, 'maqSubmit'])->name('maq.submit');
    // MAQ exclusion back-consent, rebuilt 18 Oct 2026, PARKED 25 Nov 2026 -- the route stays
    // registered (same convention as the rest of this app's retired features) but
    // VoterController::maqConsentSubmit() now refuses every call; see its own comment for why.
    Route::post('/groups/{groupId}/maq/{questionId}/consent', [VoterController::class, 'maqConsentSubmit'])->name('maq.consent');

    // Stage 4B — Reserve List (V12)
    Route::get('/groups/{groupId}/reserve-list', [VoterController::class, 'reserveList'])->name('reserve.list');
    Route::post('/groups/{groupId}/reserve-list/join', [VoterController::class, 'joinReserveList'])->name('reserve.list.join');

    // Stage 5 — Valuation Q (V13)
    Route::get('/groups/{groupId}/valuation', [VoterController::class, 'valuationQ'])->name('valuation.show');
    Route::post('/groups/{groupId}/valuation', [VoterController::class, 'valuationQSubmit'])->name('valuation.submit');

    // Stage 6 — Purchase Vote (V14)
    Route::get('/groups/{groupId}/purchase-vote', [VoterController::class, 'purchaseVote'])->name('purchase.vote');
    Route::post('/groups/{groupId}/purchase-vote', [VoterController::class, 'purchaseVoteSubmit'])->name('purchase.vote.submit');

    // Stage 7 — Accord Card (V15)
    Route::get('/groups/{groupId}/accord', [VoterController::class, 'accordCard'])->name('accord.card');

    // 3-stage legal document system -- built 18 Oct 2026. Stage 1 (Consensus Record) is
    // admin-generated (see Admin\AccordDocumentController below); the sign-off endpoint below
    // is shared by all 3 stages, hence the generic {documentType} segment.
    Route::post('/groups/{groupId}/documents/{documentType}/sign', [GroupDocumentController::class, 'sign'])->name('document.sign');

    Route::get('/groups/{groupId}/deal-record', [GroupDocumentController::class, 'dealShow'])->name('deal.record.show');
    Route::post('/groups/{groupId}/deal-record', [GroupDocumentController::class, 'dealUpdate'])->name('deal.record.update');

    Route::get('/groups/{groupId}/registration-record', [GroupDocumentController::class, 'registrationShow'])->name('registration.record.show');
    Route::post('/groups/{groupId}/registration-record', [GroupDocumentController::class, 'registrationStore'])->name('registration.record.store');

    // Still Open #32(a), 23 Oct 2026 -- secured download for all 3 stages' PDFs plus the
    // registration-proof/company-registration-doc uploads; gated to admin/seller/active-member
    // via actorRole() inside the controller, re-checked on every request.
    Route::get('/groups/{groupId}/document-file/{path}', [GroupDocumentController::class, 'download'])
        ->where('path', '.*')->name('groups.documents.file');
});

// SEO: generated from Admin > Marketing (19 Dec 2026). Non-production sites block all crawlers.
Route::get('/sitemap.xml', fn () => response(\App\Services\Marketing::sitemapXml(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']))->name('sitemap');
// Media Library images (public, long-cached). Thumbnails are for the admin grid.
Route::get('/media/{id}/thumb', [\App\Http\Controllers\MediaController::class, 'thumb'])->whereUuid('id')->name('media.thumb');
Route::get('/media/{id}/{name?}', [\App\Http\Controllers\MediaController::class, 'show'])->whereUuid('id')->name('media.show');
Route::get('/robots.txt', fn () => response(\App\Services\Marketing::robotsTxt(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']))->name('robots');

// ── ADMIN ─────────────────────────────────────────────────
// Admin login with Admin ID + password (19 Dec 2026). Outside the guarded group below.
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [\App\Http\Controllers\Admin\AdminLoginController::class, 'show'])->name('admin.login');
    Route::post('/admin/login', [\App\Http\Controllers\Admin\AdminLoginController::class, 'store'])->middleware('throttle:admin-login')->name('admin.login.store');
});

// Every route in these two groups also needs the permission mapped to its name in
// config/admin_permissions.php ('admin' = AdminAccessMiddleware).
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    // Admin users, roles & permissions, audit log -- 19 Dec 2026
    Route::get('/staff', [\App\Http\Controllers\Admin\StaffController::class, 'index'])->name('admin.staff');
    Route::post('/staff', [\App\Http\Controllers\Admin\StaffController::class, 'store'])->name('admin.staff.store');
    Route::post('/staff/{id}', [\App\Http\Controllers\Admin\StaffController::class, 'update'])->name('admin.staff.update');
    Route::get('/roles', [\App\Http\Controllers\Admin\RoleController::class, 'index'])->name('admin.roles');
    Route::post('/roles', [\App\Http\Controllers\Admin\RoleController::class, 'store'])->name('admin.roles.store');
    Route::post('/roles/{id}', [\App\Http\Controllers\Admin\RoleController::class, 'update'])->name('admin.roles.update');
    Route::delete('/roles/{id}', [\App\Http\Controllers\Admin\RoleController::class, 'destroy'])->name('admin.roles.delete');
    Route::get('/audit-log', [\App\Http\Controllers\Admin\AuditLogController::class, 'index'])->name('admin.audit');
    Route::get('/account', [\App\Http\Controllers\Admin\AccountController::class, 'show'])->name('admin.account');
    // Media Library: images stored in the database, served from /media/{id}/{name} -- 21 Dec 2026
    Route::get('/media', [\App\Http\Controllers\Admin\MediaController::class, 'index'])->name('admin.media');
    Route::post('/media', [\App\Http\Controllers\Admin\MediaController::class, 'upload'])->name('admin.media.upload');
    Route::post('/media/scan', [\App\Http\Controllers\Admin\MediaController::class, 'scan'])->name('admin.media.scan');
    Route::post('/media/{id}', [\App\Http\Controllers\Admin\MediaController::class, 'update'])->name('admin.media.update');
    Route::delete('/media/{id}', [\App\Http\Controllers\Admin\MediaController::class, 'destroy'])->name('admin.media.delete');

    // 22 Dec 2026 -- monthly figures behind the member month-wise statement.
    Route::get('/ledger', [\App\Http\Controllers\Admin\LedgerController::class, 'index'])->name('admin.ledger');
    Route::post('/ledger', [\App\Http\Controllers\Admin\LedgerController::class, 'store'])->name('admin.ledger.store');
    Route::delete('/ledger/{id}', [\App\Http\Controllers\Admin\LedgerController::class, 'destroy'])->name('admin.ledger.delete')->whereUuid('id');
    // 22 Dec 2026 -- approval queue for member-submitted testimonials.
    Route::get('/testimonials', [\App\Http\Controllers\Admin\TestimonialController::class, 'index'])->name('admin.testimonials');
    Route::post('/testimonials/{id}/approve', [\App\Http\Controllers\Admin\TestimonialController::class, 'approve'])->name('admin.testimonials.approve')->whereUuid('id');
    Route::post('/testimonials/{id}/reject', [\App\Http\Controllers\Admin\TestimonialController::class, 'reject'])->name('admin.testimonials.reject')->whereUuid('id');
    Route::delete('/testimonials/{id}', [\App\Http\Controllers\Admin\TestimonialController::class, 'destroy'])->name('admin.testimonials.delete')->whereUuid('id');
    // Digital marketing: traffic, SEO, tracking IDs, Google listing -- 19 Dec 2026
    Route::get('/marketing', [\App\Http\Controllers\Admin\MarketingController::class, 'index'])->name('admin.marketing');
    Route::post('/marketing/settings', [\App\Http\Controllers\Admin\MarketingController::class, 'saveSettings'])->name('admin.marketing.settings');
    Route::post('/marketing/pages', [\App\Http\Controllers\Admin\MarketingController::class, 'storePage'])->name('admin.marketing.pages.store');
    Route::post('/marketing/pages/{id}', [\App\Http\Controllers\Admin\MarketingController::class, 'updatePage'])->name('admin.marketing.pages.update');
    Route::delete('/marketing/pages/{id}', [\App\Http\Controllers\Admin\MarketingController::class, 'deletePage'])->name('admin.marketing.pages.delete');
    Route::post('/account/password', [\App\Http\Controllers\Admin\AccountController::class, 'password'])->middleware('throttle:10,1')->name('admin.account.password');

    // Stage 0 — Setup + Property
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/groups', [AdminController::class, 'dashboard'])->name('admin.groups');
    Route::get('/groups/create', [AdminController::class, 'createGroup'])->name('admin.group.create');
    Route::post('/groups/create', [AdminController::class, 'storeGroup'])->name('admin.group.store');
    Route::get('/groups/{id}', [AdminController::class, 'groupDetail'])->name('admin.group.detail');

    // Stage 0→1 — Permit
    Route::post('/groups/{id}/permit', [AdminController::class, 'permitGroup'])->name('admin.group.permit');

    // 27 Nov 2026 -- the real Reserve List rejoin workflow (File 2's "Reserve List Template"
    // sheet: member signals readiness -> admin updates vote -> stake reinstated -> consensus
    // recalculated), previously confirmed missing end to end.
    Route::post('/groups/{id}/reserve-list/reinstate', [AdminController::class, 'reinstateFromReserveList'])->name('admin.group.reserve-list.reinstate');

    // Stage 1A — Pol.is
    Route::post('/groups/{id}/trigger-polis', [AdminController::class, 'triggerPolis'])->name('admin.trigger.polis');

    // Stage 1B — Doodle
    Route::post('/groups/{id}/trigger-doodle', [AdminController::class, 'triggerDoodle'])->name('admin.trigger.doodle');

    // Stage 1C — Window
    Route::post('/groups/{id}/trigger-window', [AdminController::class, 'triggerWindow'])->name('admin.trigger.window');
    Route::post('/groups/{id}/close-window', [AdminController::class, 'closeWindow'])->name('admin.close.window');

    // Stage 1 — Send KR
    Route::post('/groups/{id}/send-kr', [AdminController::class, 'sendKr'])->name('admin.send.kr');

    // Stage 2 — KR2
    Route::post('/groups/{id}/trigger-kr2', [AdminController::class, 'triggerKr2'])->name('admin.trigger.kr2');

    // Stage 3 — BATNA
    Route::post('/groups/{id}/trigger-batna', [AdminController::class, 'triggerBatna'])->name('admin.trigger.batna');

    // Stage 4 — MAQ
    Route::post('/groups/{id}/send-maq', [AdminController::class, 'sendMaq'])->name('admin.send.maq');
    Route::post('/groups/{id}/maq-response', [AdminController::class, 'recordMaqResponse'])->name('admin.maq.response');

    // Stage 5 — Valuation Q
    Route::post('/groups/{id}/trigger-valuation', [AdminController::class, 'triggerValuation'])->name('admin.trigger.valuation');

    // Stage 6 — Purchase Vote (retired 14 Oct 2026 — route left in place, unlinked, see CLAUDE.md Still Open #15)
    Route::post('/groups/{id}/trigger-purchase', [AdminController::class, 'triggerPurchaseVote'])->name('admin.trigger.purchase');
    Route::post('/groups/{id}/record-go', [AdminController::class, 'recordGo'])->name('admin.record.go');

    // Seller onboarding — built 14 Oct 2026
    Route::post('/groups/{id}/admit-seller', [AdminController::class, 'admitSeller'])->name('admin.admit.seller');

    // Group-Added Questions — 15 Oct 2026
    Route::get('/groups/{id}/proposals', [AdminController::class, 'questionProposals'])->name('admin.proposals');
    Route::post('/proposals/{proposalId}/populate', [AdminController::class, 'populateProposal'])->name('admin.proposals.populate');

    // Cross-group Question Proposals review queue — 27 Oct 2026, closes the "no way to
    // discover from one screen" gap flagged in CLAUDE.md item 33; adds admin reject-with-remarks.
    Route::get('/question-proposals', [AdminController::class, 'questionProposalsQueue'])->name('admin.question.proposals.queue');
    Route::get('/question-proposals/{proposalId}', [AdminController::class, 'questionProposalDetail'])->name('admin.question.proposal.detail');
    Route::post('/question-proposals/{proposalId}/reject', [AdminController::class, 'rejectProposal'])->name('admin.question.proposal.reject');

    // Exit Your Investment -- outside/Platform-buyer relisting review queue, 2 Dec 2026
    Route::get('/exit-relistings', [AdminController::class, 'exitRelistingQueue'])->name('admin.exit.relistings');
    Route::post('/exit-relistings/{exitId}/approve', [AdminController::class, 'approveExitRelisting'])->name('admin.exit.relisting.approve');
    Route::post('/exit-relistings/{exitId}/reject', [AdminController::class, 'rejectExitRelisting'])->name('admin.exit.relisting.reject');

    // Self-Formed Groups ("Form Your own Group") — 25 Oct 2026
    Route::get('/self-formed-groups', [\App\Http\Controllers\SelfFormedGroupController::class, 'adminIndex'])->name('admin.self-groups');
    Route::post('/self-formed-groups/{id}/approve', [\App\Http\Controllers\SelfFormedGroupController::class, 'adminApprove'])->name('admin.self-groups.approve');
    Route::post('/self-formed-groups/{id}/reject', [\App\Http\Controllers\SelfFormedGroupController::class, 'adminReject'])->name('admin.self-groups.reject');
    Route::post('/self-formed-groups/{id}/admit-additional', [\App\Http\Controllers\SelfFormedGroupController::class, 'adminAdmitAdditionalMembers'])->name('admin.self-groups.admit-additional');

    // Stage 7→8 — LLP
    Route::post('/groups/{id}/trigger-llp', [AdminController::class, 'triggerLlp'])->name('admin.trigger.llp');

    // Stage 9 — Payment D1
    Route::post('/groups/{id}/activate-payment', [AdminController::class, 'activatePayment'])->name('admin.activate.payment');
    Route::post('/groups/{id}/complete', [AdminController::class, 'markComplete'])->name('admin.mark.complete');

    // Users
    // 24 Dec 2026 -- user management: tabs + filters, full profile, restrict / warn / KYC review.
    Route::get('/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('admin.users');
    Route::get('/users/{id}', [\App\Http\Controllers\Admin\UserController::class, 'show'])->name('admin.users.show')->whereUuid('id');
    Route::post('/users/{id}/restrict', [\App\Http\Controllers\Admin\UserController::class, 'restrict'])->name('admin.users.moderate.restrict')->whereUuid('id');
    Route::post('/users/{id}/unrestrict', [\App\Http\Controllers\Admin\UserController::class, 'unrestrict'])->name('admin.users.moderate.unrestrict')->whereUuid('id');
    Route::post('/users/{id}/warn', [\App\Http\Controllers\Admin\UserController::class, 'warn'])->name('admin.users.moderate.warn')->whereUuid('id');
    Route::post('/users/{id}/kyc', [\App\Http\Controllers\Admin\UserController::class, 'kyc'])->name('admin.users.moderate.kyc')->whereUuid('id');
    Route::post('/users/{id}/make-admin', [AdminController::class, 'makeAdmin'])->name('admin.make.admin');

    // Property Interests — Checkpoint 1 (14 Oct 2026)
    Route::get('/property-interests', [AdminController::class, 'propertyInterests'])->name('admin.property.interests');
    Route::post('/property-interests/{id}/approve', [AdminController::class, 'approveInterest'])->name('admin.property.interest.approve');
    Route::post('/property-interests/{id}/reject', [AdminController::class, 'rejectInterest'])->name('admin.property.interest.reject');
    Route::post('/property-interests/property/{propertyId}/approve-proportionately', [AdminController::class, 'approveInterestsProportionately'])->name('admin.property.interests.approve.proportionately');

    // Seller Listing Pipeline v2 — 15 Oct 2026 admin review queue
    Route::get('/property-listings', [AdminController::class, 'propertyListings'])->name('admin.property.listings');
    Route::get('/property-listings/{id}', [AdminController::class, 'propertyListingDetail'])->name('admin.property.listing.detail');
    Route::post('/property-listings/{id}/query', [AdminController::class, 'raisePropertyQuery'])->name('admin.property.listing.query');
    Route::post('/property-listings/{id}/approve', [AdminController::class, 'approveListing'])->name('admin.property.listing.approve');
    Route::post('/property-listings/{id}/reject', [AdminController::class, 'rejectListing'])->name('admin.property.listing.reject');
    Route::post('/property-listings/{id}/rating', [AdminController::class, 'updatePropertyRating'])->name('admin.property.listing.rating');
    Route::post('/property-listings/{id}/media/upload', [\App\Http\Controllers\Admin\PropertyMediaController::class, 'upload'])->whereUuid('id')->name('admin.property.listing.media.upload');
    Route::post('/property-listings/{id}/media', [\App\Http\Controllers\Admin\PropertyMediaController::class, 'save'])->whereUuid('id')->name('admin.property.listing.media.save');

    // Visit Requests -- "Plan a Visit" admin/coordinator queue, built 17 Oct 2026
    Route::get('/visit-requests', [AdminController::class, 'visitRequests'])->name('admin.visit.requests');
    Route::post('/visit-requests/{id}/respond', [AdminController::class, 'respondVisitRequest'])->name('admin.visit.request.respond');

    // Resource Providers — 16 Oct 2026 review queue (Finance Agent first)
    Route::get('/resource-providers/{type}', [AdminController::class, 'resourceProviders'])
        ->name('admin.resource.providers')->where('type', 'legal|broker|finance|developer|channel-partner|financial-fund|financial-institution');
    Route::post('/resource-providers/{id}/approve', [AdminController::class, 'approveResourceProvider'])
        ->name('admin.resource.provider.approve');
    Route::post('/resource-providers/{id}/reject', [AdminController::class, 'rejectResourceProvider'])
        ->name('admin.resource.provider.reject');
    // Provider "Query/Consultation" + "Fix an appointment" admin visibility — built 20 Oct 2026
    Route::get('/resource-provider-queries', [AdminController::class, 'resourceProviderQueries'])
        ->name('admin.resource.provider.queries');
    Route::post('/resource-provider-queries/{id}/answered', [AdminController::class, 'markQueryAnswered'])
        ->name('admin.resource.provider.query.answered');
    Route::post('/resource-provider-appointments/{id}/respond', [AdminController::class, 'respondProviderAppointment'])
        ->name('admin.resource.provider.appointment.respond');

    // Property Links — Stage 0.1
    Route::get('/property-links', [AdminController::class, 'propertyLinks'])->name('admin.property.links');
    Route::post('/property-links', [AdminController::class, 'storePropertyLink'])->name('admin.property.store');
    Route::delete('/property-links/{id}', [AdminController::class, 'deletePropertyLink'])->name('admin.property.delete');

    // KR Texts
    // 25 Dec 2026 -- table editor (questions, options, KR responses), versioned.
    Route::get('/kr-texts', [\App\Http\Controllers\Admin\KrTextController::class, 'index'])->name('admin.kr.texts');
    Route::post('/kr-texts/text', [\App\Http\Controllers\Admin\KrTextController::class, 'saveText'])->name('admin.kr.text.save');
    Route::post('/kr-texts/text/{id}/toggle', [\App\Http\Controllers\Admin\KrTextController::class, 'toggleText'])->whereUuid('id')->name('admin.kr.text.toggle');
    Route::post('/kr-texts/question/{id}', [\App\Http\Controllers\Admin\KrTextController::class, 'saveQuestion'])->whereUuid('id')->name('admin.kr.question.save');
    Route::post('/kr-texts/question/{id}/toggle', [\App\Http\Controllers\Admin\KrTextController::class, 'toggleQuestion'])->whereUuid('id')->name('admin.kr.question.toggle');
    Route::post('/kr-texts/option/{id}', [\App\Http\Controllers\Admin\KrTextController::class, 'saveOption'])->whereUuid('id')->name('admin.kr.option.save');
    Route::get('/kr-texts/history/{type}/{id}', [\App\Http\Controllers\Admin\KrTextController::class, 'history'])->whereUuid('id')->name('admin.kr.history');
    Route::post('/kr-texts/restore/{versionId}', [\App\Http\Controllers\Admin\KrTextController::class, 'restore'])->whereUuid('versionId')->name('admin.kr.restore');

    // Analytics
    Route::get('/analytics', [\App\Http\Controllers\Admin\AnalyticsController::class, 'index'])->name('admin.analytics');

    // 3-stage legal document system -- admin review queue for Stage 1 (Consensus Record),
    // built 18 Oct 2026.
    Route::get('/accord-documents', [AccordDocumentController::class, 'index'])->name('admin.accord.documents');
    Route::get('/accord-documents/{groupId}', [AccordDocumentController::class, 'show'])->name('admin.accord.document.show');
    Route::post('/accord-documents/{groupId}/generate', [AccordDocumentController::class, 'generate'])->name('admin.accord.document.generate');

    // Front page content -- built 19 Oct 2026, owner's own instruction that every piece of
    // landing-page copy be a real, independently editable admin resource.
    Route::get('/landing-content', [\App\Http\Controllers\Admin\LandingContentController::class, 'index'])->name('admin.landing.content');
    Route::post('/landing-content', [\App\Http\Controllers\Admin\LandingContentController::class, 'update'])->name('admin.landing.content.update');
    Route::post('/landing-content/testimonials', [\App\Http\Controllers\Admin\LandingContentController::class, 'storeTestimonial'])->name('admin.landing.testimonial.store');
    Route::post('/landing-content/testimonials/{id}', [\App\Http\Controllers\Admin\LandingContentController::class, 'updateTestimonial'])->name('admin.landing.testimonial.update');
    Route::delete('/landing-content/testimonials/{id}', [\App\Http\Controllers\Admin\LandingContentController::class, 'destroyTestimonial'])->name('admin.landing.testimonial.delete');
});

// Data Import
Route::middleware(['auth', 'admin'])->prefix('admin/data-import')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\DataImportController::class, 'index'])->name('admin.data.import');
    Route::post('/upload', [\App\Http\Controllers\Admin\DataImportController::class, 'upload'])->name('admin.data.upload');
    Route::post('/import-kr-data', [\App\Http\Controllers\Admin\DataImportController::class, 'importKrData'])->name('admin.import.kr');
    Route::post('/import-maq-data', [\App\Http\Controllers\Admin\DataImportController::class, 'importMaqData'])->name('admin.import.maq');
    
    Route::post('/import-file', [\App\Http\Controllers\Admin\DataImportController::class, 'importFile'])->name('admin.import.file');
    Route::post('/import-guidance-data', [\App\Http\Controllers\Admin\DataImportController::class, 'importGuidanceData'])->name('admin.import.guidance');
});
