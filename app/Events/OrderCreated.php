<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class OrderCreated implements ShouldBroadcast
{
    use SerializesModels;

    public function __construct(public Order $order) {}

    public function broadcastOn(): Channel
    {
        return new Channel('orders'); // public channel; চাইলে private করুন
    }

    public function broadcastAs(): string
    {
        return 'order.created';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->order->id,
            'site' => optional($this->order->site)->name,
            'customer' => $this->order->customer_name,
            'total' => (float)$this->order->total,
            'placed_at' => optional($this->order->placed_at)->toDateTimeString(),
        ];
    }
}
