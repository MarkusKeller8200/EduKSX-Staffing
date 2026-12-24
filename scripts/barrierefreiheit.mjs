/**
 * WCAG 2.1 AA mit axe-core auf den Hauptseiten der laufenden Demo, hell und dunkel, Handy und Bildschirm.
 * Aufruf: node scripts/barrierefreiheit.mjs http://127.0.0.1:8000
 * `playwright` und `@axe-core/playwright` gehören nicht zu den Abhängigkeiten (npm install --no-save, siehe ci.yml).
 */
import { createHmac } from 'node:crypto';
import { AxeBuilder } from '@axe-core/playwright';
import { chromium } from 'playwright';

const base = process.argv[2] ?? 'http://127.0.0.1:8000';
// Demo-Konten aus app/Demo/DemoData.php, öffentlich bekannt
const PASSWORD = 'Muster-Einsatzplan-2027';
const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
const PAGES = {
    '': [
        '/hilfe',
        '/hilfe/gesetze',
        '/datenschutz',
        '/entwickler',
        '/versionen',
        '/anmelden',
    ],
    'lea.muster': ['/uebersicht', '/meine/umfrage', '/meine/pensum', '/konto'],
    'petra.leitwerk': [
        '/uebersicht',
        '/planung/stellenplan',
        '/planung/klassen',
        '/planung/unterricht',
        '/planung/matrix',
        '/planung/personen',
        '/planung/berufsauftrag',
        '/planung/ressourcen',
        '/planung/freigaben',
        '/planung/listen',
        '/planung/vze-tool',
        '/konto',
        '/ablaeufe/jahresablauf',
        '/ablaeufe/umfrage',
        '/ablaeufe/stellvertretungen',
        '/ablaeufe/mutationen',
        '/ablaeufe/tagesstrukturen',
        '/personal/gespraeche',
        '/personal/dossier',
    ],
    'ada.admin': [
        '/einstellungen/vorgaben',
        '/einstellungen/lektionentafeln',
        '/einstellungen/schuljahre',
        '/admin/benutzer',
        '/admin/system',
    ],
};
let failures = 0;

function code() {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = SECRET.split('')
        .map((c) => alphabet.indexOf(c).toString(2).padStart(5, '0'))
        .join('');
    const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const hash = createHmac('sha1', key).update(counter).digest();
    const at = hash[19] & 15;

    return String((hash.readUInt32BE(at) & 0x7fffffff) % 1e6).padStart(6, '0');
}

const browser = await chromium.launch();

/** Einmal je Konto anmelden: Ein Einmalcode gilt nur einmal, die Sitzung reicht für alle Ansichten. */
async function signIn(who) {
    const context = await browser.newContext({ locale: 'de-CH' });
    const page = await context.newPage();
    await page.goto(`${base}/anmelden`);
    await page.getByLabel('E-Mail').fill(`${who}@schule.example`);
    await page.getByLabel('Passwort').first().fill(PASSWORD);
    await page.keyboard.press('Enter');
    await page.waitForURL((url) => url.pathname !== '/anmelden');
    if (page.url().endsWith('/code')) {
        await page.getByLabel('Code').first().fill(code());
        await page.keyboard.press('Enter');
        await page.waitForURL((url) => !url.pathname.startsWith('/anmelden'));
    }
    const state = await context.storageState();
    await context.close();

    return state;
}

const sessions = {};
for (const who of Object.keys(PAGES).filter(Boolean)) {
    sessions[who] = await signIn(who);
}

async function check(colorScheme, width) {
    for (const [who, paths] of Object.entries(PAGES)) {
        const context = await browser.newContext({
            colorScheme,
            viewport: { width, height: 900 },
            locale: 'de-CH',
            storageState: sessions[who],
        });
        const page = await context.newPage();
        for (const path of paths) {
            await page.goto(base + path, { waitUntil: 'networkidle' });
            const { violations } = await new AxeBuilder({ page })
                .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
                // Wortmarken sind vom Kontrast ausgenommen (WCAG 1.4.3 «Logotypes»)
                .exclude('[data-tone]')
                .analyze();
            const overflow = await page.evaluate(
                () => document.documentElement.scrollWidth > innerWidth,
            );
            for (const { id, nodes } of violations) {
                failures++;
                console.log(
                    `✗ ${path} (${colorScheme}, ${width}): ${id} – ${nodes[0].target}`,
                );
            }
            if (overflow) {
                failures++;
                console.log(`✗ ${path} (${width}): breiter als das Fenster`);
            }
        }
        await context.close();
    }
}

await Promise.all(
    ['light', 'dark'].flatMap((colorScheme) =>
        [390, 1280].map((width) => check(colorScheme, width)),
    ),
);
await browser.close();
console.log(failures ? `${failures} Befunde` : '✓ keine Befunde');
process.exitCode = failures ? 1 : 0;
