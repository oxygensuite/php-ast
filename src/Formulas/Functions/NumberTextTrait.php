<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use Closure;
use RuntimeException;

trait NumberTextTrait
{
    use BlankTrait;

    private const int MAX_DECIMALS = 10;

    /**
     * The first argument as $write writes it when it is a number, "" when it is missing, or the text it is
     *
     * @param array $arguments The number, then the decimals to write it with, if given
     * @param Closure(int|float|string, ?int): string $write Gets the number, as text when it is given as text, and the
     *                                                       decimals within bounds, or null when the call gives none
     *
     * @throws RuntimeException When the value is a list or a record
     */
    private function numberText(array $arguments, string $function, Closure $write): string
    {
        $value = $arguments[0] ?? null;

        if (is_array($value) || is_object($value)) {
            throw new RuntimeException("{$function}() writes one number; SUM() adds up a list first");
        }

        if ($this->isBlank($value)) {
            return '';
        }

        if (! is_numeric($value)) {
            return (string) $value;
        }

        $decimals = $arguments[1] ?? null;

        return $write($value, is_numeric($decimals) ? max(0, min(self::MAX_DECIMALS, (int) $decimals)) : null);
    }
}
