<?php

namespace OxygenSuite\PhpAst\ContextProvider;

/**
 * Implemented by a ContextProvider that rewrites the text a formula writes in quotes, such as "Total", when the formula
 * is evaluated: to translate it, for example. The text it gives is a value, never read as part of the formula. It gets
 * every text in quotes, the field names of PLUCK(), GROUP(), VALUE() and a wildcard path too, so it must leave those as
 * they are.
 */
interface TextResolver
{
    /**
     * @param string $text The text as the formula writes it in quotes, its escapes read
     */
    public function resolveText(string $text): string;
}
