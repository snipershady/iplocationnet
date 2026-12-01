<?php

declare(strict_types=1);

namespace IpLocationNet\Tests\Support;

use RuntimeException;

/**
 * PHP built-in web server serving tests/Fixtures/server/router.php on 127.0.0.1.
 */
final class LocalServer
{
    /** @var resource|null */
    private static $process;

    private static int $port = 0;

    public static function start(): string
    {
        if (\is_resource(self::$process)) {
            return self::baseUrl();
        }

        $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        if (false === $socket) {
            throw new RuntimeException('Unable to reserve a local port: ' . $errorMessage);
        }

        $name = (string) stream_socket_get_name($socket, remote: false);
        fclose($socket);
        self::$port = (int) substr($name, (int) strrpos($name, ':') + 1);

        $process = proc_open(
            [\PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/../Fixtures/server/router.php'],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );
        if (!\is_resource($process)) {
            throw new RuntimeException('Unable to start the PHP built-in web server.');
        }

        self::$process = $process;
        register_shutdown_function(self::stop(...));

        for ($attempt = 0; $attempt < 100; ++$attempt) {
            $connection = @fsockopen('127.0.0.1', self::$port, $errorCode, $errorMessage, 0.1);
            if (false !== $connection) {
                fclose($connection);

                return self::baseUrl();
            }

            usleep(50_000);
        }

        throw new RuntimeException('The PHP built-in web server did not start.');
    }

    public static function stop(): void
    {
        if (\is_resource(self::$process)) {
            proc_terminate(self::$process);
            proc_close(self::$process);
        }

        self::$process = null;
    }

    private static function baseUrl(): string
    {
        return 'http://127.0.0.1:' . self::$port;
    }
}
