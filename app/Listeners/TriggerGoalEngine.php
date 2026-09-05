<?php
namespace App\Listeners;
use App\Events\AllMembersVoted;
use App\Jobs\FireGoalEngine;

class TriggerGoalEngine
{
    public function handle(AllMembersVoted $event): void
    {
        FireGoalEngine::dispatch($event->groupId, $event->round);
    }
}