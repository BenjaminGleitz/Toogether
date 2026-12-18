<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\City;
use App\Factory\CityFactory;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\DataProvider;

final class CityTest extends EntityTestCase
{
    public function testValidCityHasNoViolations(): void
    {
        $city = $this->city('Lyon', 'FR');

        self::assertSame([], $this->violations($city));
    }

    public function testOneLetterCityNameIsAllowed(): void
    {
        // "Y" is a real commune in the Somme: no min length on City.name
        $city = $this->city('Y', 'FR');

        self::assertSame([], $this->violations($city));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'blank' => [''];
        yield 'too long' => [str_repeat('a', 51)];
    }

    #[DataProvider('invalidNames')]
    public function testInvalidNameIsRejected(string $name): void
    {
        $city = $this->city($name, 'FR');

        self::assertArrayHasKey('name', $this->violations($city));
    }

    public function testCityWithoutCountryCodeIsRejected(): void
    {
        $violations = $this->violations($this->city('Lyon', null));

        self::assertSame(['Cette valeur ne doit pas être vide.'], $violations['countryCode']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCountryCodes(): iterable
    {
        yield 'unknown code' => ['XX'];
        yield 'lowercase' => ['fr'];
        yield 'alpha-3' => ['FRA'];
        yield 'country name' => ['France'];
    }

    #[DataProvider('invalidCountryCodes')]
    public function testInvalidCountryCodeIsRejected(string $countryCode): void
    {
        $violations = $this->violations($this->city('Lyon', $countryCode));

        self::assertSame(["Ce pays n'est pas valide."], $violations['countryCode']);
    }

    public function testFactoryCreatesAValidCity(): void
    {
        $city = CityFactory::createOne();

        self::assertSame([], $this->violations($city));
    }

    public function testSameNameInSameCountryIsRejectedByValidation(): void
    {
        CityFactory::createOne(['name' => 'Valence', 'countryCode' => 'FR']);

        self::assertArrayHasKey('name', $this->violations($this->city('Valence', 'FR')));
    }

    public function testSameNameInAnotherCountryIsAllowed(): void
    {
        // "Paris" exists in France and in the United States (Texas)
        CityFactory::createOne(['name' => 'Paris', 'countryCode' => 'FR']);

        self::assertSame([], $this->violations($this->city('Paris', 'US')));
    }

    public function testSameNameInSameCountryIsRejectedByDatabase(): void
    {
        CityFactory::createOne(['name' => 'Valence', 'countryCode' => 'FR']);

        $this->expectException(UniqueConstraintViolationException::class);

        $em = $this->entityManager();
        $em->persist($this->city('Valence', 'FR'));
        $em->flush();
    }

    private function city(string $name, ?string $countryCode): City
    {
        return (new City())->setName($name)->setCountryCode($countryCode);
    }
}
