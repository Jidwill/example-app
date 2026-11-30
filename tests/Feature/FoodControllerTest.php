<?php

use App\Contracts\FoodLookup;
use App\Models\User;
use App\Services\FoodLookup\FoodLookupException;
use App\Services\FoodLookup\LocalFoodLookup;
use Illuminate\Support\Facades\Http;

test('you have to be logged in to use the food lookup page', function () {
    $this->get('/foods')->assertRedirect('/login');
});

test('the food lookup page shows the search box', function () {
    $this->actingAs(User::factory()->create())
        ->get('/foods')
        ->assertOk()
        ->assertSee('Food lookup')
        ->assertSee('e.g. chicken breast');
});

test('the controller searches Open Food Facts through the container', function () {
    Http::fake(['world.openfoodfacts.org/*' => Http::response(['count' => 2, 'products' => [
        ['product_name' => 'Chicken Breast Fillets', 'brands' => 'Tesco, Tesco Finest', 'nutriments' => [
            'energy-kcal_100g' => 106, 'proteins_100g' => 24, 'carbohydrates_100g' => 0, 'fat_100g' => 1.1,
        ]],
        ['product_name' => 'Chicken nuggets', 'nutriments' => ['energy-kcal_100g' => 250]], // no macros, gets skipped
    ]])]);

    $this->actingAs(User::factory()->create())
        ->get('/foods?q=chicken')
        ->assertOk()
        ->assertSee('Chicken Breast Fillets')
        ->assertSee('Tesco')
        ->assertSee('24g')
        ->assertSee('Open Food Facts')
        ->assertDontSee('Chicken nuggets');

    Http::assertSentCount(1);
});

test('the controller uses whatever FoodLookup the container binds', function () {
    // swap the binding for the built-in list, the controller doesn't change at all
    app()->instance(FoodLookup::class, new LocalFoodLookup);
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->get('/foods?q=oats')
        ->assertOk()
        ->assertSee('Rolled oats')
        ->assertSee('MacroMeals built-in list');

    Http::assertNothingSent();
});

test('if the API is down the page shows a message instead of an error', function () {
    $broken = Mockery::mock(FoodLookup::class);
    $broken->shouldReceive('search')->andThrow(new FoodLookupException('Open Food Facts is not responding right now.'));
    $broken->shouldReceive('sourceName')->andReturn('Open Food Facts');
    app()->instance(FoodLookup::class, $broken);

    $this->actingAs(User::factory()->create())
        ->get('/foods?q=rice')
        ->assertOk()
        ->assertSee('Open Food Facts is not responding right now.');
});

test('a one letter search is rejected with a message', function () {
    $this->actingAs(User::factory()->create())
        ->from('/foods')
        ->get('/foods?q=a')
        ->assertRedirect('/foods')
        ->assertSessionHasErrors('q');
});
