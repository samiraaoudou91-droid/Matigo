<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\ValueObjects;

use InvalidArgumentException;

/** Decimal exact à deux décimales, compatible avec DECIMAL(15,2). */
final class DecimalAmount
{
    private const MAX_MINOR_UNITS = 999_999_999_999_999;

    private function __construct(private readonly int $minorUnits)
    {
        if (abs($minorUnits) > self::MAX_MINOR_UNITS) {
            throw new InvalidArgumentException('La valeur dépasse la précision DECIMAL(15,2).');
        }
    }

    public static function fromInput(string|int $value): self
    {
        return self::parse((string) $value, false);
    }

    public static function fromDatabase(string|int|null $value): self
    {
        return self::parse((string) ($value ?? '0'), true);
    }

    private static function parse(string $value, bool $allowNegative): self
    {
        $value = trim($value);
        $pattern = $allowNegative
            ? '/\A-?[0-9]+(?:\.[0-9]{1,2})?\z/D'
            : '/\A[0-9]+(?:\.[0-9]{1,2})?\z/D';

        if (!preg_match($pattern, $value)) {
            throw new InvalidArgumentException('Format décimal invalide (maximum 2 décimales).');
        }

        $negative = str_starts_with($value, '-');
        $unsigned = $negative ? substr($value, 1) : $value;
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        if (strlen($whole) > 13) {
            throw new InvalidArgumentException('La valeur dépasse la précision DECIMAL(15,2).');
        }
        $minor = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        return new self($negative ? -$minor : $minor);
    }

    public function plus(self $other): self
    {
        $result = $this->minorUnits + $other->minorUnits;
        if (!is_int($result)) {
            throw new InvalidArgumentException('Dépassement de capacité pendant le calcul décimal.');
        }
        return new self($result);
    }

    public function minus(self $other): self
    {
        $result = $this->minorUnits - $other->minorUnits;
        if (!is_int($result)) {
            throw new InvalidArgumentException('Dépassement de capacité pendant le calcul décimal.');
        }
        return new self($result);
    }

    public function isPositive(): bool { return $this->minorUnits > 0; }
    public function isNegative(): bool { return $this->minorUnits < 0; }
    public function isGreaterThan(self $other): bool { return $this->minorUnits > $other->minorUnits; }
    public function equals(self $other): bool { return $this->minorUnits === $other->minorUnits; }

    public function toDatabase(): string
    {
        $negative = $this->minorUnits < 0;
        $absolute = abs($this->minorUnits);
        return ($negative ? '-' : '').intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
