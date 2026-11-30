<?php

namespace Database\Seeders;

use App\Models\Recipe;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RecipeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $tags = Tag::all();

        // recycle() picks a random existing user for each recipe
        // (otherwise the factory makes a new user for each one)
        $recipes = Recipe::factory()
            ->count(40)
            ->recycle($users)
            ->create();

        // clear out photos from the last time the database was seeded
        Storage::disk('public')->deleteDirectory('recipes/seeded');

        foreach ($recipes as $recipe) {
            // attach the tags that actually fit this recipe through the pivot table
            $recipe->tags()->attach(
                $tags->whereIn('name', $this->tagsFor($recipe))->pluck('id')
            );

            $this->attachPhoto($recipe);
        }
    }

    /**
     * Tags that only make sense for certain meals, whatever the macros are.
     */
    private const MEAL_TAGS = [
        'Chicken rice bowl' => ['Meal prep', 'Post workout'],
        'Protein overnight oats' => ['Breakfast', 'Vegetarian', 'Meal prep', 'Budget'],
        'Beef chilli' => ['Meal prep', 'Budget'],
        'Tuna pasta bake' => ['Meal prep', 'Budget'],
        'Greek yoghurt bowl' => ['Breakfast', 'Vegetarian', 'Post workout'],
        'Egg white omelette' => ['Breakfast', 'Vegetarian'],
        'Chicken fajita traybake' => ['Meal prep'],
        'Lentil and chickpea curry' => ['Vegetarian', 'Meal prep', 'Budget'],
        'Cottage cheese pancakes' => ['Breakfast', 'Vegetarian'],
        'Steak and potato bowl' => ['Post workout'],
        'Tofu peanut noodles' => ['Vegetarian'],
        'Protein smoothie' => ['Breakfast', 'Vegetarian', 'Post workout'],
        'Turkey meatballs' => ['Meal prep'],
    ];

    /**
     * Works out the tags from the recipe's real numbers, so a "Low carb" recipe
     * actually is low carb. The meal-type tags come from the list above.
     *
     * @return list<string>
     */
    private function tagsFor(Recipe $recipe): array
    {
        $tags = self::MEAL_TAGS[$recipe->title] ?? [];

        if ($recipe->protein >= 35) {
            $tags[] = 'High protein';
        }

        if ($recipe->carbs <= 20) {
            $tags[] = 'Low carb';
        }

        if ($recipe->prep_minutes <= 15) {
            $tags[] = 'Quick';
        }

        // one goal tag each, based on calories per serving
        $tags[] = match (true) {
            $recipe->calories <= 420 => 'Cut',
            $recipe->calories >= 550 => 'Bulk',
            default => 'Maintain',
        };

        return $tags;
    }

    /**
     * Gives the recipe a photo if there's one for that meal in database/seeders/photos
     * (downloaded with "sail artisan recipes:fetch-photos").
     * Each recipe gets its own copy so deleting one recipe doesn't delete another's photo.
     */
    private function attachPhoto(Recipe $recipe): void
    {
        $photo = database_path('seeders/photos/'.Str::slug($recipe->title).'.jpg');

        if (! file_exists($photo)) {
            return;
        }

        $path = "recipes/seeded/{$recipe->id}.jpg";
        Storage::disk('public')->put($path, file_get_contents($photo));

        $recipe->update(['image_path' => $path]);
    }
}
