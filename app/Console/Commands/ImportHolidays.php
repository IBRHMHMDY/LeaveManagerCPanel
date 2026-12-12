<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Holiday;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

final class ImportHolidays extends Command
{
    protected $signature = 'holidays:import {file}';

    protected $description = 'Import holidays from JSON';

    public function handle(): int
    {
        $path = $this->argument('file');

        if (! File::exists($path)) {
            $this->error('file not found');

            return self::FAILURE;
        }

        $rows = json_decode(File::get($path), true);

        if (! is_array($rows)) {
            $this->error('bad json');

            return self::FAILURE;
        }

        $n = 0;

        foreach ($rows as $r) {
            Holiday::query()->updateOrCreate(
                [
                    'name' => $r['name'],
                    'start_date' => $r['startDate'],
                ],
                [
                    'end_date' => $r['endDate'],
                    'kind' => $r['kind'] ?? 'fixed',
                ]
            );
            $n++;
        }

        $this->info('imported '.$n);

        return self::SUCCESS;
    }
}
