<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Broadcast (through Reverb) whenever a comment on a recipe is posted, edited or deleted.
 * Everyone else looking at that recipe has the comments component listening on
 * the recipe's channel, so their comments refresh straight away without reloading.
 *
 * ShouldBroadcastNow sends it straight away instead of waiting for a queue worker.
 */
class CommentsChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $recipeId, public string $action) {}

    /**
     * Private channel, so only people allowed to see the recipe can listen
     * (checked in routes/channels.php).
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('recipes.'.$this->recipeId);
    }

    public function broadcastAs(): string
    {
        return 'comments.changed';
    }

    /**
     * Only what changed - the listening component loads the comments itself,
     * so nothing private ends up in the websocket message.
     *
     * @return array<string, string>
     */
    public function broadcastWith(): array
    {
        return ['action' => $this->action];
    }

    /**
     * Broadcasts to everyone except the person who made the change (their page
     * already updated). If Reverb isn't running the broadcast fails, but that
     * shouldn't stop the comment being saved, so the error just gets logged.
     */
    public static function send(int $recipeId, string $action): void
    {
        rescue(function () use ($recipeId, $action) {
            broadcast(new static($recipeId, $action))->toOthers();
        });
    }
}
