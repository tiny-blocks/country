<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Country\Models\ShippingZone;
use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Alpha3Code;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\CountryTimezones;
use TinyBlocks\Country\Exceptions\InvalidSubdivisionCode;
use TinyBlocks\Country\NumericCode;
use TinyBlocks\Country\Subdivision;
use TinyBlocks\Country\SubdivisionCategory;
use TinyBlocks\Country\Subdivisions;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Exceptions\InvalidTimezone;

final class MappedReadingTest extends TestCase
{
    public function testToObjectWhenCountriesAreReadThenTheyEqualTheOriginal(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And every country */
        $countries = Countries::all();

        /** @When the JSON of the countries is read */
        $rebuilt = $mapper->toObject(type: Countries::class, source: $mapper->toJson(source: $countries));

        /** @Then the rebuilt collection equals the original */
        self::assertTrue($countries->equals(other: $rebuilt));
    }

    public function testToObjectWhenSubdivisionsAreReadThenTheyEqualTheOriginal(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the states of a country, under the keys they had before the filter */
        $states = Country::from(code: Alpha2Code::BRAZIL)
            ->subdivisions()
            ->filter(static fn(Subdivision $subdivision): bool => $subdivision->category()->isState());

        /** @When the JSON of the states is read */
        $rebuilt = $mapper->toObject(type: Subdivisions::class, source: $mapper->toJson(source: $states));

        /** @Then the rebuilt collection equals the original */
        self::assertTrue($states->equals(other: $rebuilt));
    }

    #[DataProvider('unmappableSourcesDataProvider')]
    public function testToObjectWhenSourceDoesNotFitThenUnmappableSourceIsRaised(string $type, array $source): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an unmappable-source exception is raised */
        $this->expectException(UnmappableSource::class);

        /** @When the value is read */
        $mapper->toObject(type: $type, source: $source);
    }

    #[DataProvider('writtenValuesDataProvider')]
    public function testToObjectWhenSourceIsTheWrittenFormThenTheValueIsReadBack(array $written, object $value): void
    {
        /** @Given a strict mapper */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @When the written form is read and written again */
        $actual = $mapper->toArray(source: $mapper->toObject(type: $value::class, source: $written));

        /** @Then nothing is lost */
        self::assertSame($written, $actual);

        /** @And it is the form of the original value */
        self::assertSame($written, $mapper->toArray(source: $value));
    }

    public function testToObjectWhenEveryValueIsNestedThenTheWrittenFormIsReadBack(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a country */
        $andorra = Country::from(code: Alpha2Code::ANDORRA);

        /** @And the written form of a shipping zone carrying every value of the library */
        $written = $mapper->toJson(source: new ShippingZone(
            hub: Subdivision::fromString(code: 'BR-SP'),
            alpha2: Alpha2Code::BRAZIL,
            alpha3: Alpha3Code::BRAZIL,
            origin: $andorra,
            numeric: NumericCode::BRAZIL,
            regions: $andorra->subdivisions(),
            timezones: $andorra->timezones(),
            hubCategory: SubdivisionCategory::STATE,
            destinations: Countries::createFrom(elements: [$andorra])
        ));

        /** @When the shipping zone is read back */
        $zone = $mapper->toObject(type: ShippingZone::class, source: $written);

        /** @Then it is written the same */
        self::assertSame($written, $mapper->toJson(source: $zone));

        /** @And the elements of its collections are the values of the library */
        self::assertSame('Canillo', $zone->regions->first()?->name());
        self::assertSame('Andorra', $zone->destinations->first()?->name());
    }

    public function testToObjectWhenDefaultIsNotTheFirstTimezoneThenTheFirstOneIsUsed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a source whose default is a timezone of another country */
        $source = ['default' => 'Asia/Tokyo', 'timezones' => ['timezones' => ['Atlantic/Azores', 'Europe/Lisbon']]];

        /** @When the timezones are read */
        $timezones = $mapper->toObject(type: CountryTimezones::class, source: $source);

        /** @Then the default is the first of the list */
        self::assertSame('Atlantic/Azores', $timezones->default()->value);
    }

    #[DataProvider('refusedSourcesDataProvider')]
    public function testToObjectWhenTheFactoryRefusesTheValuesThenItsExceptionIsRaised(
        string $type,
        array $source,
        string $exception,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then the exception of the factory is raised */
        $this->expectException($exception);
        $this->expectExceptionMessage($message);

        /** @When the value is read */
        $mapper->toObject(type: $type, source: $source);
    }

    public static function writtenValuesDataProvider(): array
    {
        $andorra = Country::from(code: Alpha2Code::ANDORRA);

        return [
            'Country'            => [['AD'], $andorra],
            'Alpha-2 code'       => [['BR'], Alpha2Code::BRAZIL],
            'Alpha-3 code'       => [['BRA'], Alpha3Code::BRAZIL],
            'Numeric code'       => [['076'], NumericCode::BRAZIL],
            'Subdivision'        => [['BR-SP'], Subdivision::fromString(code: 'BR-SP')],
            'Category'           => [['State'], SubdivisionCategory::STATE],
            'Countries'          => [['AD'], Countries::createFrom(elements: [$andorra])],
            'Empty countries'    => [[], Countries::createFromEmpty()],
            'Subdivisions'       => [
                ['AD-02', 'AD-03', 'AD-04', 'AD-05', 'AD-06', 'AD-07', 'AD-08'],
                $andorra->subdivisions()
            ],
            'Empty subdivisions' => [[], Subdivisions::createFromEmpty()],
            'Many timezones'     => [
                [
                    'default'   => 'Atlantic/Azores',
                    'timezones' => ['timezones' => ['Atlantic/Azores', 'Atlantic/Madeira', 'Europe/Lisbon']]
                ],
                CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL)
            ],
            'No timezone'        => [
                ['default' => 'UTC', 'timezones' => ['timezones' => []]],
                CountryTimezones::fromAlpha2(alpha2: Alpha2Code::BOUVET_ISLAND)
            ]
        ];
    }

    public static function refusedSourcesDataProvider(): array
    {
        return [
            'Unknown country prefix'     => [
                Subdivision::class,
                ['QQ-Q'],
                InvalidSubdivisionCode::class,
                'Subdivision code <QQ-Q> is invalid.'
            ],
            'Unknown code by its name'   => [
                Subdivision::class,
                ['code' => 'BR-XX'],
                InvalidSubdivisionCode::class,
                'Subdivision code <BR-XX> is invalid.'
            ],
            'Code in lower case'         => [
                Subdivision::class,
                ['br-sp'],
                InvalidSubdivisionCode::class,
                'Subdivision code <br-sp> is invalid.'
            ],
            'Unknown code in a list'     => [
                Subdivisions::class,
                ['BR-SP', 'QQ-Q'],
                InvalidSubdivisionCode::class,
                'Subdivision code <QQ-Q> is invalid.'
            ],
            'Unknown nested code'        => [
                ShippingZone::class,
                ['hub' => 'QQ-Q'],
                InvalidSubdivisionCode::class,
                'Subdivision code <QQ-Q> is invalid.'
            ],
            'Unknown timezone in a list' => [
                CountryTimezones::class,
                ['default' => 'UTC', 'timezones' => ['timezones' => ['nope']]],
                InvalidTimezone::class,
                'nope'
            ]
        ];
    }

    public static function unmappableSourcesDataProvider(): array
    {
        return [
            'Unknown country'           => [Country::class, ['QQ']],
            'Unknown country in a list' => [Countries::class, ['BR', 'QQ']],
            'Empty subdivision'         => [Subdivision::class, []],
            'Default without timezones' => [CountryTimezones::class, ['default' => 'UTC']]
        ];
    }
}
