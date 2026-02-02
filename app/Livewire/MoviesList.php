<?php

namespace App\Livewire;

use App\Models\Movie;
use App\Support\Locales;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class MoviesList extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Url(except: 'en')]
    public string $locale = 'en';

    public function mount(): void
    {
        $this->sanitizeLocale();
    }

    public function updatedLocale(): void
    {
        $this->sanitizeLocale();
        $this->resetPage();
    }

    private function sanitizeLocale(): void
    {
        $supported = Locales::configured();
        if (!in_array($this->locale, $supported, true)) {
            $this->locale = Locales::EN;
        }

        app()->setLocale($this->locale);
    }

    public function render()
    {
        return view('livewire.movies-list', [
            'movies' => Movie::query()
                ->with([
                    'translations' => fn($q) => $q->where('locale', $this->locale),
                    'genres.translations' => fn($q) => $q->where('locale', $this->locale),
                ])
                ->orderBy('id')
                ->paginate(12),
        ]);
    }
}
