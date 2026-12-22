<?php

namespace Tests\Unit;

use OxygenSuite\PhpAst\Formulas\FormulaParser;
use OxygenSuite\PhpAst\Formulas\FormulaRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\FormulaTestCase;

class OperatorTest extends FormulaTestCase
{
    /**
     * @return array<string, array{string, mixed}>
     */
    public static function formulas(): array
    {
        return [
            'true is a value' => ['paid == true', true],
            'false is a value' => ['paid == false', false],
            'true alone' => ['true', true],
            'null is a value' => ['missing == null', true],
            'a name that starts as one' => ['true_value', 'kept'],
            'the rest of a division by a fraction' => ['5.5 % 0.5', 0],
            'the rest of a number with decimals' => ['10.5 % 3', 1],
            'from left to right' => ['10 - 4 - 3', 3],
            'multiplication before addition' => ['2 + 3 * 4', 14],
            'the default last' => ['missing ?? paid && false', false],
            'a chain of many operators' => [implode(' + ', array_fill(0, 200, '1')), 200],
            'a field of a record of each item' => ['SUM(parcels.*.box.weight)', 5.0],
            'items without the record' => ['COUNT(parcels.*.box.weight)', 2],
        ];
    }

    #[DataProvider('formulas')]
    public function test_it_evaluates(string $formula, mixed $expected): void
    {
        $this->assertSame($expected, $this->evaluate($formula, [
            'paid' => true,
            'true_value' => 'kept',
            'parcels' => [['rate' => 6.5, 'box' => ['weight' => 2]], ['rate' => 6, 'box' => ['weight' => 3]], ['rate' => 6.5]],
        ]));
    }

    public function test_group_keeps_decimal_keys_apart(): void
    {
        $groups = $this->evaluate('GROUP(parcels; "rate")', ['parcels' => [['rate' => 6.5], ['rate' => 6], ['rate' => 6.5]]]);

        $this->assertSame(['6.5' => 2, 6 => 1], array_map(count(...), $groups));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rejected(): array
    {
        return [
            'two lists added' => ['SUM(lines.*.quantity + lines.*.unit_price)', "'+' needs numbers, got a list or a record"],
            'a list multiplied' => ['lines.*.quantity * 2', "'*' needs numbers, got a list or a record"],
            'MAP of a record' => ['MAP(customer; name)', 'MAP() reads a list of records'],
            'FILTER of values' => ['FILTER(lines.*.quantity; quantity > 0)', 'FILTER() reads a list of records'],
        ];
    }

    #[DataProvider('rejected')]
    public function test_it_rejects(string $formula, string $message): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        $this->evaluate($formula, ['customer' => ['name' => 'ACME']]);
    }

    public function test_quotes_are_read_as_a_pair(): void
    {
        $this->assertSame('', FormulaParser::unquoteString('""'));
        $this->assertSame('"a\'', FormulaParser::unquoteString('"a\''));
        $this->assertSame('lines; code != ")"', FormulaRegistry::getHandler('FILTER(lines; code != ")")')[1]);
    }
}
