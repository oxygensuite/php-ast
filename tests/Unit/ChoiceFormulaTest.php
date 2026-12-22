<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\FormulaTestCase;

class ChoiceFormulaTest extends FormulaTestCase
{
    /**
     * @return array<string, array{string, array<string, mixed>, mixed}>
     */
    public static function formulas(): array
    {
        $title = 'SWITCH(series; "ΑΠΥ"; "Receipt"; "ΤΠΥ"; "Invoice"; "ΑΠΥ"; "Never"; type)';

        return [
            'NOT of a condition that holds' => ['NOT(IN(type; "1.2"; "1.3"))', ['type' => '1.3'], false],
            'NOT of one that does not' => ['NOT(IN(type; "1.2"; "1.3"))', ['type' => '1.1'], true],
            'NOT of a missing value' => ['NOT(missing)', [], true],
            '== compares texts exactly' => ['type == "1.10"', ['type' => '1.1'], false],
            '!= compares texts exactly' => ['type != "1.10"', ['type' => '1.1'], true],
            '= compares texts exactly' => ['type = "1.10"', ['type' => '1.1'], false],
            'SWITCH reads a missing value as zero, as == does' => ['SWITCH(missing; 0; "none"; "some")', [], 'none'],
            'IN reads a missing value as zero, as == does' => ['IN(missing; 0)', [], true],
            '== reads a number written as text' => ['type == 1.1', ['type' => '1.10'], true],
            'TRANSLATE without a resolver' => ['TRANSLATE(type)', ['type' => 'Τιμολόγιο'], 'Τιμολόγιο'],
            'IFEMPTY keeps a value' => ['IFEMPTY(size; "-")', ['size' => 'XL'], 'XL'],
            'IFEMPTY keeps zero' => ['IFEMPTY(size; "-")', ['size' => '0'], '0'],
            'IFEMPTY replaces blank text' => ['IFEMPTY(size; "-")', ['size' => ' '], '-'],
            'IFEMPTY gives the first value there is' => ['IFEMPTY(missing; size; "-")', ['size' => 'XL'], 'XL'],
            'IFEMPTY of nothing at all' => ['IFEMPTY(missing; missing)', [], null],
            'SWITCH gives the first case the value is' => [$title, ['series' => 'ΑΠΥ', 'type' => 'Other'], 'Receipt'],
            'SWITCH gives a later case' => [$title, ['series' => 'ΤΠΥ', 'type' => 'Other'], 'Invoice'],
            'SWITCH gives the default when none matches' => [$title, ['series' => 'Χ', 'type' => 'Other'], 'Other'],
            'SWITCH gives nothing without a default' => ['SWITCH(series; "ΑΠΥ"; "Receipt")', ['series' => 'Χ'], null],
            'SWITCH gives nothing for a missing value' => ['SWITCH(missing; "ΑΠΥ"; "Receipt")', [], null],
            'SWITCH gives a number as it is' => ['SWITCH(rate; 24; 1.24; 0)', ['rate' => '24'], 1.24],
            'SWITCH never reads one code as another' => ['SWITCH(code; "1.1"; "a"; "1.10"; "b")', ['code' => '1.10'], 'b'],
            'IN finds an option' => ['IN(type; "1.2"; "1.3")', ['type' => '1.3'], true],
            'IN finds none' => ['IN(type; "1.2"; "1.3")', ['type' => '1.1'], false],
            'IN matches codes exactly' => ['IN(type; "1.10"; "01.1")', ['type' => '1.1'], false],
            'IN reads a number written as text' => ['IN(quantity; 1; 2)', ['quantity' => '2'], true],
            'IN looks into a list' => ['IN("b"; codes)', ['codes' => ['a', 'b']], true],
            'IN of an empty list' => ['IN("b"; codes)', ['codes' => []], false],
            'STARTSWITH matches' => ['STARTSWITH(type; "11.")', ['type' => '11.2'], true],
            'STARTSWITH matches one of several' => ['STARTSWITH(series; "ΑΠ"; "ΤΠ")', ['series' => 'ΤΠΥ'], true],
            'STARTSWITH does not match inside' => ['STARTSWITH(type; "11.")', ['type' => '1.11.'], false],
            'STARTSWITH of a missing value' => ['STARTSWITH(missing; "11.")', [], false],
            'STARTSWITH with a missing prefix' => ['STARTSWITH(type; missing)', ['type' => '11.2'], false],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('formulas')]
    public function test_it_chooses_by_the_value(string $formula, array $data, mixed $expected): void
    {
        $this->assertSame($expected, $this->evaluate($formula, $data));
    }

    public function test_startswith_rejects_a_list(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('STARTSWITH() reads text and numbers, not a list or a record');

        $this->evaluate('STARTSWITH(lines; "a")');
    }
}
