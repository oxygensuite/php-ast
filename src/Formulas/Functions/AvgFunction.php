<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;

#[FunctionDefinition(
    signature: 'AVG(values; …)',
    description: 'Average of an array, or of all arguments.',
    example: 'AVG(lines.*.unit_price)',
    minArguments: 1,
    maxArguments: null,
    listArgument: 0,
    listArgumentAlone: true,
)]
readonly class AvgFunction implements Formula
{
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): float
    {
        // If multiple arguments, calculate the average of all
        $sum = 0;
        $count = 0;
        foreach ($arguments as $arg) {
            if (is_array($arg)) {
                $sum += array_sum(array_map('floatval', $arg));
                $count += count($arg);
            } elseif (is_numeric($arg)) {
                $sum += $arg;
                $count++;
            }
        }

        return $count === 0 ? 0 : ($sum / $count);
    }
}
