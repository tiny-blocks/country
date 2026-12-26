<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use TinyBlocks\Country\Internal\CountryData;
use TinyBlocks\Country\Internal\FormerTimezoneNames;
use TinyBlocks\Country\Internal\SubdivisionData;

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
            'Country names'         => ['type' => CountryData::class],
            'Subdivisions'          => ['type' => SubdivisionData::class],
            'Former timezone names' => ['type' => FormerTimezoneNames::class]
        ];
    }
}
