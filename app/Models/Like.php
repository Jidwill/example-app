<?php

namespace App\Models;

use App\Events\NotificationsChanged;
use App\Notifications\NewLike;
use Database\Factories\LikeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Notifications\DatabaseNotification;

class Like extends Model
{
    /** @use HasFactory<LikeFactory> */
    use HasFactory;

    /**
     * Liking someone's recipe or comment notifies them. Unliking deletes the
     * notification so spamming the like button doesn't spam them.
     * Both tell the owner's bell to update live (NotificationsChanged).
     */
    protected static function booted(): void
    {
        static::created(function (Like $like) {
            $owner = $like->likeable->user;

            if ($owner->id !== $like->user_id) {
                $owner->notify(new NewLike($like));
                NotificationsChanged::send($owner->id);
            }
        });

        static::deleted(function (Like $like) {
            DatabaseNotification::whereJsonContains('data->like_id', $like->id)->delete();

            // the recipe or comment might already be gone if it's being deleted too
            if ($ownerId = $like->likeable?->user_id) {
                NotificationsChanged::send($ownerId);
            }
        });
    }

    /**
     * Who liked it.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The thing that was liked - either a Recipe or a Comment.
     */
    public function likeable(): MorphTo
    {
        return $this->morphTo();
    }
}
