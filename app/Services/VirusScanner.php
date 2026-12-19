<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Sends vendor uploads to a ClamAV daemon (clamd). Disabled while no address is configured. */
class VirusScanner
{
    public function __construct(private readonly string $address, private readonly int $timeout = 20)
    {
    }

    public function enabled(): bool
    {
        return trim($this->address) !== '';
    }

    /** An unreachable scanner also stops the upload, so no file is accepted unchecked. */
    public function check(string $path): void
    {
        if (! $this->enabled()) {
            return;
        }
        try {
            $reply = $this->scan($path);
        } catch (Throwable $error) {
            log_message('critical', 'ClamAV could not scan a vendor upload: {message}', ['message' => $error->getMessage()]);

            throw new RuntimeException('Virus scan failed.', 0, $error);
        }
        if (str_ends_with($reply, ' FOUND')) {
            log_message('warning', 'ClamAV rejected a vendor upload: {reply}', ['reply' => mb_scrub(substr($reply, 0, 200), 'UTF-8')]);

            throw new InvalidArgumentException('Berkas ditolak karena terdeteksi berbahaya. Periksa perangkat Anda, lalu unggah berkas lain.');
        }
        if ($reply !== 'stream: OK') {
            log_message('critical', 'ClamAV returned an unexpected reply.');

            throw new RuntimeException('Virus scan failed.');
        }
    }

    public function ping(): bool
    {
        try {
            return $this->command(static fn ($socket) => self::write($socket, "zPING\0")) === 'PONG';
        } catch (Throwable) {
            return false;
        }
    }

    private function scan(string $path): string
    {
        $file = @fopen($path, 'rb');
        if ($file === false) {
            throw new RuntimeException('Upload is not readable.');
        }
        try {
            return $this->command(static function ($socket) use ($file): void {
                self::write($socket, "zINSTREAM\0");
                while (! feof($file)) {
                    $chunk = fread($file, 65536);
                    if ($chunk === false) {
                        throw new RuntimeException('Upload could not be read.');
                    }
                    if ($chunk !== '') {
                        self::write($socket, pack('N', strlen($chunk)) . $chunk);
                    }
                }
                self::write($socket, pack('N', 0));
            });
        } finally {
            fclose($file);
        }
    }

    private function command(callable $send): string
    {
        $socket = @stream_socket_client(trim($this->address), $code, $message, 5);
        if ($socket === false) {
            throw new RuntimeException('connection failed (' . $code . ')');
        }
        try {
            stream_set_timeout($socket, $this->timeout);
            $send($socket);
            $reply = stream_get_line($socket, 4096, "\0");
            if ($reply === false || stream_get_meta_data($socket)['timed_out']) {
                throw new RuntimeException('no reply');
            }

            return trim($reply);
        } finally {
            fclose($socket);
        }
    }

    private static function write($socket, string $data): void
    {
        while ($data !== '') {
            $written = @fwrite($socket, $data);
            if ($written === false || $written === 0) {
                throw new RuntimeException('connection closed');
            }
            $data = substr($data, $written);
        }
    }
}
