<?php

use App\Services\VendorForm;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class VendorPriceTest extends CIUnitTestCase
{
    private function product(string $price): array
    {
        return [
            'name' => 'Keripik', 'category_id' => '1', 'description' => 'Uji', 'brand' => '', 'offer_price' => $price,
            'unit' => 'pak', 'supply_capacity' => '100', 'additional_info' => '', 'photo' => ['token' => 'uji'],
        ];
    }

    #[DataProvider('validPrices')]
    public function testPriceIsAcceptedAndStoredAsPlainNumber(string $typed, string $stored): void
    {
        $this->assertSame([], VendorForm::productErrors([$this->product($typed)], ['1'], 10));
        $this->assertSame($stored, VendorForm::productForStorage($this->product($typed))['offer_price']);
    }

    public static function validPrices(): array
    {
        return [
            ['12500', '12500'], ['12.500', '12500'], ['1.250.000', '1250000'], ['12.500,50', '12500.50'],
            ['12500,50', '12500.50'], ['12500.50', '12500.50'], ['12500.5', '12500.5'], ['500', '500'],
            ['9.999.999.999.999,99', '9999999999999.99'], ['9999999999999.99', '9999999999999.99'],
        ];
    }

    #[DataProvider('invalidPrices')]
    public function testUnclearPriceIsRejected(string $typed): void
    {
        $this->assertArrayHasKey('products.0.offer_price', VendorForm::productErrors([$this->product($typed)], ['1'], 10));
    }

    public static function invalidPrices(): array
    {
        return array_map(static fn (string $price): array => [$price], [
            '', '0', '0.000', '0.500', '12.50.000', '1.2500', '12,500', '12.500.50', '1,250,000', '-12.500', 'Rp 12.500',
            '12.500,505', '10.000.000.000.000', '99999999999999', "12.500\n1",
        ]);
    }
}
