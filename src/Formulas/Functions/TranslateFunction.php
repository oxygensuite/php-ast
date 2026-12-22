<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;
use RuntimeException;

#[FunctionDefinition(
    signature: 'TRANSLATE(text)',
    description: 'The text in the language printed in, or as it is without a translation: for a text the formula reads or chooses, as __(…) is for one it writes.',
    example: 'TRANSLATE(header.series)',
    minArguments: 1,
    maxArguments: 1,
)]
readonly class TranslateFunction implements Formula
{
    use BlankTrait;

    /**
     * @throws RuntimeException When the value is a list or a record
     */
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): string
    {
        $text = $arguments[0] ?? null;

        if (is_array($text) || is_object($text)) {
            throw new RuntimeException('TRANSLATE() translates one text, not a list or a record');
        }

        return $this->isBlank($text) ? '' : $evaluator->translation((string) $text);
    }
}
