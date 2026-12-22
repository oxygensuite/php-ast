<?php

namespace OxygenSuite\PhpAst\ContextProvider;

/**
 * Implemented by a ContextProvider that translates the texts TRANSLATE() is given. Without one they stay as they are.
 */
interface TranslationResolver
{
    /**
     * @return string The translation, or the text itself when it has none
     */
    public function resolveTranslation(string $text): string;
}
