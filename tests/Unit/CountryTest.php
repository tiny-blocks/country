<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Country\Models\CountryWithCallingCode;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Alpha3Code;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\CountryCode;
use TinyBlocks\Country\CountryTimezones;
use TinyBlocks\Country\Exceptions\InvalidCountryCode;
use TinyBlocks\Country\NumericCode;
use TinyBlocks\Country\Subdivision;

final class CountryTest extends TestCase
{
    #[DataProvider('isoShortNameDataProvider')]
    public function testNameReturnsIsoShortName(Alpha2Code $alpha2, string $expectedName): void
    {
        /** @Given a Country created from an Alpha-2 code */
        $country = Country::from(code: $alpha2);

        /** @When reading its name */
        $name = $country->name();

        /** @Then it is the ISO English short name */
        self::assertSame($expectedName, $name);
    }

    public function testFromStringResolvesAlpha2(): void
    {
        /** @Given a two-letter code string */
        $code = 'BR';

        /** @When creating a Country from it */
        $country = Country::fromString(code: $code);

        /** @Then it resolves to the matching country */
        self::assertSame(Alpha2Code::BRAZIL, $country->alpha2());
    }

    public function testFromStringResolvesAlpha3(): void
    {
        /** @Given a three-letter code string */
        $code = 'USA';

        /** @When creating a Country from it */
        $country = Country::fromString(code: $code);

        /** @Then it resolves to the matching country */
        self::assertSame(Alpha2Code::UNITED_STATES_OF_AMERICA, $country->alpha2());
    }

    public function testFromStringResolvesNumeric(): void
    {
        /** @Given a three-digit numeric code string */
        $code = '076';

        /** @When creating a Country from it */
        $country = Country::fromString(code: $code);

        /** @Then it resolves to the matching country */
        self::assertSame(Alpha2Code::BRAZIL, $country->alpha2());
    }

    #[DataProvider('invalidCountryCodeStringsDataProvider')]
    public function testFromStringThrowsWhenUnknown(string $code): void
    {
        /** @Given an unknown country code string */

        /** @And a template describing the expected error message */
        $template = 'Country code <%s> is invalid.';

        /** @Then an InvalidCountryCode exception is thrown */
        $this->expectException(InvalidCountryCode::class);

        /** @And the message identifies the invalid input */
        $this->expectExceptionMessage(sprintf($template, $code));

        /** @When creating a Country from the invalid code */
        Country::fromString(code: $code);
    }

    public function testTimezonesReturnsCountryTimezones(): void
    {
        /** @Given a Country with timezones */
        $country = Country::from(code: Alpha2Code::BRAZIL);

        /** @When reading its timezones */
        $timezones = $country->timezones();

        /** @Then it is a CountryTimezones instance with entries */
        self::assertInstanceOf(CountryTimezones::class, $timezones);
        self::assertGreaterThan(0, $timezones->count());
    }

    public function testSubdivisionsReturnsThemWhenPresent(): void
    {
        /** @Given a Country with subdivisions */
        $country = Country::from(code: Alpha2Code::BRAZIL);

        /** @When reading its subdivisions */
        $subdivisions = $country->subdivisions();

        /** @Then the collection is not empty */
        self::assertGreaterThan(0, $subdivisions->count());

        /** @And every entry is a Subdivision instance */
        self::assertInstanceOf(Subdivision::class, $subdivisions->first());
    }

    #[DataProvider('countryCodeObjectsDataProvider')]
    public function testFromCodeObjectCanonicalizesToAlpha2(
        CountryCode $code,
        string $expectedName,
        Alpha2Code $expectedAlpha2,
        Alpha3Code $expectedAlpha3,
        NumericCode $expectedNumeric
    ): void {
        /** @Given a country code in one of the three representations */

        /** @When creating a Country from it */
        $country = Country::from(code: $code);

        /** @Then the name is the ISO English short name */
        self::assertSame($expectedName, $country->name());

        /** @And it exposes the matching Alpha-2 code */
        self::assertSame($expectedAlpha2, $country->alpha2());

        /** @And it exposes the matching Alpha-3 code */
        self::assertSame($expectedAlpha3, $country->alpha3());

        /** @And it exposes the matching numeric code */
        self::assertSame($expectedNumeric, $country->numeric());
    }

    #[DataProvider('invalidCountryCodeStringsDataProvider')]
    public function testTryFromStringReturnsNullWhenUnknown(string $code): void
    {
        /** @Given an unknown country code string */

        /** @When trying to create a Country from it */
        $country = Country::tryFromString(code: $code);

        /** @Then null is returned */
        self::assertNull($country);
    }

    #[DataProvider('validCountryCodeStringsDataProvider')]
    public function testTryFromStringReturnsCountryWhenValid(string $code, Alpha2Code $expectedAlpha2): void
    {
        /** @Given a valid country code string */

        /** @When trying to create a Country from it */
        $country = Country::tryFromString(code: $code);

        /** @Then the resolved Country exposes the matching Alpha-2 code */
        self::assertSame($expectedAlpha2, $country?->alpha2());
    }

    public function testSubdivisionsAreEmptyWhenCountryHasNone(): void
    {
        /** @Given a Country with no subdivisions */
        $country = Country::from(code: Alpha2Code::BOUVET_ISLAND);

        /** @When reading its subdivisions */
        $subdivisions = $country->subdivisions();

        /** @Then the collection is empty */
        self::assertTrue($subdivisions->isEmpty());
    }

    public function testEqualsWhenSameCodeThenCountriesAreEqual(): void
    {
        /** @Given a Country created from a string code */
        $country = Country::fromString(code: 'BR');

        /** @And a Country created from the equivalent code object */
        $other = Country::from(code: Alpha2Code::BRAZIL);

        /** @When comparing them */
        $areEqual = $country->equals(other: $other);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testFromReturnsSubclassInstanceWhenExtended(): void
    {
        /** @Given an extended Country subclass that adds behavior */

        /** @When creating an instance through the inherited factory */
        $country = CountryWithCallingCode::from(code: Alpha2Code::BRAZIL);

        /** @Then the inherited country data is preserved */
        self::assertSame('Brazil', $country->name());

        /** @And the added behavior is available on the subclass instance */
        self::assertSame('+55', $country->callingCode());
    }

    public function testJsonEncodeWhenCountryThenWritesAlpha2Code(): void
    {
        /** @Given a Country created from its Alpha-3 code */
        $country = Country::fromString(code: 'BRA');

        /** @When encoding it as JSON */
        $json = json_encode($country);

        /** @Then it is the Alpha-2 code */
        self::assertSame('"BR"', $json);

        /** @And toJson gives the same text */
        self::assertSame($json, $country->toJson());
    }

    public function testEqualsWhenDifferentCodeThenCountriesDiffer(): void
    {
        /** @Given a Country for Brazil */
        $country = Country::fromString(code: 'BR');

        /** @And a Country for the United States */
        $other = Country::fromString(code: 'US');

        /** @When comparing them */
        $areEqual = $country->equals(other: $other);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testJsonEncodeWhenSubdivisionsThenListsTheirCodes(): void
    {
        /** @Given a Country that is not the first one in the data */
        $country = Country::from(code: Alpha2Code::MONTENEGRO);

        /** @When encoding its first subdivisions as JSON */
        $json = json_encode($country->subdivisions()->slice(offset: 0, length: 2));

        /** @Then it is a list of codes, not an object */
        self::assertSame('["ME-01","ME-02"]', $json);
    }

    public function testJsonEncodeWhenPublicValuesThenMatchesTheMapper(): void
    {
        /** @Given a Country with subdivisions and more than one timezone */
        $country = Country::from(code: Alpha2Code::PORTUGAL);

        /** @And a list of every kind of public value */
        $values = [$country, $country->timezones(), $country->subdivisions(), Countries::all()];

        /** @When encoding it as JSON */
        $json = json_encode($values);

        /** @Then it is the document the mapper writes */
        self::assertSame(Collection::createFrom(elements: $values)->toJson(), $json);
    }

    public function testSubdivisionsWhenRebuiltThenCollectionsAreEqual(): void
    {
        /** @Given the subdivisions of a Country */
        $subdivisions = Country::fromString(code: 'BR')->subdivisions();

        /** @When comparing them with the ones of the same Country in another instance */
        $areEqual = $subdivisions->equals(other: Country::fromString(code: 'BRA')->subdivisions());

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    #[DataProvider('commonNameDataProvider')]
    public function testCommonNameWhenCountryIsReadThenIsTheEverydayOne(Alpha2Code $alpha2, string $expected): void
    {
        /** @Given a Country created from an Alpha-2 code */
        $country = Country::from(code: $alpha2);

        /** @When reading its common name */
        $commonName = $country->commonName();

        /** @Then it is the name people use every day */
        self::assertSame($expected, $commonName);
    }

    public function testCommonNameWhenEveryCountryIsReadThenNoneIsInverted(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When keeping the countries whose common name has a comma */
        $withComma = $countries->filter(
            static fn(Country $country): bool => str_contains($country->commonName(), ',')
        );

        /** @Then only the two names that are lists of islands have it */
        self::assertSame(['BQ', 'SH'], array_keys($withComma->names()));
    }

    #[DataProvider('unprintableCodeDataProvider')]
    public function testFromStringWhenCodeIsUnprintableThenMessageEscapesIt(string $code, string $expected): void
    {
        /** @Given a text with bytes that are not printable ASCII */

        /** @Then an InvalidCountryCode exception is thrown */
        $this->expectException(InvalidCountryCode::class);

        /** @And the message shows each of those bytes as an escape */
        $this->expectExceptionMessage($expected);

        /** @When creating a Country from the text */
        Country::fromString(code: $code);
    }

    public function testSubdivisionsWhenCountryHasThemThenKeysAreSequential(): void
    {
        /** @Given a Country that is not the first one in the data */
        $country = Country::from(code: Alpha2Code::BRAZIL);

        /** @When reading its subdivisions */
        $subdivisions = $country->subdivisions();

        /** @Then the keys go from zero to the last position */
        self::assertSame(range(0, 26), array_keys($subdivisions->elements()));

        /** @And the first position holds the first subdivision */
        self::assertSame('BR-AC', $subdivisions->getBy(index: 0)?->code());
    }

    public function testSubdivisionsWhenEveryCountryIsReadThenAllCodesAreListed(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When adding up the subdivisions that belong to the country that lists them */
        $total = $countries->reduce(
            accumulator: static fn(int $carry, Country $country): int => ($carry + $country
                ->subdivisions()
                ->filter(static fn(Subdivision $subdivision): bool => $subdivision->belongsTo(country: $country))
                ->count()),
            initial: 0
        );

        /** @Then it is the number of codes in the ISO 3166-2 data */
        self::assertSame(5046, $total);
    }

    public static function commonNameDataProvider(): array
    {
        return [
            'Iran'                             => ['alpha2' => Alpha2Code::IRAN, 'expected' => 'Iran'],
            'Laos'                             => ['alpha2' => Alpha2Code::LAOS, 'expected' => 'Laos'],
            'Nauru'                            => ['alpha2' => Alpha2Code::NAURU, 'expected' => 'Nauru'],
            'Syria'                            => [
                'alpha2'   => Alpha2Code::SYRIAN_ARAB_REPUBLIC,
                'expected' => 'Syria'
            ],
            'Brunei'                           => ['alpha2' => Alpha2Code::BRUNEI_DARUSSALAM, 'expected' => 'Brunei'],
            'Russia'                           => ['alpha2' => Alpha2Code::RUSSIA, 'expected' => 'Russia'],
            'Taiwan'                           => ['alpha2' => Alpha2Code::TAIWAN, 'expected' => 'Taiwan'],
            'Bolivia'                          => ['alpha2' => Alpha2Code::BOLIVIA, 'expected' => 'Bolivia'],
            'Moldova'                          => ['alpha2' => Alpha2Code::MOLDOVA, 'expected' => 'Moldova'],
            'Vietnam'                          => ['alpha2' => Alpha2Code::VIETNAM, 'expected' => 'Vietnam'],
            'Tanzania'                         => ['alpha2' => Alpha2Code::TANZANIA, 'expected' => 'Tanzania'],
            'Palestine'                        => ['alpha2' => Alpha2Code::PALESTINE, 'expected' => 'Palestine'],
            'Venezuela'                        => ['alpha2' => Alpha2Code::VENEZUELA, 'expected' => 'Venezuela'],
            'Micronesia'                       => ['alpha2' => Alpha2Code::MICRONESIA, 'expected' => 'Micronesia'],
            'North Korea'                      => ['alpha2' => Alpha2Code::NORTH_KOREA, 'expected' => 'North Korea'],
            'South Korea'                      => ['alpha2' => Alpha2Code::SOUTH_KOREA, 'expected' => 'South Korea'],
            'U.S. Virgin Islands'              => [
                'alpha2'   => Alpha2Code::VIRGIN_ISLANDS_US,
                'expected' => 'U.S. Virgin Islands'
            ],
            'British Virgin Islands'           => [
                'alpha2'   => Alpha2Code::VIRGIN_ISLANDS_BRITISH,
                'expected' => 'British Virgin Islands'
            ],
            'Short name that is the common'    => ['alpha2' => Alpha2Code::BRAZIL, 'expected' => 'Brazil'],
            'Democratic Republic of the Congo' => [
                'alpha2'   => Alpha2Code::DEMOCRATIC_REPUBLIC_OF_THE_CONGO,
                'expected' => 'Democratic Republic of the Congo'
            ]
        ];
    }

    public static function isoShortNameDataProvider(): array
    {
        return [
            'Brazil'         => ['alpha2' => Alpha2Code::BRAZIL, 'expectedName' => 'Brazil'],
            'Nauru'          => ['alpha2' => Alpha2Code::NAURU, 'expectedName' => 'Naoero'],
            'Andorra'        => ['alpha2' => Alpha2Code::ANDORRA, 'expectedName' => 'Andorra'],
            'Holy See'       => ['alpha2' => Alpha2Code::HOLY_SEE, 'expectedName' => 'Holy See'],
            'United Kingdom' => [
                'alpha2'       => Alpha2Code::UNITED_KINGDOM_OF_GREAT_BRITAIN_AND_NORTHERN_IRELAND,
                'expectedName' => 'United Kingdom'
            ],
            'United States'  => ['alpha2' => Alpha2Code::UNITED_STATES_OF_AMERICA, 'expectedName' => 'United States'],
            'South Korea'    => ['alpha2' => Alpha2Code::SOUTH_KOREA, 'expectedName' => 'Korea, Republic of']
        ];
    }

    public static function unprintableCodeDataProvider(): array
    {
        return [
            'Line break'       => ['code' => "BR\r\nERROR", 'expected' => 'Country code <BR\r\nERROR> is invalid.'],
            'First control'    => ['code' => "BR\0", 'expected' => 'Country code <BR\000> is invalid.'],
            'Last control'     => ['code' => "BR\x1F", 'expected' => 'Country code <BR\037> is invalid.'],
            'Delete'           => ['code' => "BR\x7F", 'expected' => 'Country code <BR\177> is invalid.'],
            'Zero width space' => ['code' => "BR\u{200B}", 'expected' => 'Country code <BR\342\200\213> is invalid.'],
            'Invalid UTF-8'    => ['code' => "\xFF", 'expected' => 'Country code <\377> is invalid.'],
            'Printable limits' => ['code' => ' BR~', 'expected' => 'Country code < BR~> is invalid.']
        ];
    }

    public static function countryCodeObjectsDataProvider(): array
    {
        return [
            'Alpha-2 Brazil'        => [
                'code'            => Alpha2Code::BRAZIL,
                'expectedName'    => 'Brazil',
                'expectedAlpha2'  => Alpha2Code::BRAZIL,
                'expectedAlpha3'  => Alpha3Code::BRAZIL,
                'expectedNumeric' => NumericCode::BRAZIL
            ],
            'Alpha-3 United States' => [
                'code'            => Alpha3Code::UNITED_STATES_OF_AMERICA,
                'expectedName'    => 'United States',
                'expectedAlpha2'  => Alpha2Code::UNITED_STATES_OF_AMERICA,
                'expectedAlpha3'  => Alpha3Code::UNITED_STATES_OF_AMERICA,
                'expectedNumeric' => NumericCode::UNITED_STATES_OF_AMERICA
            ],
            'Numeric Brazil'        => [
                'code'            => NumericCode::BRAZIL,
                'expectedName'    => 'Brazil',
                'expectedAlpha2'  => Alpha2Code::BRAZIL,
                'expectedAlpha3'  => Alpha3Code::BRAZIL,
                'expectedNumeric' => NumericCode::BRAZIL
            ]
        ];
    }

    public static function validCountryCodeStringsDataProvider(): array
    {
        return [
            'Alpha-2 BR'  => ['code' => 'BR', 'expectedAlpha2' => Alpha2Code::BRAZIL],
            'Alpha-3 USA' => ['code' => 'USA', 'expectedAlpha2' => Alpha2Code::UNITED_STATES_OF_AMERICA],
            'Numeric 076' => ['code' => '076', 'expectedAlpha2' => Alpha2Code::BRAZIL]
        ];
    }

    public static function invalidCountryCodeStringsDataProvider(): array
    {
        return [
            'Single character'        => ['code' => 'X'],
            'Two characters'          => ['code' => 'XY'],
            'Three characters'        => ['code' => 'XYZ'],
            'Four characters'         => ['code' => 'XYZ1'],
            'Three digits unassigned' => ['code' => '999'],
            'Mixed alphanumeric'      => ['code' => '12A']
        ];
    }
}
