<?php

namespace Tests\Unit;

use OxygenSuite\PhpAst\ContextProvider\ContextProvider;
use OxygenSuite\PhpAst\ContextProvider\TranslationResolver;
use OxygenSuite\PhpAst\Formulas\FormulaEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\FormulaTestCase;

class TranslateFormulaTest extends FormulaTestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function texts(): array
    {
        return [
            'a value' => ['TRANSLATE(type)', '[Τιμολόγιο]'],
            'the text a formula chooses' => ['TRANSLATE(SWITCH(type; "Τιμολόγιο"; "Πώληση"; type))', '[Πώληση]'],
            'a missing value, which is not looked up' => ['TRANSLATE(missing)', ''],
        ];
    }

    #[DataProvider('texts')]
    public function test_the_resolver_translates_the_text(string $formula, string $expected): void
    {
        $evaluator = new FormulaEvaluator(new class implements ContextProvider, TranslationResolver {
            public function getContextValue(string $key): mixed
            {
                return $key === 'type' ? 'Τιμολόγιο' : null;
            }

            public function resolveTranslation(string $text): string
            {
                return "[{$text}]";
            }
        });

        $this->assertSame($expected, $evaluator->evaluate($formula, ['type' => 'Τιμολόγιο']));
    }

    public function test_it_rejects_a_list(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('TRANSLATE() translates one text, not a list or a record');

        $this->evaluate('TRANSLATE(lines)');
    }
}
