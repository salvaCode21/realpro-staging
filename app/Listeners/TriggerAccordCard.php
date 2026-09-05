<?php
namespace App\Listeners;
use App\Events\PurchaseVoteGo;
use App\Jobs\GenerateAccordCard;

class TriggerAccordCard
{
    public function handle(PurchaseVoteGo $event): void
    {
        GenerateAccordCard::dispatch($event->groupId);
    }
}