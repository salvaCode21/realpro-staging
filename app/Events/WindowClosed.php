<?php
namespace App\Events;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WindowClosed
{
    use Dispatchable, SerializesModels;
    public function __construct(public string $groupId, public int $round = 1) {}
}