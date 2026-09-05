<?php
namespace App\Listeners;
use App\Events\ConsensusReached;
use App\Jobs\FireValuationQ;

class TriggerValuationQ
{
    public function handle(ConsensusReached $event): void
    {
        FireValuationQ::dispatch($event->groupId);
    }
}