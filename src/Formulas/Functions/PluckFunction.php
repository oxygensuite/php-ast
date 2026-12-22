<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;

/**
 * Single Responsibility: Extract column from an array of arrays/objects
 *
 * Usage: PLUCK(lines; "quantity") - column name must be quoted
 */
#[FunctionDefinition(
    signature: 'PLUCK(array; "field")',
    description: 'Column of an array of objects; the field name must be quoted. Same as array.*.field.',
    example: 'PLUCK(lines; "quantity")',
    minArguments: 2,
    maxArguments: 2,
    listArgument: 0,
)]
readonly class PluckFunction implements Formula
{
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): array
    {
        [$source, $columnKey] = $arguments;

        if (!is_array($source)) {
            return [];
        }

        // columnKey should be a string literal (quoted in the formula)
        if (!is_string($columnKey) && !is_int($columnKey)) {
            return [];
        }

        if (! is_string($columnKey) || ! str_contains($columnKey, '.')) {
            return array_column($source, $columnKey);
        }

        // A field of a record of the item, as "extra_fields.size" of lines.*.extra_fields.size
        $values = [];
        foreach ($source as $item) {
            foreach (explode('.', $columnKey) as $part) {
                if (! is_array($item) || ! array_key_exists($part, $item)) {
                    continue 2;
                }
                $item = $item[$part];
            }
            $values[] = $item;
        }

        return $values;
    }
}
