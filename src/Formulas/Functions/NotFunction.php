<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;

#[FunctionDefinition(
    signature: 'NOT(condition)',
    description: 'Whether the condition does not hold.',
    example: 'NOT(EMPTY(header.series))',
    minArguments: 1,
    maxArguments: 1,
)]
readonly class NotFunction implements Formula
{
    use TruthyTrait;

    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): bool
    {
        return ! $this->isTruthy($arguments[0] ?? null);
    }
}
