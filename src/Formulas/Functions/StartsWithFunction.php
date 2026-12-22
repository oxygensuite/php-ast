<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;
use RuntimeException;

#[FunctionDefinition(
    signature: 'STARTSWITH(text; prefix; …)',
    description: 'Whether the text starts with the prefix, or with one of several, in the same case; an empty prefix never matches.',
    example: 'STARTSWITH(header.currency; "EU")',
    minArguments: 2,
    maxArguments: null,
)]
readonly class StartsWithFunction implements Formula
{
    /**
     * @throws RuntimeException When an argument is a list or a record
     */
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): bool
    {
        if (array_any($arguments, fn(mixed $argument) => is_array($argument) || is_object($argument))) {
            throw new RuntimeException('STARTSWITH() reads text and numbers, not a list or a record');
        }

        $text = (string) array_shift($arguments);

        return array_any($arguments, fn(mixed $prefix) => (string) $prefix !== '' && str_starts_with($text, (string) $prefix));
    }
}
