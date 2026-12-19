<?php

namespace App\Support\Zip;

use RuntimeException;

/**
 * Minimal zip reader in pure PHP (no ext-zip), enough to read .xlsx files.
 * Reads the central directory, then each entry (stored or deflated).
 */
class ZipReader
{
    /** Uncompressed size accepted per entry, to refuse zip bombs. */
    private const MAX_ENTRY_SIZE = 64 * 1024 * 1024;

    /** @var array<string, array{method: int, compressed: int, size: int, offset: int}> */
    private array $directory = [];

    private string $data;

    public function __construct(string $path)
    {
        $data = @file_get_contents($path);
        if ($data === false || strlen($data) < 22) {
            throw new RuntimeException('Fichier zip illisible.');
        }
        $this->data = $data;
        $this->readDirectory();
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->directory);
    }

    public function has(string $name): bool
    {
        return isset($this->directory[$name]);
    }

    /** Content of an entry, or false when it does not exist (like ZipArchive::getFromName). */
    public function getFromName(string $name): string|false
    {
        $entry = $this->directory[$name] ?? null;
        if (! $entry) {
            return false;
        }

        $header = unpack('Vsignature/vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vnameLength/vextraLength', substr($this->data, $entry['offset'], 30));
        if (! $header || $header['signature'] !== 0x04034B50) {
            throw new RuntimeException('Entrée zip endommagée : '.$name);
        }
        $start = $entry['offset'] + 30 + $header['nameLength'] + $header['extraLength'];
        $raw = substr($this->data, $start, $entry['compressed']);

        $content = match ($entry['method']) {
            0 => $raw,
            8 => function_exists('gzinflate') ? @gzinflate($raw, self::MAX_ENTRY_SIZE) : throw new RuntimeException('L’extension PHP zlib est nécessaire pour lire ce fichier.'),
            default => throw new RuntimeException('Méthode de compression non prise en charge ('.$entry['method'].').'),
        };
        if ($content === false) {
            throw new RuntimeException('Entrée zip impossible à décompresser : '.$name);
        }

        return $content;
    }

    private function readDirectory(): void
    {
        // End of central directory: last 22 bytes, plus an optional comment of up to 64 KB.
        $tail = substr($this->data, -min(strlen($this->data), 22 + 65535));
        $position = strrpos($tail, "PK\x05\x06");
        if ($position === false) {
            throw new RuntimeException('Ce fichier n’est pas une archive zip.');
        }
        $end = unpack('Vsignature/vdisk/vdirectoryDisk/vdiskEntries/ventries/VdirectorySize/VdirectoryOffset/vcommentLength', substr($tail, $position, 22));
        if ($end['directoryOffset'] === 0xFFFFFFFF || $end['entries'] === 0xFFFF) {
            throw new RuntimeException('Archive zip64 non prise en charge.');
        }

        $cursor = $end['directoryOffset'];
        for ($index = 0; $index < $end['entries']; $index++) {
            $record = unpack('Vsignature/vmadeBy/vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vnameLength/vextraLength/vcommentLength/vdisk/vinternal/Vexternal/Voffset', substr($this->data, $cursor, 46));
            if (! $record || $record['signature'] !== 0x02014B50) {
                throw new RuntimeException('Répertoire zip endommagé.');
            }
            $name = substr($this->data, $cursor + 46, $record['nameLength']);
            if ($record['size'] > self::MAX_ENTRY_SIZE) {
                throw new RuntimeException('Entrée zip trop volumineuse : '.$name);
            }
            $this->directory[$name] = [
                'method' => $record['method'],
                'compressed' => $record['compressed'],
                'size' => $record['size'],
                'offset' => $record['offset'],
            ];
            $cursor += 46 + $record['nameLength'] + $record['extraLength'] + $record['commentLength'];
        }
    }
}
