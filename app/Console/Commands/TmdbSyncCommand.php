<?php

namespace App\Console\Commands;

use App\Jobs\SyncGenresJob;
use App\Jobs\SyncMoviesJob;
use App\Jobs\SyncSeriesJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;

class TmdbSyncCommand extends Command
{
    protected $signature = 'tmdb:sync';
    protected $description = 'Sync genres, movies and series from TMDB using queued jobs (in order).';

    public function handle(): int
    {
        Bus::chain([
            new SyncGenresJob(),
            new SyncMoviesJob(),
            new SyncSeriesJob(),
        ])
            ->onConnection(config('queue.default'))
            ->onQueue('default')
            ->catch(function (\Throwable $e): void {
                report($e);
            })
            ->dispatch();

        $this->info('Queued TMDB sync jobs in order: genres -> movies -> series.');

        return self::SUCCESS;
    }
}
