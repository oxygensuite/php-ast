<?php

namespace Tests\Unit;

use OxygenSuite\PhpAst\ContextProvider\ContextProvider;
use OxygenSuite\PhpAst\ContextProvider\CurrencyResolver;
use OxygenSuite\PhpAst\Formulas\FormulaEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\FormulaTestCase;

class CurrencyFormulaTest extends FormulaTestCase
{
    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function amounts(): array
    {
        return [
            'a whole number' => ['CURRENCY(value)', 4, '4.00'],
            'one decimal' => ['CURRENCY(value)', 1250.5, '1250.50'],
            'further decimals' => ['CURRENCY(value)', 0.12345, '0.12345'],
            'a calculation, without the noise of floats' => ['CURRENCY(value + 0.2)', 0.1, '0.30'],
            'a float PHP writes with an exponent' => ['CURRENCY(value)', 0.00001, '0.00001'],
            'a large float PHP writes with an exponent' => ['CURRENCY(value)', 1.0E+15, '1000000000000000.00'],
            'text with more digits than a float has' => ['CURRENCY(value)', '1234567890123456.789', '1234567890123456.789'],
            'text with an exponent' => ['CURRENCY(value)', '1e3', '1000.00'],
            'text with spaces around' => ['CURRENCY(value)', ' 5 ', '5.00'],
            'a negative number' => ['CURRENCY(value)', '-13.8', '-13.80'],
            'a negative zero' => ['CURRENCY(value)', -0.0, '0.00'],
            'rounded to the decimals given' => ['CURRENCY(value; 2)', '1234.567', '1234.57'],
            'padded to the decimals given' => ['CURRENCY(value; 5)', 1, '1.00000'],
            'no decimals' => ['CURRENCY(value; 0)', 2.5, '3'],
            'more decimals than it writes' => ['CURRENCY(value; 20)', 1.5, '1.5000000000'],
            'fewer decimals than none' => ['CURRENCY(value; -2)', 150, '150'],
            'decimals that are not a number' => ['CURRENCY(value; "x")', 1.234, '1.234'],
            'a missing value' => ['CURRENCY(value)', null, ''],
            'blank text' => ['CURRENCY(value)', ' ', ''],
            'text that is not a number' => ['CURRENCY(value)', '1.702,64', '1.702,64'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_it_writes_the_number_as_an_amount(string $formula, mixed $value, string $expected): void
    {
        $this->assertSame($expected, $this->evaluate($formula, ['value' => $value]));
    }

    public function test_it_rejects_a_list(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('CURRENCY() writes one number; SUM() adds up a list first');

        $this->evaluate('CURRENCY(lines)');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function resolved(): array
    {
        return [
            'a number, without decimals' => ['CURRENCY(1234.5)', '1234.5|NULL €'],
            'text, with every decimal it has' => ['CURRENCY("1234.500")', "'1234.500'|NULL €"],
            'the decimals, within bounds' => ['CURRENCY(1234.5; 20)', '1234.5|10 €'],
            'inside another function' => ['CONCAT("Total: "; CURRENCY(4))', 'Total: 4|NULL €'],
            'a missing value, which is not written' => ['CURRENCY(missing)', ''],
        ];
    }

    #[DataProvider('resolved')]
    public function test_a_currency_resolver_writes_the_amount(string $formula, string $expected): void
    {
        $evaluator = new FormulaEvaluator(new class implements ContextProvider, CurrencyResolver {
            public function getContextValue(string $key): mixed
            {
                return null;
            }

            public function resolveCurrency(int|float|string $value, ?int $decimals): string
            {
                return var_export($value, true) . '|' . var_export($decimals, true) . ' €';
            }
        });

        $this->assertSame($expected, $evaluator->evaluate($formula, []));
    }
}
