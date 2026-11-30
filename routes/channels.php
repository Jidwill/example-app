<?php

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Who's allowed to listen to each private channel. Echo asks /broadcasting/auth
// before subscribing, and Laravel runs these checks for the logged in user.

// your own notifications only (the bell listens on this)
Broadcast::channel('App.Models.User.{id}', function (User $user, int $id) {
    return $user->id === $id;
});

// live comments on a recipe - same rule as RecipePolicy@view, so nobody can
// listen in on a hidden recipe they aren't allowed to see
Broadcast::channel('recipes.{recipe}', function (User $user, Recipe $recipe) {
    return $user->can('view', $recipe);
});
