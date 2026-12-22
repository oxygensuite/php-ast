<?php

namespace Tests\Unit;

use OxygenSuite\PhpAst\ContextProvider\ContextProvider;
use OxygenSuite\PhpAst\ContextProvider\NumberResolver;
use OxygenSuite\PhpAst\Formulas\FormulaEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\FormulaTestCase;

class FixedFormulaTest extends FormulaTestCase
{
    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function numbers(): array
    {
        return [
            'padded with zeros' => ['FIXED(value; 5)', 1, '1.00000'],
            'rounded' => ['FIXED(value; 2)', 1234.567, '1234.57'],
            'two decimals by default' => ['FIXED(value)', '24', '24.00'],
            'no decimals' => ['FIXED(value; 0)', 2.5, '3'],
            'a negative number' => ['FIXED(value)', '-13.8', '-13.80'],
            'zero' => ['FIXED(value)', 0, '0.00'],
            'a missing value' => ['FIXED(value)', null, ''],
            'blank text' => ['FIXED(value)', ' ', ''],
            'text that is not a number' => ['FIXED(value)', '1.702,64', '1.702,64'],
            'more decimals than it writes' => ['FIXED(value; 20)', 1.5, '1.5000000000'],
            'decimals that are not a number' => ['FIXED(value; "x")', 1.5, '1.50'],
            'a negative number that rounds to zero' => ['FIXED(value)', -0.001, '0.00'],
            'fewer decimals than none' => ['FIXED(value; -2)', 150, '150'],
        ];
    }

    #[DataProvider('numbers')]
    public function test_it_writes_the_number_with_exactly_that_many_decimals(string $formula, mixed $value, string $expected): void
    {
        $this->assertSame($expected, $this->evaluate($formula, ['value' => $value]));
    }

    public function test_it_rejects_a_list(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('FIXED() writes one number; SUM() adds up a list first');

        $this->evaluate('FIXED(lines)');
    }

    public function test_a_number_resolver_writes_the_number(): void
    {
        $evaluator = new FormulaEvaluator(new class implements ContextProvider, NumberResolver {
            public function getContextValue(string $key): mixed
            {
                return null;
            }

            public function resolveNumber(int|float $value, int $decimals): string
            {
                return number_format($value, $decimals, ',', '.');
            }
        });

        $this->assertSame('1.234,50 €', $evaluator->evaluate('CONCAT(FIXED(1234.5); " €")', []));
    }
}
