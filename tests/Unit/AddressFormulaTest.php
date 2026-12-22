<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\FormulaTestCase;

class AddressFormulaTest extends FormulaTestCase
{
    /**
     * @return array<string, array{array<string, ?string>|string|null, string}>
     */
    public static function addresses(): array
    {
        return [
            'whole' => [['street' => 'Ερμού', 'building_number' => '1', 'postal_code' => '10551', 'city' => 'Αθήνα', 'country_name' => 'Ελλάδα'], 'Ερμού 1, 10551 Αθήνα'],
            'without a number and a postal code' => [['street' => 'Ερμού', 'building_number' => '', 'postal_code' => null, 'city' => 'Αθήνα'], 'Ερμού, Αθήνα'],
            'a city alone' => [['city' => 'Αθήνα'], 'Αθήνα'],
            'a building number of zero' => [['street' => 'Ερμού', 'building_number' => '0'], 'Ερμού 0'],
            'empty' => [[], ''],
            'missing' => [null, ''],
            'blank text in its place' => [' ', ''],
            'parts with spaces around them' => [['street' => ' Ερμού ', 'city' => ' Αθήνα '], 'Ερμού, Αθήνα'],
        ];
    }

    #[DataProvider('addresses')]
    public function test_it_writes_the_parts_the_address_has_on_one_line(array|string|null $address, string $expected): void
    {
        $this->assertSame($expected, $this->evaluate('ADDRESS(customer.address)', ['customer' => ['address' => $address]]));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function notAddresses(): array
    {
        return ['a field of one' => ['Ερμού'], 'a list' => [['Ερμού', '1']]];
    }

    #[DataProvider('notAddresses')]
    public function test_it_rejects_what_is_not_an_address(mixed $value): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADDRESS() reads a whole address');

        $this->evaluate('ADDRESS(value)', ['value' => $value]);
    }
}
