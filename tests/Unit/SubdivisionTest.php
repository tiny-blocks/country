<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Country\Models\CountryWithCallingCode;
use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\Exceptions\InvalidSubdivisionCode;
use TinyBlocks\Country\Subdivision;
use TinyBlocks\Country\SubdivisionCategory;

final class SubdivisionTest extends TestCase
{
    public function testCodeReturnsIsoCode(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When reading its code */
        $code = $subdivision->code();

        /** @Then it is the ISO 3166-2 code */
        self::assertSame('BR-SP', $code);
    }

    public function testResolvesAndorraParish(): void
    {
        /** @Given the code of an Andorran parish */
        $code = 'AD-02';

        /** @When creating the subdivision from it */
        $subdivision = Subdivision::fromString(code: $code);

        /** @Then it exposes the parish name */
        self::assertSame('Canillo', $subdivision->name());

        /** @And it exposes the parish category */
        self::assertSame(SubdivisionCategory::PARISH, $subdivision->category());
    }

    public function testNameReturnsOfficialName(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When reading its name */
        $name = $subdivision->name();

        /** @Then it is the ISO 3166-2 name */
        self::assertSame('São Paulo', $name);
    }

    public function testCategoryReturnsTheCategory(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When reading its category */
        $category = $subdivision->category();

        /** @Then it is the state category */
        self::assertSame(SubdivisionCategory::STATE, $category);
    }

    public function testCountryIsDerivedFromCodePrefix(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When reading its country */
        $country = $subdivision->country();

        /** @Then it is the country named by the code prefix */
        self::assertSame(Alpha2Code::BRAZIL, $country->alpha2());
    }

    public function testCountryCodeIsDerivedFromCodePrefix(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When reading its country code */
        $countryCode = $subdivision->countryCode();

        /** @Then it is the Alpha-2 code named by the code prefix */
        self::assertSame(Alpha2Code::BRAZIL, $countryCode);
    }

    #[DataProvider('noteDataProvider')]
    public function testNameWhenIsoAddsANoteThenNoteIsLeftOut(string $code, string $expectedName): void
    {
        /** @Given a subdivision whose name ISO publishes with a note */
        $subdivision = Subdivision::fromString(code: $code);

        /** @When reading its name */
        $name = $subdivision->name();

        /** @Then it is the name alone */
        self::assertSame($expectedName, $name);
    }

    #[DataProvider('parentDataProvider')]
    public function testParentWhenPublishedThenIsTheLevelAbove(string $code, string $expectedParent): void
    {
        /** @Given a subdivision that is part of another one */
        $subdivision = Subdivision::fromString(code: $code);

        /** @When reading its parent */
        $parent = $subdivision->parent();

        /** @Then it is the subdivision directly above */
        self::assertSame($expectedParent, $parent?->code());
    }

    #[DataProvider('categoryDataProvider')]
    public function testCategoryWhenCodeIsKnownThenIsTheIsoType(string $code, SubdivisionCategory $expected): void
    {
        /** @Given a subdivision for a known code */
        $subdivision = Subdivision::fromString(code: $code);

        /** @When reading its category */
        $category = $subdivision->category();

        /** @Then it is the type ISO publishes for that code */
        self::assertSame($expected, $category);
    }

    public function testTryFromStringWhenUnknownThenReturnsNull(): void
    {
        /** @Given an unknown subdivision code */
        $code = 'BR-XX';

        /** @When trying to create a subdivision from it */
        $subdivision = Subdivision::tryFromString(code: $code);

        /** @Then null is returned */
        self::assertNull($subdivision);
    }

    public function testBelongsToWhenOwningCountryThenReturnsTrue(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When testing ownership against its owning country */
        $belongsToBrazil = $subdivision->belongsTo(country: Country::fromString(code: 'BR'));

        /** @Then it belongs to that country */
        self::assertTrue($belongsToBrazil);
    }

    public function testFromStringWhenKnownThenCreatesSubdivision(): void
    {
        /** @Given a known ISO 3166-2 code */
        $code = 'BR-SP';

        /** @When creating a subdivision from it */
        $subdivision = Subdivision::fromString(code: $code);

        /** @Then the subdivision exposes the code */
        self::assertSame('BR-SP', $subdivision->code());
    }

    public function testEqualsWhenSameCodeThenSubdivisionsAreEqual(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @And another subdivision for the same code */
        $other = Subdivision::fromString(code: 'BR-SP');

        /** @When comparing them */
        $areEqual = $subdivision->equals(other: $other);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testJsonEncodeWhenSubdivisionThenWritesItsCode(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When encoding it as JSON */
        $json = json_encode($subdivision);

        /** @Then it is the ISO 3166-2 code */
        self::assertSame('"BR-SP"', $json);

        /** @And toJson gives the same text */
        self::assertSame($json, $subdivision->toJson());
    }

    #[DataProvider('incompleteCodeDataProvider')]
    public function testTryFromStringWhenIncompleteThenReturnsNull(string $code): void
    {
        /** @Given a text that is only part of a subdivision code */

        /** @When trying to create a subdivision from it */
        $subdivision = Subdivision::tryFromString(code: $code);

        /** @Then null is returned */
        self::assertNull($subdivision);
    }

    public function testTryFromStringWhenKnownThenReturnsSubdivision(): void
    {
        /** @Given a known ISO 3166-2 code */
        $code = 'BR-SP';

        /** @When trying to create a subdivision from it */
        $subdivision = Subdivision::tryFromString(code: $code);

        /** @Then a subdivision is returned */
        self::assertInstanceOf(Subdivision::class, $subdivision);
    }

    public function testBelongsToWhenDifferentCountryThenReturnsFalse(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When testing ownership against a different country */
        $belongsToUnitedStates = $subdivision->belongsTo(country: Country::fromString(code: 'US'));

        /** @Then it does not belong to that country */
        self::assertFalse($belongsToUnitedStates);
    }

    public function testEqualsWhenDifferentCodeThenSubdivisionsDiffer(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @And another subdivision for a different code */
        $other = Subdivision::fromString(code: 'BR-RJ');

        /** @When comparing them */
        $areEqual = $subdivision->equals(other: $other);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    #[DataProvider('firstLevelDataProvider')]
    public function testParentWhenDirectlyUnderTheCountryThenReturnsNull(string $code): void
    {
        /** @Given a subdivision of the first level */
        $subdivision = Subdivision::fromString(code: $code);

        /** @When reading its parent */
        $parent = $subdivision->parent();

        /** @Then there is none */
        self::assertNull($parent);
    }

    public function testNameWhenEverySubdivisionIsReadThenNoneCarriesANote(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When counting the subdivisions whose name has a mark of a note */
        $total = $countries->reduce(
            accumulator: static fn(int $carry, Country $country): int => ($carry + $country
                ->subdivisions()
                ->filter(static fn(Subdivision $subdivision): bool => preg_match(
                    '/[\[\]*†]|\(EH/u',
                    $subdivision->name()
                ) === 1)
                ->count()),
            initial: 0
        );

        /** @Then there is none */
        self::assertSame(0, $total);
    }

    public function testBelongsToWhenOwningCountryIsExtendedThenReturnsTrue(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When testing ownership against its owning country, created from a class that extends Country */
        $belongsToBrazil = $subdivision->belongsTo(country: CountryWithCallingCode::fromString(code: 'BR'));

        /** @Then it belongs to that country */
        self::assertTrue($belongsToBrazil);
    }

    #[DataProvider('unprintableCodeDataProvider')]
    public function testFromStringWhenCodeIsUnprintableThenMessageEscapesIt(string $code, string $expected): void
    {
        /** @Given a text with bytes that are not printable ASCII */

        /** @Then an InvalidSubdivisionCode exception is thrown */
        $this->expectException(InvalidSubdivisionCode::class);

        /** @And the message shows each of those bytes as an escape */
        $this->expectExceptionMessage($expected);

        /** @When creating a subdivision from the text */
        Subdivision::fromString(code: $code);
    }

    #[DataProvider('officialNameDataProvider')]
    public function testNameWhenPublishedInManyFormsThenIsTheOneOfItsCountry(string $code, string $expectedName): void
    {
        /** @Given a subdivision whose name ISO publishes in more than one language or romanization */
        $subdivision = Subdivision::fromString(code: $code);

        /** @When reading its name */
        $name = $subdivision->name();

        /** @Then it is in the form that the other names of the country have */
        self::assertSame($expectedName, $name);
    }

    public function testParentWhenFollowedFromEverySubdivisionThenHasNoCycle(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When counting the subdivisions that still have a parent after the two levels that ISO publishes */
        $total = $countries->reduce(
            accumulator: static fn(int $carry, Country $country): int => ($carry + $country
                ->subdivisions()
                ->filter(static fn(Subdivision $subdivision): bool => $subdivision
                    ->parent()
                    ?->parent()
                    ?->parent() instanceof Subdivision)
                ->count()),
            initial: 0
        );

        /** @Then there is none */
        self::assertSame(0, $total);
    }

    public function testFromStringWhenUnknownThenThrowsInvalidSubdivisionCode(): void
    {
        /** @Given an unknown subdivision code */
        $code = 'ZZ-99';

        /** @And a template describing the expected error message */
        $template = 'Subdivision code <%s> is invalid.';

        /** @Then an InvalidSubdivisionCode exception is thrown */
        $this->expectException(InvalidSubdivisionCode::class);

        /** @And the message identifies the invalid input */
        $this->expectExceptionMessage(sprintf($template, $code));

        /** @When creating a subdivision from the invalid code */
        Subdivision::fromString(code: $code);
    }

    public function testNamesWhenSubdivisionsAreFilteredThenAreUnderTheirCodes(): void
    {
        /** @Given the subdivisions of a country */
        $subdivisions = Country::from(code: Alpha2Code::PORTUGAL)->subdivisions();

        /** @And the filter that keeps the ones that are not districts */
        $isNotDistrict = static fn(Subdivision $subdivision): bool => !$subdivision->category()->isDistrict();

        /** @When reading the names of the ones that are left */
        $names = $subdivisions->filter($isNotDistrict)->names();

        /** @Then each name is under its ISO 3166-2 code, in the order of the collection */
        self::assertSame(['PT-20' => 'Região Autónoma dos Açores', 'PT-30' => 'Região Autónoma da Madeira'], $names);
    }

    public function testParentWhenEverySubdivisionIsReadThenIsOfTheSameCountry(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When counting the subdivisions whose parent belongs to their own country */
        $total = $countries->reduce(
            accumulator: static fn(int $carry, Country $country): int => ($carry + $country
                ->subdivisions()
                ->filter(static fn(Subdivision $subdivision): bool => $subdivision
                    ->parent()
                    ?->belongsTo(country: $country) === true)
                ->count()),
            initial: 0
        );

        /** @Then it is the number of parents in the ISO 3166-2 data */
        self::assertSame(1456, $total);
    }

    public function testBelongsToWhenDifferentCountryIsExtendedThenReturnsFalse(): void
    {
        /** @Given a subdivision for São Paulo */
        $subdivision = Subdivision::fromString(code: 'BR-SP');

        /** @When testing ownership against another country, created from a class that extends Country */
        $belongsToUnitedStates = $subdivision->belongsTo(country: CountryWithCallingCode::fromString(code: 'US'));

        /** @Then it does not belong to that country */
        self::assertFalse($belongsToUnitedStates);
    }

    public function testTryFromStringWhenCountryHasNoSubdivisionsThenReturnsNull(): void
    {
        /** @Given a code whose country has no subdivisions */
        $code = 'AQ-01';

        /** @When trying to create a subdivision from it */
        $subdivision = Subdivision::tryFromString(code: $code);

        /** @Then null is returned */
        self::assertNull($subdivision);
    }

    public static function noteDataProvider(): array
    {
        return [
            'Dagger'                          => ['code' => 'MK-801', 'expectedName' => 'Aerodrom'],
            'Code in square brackets'         => ['code' => 'SE-AB', 'expectedName' => 'Stockholms län'],
            'Same name in square brackets'    => ['code' => 'ES-B', 'expectedName' => 'Barcelona'],
            'Other name in square brackets'   => ['code' => 'GB-AGY', 'expectedName' => 'Isle of Anglesey'],
            'Mark of Western Sahara'          => ['code' => 'MA-LAA', 'expectedName' => 'Laâyoune'],
            'Mark of part of Western Sahara'  => ['code' => 'MA-TAF', 'expectedName' => 'Tarfaya'],
            'Parenthesis that is of the name' => ['code' => 'BG-22', 'expectedName' => 'Sofia (stolitsa)']
        ];
    }

    public static function parentDataProvider(): array
    {
        return [
            'Province of Italy'        => ['code' => 'IT-MI', 'expectedParent' => 'IT-25'],
            'Province of Spain'        => ['code' => 'ES-B', 'expectedParent' => 'ES-CT'],
            'Two levels under France'  => ['code' => 'FR-67', 'expectedParent' => 'FR-6AE'],
            'One level under France'   => ['code' => 'FR-6AE', 'expectedParent' => 'FR-GES'],
            'Unitary authority, Wales' => ['code' => 'GB-AGY', 'expectedParent' => 'GB-WLS']
        ];
    }

    public static function categoryDataProvider(): array
    {
        return [
            'First code of the data'        => ['code' => 'AD-02', 'expected' => SubdivisionCategory::PARISH],
            'Last code of the data'         => ['code' => 'ZW-MW', 'expected' => SubdivisionCategory::PROVINCE],
            'Usual category of the country' => ['code' => 'BR-RJ', 'expected' => SubdivisionCategory::STATE],
            'First exception of the data'   => ['code' => 'AG-10', 'expected' => SubdivisionCategory::DEPENDENCY],
            'Exception in the same country' => ['code' => 'BR-DF', 'expected' => SubdivisionCategory::FEDERAL_DISTRICT],
            'Exception in United States'    => ['code' => 'US-DC', 'expected' => SubdivisionCategory::DISTRICT],
            'Last exception of the data'    => ['code' => 'YE-SA', 'expected' => SubdivisionCategory::MUNICIPALITY]
        ];
    }

    public static function firstLevelDataProvider(): array
    {
        return [
            'Region of Italy'             => ['code' => 'IT-25'],
            'Region of France'            => ['code' => 'FR-GES'],
            'Country with a single level' => ['code' => 'BR-SP']
        ];
    }

    public static function officialNameDataProvider(): array
    {
        return [
            'Peru'      => ['code' => 'PE-AMA', 'expectedName' => 'Amazonas'],
            'Spain'     => ['code' => 'ES-A', 'expectedName' => 'Alicante'],
            'Israel'    => ['code' => 'IL-HA', 'expectedName' => 'Ḩayfā'],
            'Norway'    => ['code' => 'NO-50', 'expectedName' => 'Trøndelag'],
            'Russia'    => ['code' => 'RU-SA', 'expectedName' => 'Sakha, Respublika'],
            'Indonesia' => ['code' => 'ID-PE', 'expectedName' => 'Papua Pegunungan']
        ];
    }

    public static function incompleteCodeDataProvider(): array
    {
        return [
            'Empty'                   => ['code' => ''],
            'Country only'            => ['code' => 'BR'],
            'Country and separator'   => ['code' => 'BR-'],
            'Subdivision part only'   => ['code' => 'SP'],
            'Lowercase'               => ['code' => 'br-sp'],
            'Code of another country' => ['code' => 'US-SP'],
            'Trailing line break'     => ['code' => "BR-SP\n"]
        ];
    }

    public static function unprintableCodeDataProvider(): array
    {
        return [
            'Line break'       => ['code' => "BR-SP\r\n", 'expected' => 'Subdivision code <BR-SP\r\n> is invalid.'],
            'First control'    => ['code' => "BR-SP\0", 'expected' => 'Subdivision code <BR-SP\000> is invalid.'],
            'Last control'     => ['code' => "BR-SP\x1F", 'expected' => 'Subdivision code <BR-SP\037> is invalid.'],
            'Delete'           => ['code' => "BR-SP\x7F", 'expected' => 'Subdivision code <BR-SP\177> is invalid.'],
            'Text direction'   => [
                'code'     => "BR-\u{202E}SP",
                'expected' => 'Subdivision code <BR-\342\200\256SP> is invalid.'
            ],
            'Invalid UTF-8'    => ['code' => "BR-\xFF", 'expected' => 'Subdivision code <BR-\377> is invalid.'],
            'Printable limits' => ['code' => ' BR-SP~', 'expected' => 'Subdivision code < BR-SP~> is invalid.']
        ];
    }
}
