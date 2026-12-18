<?php

declare(strict_types=1);

namespace App\Factory;

use App\Entity\City;
use Symfony\Component\Intl\Countries;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<City>
 */
final class CityFactory extends PersistentObjectFactory
{
    #[\Override]
    public static function class(): string
    {
        return City::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'name' => mb_substr(self::faker()->unique()->city(), 0, 50),
            // Picked from Intl (not Faker's own list) so that it always passes #[Assert\Country]
            'countryCode' => self::faker()->randomElement(Countries::getCountryCodes()),
        ];
    }
}
