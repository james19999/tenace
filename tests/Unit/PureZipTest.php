<?php

namespace Tests\Unit;

use App\Support\Zip\ZipReader;
use App\Support\Zip\ZipWriter;
use PHPUnit\Framework\TestCase;

/** The hosting may lack ext-zip: Excel files are read and written in pure PHP. */
class PureZipTest extends TestCase
{
    public function test_written_archive_reads_back_with_the_pure_reader_and_with_zip_archive(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'purezip');
        $entries = [
            'xl/worksheets/sheet1.xml' => str_repeat('<row>Dépenses générales é à ç</row>', 500),
            'vide.txt' => '',
            'dossier/é.txt' => 'accent',
        ];
        $writer = new ZipWriter();
        $this->assertTrue($writer->open($path, ZipWriter::OVERWRITE));
        foreach ($entries as $name => $content) {
            $writer->addFromString($name, $content);
        }
        $this->assertTrue($writer->close());

        $reader = new ZipReader($path);
        $this->assertSame(array_keys($entries), $reader->names());
        foreach ($entries as $name => $content) {
            $this->assertSame($content, $reader->getFromName($name));
        }
        $this->assertFalse($reader->getFromName('absent.xml'));
        $this->assertLessThan(strlen($entries['xl/worksheets/sheet1.xml']), filesize($path), 'Content should be deflated.');

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($path, \ZipArchive::CHECKCONS));
            foreach ($entries as $name => $content) {
                $this->assertSame($content, $zip->getFromName($name));
            }
            $zip->close();
        }
        @unlink($path);
    }

    public function test_reader_rejects_a_file_that_is_not_a_zip(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'purezip');
        file_put_contents($path, str_repeat('pas un zip ', 10));

        $this->expectException(\RuntimeException::class);
        new ZipReader($path);
    }
}
