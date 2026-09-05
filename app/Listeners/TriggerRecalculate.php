<?php
namespace App\Listeners;
use App\Events\WindowClosed;
use App\Jobs\RecalculateConsensus;

class TriggerRecalculate
{
    public function handle(WindowClosed $event): void
    {
        RecalculateConsensus::dispatch($event->groupId, $event->round);
    }
}