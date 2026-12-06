<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SystemDataUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $module;
    public string $message;
    public array $summary;

    public function __construct(string $module, string $message, array $summary = [])
    {
        $this->module = $module;
        $this->message = $message;
        $this->summary = $summary;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('sim-terpadu-live'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'data.updated';
    }
}