<?php

namespace Tests\Feature;

/** Excel-Export der Planung (STF-F-23). Das ZIP entsteht ohne die Erweiterung zip, darum liest der Test es von Hand. */
final class ExportTest extends StaffingTestCase
{
    /** @return array<string, string> Dateien der Arbeitsmappe */
    private function unzip(string $zip): array
    {
        $files = [];
        $offset = 0;
        while (substr($zip, $offset, 4) === "PK\x03\x04") {
            /** @var array{method: int, crc: int, size: int, name: int, extra: int} $head */
            $head = unpack('vmethod/x4/Vcrc/Vsize/x4/vname/vextra', substr($zip, $offset + 8, 22));
            $this->assertSame(8, $head['method']);
            $start = $offset + 30 + $head['name'] + $head['extra'];
            $content = (string) gzinflate(substr($zip, $start, $head['size']));
            $this->assertSame($head['crc'], crc32($content));
            $files[substr($zip, $offset + 30, $head['name'])] = $content;
            $offset = $start + $head['size'];
        }

        return $files;
    }

    public function test_arbeitsmappe(): void
    {
        $this->signIn($this->named('Petra Leitwerk'));
        $response = $this->get('/planung/export')->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $files = $this->unzip((string) $response->getContent());
        $this->assertArrayHasKey('[Content_Types].xml', $files);
        $this->assertArrayHasKey('xl/workbook.xml', $files);
        foreach ($files as $name => $xml) {
            $this->assertNotFalse(simplexml_load_string($xml), $name);
        }
        $all = implode('', $files);
        $this->assertStringContainsString('Lea Muster', $all);
        $this->assertStringContainsString('Stellenplan', $files['xl/workbook.xml']);
        $this->assertDatabaseHas('security_events', ['action' => 'export.created']);
    }

    public function test_namen_werden_nie_zu_formeln(): void
    {
        $this->named('Lea Muster')->update(['name' => '=1+1 <Test>']);
        $this->signIn($this->named('Petra Leitwerk'));
        $all = implode('', $this->unzip((string) $this->get('/planung/export')->getContent()));
        $this->assertStringContainsString('=1+1 &lt;Test&gt;', $all);
        $this->assertStringNotContainsString('<f>', $all);
    }
}
