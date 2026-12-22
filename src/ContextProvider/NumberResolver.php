<?php

namespace OxygenSuite\PhpAst\ContextProvider;

/**
 * Implemented by a ContextProvider that writes the numbers FIXED() gives as text, with its own decimal and thousands
 * separators for example. Without one they are written with a decimal point and no thousands separator.
 */
interface NumberResolver
{
    public function resolveNumber(int|float $value, int $decimals): string;
}
