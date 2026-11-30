<x-app-layout>
    <x-slot name="title">Food lookup</x-slot>

    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Food lookup
        </h1>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <p class="text-gray-700 dark:text-gray-300">
                Look up the macros for any food, per 100g. Handy for working out a recipe before you post it.
            </p>

            {{-- GET form, so a search can be bookmarked like the recipe filters --}}
            <form method="GET" action="{{ route('foods.index') }}" role="search" aria-label="Search foods"
                class="flex flex-col gap-3 rounded-lg bg-white p-4 shadow-sm sm:flex-row sm:items-end dark:bg-gray-800">
                <div class="flex-1">
                    <x-input-label for="food-q" value="Food" />
                    <x-text-input id="food-q" name="q" type="search" class="mt-1 block w-full"
                        placeholder="e.g. chicken breast" :value="old('q', $query)" />
                </div>
                <x-primary-button>Search</x-primary-button>
            </form>

            @if ($error)
                <div role="alert" class="rounded-md bg-red-50 p-4 text-red-800 dark:bg-red-900/40 dark:text-red-200">
                    {{ $error }}
                </div>
            @elseif ($query !== '')
                <section aria-labelledby="results-heading" class="rounded-lg bg-white shadow-sm dark:bg-gray-800">
                    <h2 id="results-heading" class="px-4 pt-4 font-semibold text-gray-900 dark:text-gray-100">
                        Results for "{{ $query }}"
                    </h2>

                    @if (count($results) === 0)
                        <p role="status" class="p-4 text-gray-700 dark:text-gray-300">Nothing found. Try a simpler word, like "rice".</p>
                    @else
                        <p role="status" class="sr-only">{{ count($results) }} foods found</p>
                        <div class="overflow-x-auto">
                            <table class="mt-2 w-full text-left text-sm">
                                <caption class="sr-only">Macros per 100g for foods matching "{{ $query }}"</caption>
                                <thead class="border-b border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-300">
                                    <tr>
                                        <th scope="col" class="px-4 py-2">Food</th>
                                        <th scope="col" class="px-4 py-2 text-right">kcal</th>
                                        <th scope="col" class="px-4 py-2 text-right">Protein</th>
                                        <th scope="col" class="px-4 py-2 text-right">Carbs</th>
                                        <th scope="col" class="px-4 py-2 text-right">Fat</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-gray-900 dark:divide-gray-700 dark:text-gray-100">
                                    @foreach ($results as $food)
                                        <tr>
                                            <th scope="row" class="px-4 py-2 font-normal">
                                                {{ $food->name }}
                                                @if ($food->brand)
                                                    <span class="block text-xs text-gray-600 dark:text-gray-400">{{ $food->brand }}</span>
                                                @endif
                                            </th>
                                            <td class="px-4 py-2 text-right">{{ round($food->kcal) }}</td>
                                            <td class="px-4 py-2 text-right">{{ $food->protein }}g</td>
                                            <td class="px-4 py-2 text-right">{{ $food->carbs }}g</td>
                                            <td class="px-4 py-2 text-right">{{ $food->fat }}g</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <p class="px-4 py-3 text-xs text-gray-600 dark:text-gray-400">Data from {{ $source }}.</p>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
