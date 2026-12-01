<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AppBuildInfoCommand extends Command
{
    protected $signature = 'app:build-info';

    protected $description = 'Print the build identity baked into this image';

    public function handle(): int
    {
        $path = base_path('.build-info');
        $values = [];

        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                if (str_contains($line, '=')) {
                    [$key, $value] = explode('=', $line, 2);
                    $values[trim($key)] = trim($value);
                }
            }
        }

        $sha = (string) ($values['GIT_SHA'] ?? 'unknown');
        $time = (string) ($values['BUILD_TIME'] ?? 'unknown');

        $this->line('build '.substr($sha, 0, 7).' built '.$time);

        return self::SUCCESS;
    }
}
