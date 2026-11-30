<?php

namespace App\Http\Controllers;

use App\Contracts\FoodLookup;
use App\Services\FoodLookup\FoodLookupException;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Food lookup page. You search a food and see its macros per 100g.
 *
 * The constructor asks for a FoodLookup, so the service container gives it
 * whatever FoodLookupServiceProvider bound (Open Food Facts by default).
 * This controller never makes the service itself or knows which one it got.
 */
class FoodController extends Controller
{
    public function __construct(private FoodLookup $foods) {}

    public function index(Request $request): View
    {
        $validated = $request->validate(
            ['q' => 'nullable|string|min:2|max:80'],
            attributes: ['q' => 'food'],
        );

        $query = trim($validated['q'] ?? '');
        $results = [];
        $error = null;

        if ($query !== '') {
            try {
                $results = $this->foods->search($query, 12);
            } catch (FoodLookupException $e) {
                // if the API is down just show a message instead of breaking the page
                $error = $e->getMessage();
            }
        }

        return view('foods.index', [
            'query' => $query,
            'results' => $results,
            'error' => $error,
            'source' => $this->foods->sourceName(),
        ]);
    }
}
