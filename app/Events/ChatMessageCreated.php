<?php

namespace App\Events;

use App\Models\TicketMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageCreated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public TicketMessage $message)
    {
        $this->message->loadMissing(['sender', 'ticket']);
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('users.'.$this->message->receiver_id.'.chat');
    }

    public function broadcastAs(): string
    {
        return 'chat.message.created';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'mode' => $this->message->ticket_id ? 'ticket' : 'support',
            'ticket_code' => $this->message->ticket?->ticket_code,
            'ticket_report' => $this->message->ticket?->report,
            'ticket_reported_date' => $this->message->ticket?->reported_at?->format('d - m - Y'),
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->sender?->name,
            'receiver_id' => $this->message->receiver_id,
            'message' => $this->message->message,
            'date' => $this->message->created_at?->format('d - m - Y'),
            'time' => $this->message->created_at?->format('H:i'),
        ];
    }
}
