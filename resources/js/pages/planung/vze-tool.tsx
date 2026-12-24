import {
    Alert,
    Button,
    Checkbox,
    Field,
    FileDrop,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import { Panel, Section } from '@/components/kit';
import AppLayout from '@/layouts/app-layout';
import { analyse, fill, plan } from '@/vze/vze-tool';
import type { Analysis, VzeData } from '@/vze/vze-tool';
import { XlsxTemplate } from '@/vze/xlsx-template';

const TYPE =
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

/** VZE-Tool des Volksschulamts im Original befüllen (STF-F-23, ST-Z25). Die Datei verlässt den Browser nie. */
export default function VzeToolPage({ vze }: { vze: VzeData }) {
    const [files, setFiles] = useState<File[]>([]);
    const [analysis, setAnalysis] = useState<Analysis | null>(null);
    const [unitIndex, setUnitIndex] = useState('');
    const [isCleared, setIsCleared] = useState(true);
    const [error, setError] = useState('');
    const [result, setResult] = useState('');
    const [isBusy, setIsBusy] = useState(false);
    const file = files.at(0);
    const unit = analysis?.units.find((x) => String(x.index) === unitIndex);
    const planned =
        analysis?.isKnown && unit ? plan(analysis.version, unit, vze) : null;

    const choose = async (chosen: File[]): Promise<void> => {
        const next = chosen.slice(-1);
        setFiles(next);
        setAnalysis(null);
        setUnitIndex('');
        setError('');
        setResult('');
        if (next.length === 0) {
            return;
        }
        try {
            const found = await analyse(await open(next[0]));
            setAnalysis(found);
            setUnitIndex(
                String(
                    (
                        found.units.find((x) => x.name === vze.school) ??
                        (found.units.length === 1 ? found.units[0] : undefined)
                    )?.index ?? '',
                ),
            );
        } catch (reason) {
            setError(
                reason instanceof Error
                    ? reason.message
                    : 'Die Datei lässt sich nicht lesen.',
            );
        }
    };
    const download = async (): Promise<void> => {
        if (!file || !analysis || !unit || !planned) {
            return;
        }
        setIsBusy(true);
        setError('');
        try {
            const { bytes, failed } = await fill(
                await open(file),
                analysis.version,
                unit,
                planned.cells,
                isCleared,
            );
            const url = URL.createObjectURL(
                new Blob([bytes as BlobPart], { type: TYPE }),
            );
            const link = document.createElement('a');
            link.href = url;
            link.download = file.name.replace(/\.xlsx$/i, '-ausgefuellt.xlsx');
            link.click();
            URL.revokeObjectURL(url);
            setResult(
                failed.length === 0
                    ? `${planned.cells.length} Zellen ausgefüllt.`
                    : `${planned.cells.length - failed.length} Zellen ausgefüllt. Nicht beschreibbar: ${failed.map((x) => `${x.sheet}!${x.ref}`).join(', ')}.`,
            );
        } catch (reason) {
            setError(
                reason instanceof Error
                    ? reason.message
                    : 'Das Ausfüllen hat nicht geklappt.',
            );
        } finally {
            setIsBusy(false);
        }
    };

    return (
        <AppLayout
            title="VZE-Tool des Volksschulamts"
            lead="Laden Sie das VZE-Tool, das Ihre Schulgemeinde vom Volksschulamt erhalten hat. EduKSX-Staffing füllt nur die Eingabezellen aus. Formeln, Formate und Schutz bleiben, wie sie sind."
        >
            <Alert>
                Die Datei bleibt in Ihrem Browser. Sie wird nicht auf den Server
                übertragen.
            </Alert>
            <FileDrop
                files={files}
                onFilesChange={(next) => void choose(next)}
                label="VZE-Tool auswählen"
                accept=".xlsx"
                typeLabel="Excel (.xlsx)"
                maxSize={20 * 1024 * 1024}
            />
            {error ? (
                <Alert variant="destructive" announce>
                    {error}
                </Alert>
            ) : null}
            {analysis ? (
                <Section
                    title={`${analysis.municipality || 'VZE-Tool'}, ${analysis.version || 'Version unbekannt'}`}
                    description={
                        analysis.schoolYear
                            ? `Schuljahr ${analysis.schoolYear}`
                            : undefined
                    }
                >
                    {!analysis.isKnown ? (
                        <Alert variant="warning" announce>
                            Für diese Version ist noch keine Zellbelegung
                            hinterlegt. Damit nichts in falsche Zellen gerät,
                            wird sie nicht ausgefüllt.
                        </Alert>
                    ) : (
                        <>
                            {analysis.schoolYear !== vze.school_year ? (
                                <Alert variant="warning" announce>
                                    Die Planung gilt für {vze.school_year}, das
                                    VZE-Tool für {analysis.schoolYear}.
                                </Alert>
                            ) : null}
                            <Field
                                label="Schuleinheit"
                                className="max-w-md"
                                required
                            >
                                <NativeSelect
                                    value={unitIndex}
                                    onChange={(e) =>
                                        setUnitIndex(e.target.value)
                                    }
                                >
                                    <option value="">Bitte wählen</option>
                                    {analysis.units.map((x) => (
                                        <option key={x.index} value={x.index}>
                                            {x.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </Field>
                            <Checkbox
                                label="Vorhandene Eingaben dieser Schuleinheit zuerst leeren"
                                hint="Empfohlen. Sonst bleiben Einträge stehen, die es in der Planung nicht mehr gibt."
                                checked={isCleared}
                                onChange={(e) => setIsCleared(e.target.checked)}
                            />
                        </>
                    )}
                </Section>
            ) : null}
            {planned ? (
                <Section
                    title={`Vorschau: ${planned.cells.length} Zellen`}
                    action={
                        <Button
                            loading={isBusy}
                            onClick={() => void download()}
                        >
                            Ausgefüllte Datei herunterladen
                        </Button>
                    }
                >
                    {result ? (
                        <Alert variant="success" announce>
                            {result} Bitte in Excel öffnen, prüfen und
                            speichern. Excel rechnet dabei alles neu.
                        </Alert>
                    ) : null}
                    {planned.notes.length > 0 ? (
                        <Alert variant="warning" title="Bitte von Hand prüfen">
                            <ul className="list-disc pl-5">
                                {planned.notes.map((note) => (
                                    <li key={note}>{note}</li>
                                ))}
                            </ul>
                        </Alert>
                    ) : null}
                    <Panel className="max-h-[32rem] overflow-y-auto">
                        <Table scrollLabel="Vorschau der Zellen">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Bereich</TableHead>
                                    <TableHead>Angabe</TableHead>
                                    <TableHead>Zelle</TableHead>
                                    <TableHead numeric>Wert</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {planned.cells.map((cell) => (
                                    <TableRow key={`${cell.sheet}!${cell.ref}`}>
                                        <TableCell>{cell.area}</TableCell>
                                        <TableCell>{cell.text}</TableCell>
                                        <TableCell className="whitespace-nowrap text-muted-foreground">
                                            {cell.ref}
                                        </TableCell>
                                        <TableCell numeric>
                                            {cell.value}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Panel>
                </Section>
            ) : null}
        </AppLayout>
    );
}

const open = async (file: File): Promise<XlsxTemplate> =>
    XlsxTemplate.open(new Uint8Array(await file.arrayBuffer()));
