<?php

namespace App\Events;

use App\Models\HelpdeskNotification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HelpdeskNotificationCreated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public HelpdeskNotification $notification)
    {
        $this->notification->loadMissing('ticket');
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('users.'.$this->notification->user_id.'.notifications');
    }

    public function broadcastAs(): string
    {
        return 'helpdesk.notification.created';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->notification->id,
            'type' => $this->notification->type,
            'title' => $this->notification->title,
            'body' => $this->notification->body,
            'ticket_code' => $this->notification->ticket?->ticket_code,
            'time' => $this->notification->created_at?->format('d - m - Y H:i'),
        ];
    }
}
