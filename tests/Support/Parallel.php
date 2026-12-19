<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Throwable;
use RuntimeException;
use Illuminate\Support\Facades\DB;

/**
 * Runs jobs at the same moment in separate processes, each with its own database connection.
 * The data they use must be committed: RefreshDatabase would hide it from them.
 */
final class Parallel
{
    private const float START_DELAY_SECONDS = 0.2;

    /**
     * @param  list<Closure(): mixed>  $jobs
     * @return list<array{error: ?string, value: ?string}> in the order of the jobs; error is the exception class
     */
    public static function run(array $jobs): array
    {
        // A forked process must not share the parent's socket.
        DB::disconnect();

        $startAt = microtime(true) + self::START_DELAY_SECONDS;
        $children = [];

        foreach ($jobs as $job) {
            $file = (string) tempnam(sys_get_temp_dir(), 'parallel');
            $pid = pcntl_fork();

            if ($pid === -1) {
                throw new RuntimeException('Cannot fork.');
            }

            if ($pid === 0) {
                self::runInChild($job, $startAt, $file);
            }

            $children[$pid] = $file;
        }

        $results = [];

        foreach ($children as $pid => $file) {
            pcntl_waitpid($pid, $status);
            $result = unserialize((string) file_get_contents($file), ['allowed_classes' => false]);
            unlink($file);

            if (! is_array($result)) {
                throw new RuntimeException('A parallel job died without a result.');
            }

            /** @var array{error: ?string, value: ?string} $result */
            $results[] = $result;
        }

        return $results;
    }

    /** @param Closure(): mixed $job */
    private static function runInChild(Closure $job, float $startAt, string $file): never
    {
        try {
            DB::reconnect();
            time_sleep_until($startAt);
            $value = $job();
            $result = ['error' => null, 'value' => is_scalar($value) ? (string) $value : null];
        } catch (Throwable $throwable) {
            $result = ['error' => $throwable::class, 'value' => $throwable->getMessage()];
        }

        file_put_contents($file, serialize($result));

        // Killed, so that the shutdown handlers of the test runner do not run twice.
        posix_kill((int) getmypid(), SIGKILL);
        exit;
    }
}
