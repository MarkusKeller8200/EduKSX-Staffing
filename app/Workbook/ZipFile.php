<?php

namespace App\Workbook;

/** Kleines ZIP-Archiv mit Deflate, ohne die Erweiterung ext-zip; genügt für neu erzeugte Excel-Dateien. */
final class ZipFile
{
    private string $body = '';

    private string $directory = '';

    private int $count = 0;

    public function add(string $name, string $content): void
    {
        $data = (string) gzdeflate($content);
        // Version 2.0, keine Flags, Deflate, feste Zeit 1980-01-01, damit gleiche Daten gleiche Dateien ergeben
        $meta = pack('vvvvvVVVvv', 20, 0, 8, 0, 33, crc32($content), strlen($data), strlen($content), strlen($name), 0);
        $offset = strlen($this->body);
        $this->body .= "PK\x03\x04".$meta.$name.$data;
        $this->directory .= "PK\x01\x02".pack('v', 20).$meta.pack('vvvVV', 0, 0, 0, 0, $offset).$name;
        $this->count++;
    }

    public function build(): string
    {
        return $this->body.$this->directory."PK\x05\x06".pack('vvvvVVv', 0, 0, $this->count, $this->count, strlen($this->directory), strlen($this->body), 0);
    }
}
