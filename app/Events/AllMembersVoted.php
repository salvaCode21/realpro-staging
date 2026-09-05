<?php
namespace App\Events;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AllMembersVoted
{
    use Dispatchable, SerializesModels;
    public function __construct(public string $groupId, public int $round = 1) {}
}