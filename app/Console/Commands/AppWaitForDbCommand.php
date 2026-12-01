<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class AppWaitForDbCommand extends Command
{
    protected $signature = 'app:wait-for-db {--attempts=30} {--sleep=2}';

    protected $description = 'Wait for the direct migration database connection';

    public function handle(): int
    {
        $config = config('database.connections.migrate');
        $host = (string) ($config['host'] ?? 'unset');
        $port = (string) ($config['port'] ?? 'unset');
        $database = (string) ($config['database'] ?? 'unset');
        $username = (string) ($config['username'] ?? 'unset');
        $password = (string) ($config['password'] ?? '');
        $attempts = max(1, (int) $this->option('attempts'));
        $sleep = max(0, (int) $this->option('sleep'));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                DB::connection('migrate')->getPdo();

                $this->info("database reachable at {$host}:{$port} (attempt {$attempt}/{$attempts})");

                return self::SUCCESS;
            } catch (Throwable $exception) {
                $message = $this->sanitize($exception->getMessage(), $config, $password);

                $this->warn(sprintf(
                    'db wait %d/%d host=%s port=%s database=%s username=%s error=%s',
                    $attempt,
                    $attempts,
                    $host,
                    $port,
                    $database,
                    $username,
                    $message,
                ));

                if ($attempt < $attempts && $sleep > 0) {
                    sleep($sleep);
                }
            }
        }

        $this->error("database not reachable at {$host}:{$port}");

        return self::FAILURE;
    }

    /**
     * Never let a configured password or a URL userinfo pair reach the logs.
     *
     * @param  array<string, mixed>  $config
     */
    private function sanitize(string $message, array $config, string $password): string
    {
        $message = str_replace(["\r", "\n"], ' ', $message);

        $secrets = array_filter([
            $password,
            (string) (parse_url((string) ($config['url'] ?? ''), PHP_URL_PASS) ?: ''),
        ]);

        foreach ($secrets as $secret) {
            $message = str_replace((string) $secret, '***', $message);
        }

        return preg_replace('#://([^:/@]+):([^@/]+)@#', '://$1:***@', $message) ?? $message;
    }
}
