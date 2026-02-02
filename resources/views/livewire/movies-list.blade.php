<div class="max-w-6xl mx-auto p-6 h-screen flex flex-col">

    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold">Movies</h1>

        <select
            wire:model.live="locale"
            class="border rounded px-3 py-1 text-sm"
        >
            <option value="en">EN</option>
            <option value="pl">PL</option>
            <option value="de">DE</option>
        </select>
    </div>

    <div class="flex-1 overflow-y-auto pr-2">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ($movies as $movie)
                @php $t = $movie->translations->first(); @endphp

                <div wire:key="movie-{{ $movie->id }}-{{ $locale }}" class="bg-white rounded-lg p-4 shadow">
                    <h2 class="font-semibold text-lg mb-2">
                        {{ $t?->title ?? '—' }}
                    </h2>

                    <p class="text-sm text-gray-600 mb-3 line-clamp-4">
                        {{ $t?->overview }}
                    </p>

                    <div class="text-xs text-gray-500 mb-2">
                        ⭐ {{ $movie->vote_average }} ({{ $movie->vote_count }})
                    </div>

                    <div class="flex flex-wrap gap-1 text-xs">
                        @foreach ($movie->genres as $genre)
                            <span class="bg-gray-100 px-2 py-1 rounded">
                                {{ $genre->translations->first()?->name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-4 pt-4 border-t bg-gray-50 sticky bottom-0">
        {{ $movies->links() }}
    </div>
</div>
