<?php

use App\Models\Comment;
use App\Models\Recipe;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

/*
 * Comments section on the recipe page. Posting, editing and deleting all go
 * through Livewire (AJAX) so the page doesn't reload, and other people looking
 * at the same recipe get the changes live through Reverb (see getListeners).
 * Permissions come from CommentPolicy like everywhere else:
 * members manage their own comments, coaches and admins can manage anyone's.
 */
new class extends Component
{
    public Recipe $recipe;

    #[Validate('required|string|min:2|max:1000', as: 'comment')]
    public string $body = '';

    // the comment being edited (null when nothing is being edited)
    public ?int $editingId = null;

    public string $editBody = '';

    // short message read out by screen readers after an action
    public string $status = '';

    // shown for a few seconds when someone else changes the comments (live update)
    public string $liveMessage = '';

    // goes up with each live update so the note above shows again each time
    public int $liveCount = 0;

    /**
     * Listens on this recipe's private channel through Laravel Echo and Reverb.
     * When someone else posts, edits or deletes a comment the CommentsChanged event
     * gets broadcast, and commentsChanged() reloads the list without a page refresh.
     */
    protected function getListeners(): array
    {
        return ["echo-private:recipes.{$this->recipe->id},.comments.changed" => 'commentsChanged'];
    }

    public function commentsChanged(array $event): void
    {
        // forget the computed list so it gets loaded again with the new comment
        unset($this->comments);

        // someone (e.g. a coach) might have just deleted the comment I'm editing
        if ($this->editingId && ! $this->comments->contains('id', $this->editingId)) {
            $this->cancelEditing();
        }

        $this->liveMessage = match ($event['action'] ?? '') {
            'posted' => 'New comment just posted.',
            'edited' => 'A comment was just edited.',
            'deleted' => 'A comment was just removed.',
            default => 'Comments updated.',
        };
        $this->status = $this->liveMessage;
        $this->liveCount++;
    }

    /**
     * Comments newest first with their authors. It's computed so it only
     * runs the query once per request and refreshes after each action.
     */
    #[Computed]
    public function comments()
    {
        return $this->recipe->comments()->with('user')->latest()->get();
    }

    public function addComment(): void
    {
        // CommentPolicy@create - you can comment on any recipe you're allowed to see
        $this->authorize('create', [Comment::class, $this->recipe]);

        $validated = $this->validate();

        // only body is fillable so set the user and recipe through the relationships
        $comment = new Comment(['body' => $validated['body']]);
        $comment->user()->associate(Auth::user());
        $this->recipe->comments()->save($comment);

        $this->reset('body');
        $this->status = 'Comment posted.';
    }

    public function startEditing(int $commentId): void
    {
        $comment = $this->findComment($commentId);
        $this->authorize('update', $comment);

        $this->resetValidation();
        $this->editingId = $comment->id;
        $this->editBody = $comment->body;
    }

    public function saveEdit(): void
    {
        $comment = $this->findComment($this->editingId);
        $this->authorize('update', $comment);

        $this->validate(
            ['editBody' => 'required|string|min:2|max:1000'],
            attributes: ['editBody' => 'comment'],
        );

        $comment->update(['body' => $this->editBody]);

        $this->cancelEditing();
        $this->status = 'Comment updated.';
    }

    public function cancelEditing(): void
    {
        $this->reset('editingId', 'editBody');
        $this->resetValidation('editBody');
    }

    public function deleteComment(int $commentId): void
    {
        $comment = $this->findComment($commentId);
        $this->authorize('delete', $comment);

        // the Comment model deletes its likes too (see Comment::booted)
        $comment->delete();

        if ($this->editingId === $commentId) {
            $this->cancelEditing();
        }

        $this->status = 'Comment deleted.';
    }

    /**
     * Only looks at comments on this recipe, so someone can't send another
     * recipe's comment id and edit that instead.
     */
    private function findComment(?int $commentId): Comment
    {
        return $this->recipe->comments()->findOrFail($commentId);
    }
}; ?>

<section class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800" aria-labelledby="comments-heading">
    <h2 id="comments-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-100">
        Comments ({{ $this->comments->count() }})
    </h2>

    {{-- screen readers announce this when it changes, e.g. "Comment posted." --}}
    <p role="status" class="sr-only">{{ $status }}</p>

    {{-- live update note, fades out after a few seconds (the sr-only status above already reads it out) --}}
    @if ($liveMessage)
        <p wire:key="live-{{ $liveCount }}" aria-hidden="true"
            x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition.opacity
            class="mt-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-sm font-medium text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200">
            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>{{ $liveMessage }}
        </p>
    @endif

    @can('create', [App\Models\Comment::class, $recipe])
        <form wire:submit="addComment" class="mt-4">
            <label for="new-comment" class="block font-medium text-sm text-gray-700 dark:text-gray-300">Add a comment</label>
            <textarea id="new-comment" wire:model="body" rows="3" maxlength="1000"
                aria-describedby="new-comment-error" aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}"
                placeholder="Tried it? Swapped something? Let people know."
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"></textarea>
            <x-input-error id="new-comment-error" :messages="$errors->get('body')" class="mt-2" />

            <div class="mt-3 flex items-center gap-3">
                <x-primary-button wire:loading.attr="disabled" wire:target="addComment">Post comment</x-primary-button>
                <span wire:loading wire:target="addComment" class="text-sm text-gray-600 dark:text-gray-400">Posting...</span>
            </div>
        </form>
    @endcan

    @forelse ($this->comments as $comment)
        <article wire:key="comment-{{ $comment->id }}" id="comment-{{ $comment->id }}" class="scroll-mt-24 mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    <x-user-link :user="$comment->user" />
                    · {{ $comment->created_at->diffForHumans() }}
                    {{-- so it's obvious when a comment was changed, e.g. by a coach --}}
                    @if ($comment->updated_at->gt($comment->created_at))
                        · <span class="italic">edited</span>
                    @endif
                </p>

                <div class="flex items-center gap-3">
                    <livewire:like-button :likeable="$comment" :key="'like-comment-'.$comment->id" />

                    @if ($editingId !== $comment->id)
                        @can('update', $comment)
                            <button type="button" wire:click="startEditing({{ $comment->id }})"
                                class="text-sm font-medium text-emerald-700 hover:underline focus:outline-none focus:ring-2 focus:ring-emerald-600 rounded dark:text-emerald-300">
                                Edit<span class="sr-only"> comment by {{ $comment->user->name }}</span>
                            </button>
                        @endcan
                    @endif

                    @can('delete', $comment)
                        <button type="button" wire:click="deleteComment({{ $comment->id }})"
                            wire:confirm="Delete this comment?"
                            class="text-sm font-medium text-red-700 hover:underline focus:outline-none focus:ring-2 focus:ring-red-500 rounded dark:text-red-400">
                            Delete<span class="sr-only"> comment by {{ $comment->user->name }}</span>
                        </button>
                    @endcan
                </div>
            </div>

            @if ($editingId === $comment->id)
                <form wire:submit="saveEdit" class="mt-2">
                    <label for="edit-comment-{{ $comment->id }}" class="sr-only">Edit comment</label>
                    {{-- x-init moves keyboard focus into the box when editing starts --}}
                    <textarea id="edit-comment-{{ $comment->id }}" wire:model="editBody" rows="3" maxlength="1000" x-init="$el.focus()"
                        aria-describedby="edit-comment-error" aria-invalid="{{ $errors->has('editBody') ? 'true' : 'false' }}"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-600 focus:ring-emerald-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"></textarea>
                    <x-input-error id="edit-comment-error" :messages="$errors->get('editBody')" class="mt-2" />

                    <div class="mt-2 flex items-center gap-3">
                        <x-primary-button wire:loading.attr="disabled" wire:target="saveEdit">Save</x-primary-button>
                        <x-secondary-button wire:click="cancelEditing">Cancel</x-secondary-button>
                    </div>
                </form>
            @else
                <p class="mt-1 whitespace-pre-line text-gray-800 dark:text-gray-200">{{ $comment->body }}</p>
            @endif
        </article>
    @empty
        <p class="mt-4 text-gray-600 dark:text-gray-400">No comments yet. Be the first!</p>
    @endforelse
</section>
