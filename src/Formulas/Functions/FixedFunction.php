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
    use NumberTextTrait;

    private const int DEFAULT_DECIMALS = 2;

    /**
     * @throws RuntimeException When the value is a list or a record
     */
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): string
    {
        return $this->numberText(
            $arguments,
            'FIXED',
            fn(int|float|string $value, ?int $decimals) => $evaluator->numberText($value + 0, $decimals ?? self::DEFAULT_DECIMALS),
        );
    }
}
