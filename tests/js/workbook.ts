import { deflateRawSync, crc32 } from 'node:zlib';

/** Kleine Excel-Arbeitsmappe für Tests, mit eigenem ZIP-Schreiber: unabhängig vom geprüften Code. */
export function zip(files: Record<string, string>): Uint8Array {
    const local: Buffer[] = [];
    const central: Buffer[] = [];
    let offset = 0;
    for (const [name, content] of Object.entries(files)) {
        const raw = Buffer.from(content);
        const data = deflateRawSync(raw);
        const meta = Buffer.alloc(26);
        meta.writeUInt16LE(20, 0);
        meta.writeUInt16LE(8, 4);
        meta.writeUInt32LE(crc32(raw), 10);
        meta.writeUInt32LE(data.length, 14);
        meta.writeUInt32LE(raw.length, 18);
        meta.writeUInt16LE(name.length, 22);
        const tail = Buffer.alloc(14);
        tail.writeUInt32LE(offset, 10);
        local.push(Buffer.from('PK\x03\x04'), meta, Buffer.from(name), data);
        central.push(
            Buffer.from('PK\x01\x02\x14\x00'),
            meta,
            tail,
            Buffer.from(name),
        );
        offset += 30 + name.length + data.length;
    }
    const directory = Buffer.concat(central);
    const end = Buffer.alloc(22);
    end.write('PK\x05\x06', 'latin1');
    end.writeUInt16LE(Object.keys(files).length, 8);
    end.writeUInt16LE(Object.keys(files).length, 10);
    end.writeUInt32LE(directory.length, 12);
    end.writeUInt32LE(offset, 16);

    return new Uint8Array(Buffer.concat([...local, directory, end]));
}

/** Zelle: `open` = im Blattschutz offen (Format 1), `raw` = eigenes XML im Innern. */
export type TestCell = {
    value?: string | number;
    open?: boolean;
    raw?: string;
};

export function workbook(
    sheets: Record<string, Record<string, TestCell>>,
): Uint8Array {
    const names = Object.keys(sheets);
    const cell = (ref: string, { value, open, raw }: TestCell): string => {
        const head = `<c r="${ref}" s="${open ? 1 : 0}"`;
        if (raw !== undefined) {
            return `${head}>${raw}</c>`;
        }

        return value === undefined
            ? `${head}/>`
            : typeof value === 'number'
              ? `${head}><v>${value}</v></c>`
              : `${head} t="inlineStr"><is><t>${value}</t></is></c>`;
    };

    return zip({
        '[Content_Types].xml': '<Types/>',
        'xl/workbook.xml': `<workbook><sheets>${names.map((name, i) => `<sheet name="${name}" sheetId="${i + 1}" r:id="rId${i + 1}"/>`).join('')}</sheets><calcPr calcId="1"/></workbook>`,
        'xl/_rels/workbook.xml.rels': `<Relationships>${names.map((_, i) => `<Relationship Id="rId${i + 1}" Target="worksheets/sheet${i + 1}.xml"/>`).join('')}</Relationships>`,
        'xl/styles.xml':
            '<styleSheet><cellXfs count="2"><xf numFmtId="0"/><xf numFmtId="0"><protection locked="0"/></xf></cellXfs></styleSheet>',
        ...Object.fromEntries(
            names.map((name, i) => [
                `xl/worksheets/sheet${i + 1}.xml`,
                `<worksheet><sheetData><row r="1">${Object.entries(sheets[name])
                    .map(([ref, value]) => cell(ref, value))
                    .join(
                        '',
                    )}</row></sheetData><sheetProtection sheet="1"/></worksheet>`,
            ]),
        ),
    });
}
