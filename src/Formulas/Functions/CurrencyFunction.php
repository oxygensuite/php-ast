<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;
use RuntimeException;

#[FunctionDefinition(
    signature: 'CURRENCY(number; decimals?)',
    description: 'The number as text, written as an amount with the separators and currency symbol amounts print with: at least 2 decimals and any further ones it has, or rounded to exactly the decimals given (at most 10); a missing value gives nothing and a text that is not a number stays as it is. For the last step only: calculate first.',
    example: 'CURRENCY(summary.total_net_amount)',
    minArguments: 1,
    maxArguments: 2,
)]
readonly class CurrencyFunction implements Formula
{
    use NumberTextTrait;

    /**
     * @throws RuntimeException When the value is a list or a record
     */
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): string
    {
        return $this->numberText(
            $arguments,
            'CURRENCY',
            fn(int|float|string $value, ?int $decimals) => $evaluator->currencyText($this->plainNumber($value), $decimals),
        );
    }

    /**
     * A text of plain digits, as "1250.50", as it is, so it keeps every decimal; one written otherwise, as "1e3" or
     * " 5", as the number it is
     */
    private function plainNumber(int|float|string $value): int|float|string
    {
        return is_string($value) && ! preg_match('/^-?\d+(\.\d+)?$/D', $value) ? $value + 0 : $value;
    }
}
