<?php

namespace Tests\Unit;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\ContextProvider\ContextProvider;
use OxygenSuite\PhpAst\ContextProvider\TextResolver;
use Tests\TestCase;

class TextResolverTest extends TestCase
{
    public function test_a_text_resolver_rewrites_the_quoted_texts_its_escapes_read_and_never_the_numbers(): void
    {
        $evaluator = new ASTEvaluator($this->resolver(['Say "hi" ' => 'Πες "γεια" ', 'No.' => 'Α/Α ']));

        $this->assertSame('Πες "γεια" 3', $evaluator->evaluate('CONCAT("Say \"hi\" "; 3)', []));
        $this->assertSame('Α/Α 5', $evaluator->evaluate("CONCAT('No.'; 2 + 3)", []));
    }

    public function test_the_text_a_resolver_gives_is_a_value_never_read_as_part_of_the_formula(): void
    {
        $evaluator = new ASTEvaluator($this->resolver(['Code' => 'C:\\"; series; "\\']));

        $this->assertSame('C:\\"; series; "\\ ΔΛΤ', $evaluator->evaluate('CONCAT("Code"; " "; series)', ['series' => 'ΔΛΤ']));
    }

    public function test_a_parsed_formula_gives_each_evaluation_the_texts_the_resolver_gives_then(): void
    {
        $resolver = $this->resolver(['Total' => 'Σύνολο']);
        $evaluator = new ASTEvaluator($resolver);
        $evaluator->evaluate('IF(amount > 0; "Total"; "")', ['amount' => 1]);
        $resolver->texts = ['Total' => 'Total amount'];

        $this->assertSame('Total amount', $evaluator->evaluate('IF(amount > 0; "Total"; "")', ['amount' => 1]));
    }

    /**
     * @param array<string, string> $texts Each text's rewrite; any other is given back as it is
     */
    private function resolver(array $texts): ContextProvider&TextResolver
    {
        return new class ($texts) implements ContextProvider, TextResolver {
            /**
             * @param array<string, string> $texts
             */
            public function __construct(public array $texts) {}

            public function getContextValue(string $key): mixed
            {
                return null;
            }

            public function resolveText(string $text): string
            {
                return $this->texts[$text] ?? $text;
            }
        };
    }
}
