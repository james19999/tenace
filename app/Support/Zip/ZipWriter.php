<?php

namespace App\Support\Zip;

/**
 * Minimal zip writer in pure PHP (no ext-zip), enough for .xlsx files.
 * Same calls as ZipArchive for what the exports use: open(), addFromString(), close().
 * Entries are deflated with zlib when available, stored otherwise.
 */
class ZipWriter
{
    public const CREATE = 1;

    public const OVERWRITE = 8;

    private ?string $path = null;

    /** @var array<string, string> */
    private array $entries = [];

    public function open(string $path, int $flags = 0): bool
    {
        $this->path = $path;
        $this->entries = [];

        return is_writable(dirname($path)) || is_writable($path);
    }

    public function addFromString(string $name, string $content): bool
    {
        $this->entries[ltrim(str_replace('\\', '/', $name), '/')] = $content;

        return true;
    }

    public function close(): bool
    {
        if ($this->path === null) {
            return false;
        }

        $written = file_put_contents($this->path, self::build($this->entries)) !== false;
        $this->path = null;
        $this->entries = [];

        return $written;
    }

    /** @param array<string, string> $entries name => content */
    public static function build(array $entries): string
    {
        [$time, $date] = self::dosDateTime();
        $canDeflate = function_exists('gzdeflate');
        $body = '';
        $directory = '';

        foreach ($entries as $name => $content) {
            $crc = crc32($content);
            $size = strlen($content);
            $method = 0;
            $data = $content;
            if ($canDeflate && $size > 0) {
                $deflated = gzdeflate($content, 6);
                if ($deflated !== false && strlen($deflated) < $size) {
                    $method = 8;
                    $data = $deflated;
                }
            }
            $compressed = strlen($data);
            $offset = strlen($body);
            $nameLength = strlen($name);

            // Bit 11: file names are UTF-8.
            $body .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0x0800, $method, $time, $date, $crc, $compressed, $size, $nameLength, 0).$name.$data;
            $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0x0800, $method, $time, $date, $crc, $compressed, $size, $nameLength, 0, 0, 0, 0, 0, $offset).$name;
        }

        $count = count($entries);

        return $body.$directory.pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, strlen($directory), strlen($body), 0);
    }

    /** @return array{0: int, 1: int} */
    private static function dosDateTime(): array
    {
        $now = getdate();
        $time = ($now['hours'] << 11) | ($now['minutes'] << 5) | intdiv($now['seconds'], 2);
        $date = ((max(1980, $now['year']) - 1980) << 9) | ($now['mon'] << 5) | $now['mday'];

        return [$time, $date];
    }
}
