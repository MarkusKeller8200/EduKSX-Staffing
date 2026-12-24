/**
 * Excel-Vorlage befüllen, ohne Formate, Formeln, Schutz oder ausgeblendete Blätter anzutasten (SF2, ST-Z25).
 *
 * Die Datei bleibt gleich; ersetzt werden nur die Tabellen, in die geschrieben wird, und workbook.xml (Neuberechnung
 * beim Öffnen). Unveränderte ZIP-Einträge werden roh übernommen. Geschrieben wird nur in Zellen, die im Blattschutz
 * «nicht gesperrt» sind. Läuft im Browser und in Node, ohne Abhängigkeiten.
 */
export type CellValue = string | number | null;

type Entry = {
    name: string;
    method: number;
    crc: number;
    size: number;
    raw: Uint8Array;
    time: number;
    text?: string;
};

type Sheet = {
    /** XML in Stücken; an ungerader Stelle steht je eine Zelle */
    parts: string[];
    index: Map<string, number>;
};

const CRC_TABLE = Uint32Array.from({ length: 256 }, (_, n) => {
    let c = n;
    for (let k = 0; k < 8; k++) {
        c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    }

    return c >>> 0;
});

function crc32(bytes: Uint8Array): number {
    let c = 0xffffffff;
    for (const byte of bytes) {
        c = CRC_TABLE[(c ^ byte) & 0xff] ^ (c >>> 8);
    }

    return (c ^ 0xffffffff) >>> 0;
}

async function transform(
    bytes: Uint8Array,
    stream: CompressionStream | DecompressionStream,
): Promise<Uint8Array> {
    const result = new Blob([bytes as BlobPart])
        .stream()
        .pipeThrough(stream as ReadableWritablePair<Uint8Array, BlobPart>);

    return new Uint8Array(await new Response(result as BodyInit).arrayBuffer());
}

const decoder = new TextDecoder();
const encoder = new TextEncoder();

function readZip(bytes: Uint8Array): Entry[] {
    const view = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
    let end = bytes.length - 22;
    while (end >= 0 && view.getUint32(end, true) !== 0x06054b50) {
        end--;
    }
    if (end < 0) {
        throw new Error('Das ist keine Excel-Datei (.xlsx).');
    }
    const entries: Entry[] = [];
    let at = view.getUint32(end + 16, true);
    for (let i = view.getUint16(end + 10, true); i > 0; i--) {
        if (view.getUint32(at, true) !== 0x02014b50) {
            throw new Error('Die Excel-Datei ist beschädigt.');
        }
        const nameLength = view.getUint16(at + 28, true);
        const local = view.getUint32(at + 42, true);
        const start =
            local +
            30 +
            view.getUint16(local + 26, true) +
            view.getUint16(local + 28, true);
        entries.push({
            name: decoder.decode(bytes.subarray(at + 46, at + 46 + nameLength)),
            method: view.getUint16(at + 10, true),
            crc: view.getUint32(at + 16, true),
            size: view.getUint32(at + 24, true),
            raw: bytes.subarray(start, start + view.getUint32(at + 20, true)),
            time: view.getUint32(at + 12, true),
        });
        at +=
            46 +
            nameLength +
            view.getUint16(at + 30, true) +
            view.getUint16(at + 32, true);
    }

    return entries;
}

function writeZip(entries: Entry[]): Uint8Array {
    const local: Uint8Array[] = [];
    const central: Uint8Array[] = [];
    let offset = 0;
    for (const entry of entries) {
        const name = encoder.encode(entry.name);
        // gemeinsamer Teil beider Köpfe ab «benötigte Version»
        const meta = new DataView(new ArrayBuffer(26));
        meta.setUint16(0, 20, true);
        meta.setUint16(2, 0x0800, true);
        meta.setUint16(4, entry.method, true);
        meta.setUint32(6, entry.time, true);
        meta.setUint32(10, entry.crc, true);
        meta.setUint32(14, entry.raw.length, true);
        meta.setUint32(18, entry.size, true);
        meta.setUint16(22, name.length, true);
        const metaBytes = new Uint8Array(meta.buffer);
        local.push(Uint8Array.of(0x50, 0x4b, 3, 4), metaBytes, name, entry.raw);
        const tail = new DataView(new ArrayBuffer(14));
        tail.setUint32(10, offset, true);
        central.push(
            Uint8Array.of(0x50, 0x4b, 1, 2, 20, 0),
            metaBytes,
            new Uint8Array(tail.buffer),
            name,
        );
        offset += 30 + name.length + entry.raw.length;
    }
    const end = new DataView(new ArrayBuffer(22));
    end.setUint32(0, 0x06054b50, true);
    end.setUint16(8, entries.length, true);
    end.setUint16(10, entries.length, true);
    end.setUint32(
        12,
        central.reduce((sum, part) => sum + part.length, 0),
        true,
    );
    end.setUint32(16, offset, true);
    const parts = [...local, ...central, new Uint8Array(end.buffer)];
    const out = new Uint8Array(
        parts.reduce((sum, part) => sum + part.length, 0),
    );
    let at = 0;
    for (const part of parts) {
        out.set(part, at);
        at += part.length;
    }

    return out;
}

const escapeXml = (text: string): string =>
    text
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');

const unescapeXml = (text: string): string =>
    text
        .replaceAll('&lt;', '<')
        .replaceAll('&gt;', '>')
        .replaceAll('&quot;', '"')
        .replaceAll('&apos;', "'")
        .replaceAll(/&#(\d+);/g, (_, code: string) =>
            String.fromCodePoint(Number(code)),
        )
        .replaceAll('&amp;', '&');

const texts = (xml: string): string =>
    [...xml.matchAll(/<t[^>]*>([\s\S]*?)<\/t>/g)]
        .map((match) => unescapeXml(match[1]))
        .join('');

const attribute = (tag: string, name: string): string | null =>
    new RegExp(`(?:^|\\s)${name}="([^"]*)"`).exec(tag)?.[1] ?? null;

const openingTag = (cell: string): string =>
    cell.slice(0, cell.indexOf('>') + 1);

export class XlsxTemplate {
    private readonly sheets = new Map<string, Sheet>();
    private readonly entries: Map<string, Entry>;
    /** Blattname → Pfad im Archiv */
    private readonly paths: Map<string, string>;
    private readonly strings: string[];
    /** je Zellformat: im Blattschutz offen? */
    private readonly unlocked: boolean[];

    private constructor(
        entries: Map<string, Entry>,
        paths: Map<string, string>,
        strings: string[],
        unlocked: boolean[],
    ) {
        this.entries = entries;
        this.paths = paths;
        this.strings = strings;
        this.unlocked = unlocked;
    }

    static async open(bytes: Uint8Array): Promise<XlsxTemplate> {
        const entries = new Map(
            readZip(bytes).map((entry) => [entry.name, entry]),
        );
        const workbook = await read(entries, 'xl/workbook.xml');
        const relations = await read(entries, 'xl/_rels/workbook.xml.rels');
        const targets = new Map<string | null, string>();
        for (const [tag] of relations.matchAll(/<Relationship\b[^>]*>/g)) {
            targets.set(
                attribute(tag, 'Id'),
                (attribute(tag, 'Target') ?? '').replace(/^\/?(xl\/)?/, ''),
            );
        }
        const paths = new Map<string, string>();
        for (const [tag] of workbook.matchAll(/<sheet\b[^>]*>/g)) {
            paths.set(
                unescapeXml(attribute(tag, 'name') ?? ''),
                `xl/${targets.get(attribute(tag, 'r:id'))}`,
            );
        }
        const strings = entries.has('xl/sharedStrings.xml')
            ? [
                  ...(await read(entries, 'xl/sharedStrings.xml')).matchAll(
                      /<si>([\s\S]*?)<\/si>/g,
                  ),
              ].map((match) => texts(match[1]))
            : [];
        const formats =
            /<cellXfs[^>]*>([\s\S]*?)<\/cellXfs>/.exec(
                await read(entries, 'xl/styles.xml'),
            )?.[1] ?? '';
        const unlocked = [
            ...formats.matchAll(/<xf\b[^>]*?(?:\/>|>[\s\S]*?<\/xf>)/g),
        ].map(([format]) => /<protection[^>]*locked="0"/.test(format));

        return new XlsxTemplate(entries, paths, strings, unlocked);
    }

    has(sheet: string): boolean {
        return this.paths.has(sheet);
    }

    async get(sheet: string, ref: string): Promise<CellValue> {
        const cell = await this.cell(sheet, ref);
        if (cell === null) {
            return null;
        }
        const type = attribute(openingTag(cell), 't');
        if (type === 'inlineStr') {
            return texts(cell);
        }
        const value = /<v>([\s\S]*?)<\/v>/.exec(cell)?.[1];
        if (value === undefined) {
            return null;
        }
        if (type === 's') {
            return this.strings[Number(value)] ?? null;
        }

        return type === 'str' || type === 'e'
            ? unescapeXml(value)
            : Number(value);
    }

    /** Offene Eingabezelle ohne Formel? */
    async isInput(sheet: string, ref: string): Promise<boolean> {
        const cell = await this.cell(sheet, ref);

        return (
            cell !== null &&
            this.unlocked[Number(attribute(openingTag(cell), 's') ?? 0)] ===
                true &&
            !/<f[\s>/]/.test(cell)
        );
    }

    /** Schreibt eine Eingabezelle; `false`, wenn sie fehlt, gesperrt ist oder eine Formel enthält. */
    async set(sheet: string, ref: string, value: CellValue): Promise<boolean> {
        if (!(await this.isInput(sheet, ref))) {
            return false;
        }
        const { parts, index } = await this.sheet(sheet);
        const at = index.get(ref) as number;
        const style = attribute(openingTag(parts[at]), 's');
        const head = `<c r="${ref}"${style === null ? '' : ` s="${style}"`}`;
        parts[at] =
            value === null || value === ''
                ? `${head}/>`
                : typeof value === 'number'
                  ? `${head}><v>${Number(value.toPrecision(15))}</v></c>`
                  : `${head} t="inlineStr"><is><t xml:space="preserve">${escapeXml(value)}</t></is></c>`;

        return true;
    }

    async save(): Promise<Uint8Array> {
        const changed = new Map(
            [...this.sheets].map(([name, { parts }]) => [
                this.paths.get(name),
                parts.join(''),
            ]),
        );
        // Zwischengespeicherte Ergebnisse sind veraltet: Excel rechnet beim Öffnen neu
        const workbook = await read(this.entries, 'xl/workbook.xml');
        changed.set(
            'xl/workbook.xml',
            /<calcPr\b/.test(workbook)
                ? workbook.replace(
                      /<calcPr\b([^>]*?)(\/?)>/,
                      (_, attributes: string, slash: string) =>
                          `<calcPr${attributes.replace(/\s*fullCalcOnLoad="[^"]*"/, '')} fullCalcOnLoad="1"${slash}>`,
                  )
                : workbook.replace(
                      '</workbook>',
                      '<calcPr fullCalcOnLoad="1"/></workbook>',
                  ),
        );
        const entries: Entry[] = [];
        for (const entry of this.entries.values()) {
            const text = changed.get(entry.name);
            if (text === undefined || text === entry.text) {
                entries.push(entry);
                continue;
            }
            const data = encoder.encode(text);
            entries.push({
                ...entry,
                method: 8,
                crc: crc32(data),
                size: data.length,
                raw: await transform(
                    data,
                    new CompressionStream('deflate-raw'),
                ),
            });
        }

        return writeZip(entries);
    }

    private async cell(sheet: string, ref: string): Promise<string | null> {
        const { parts, index } = await this.sheet(sheet);
        const at = index.get(ref);

        return at === undefined ? null : parts[at];
    }

    private async sheet(name: string): Promise<Sheet> {
        const known = this.sheets.get(name);
        if (known) {
            return known;
        }
        const path = this.paths.get(name);
        if (path === undefined) {
            throw new Error(`Das Blatt «${name}» fehlt.`);
        }
        const parts = (await read(this.entries, path)).split(
            /(<c\s[^>]*?(?:\/>|>[\s\S]*?<\/c>))/,
        );
        const index = new Map<string, number>();
        for (let i = 1; i < parts.length; i += 2) {
            const ref = attribute(openingTag(parts[i]), 'r');
            if (ref !== null) {
                index.set(ref, i);
            }
        }
        const sheet = { parts, index };
        this.sheets.set(name, sheet);

        return sheet;
    }
}

async function read(
    entries: Map<string, Entry>,
    name: string,
): Promise<string> {
    const entry = entries.get(name);
    if (!entry) {
        throw new Error('Das ist keine Excel-Arbeitsmappe.');
    }
    entry.text ??= decoder.decode(
        entry.method === 0
            ? entry.raw
            : await transform(
                  entry.raw,
                  new DecompressionStream('deflate-raw'),
              ),
    );

    return entry.text;
}
