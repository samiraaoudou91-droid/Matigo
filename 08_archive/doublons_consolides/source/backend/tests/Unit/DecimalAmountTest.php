<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DecimalAmountTest extends TestCase
{
    public function test_it_adds_decimal_values_without_float_arithmetic(): void
    {
        $result = DecimalAmount::fromInput('0.10')->plus(DecimalAmount::fromInput('0.20'));
        self::assertSame('0.30', $result->toDatabase());
    }

    public function test_it_subtracts_and_preserves_two_decimal_places(): void
    {
        $result = DecimalAmount::fromInput('10')->minus(DecimalAmount::fromInput('0.35'));
        self::assertSame('9.65', $result->toDatabase());
    }

    public function test_it_accepts_signed_database_aggregates(): void
    {
        self::assertSame('-1.25', DecimalAmount::fromDatabase('-1.25')->toDatabase());
    }

    public function test_it_rejects_more_than_two_decimals(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DecimalAmount::fromInput('1.234');
    }

    public function test_it_rejects_float_input(): void
    {
        $this->expectException(\TypeError::class);
        /** @phpstan-ignore-next-line */
        DecimalAmount::fromInput(1.25);
    }

    public function test_it_enforces_decimal_15_2_precision(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DecimalAmount::fromInput('10000000000000.00');
    }
}
