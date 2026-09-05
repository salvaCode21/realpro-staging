<?php
namespace App\Providers;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        \App\Events\AllMembersVoted::class => [
            \App\Listeners\TriggerGoalEngine::class,
        ],
        \App\Events\WindowClosed::class => [
            \App\Listeners\TriggerRecalculate::class,
        ],
        \App\Events\ConsensusReached::class => [
            \App\Listeners\TriggerValuationQ::class,
        ],
        \App\Events\PurchaseVoteGo::class => [
            \App\Listeners\TriggerAccordCard::class,
        ],
    ];
}
