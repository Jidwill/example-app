<?php

use App\Events\CommentsChanged;
use App\Events\NotificationsChanged;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Livewire\Volt\Volt;

test('posting a comment broadcasts to the recipe channel and the owner', function () {
    Event::fake([CommentsChanged::class, NotificationsChanged::class]);
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();

    $this->actingAs(User::factory()->create());
    Volt::test('recipe-comments', ['recipe' => $recipe])
        ->set('body', 'Made this tonight, really good')
        ->call('addComment');

    Event::assertDispatched(CommentsChanged::class, fn ($e) => $e->recipeId === $recipe->id && $e->action === 'posted');
    Event::assertDispatched(NotificationsChanged::class, fn ($e) => $e->userId === $owner->id);
});

test('editing and deleting a comment broadcast too', function () {
    $comment = Comment::factory()->create();
    Event::fake([CommentsChanged::class]);

    $comment->update(['body' => 'Changed my mind, needs more salt']);
    $comment->delete();

    Event::assertDispatched(CommentsChanged::class, fn ($e) => $e->action === 'edited');
    Event::assertDispatched(CommentsChanged::class, fn ($e) => $e->action === 'deleted');
});

test('commenting on your own recipe does not ping your bell', function () {
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();
    Event::fake([NotificationsChanged::class]);

    Comment::factory()->for($owner)->for($recipe)->create();

    Event::assertNotDispatched(NotificationsChanged::class);
});

test('liking and unliking someone else\'s recipe updates their bell', function () {
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->for($owner)->create();
    Event::fake([NotificationsChanged::class]);

    $like = Like::factory()->for(User::factory())->for($recipe, 'likeable')->create();
    $like->delete();

    Event::assertDispatchedTimes(NotificationsChanged::class, 2);
});

test('the events go out on private channels with short names', function () {
    $comments = new CommentsChanged(5, 'posted');
    $bell = new NotificationsChanged(7);

    expect($comments->broadcastOn()->name)->toBe('private-recipes.5')
        ->and($comments->broadcastAs())->toBe('comments.changed')
        ->and($comments->broadcastWith())->toBe(['action' => 'posted'])
        ->and($bell->broadcastOn()->name)->toBe('private-App.Models.User.7')
        ->and($bell->broadcastAs())->toBe('notifications.changed');
});

test('you can only listen to your own notifications channel', function () {
    $channels = Broadcast::driver()->getChannels();
    $me = User::factory()->create();
    $someoneElse = User::factory()->create();

    expect($channels['App.Models.User.{id}']($me, $me->id))->toBeTrue()
        ->and($channels['App.Models.User.{id}']($me, $someoneElse->id))->toBeFalse();
});

test('only people who can see a recipe can listen to its comments', function () {
    $channels = Broadcast::driver()->getChannels();
    $hidden = Recipe::factory()->create(['is_hidden' => true]);
    $member = User::factory()->create();
    $coach = User::factory()->coach()->create();

    expect($channels['recipes.{recipe}']($member, $hidden))->toBeFalse()
        ->and($channels['recipes.{recipe}']($coach, $hidden))->toBeTrue()
        ->and($channels['recipes.{recipe}']($hidden->user, $hidden))->toBeTrue();
});

test('the components listen on the right channels', function () {
    $user = User::factory()->create();
    $recipe = Recipe::factory()->create();
    $this->actingAs($user);

    $comments = Volt::test('recipe-comments', ['recipe' => $recipe])->instance();
    $bell = Volt::test('notification-bell')->instance();

    expect(\Livewire\invade($comments)->getListeners())->toHaveKey("echo-private:recipes.{$recipe->id},.comments.changed")
        ->and(\Livewire\invade($bell)->getListeners())->toHaveKey("echo-private:App.Models.User.{$user->id},.notifications.changed");
});

test('a live update reloads the comments and shows a note', function () {
    $recipe = Recipe::factory()->create();
    $this->actingAs(User::factory()->create());

    $component = Volt::test('recipe-comments', ['recipe' => $recipe])
        ->assertDontSee('Someone else wrote this');

    // someone else comments in another browser while this one is open
    Comment::factory()->for($recipe)->create(['body' => 'Someone else wrote this']);

    $component->call('commentsChanged', ['action' => 'posted'])
        ->assertSee('Someone else wrote this')
        ->assertSee('New comment just posted.');
});

test('if Reverb is down the comment still gets saved', function () {
    // a broadcaster that always fails, like when "reverb:start" isn't running
    $tried = new ArrayObject;
    Broadcast::extend('broken', fn () => new class($tried) extends Broadcaster
    {
        public function __construct(private ArrayObject $tried) {}

        public function auth($request) {}

        public function validAuthenticationResponse($request, $result) {}

        public function broadcast(array $channels, $event, array $payload = [])
        {
            $this->tried[] = $event;
            throw new BroadcastException('Could not connect to Reverb');
        }
    });
    config(['broadcasting.default' => 'broken', 'broadcasting.connections.broken' => ['driver' => 'broken']]);

    $recipe = Recipe::factory()->create();
    $this->actingAs(User::factory()->create());

    Volt::test('recipe-comments', ['recipe' => $recipe])
        ->set('body', 'Still works without websockets')
        ->call('addComment')
        ->assertHasNoErrors()
        ->assertSee('Still works without websockets');

    expect(Comment::where('body', 'Still works without websockets')->exists())->toBeTrue()
        ->and($tried->getArrayCopy())->toContain('comments.changed');
});
