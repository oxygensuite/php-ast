<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;
use RuntimeException;

#[FunctionDefinition(
    signature: 'FIXED(number; decimals?)',
    description: 'The number as text, rounded to exactly that many decimals (default 2, at most 10), with the separators numbers print with; a missing value gives nothing and a text that is not a number stays as it is. For the last step only: calculate first.',
    example: 'FIXED(summary.total_net_amount; 5)',
    minArguments: 1,
    maxArguments: 2,
)]
readonly class FixedFunction implements Formula
{
    use BlankTrait;

    private const int DEFAULT_DECIMALS = 2;
    private const int MAX_DECIMALS = 10;

    /**
     * @throws RuntimeException When the value is a list or a record
     */
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): string
    {
        $value = $arguments[0] ?? null;

        if (is_array($value) || is_object($value)) {
            throw new RuntimeException('FIXED() writes one number; SUM() adds up a list first');
        }

        if ($this->isBlank($value)) {
            return '';
        }

        if (! is_numeric($value)) {
            return (string) $value;
        }

        $decimals = is_numeric($arguments[1] ?? null) ? (int) $arguments[1] : self::DEFAULT_DECIMALS;

        return $evaluator->numberText($value + 0, max(0, min(self::MAX_DECIMALS, $decimals)));
    }
}
