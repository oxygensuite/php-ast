<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;
use RuntimeException;

#[FunctionDefinition(
    signature: 'ADDRESS(address)',
    description: 'An address on one line, "Street 1, 10551 City", without the parts it does not have; nothing for a missing one.',
    example: 'ADDRESS(customer.address)',
    minArguments: 1,
    maxArguments: 1,
)]
readonly class AddressFunction implements Formula
{
    use BlankTrait;

    /** The parts of an address, those of one group a space apart and the groups a comma */
    private const array GROUPS = [['street', 'building_number'], ['postal_code', 'city']];

    /**
     * @throws RuntimeException When the value is not an address: a text, such as its street, or a list
     */
    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): string
    {
        $address = $arguments[0] ?? null;

        if ($this->isBlank($address)) {
            return '';
        }

        if (! is_array($address) || array_is_list($address)) {
            throw new RuntimeException('ADDRESS() reads a whole address, such as customer.address, not one of its fields or a list');
        }

        $groups = array_map(
            fn(array $fields) => $this->joined(' ', array_map(fn(string $field) => $address[$field] ?? null, $fields)),
            self::GROUPS,
        );

        return $this->joined(', ', $groups);
    }

    private function joined(string $separator, array $parts): string
    {
        $present = array_filter($parts, fn(mixed $part) => is_scalar($part) && ! $this->isBlank($part));

        return implode($separator, array_map(fn(mixed $part) => trim((string) $part), $present));
    }
}
