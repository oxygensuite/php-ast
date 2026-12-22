<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\ASTFormula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;
use RuntimeException;

/**
 * Applies an expression to each item in an array
 */
#[FunctionDefinition(
    signature: 'MAP(array; expression)',
    description: 'Evaluates the expression per item; use the item\'s short field names.',
    example: 'SUM(MAP(lines; quantity * unit_price))',
    minArguments: 2,
    maxArguments: 2,
    itemArgument: 1,
    listArgument: 0,
    keepsKeys: true,
)]
readonly class MapFunction implements ASTFormula
{
    public function execute(array $astNodes, array $data, ASTEvaluator $evaluator): array
    {
        [$itemsNode, $callbackNode] = $astNodes;

        $items = $itemsNode->accept($evaluator, $data);

        if (!is_array($items) || empty($items)) {
            return [];
        }

        if (array_any($items, static fn(mixed $item): bool => ! is_array($item))) {
            throw new RuntimeException('MAP() reads a list of records, such as lines, not a list of values or one record');
        }

        $path = $evaluator->listPath($itemsNode);

        return array_map(
            fn($item) => $evaluator->evaluateItem($callbackNode, $item, $path),
            $items,
        );
    }
}
