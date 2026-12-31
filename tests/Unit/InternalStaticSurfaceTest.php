<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use TinyBlocks\Country\Internal\CommonCountryNames;
use TinyBlocks\Country\Internal\CountryCodes;
use TinyBlocks\Country\Internal\CountryNames;
use TinyBlocks\Country\Internal\FormerTimezoneNames;
use TinyBlocks\Country\Internal\SubdivisionCatalog;
use TinyBlocks\Country\Internal\SubdivisionParents;

final class InternalStaticSurfaceTest extends TestCase
{
    #[DataProvider('staticSurfaceDataProvider')]
    public function testConstructorThenCannotBeReachedThroughAnyPublicPath(string $type): void
    {
        /** @Given a surface that only has static methods */
        $surface = new ReflectionClass($type);

        /** @When its constructor is invoked by reflection, the only way to reach it at all */
        $surface->getConstructor()?->invoke($surface->newInstanceWithoutConstructor());

        /** @Then it is private, so no public path can do the same */
        self::assertTrue($surface->getConstructor()?->isPrivate());
    }

    public static function staticSurfaceDataProvider(): array
    {
        return [
            'Country names'         => ['type' => CountryNames::class],
            'Country codes'         => ['type' => CountryCodes::class],
            'Subdivisions'          => ['type' => SubdivisionCatalog::class],
            'Subdivision parents'   => ['type' => SubdivisionParents::class],
            'Common country names'  => ['type' => CommonCountryNames::class],
            'Former timezone names' => ['type' => FormerTimezoneNames::class]
        ];
    }
}
