/**
 * Bildschirmfotos für /hilfe neu aufnehmen, nur aus der Demo (STAFFING_DEMO=true, frische Datenbank, `php artisan staffing:demo`).
 * Aufruf: STAFFING_URL=http://localhost:8000 node scripts/hilfe-bilder.mjs
 * Playwright gehört nicht zu den Abhängigkeiten: vorher `npm install --no-save playwright` und
 * `npx playwright install chromium`.
 */
import { createHmac } from 'node:crypto';
import { mkdirSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const { chromium } = createRequire(import.meta.url)('playwright');
const URL_BASE = process.env.STAFFING_URL ?? 'http://localhost:8000';
// Demo-Konten aus app/Demo/DemoData.php, öffentlich bekannt
const PASSWORD = 'Muster-Einsatzplan-2027';
const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
const SHOTS = [
    {
        name: 'stellenplan',
        who: 'petra.leitwerk',
        path: '/planung/stellenplan',
    },
    { name: 'unterricht', who: 'petra.leitwerk', path: '/planung/unterricht' },
    { name: 'freigaben', who: 'sven.verwaltung', path: '/planung/freigaben' },
    {
        name: 'vorgaben',
        who: 'sven.verwaltung',
        path: '/einstellungen/vorgaben',
    },
];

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

/** Einmal je Konto anmelden: Ein Einmalcode gilt nur einmal. */
async function signIn(browser, who) {
    const context = await browser.newContext({
        viewport: { width: 1200, height: 750 },
        deviceScaleFactor: 1.5,
        locale: 'de-CH',
        timezoneId: 'Europe/Zurich',
    });
    const page = await context.newPage();
    await page.goto(`${URL_BASE}/anmelden`);
    await page.getByLabel('E-Mail').fill(`${who}@schule.example`);
    await page.getByLabel('Passwort').first().fill(PASSWORD);
    await page.keyboard.press('Enter');
    await page.waitForURL((url) => url.pathname !== '/anmelden');
    if (page.url().endsWith('/code')) {
        await page.getByLabel('Code').first().fill(code());
        await page.keyboard.press('Enter');
        await page.waitForURL((url) => !url.pathname.startsWith('/anmelden'));
    }

    return page;
}

async function shoot(page, { name, path }) {
    await page.goto(URL_BASE + path);
    await page.waitForLoadState('networkidle');
    const png = (await page.screenshot()).toString('base64');
    const webp = await page.evaluate(async (data) => {
        const image = new Image();
        image.src = `data:image/png;base64,${data}`;
        await image.decode();
        const canvas = document.createElement('canvas');
        canvas.width = image.width;
        canvas.height = image.height;
        canvas.getContext('2d').drawImage(image, 0, 0);

        return canvas.toDataURL('image/webp', 0.85).split(',')[1];
    }, png);
    writeFileSync(
        `public/bilder/hilfe/${name}.webp`,
        Buffer.from(webp, 'base64'),
    );
}

mkdirSync('public/bilder/hilfe', { recursive: true });
const browser = await chromium.launch();
const pages = {};
for (const shot of SHOTS) {
    pages[shot.who] ??= await signIn(browser, shot.who);
    await shoot(pages[shot.who], shot);
}
await browser.close();
