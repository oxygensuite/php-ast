<?php

namespace OxygenSuite\PhpAst\ContextProvider;

/**
 * Implemented by a ContextProvider that writes the amounts CURRENCY() gives as text, with its own separators and currency
 * symbol for example. Without one they are written with a decimal point, no thousands separator and no symbol.
 */
interface CurrencyResolver
{
    /**
     * @param int|float|string $value The number; one that is text, as "1250.50", comes as that text, with every decimal
     *                                it has: an optional minus, digits and a decimal point
     * @param ?int $decimals The decimals to round to, or null for at least two and any further ones the number has
     */
    public function resolveCurrency(int|float|string $value, ?int $decimals): string;
}
