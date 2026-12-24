import assert from 'node:assert/strict';
import { test } from 'node:test';
import * as f from '../../resources/js/lib/format.ts';

void test('Zahlen in Schweizer Schreibweise', () => {
    // das Trennzeichen («'» oder «’») hängt von der ICU-Version ab
    assert.match(f.num(1102.5), /^1['’]102\.5$/);
    assert.equal(f.num(null), '–');
    assert.equal(f.num(-0.001), '0');
    assert.equal(f.percent(77.34), '77.3 %');
    assert.equal(f.percent(undefined), '–');
});

void test('Differenzen tragen ein Vorzeichen', () => {
    assert.equal(f.signed(2.5), '+2.5');
    assert.equal(f.signed(-3), '−3');
    assert.equal(f.signed(0.001), '0');
});

void test('Zeitpunkte zählen nach Ortszeit der Schule', () => {
    assert.equal(f.day('2027-08-01'), '01.08.2027');
    assert.equal(f.day('2027-01-12T23:30:00Z'), '13.01.2027');
    assert.equal(f.day(null), '–');
});

void test('Namen sind sortiert, unbekannte fehlen', () => {
    assert.equal(
        f.names(['b', 'x', 'a'], { a: 'Ärni', b: 'Beck' }),
        'Ärni, Beck',
    );
});
