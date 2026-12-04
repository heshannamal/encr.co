<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Activities\ActivitySelection;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ActivitySelectionTest extends TestCase
{
    public function test_it_normalizes_legacy_csv_and_array_inputs(): void
    {
        self::assertSame([3, 7, 9], ActivitySelection::normalize(['3, 7', 9, '7']));
    }

    public function test_it_accepts_the_selection_limit(): void
    {
        self::assertSame(range(1, 500), ActivitySelection::normalize(range(1, 500)));
    }

    #[DataProvider('invalidSelections')]
    public function test_it_rejects_invalid_selections(mixed $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        ActivitySelection::normalize($input);
    }

    public static function invalidSelections(): array
    {
        return [
            'empty' => [[]],
            'scalar' => ['1,2'],
            'nested' => [[[1]]],
            'zero' => [[0]],
            'negative' => [[-1]],
            'decimal' => [['1.5']],
            'empty token' => [['1,']],
            'non-numeric' => [['abc']],
            'overflow' => [['2147483648']],
            'limit exceeded' => [range(1, 501)],
        ];
    }
}
