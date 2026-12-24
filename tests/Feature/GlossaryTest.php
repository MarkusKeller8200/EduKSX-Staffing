<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Abkürzungen aus EduKSX-Glossary (ST-L10): feste Version mit Prüfsumme, abschaltbar, ohne Meldungen an das Glossary. */
final class GlossaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_feste_version_mit_pruefsumme(): void
    {
        config(['staffing.glossary.enabled' => true]);
        $html = (string) $this->withoutVite()->get('/hilfe')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<script src="https://glossary\.eduksx\.ch/embed/v\d+\.\d+\.\d+/glossary\.js" integrity="sha384-[A-Za-z0-9+/]{64}" crossorigin="anonymous" referrerpolicy="no-referrer" async data-scope="\[data-glossary\]"#', $html);
        $this->assertStringNotContainsString('data-report', $html);
        // nie auf den Seiten der Anmeldung
        $this->assertStringNotContainsString('glossary.eduksx.ch', (string) $this->get('/anmelden')->assertOk()->getContent());
    }

    public function test_abschaltbar(): void
    {
        config(['staffing.glossary.enabled' => false]);
        $this->assertStringNotContainsString('glossary.eduksx.ch', (string) $this->withoutVite()->get('/hilfe')->assertOk()->getContent());
    }
}
