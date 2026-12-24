<?php

namespace App\Api;

use App\Enums\Selectable;
use Illuminate\Validation\Rule;

/**
 * Feld einer Ressource in Kurzform: `string:120`, `string?:120` (darf leer sein), `integer:0` und `boolean:1` (Vorgabe),
 * `decimal:6,2`, `date`, `time`, `timestamp`, `uuid`, `text`, `json`, `enum:Klasse`, `ref:Ressource`.
 */
final readonly class Field
{
    private function __construct(public string $type, public bool $isNullable, public ?string $argument) {}

    public static function parse(string $spec): self
    {
        [$type, $argument] = [...explode(':', $spec, 2), null];

        return new self(rtrim($type, '?'), str_ends_with($type, '?'), $argument);
    }

    /**
     * @param  array<string, string>  $specs
     * @return array<string, self>
     */
    public static function parseAll(array $specs): array
    {
        return array_map(self::parse(...), $specs);
    }

    public function hasDefault(): bool
    {
        return in_array($this->type, ['integer', 'boolean'], true) && $this->argument !== null;
    }

    public function default(): int|bool|null
    {
        return match (true) {
            ! $this->hasDefault() => null,
            $this->type === 'boolean' => $this->argument === '1',
            default => (int) $this->argument,
        };
    }

    /** Darf beim Anlegen fehlen? */
    public function isOptional(): bool
    {
        return $this->isNullable || $this->hasDefault();
    }

    /** @return class-string<Selectable>|null */
    public function enum(): ?string
    {
        /** @var class-string<Selectable>|null $enum */
        $enum = $this->type === 'enum' ? $this->argument : null;

        return $enum;
    }

    /** Ressource, auf die das Feld verweist. */
    public function reference(): ?string
    {
        return $this->type === 'ref' ? $this->argument : null;
    }

    /** @return array{digits: int, scale: int} */
    public function precision(): array
    {
        [$digits, $scale] = array_map(intval(...), explode(',', (string) $this->argument));

        return ['digits' => $digits, 'scale' => $scale];
    }

    public function maximum(): float
    {
        ['digits' => $digits, 'scale' => $scale] = $this->precision();

        return 10 ** ($digits - $scale) - 1;
    }

    /** @return list<mixed> Regeln für die Prüfung der Eingabe */
    public function rules(): array
    {
        return [
            $this->isNullable ? 'nullable' : 'required',
            ...match ($this->type) {
                'string' => ['string', 'max:'.$this->argument],
                'text' => ['string', 'max:20000'],
                'integer' => ['integer', 'between:0,1000000'],
                'decimal' => ['numeric', 'between:0,'.$this->maximum(), 'decimal:0,'.$this->precision()['scale']],
                'boolean' => ['boolean'],
                'date' => ['date_format:Y-m-d'],
                'time' => ['date_format:H:i'],
                'uuid', 'ref' => ['uuid'],
                'enum' => [Rule::enum($this->enum() ?? Selectable::class)],
                'json' => ['array'],
                default => ['prohibited'],
            },
        ];
    }

    /** Wert aus der Datenbank für die Ausgabe: Dezimalzahlen als Zahl, Zeitpunkte in UTC (API A6). */
    public function output(mixed $value): mixed
    {
        return match (true) {
            $value === null => null,
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d\TH:i:s\Z'),
            $this->type === 'decimal' => (float) $value,
            $this->type === 'date' => substr((string) $value, 0, 10),
            default => $value,
        };
    }
}
