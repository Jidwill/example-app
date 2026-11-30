<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Broadcast to one user when they get a new notification (or one gets removed,
 * like when someone unlikes). The bell and the notifications page listen on
 * the user's private channel and update their count straight away.
 */
class NotificationsChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $userId) {}

    /**
     * The same channel name Laravel uses for user notifications. routes/channels.php
     * only lets you listen to your own.
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('App.Models.User.'.$this->userId);
    }

    public function broadcastAs(): string
    {
        return 'notifications.changed';
    }

    /**
     * Nothing needed in the message, the bell just recounts.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [];
    }

    /**
     * Like CommentsChanged::send(), a broadcast failing (Reverb not running)
     * gets logged instead of breaking the like or comment.
     */
    public static function send(int $userId): void
    {
        rescue(function () use ($userId) {
            broadcast(new static($userId));
        });
    }
}
