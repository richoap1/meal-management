@extends ('layouts.app')

@section ('content')
    <div class="mx-auto max-w-5xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 print:hidden">
            <div>
                <p class="text-sm font-semibold tracking-widest text-emerald-700">VELNUTRI / SHOPPING LIST</p>
                <h1 class="mt-2 text-3xl font-bold text-gray-900">Your weekly shopping list</h1>
                <p class="mt-1 text-sm text-gray-500">Ingredients from your saved meals, grouped by name.</p>
            </div>
            <button
                type="button"
                onclick="window.print()"
                class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800"
            >
                Print list
            </button>
        </div>

        <section
            class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm print:border-0 print:shadow-none"
        >
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-gray-500">Selected week</p>
                    <p class="mt-1 text-lg font-bold text-gray-900">
                        {{ $weekStart->format('d M Y') }} – {{ $weekEnd->format('d M Y') }}
                    </p>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $ingredients->count() }} {{ \Illuminate\Support\Str::plural('ingredient', $ingredients->count()) }} from {{ $entries->count() }} {{ \Illuminate\Support\Str::plural('meal', $entries->count()) }}
                    </p>
                </div>
                <form
                    method="GET"
                    action="{{ route('shopping-list.index') }}"
                    class="flex flex-wrap items-end gap-2 print:hidden"
                >
                    <label class="text-sm font-medium text-gray-700">
                        Choose a date
                        <input
                            type="date"
                            name="week"
                            value="{{ $weekStart->toDateString() }}"
                            class="mt-1 block rounded-lg border border-gray-300 px-3 py-2 text-sm"
                        />
                    </label>
                    <button
                        type="submit"
                        class="rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50"
                    >
                        Show week
                    </button>
                    @error ('week')
                        <p class="w-full text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </form>
            </div>
            <div class="mt-4 flex gap-3 border-t border-gray-100 pt-4 text-sm print:hidden">
                <a
                    href="{{ route('shopping-list.index', ['week' => $weekStart->copy()->subWeek()->toDateString()]) }}"
                    class="font-semibold text-emerald-700 hover:text-emerald-900"
                >
                    ← Previous week
                </a>
                <a
                    href="{{ route('shopping-list.index', ['week' => $weekStart->copy()->addWeek()->toDateString()]) }}"
                    class="font-semibold text-emerald-700 hover:text-emerald-900"
                >
                    Next week →
                </a>
            </div>
        </section>

        @if ($ingredients->isEmpty())
            <section
                class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center"
            >
                <h2 class="text-lg font-bold text-gray-900">No ingredients for this week yet</h2>
                <p class="mt-2 text-sm text-gray-500">Save a meal plan to your calendar and its ingredients will appear here.</p>
                <a
                    href="{{ route('calendar.index') }}"
                    class="mt-5 inline-flex rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 print:hidden"
                >
                    Open meal calendar
                </a>
            </section>
        @else
            <ul class="space-y-3">
                @foreach ($ingredients as $ingredient)
                    <li
                        class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm print:break-inside-avoid print:shadow-none"
                    >
                        <label
                            for="ingredient-{{ $loop->index }}"
                            class="flex cursor-pointer items-start gap-3"
                        >
                            <input
                                id="ingredient-{{ $loop->index }}"
                                type="checkbox"
                                class="peer mt-1 size-4 rounded border-gray-300 text-emerald-700 focus:ring-emerald-600 print:hidden"
                            />
                            <span class="min-w-0 flex-1">
                                <span
                                    class="block font-semibold text-gray-900 peer-checked:text-gray-400 peer-checked:line-through"
                                >
                                    {{ $ingredient['name'] }}
                                </span>
                                @if ($ingredient['quantities'] !== '')
                                    <span class="mt-1 block text-sm text-gray-600">
                                        Amounts: {{ $ingredient['quantities'] }}
                                    </span>
                                @endif
                                <span class="mt-1 block text-xs text-gray-500">
                                    {{ implode(' · ', $ingredient['meals']) }}
                                </span>
                            </span>
                        </label>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
