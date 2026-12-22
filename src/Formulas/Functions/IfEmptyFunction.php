<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;

#[FunctionDefinition(
    signature: 'IFEMPTY(value; default; …)',
    description: 'The first of the values that is not missing, blank text or an empty list; unlike ?:, zero counts as a value.',
    example: 'IFEMPTY(customer.name; "-")',
    minArguments: 2,
    maxArguments: null,
)]
readonly class IfEmptyFunction implements Formula
{
    use BlankTrait;

    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): float|int|string|bool|array|null
    {
        return array_find($arguments, fn(mixed $value) => ! $this->isBlank($value));
    }
}
