<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\CountryTimezones;
use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;

final class CountryTimezonesTest extends TestCase
{
    public function testEqualsWhenRebuiltThenTrue(): void
    {
        /** @Given the timezones for Portugal */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL);

        /** @When comparing them with a rebuilt copy */
        $areEqual = $timezones->equals(other: CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL));

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testCountMatchesNumberOfEntries(): void
    {
        /** @Given the timezones for a country */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::RUSSIA);

        /** @When counting them */
        $count = $timezones->count();

        /** @Then it equals the number of entries returned by all */
        self::assertCount($count, $timezones->all());
    }

    public function testIsCountableThroughNativeCount(): void
    {
        /** @Given the timezones for a country */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::INDIA);

        /** @When applying the native count function */
        $nativeCount = count($timezones);

        /** @Then it equals the count method */
        self::assertSame($timezones->count(), $nativeCount);
    }

    public function testAllEntriesAreTimezoneInstances(): void
    {
        /** @Given the timezones for a country */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::BRAZIL);

        /** @When iterating the entries */
        $entries = $timezones->all();

        /** @Then every entry is a Timezone instance */
        foreach ($entries as $entry) {
            self::assertInstanceOf(Timezone::class, $entry);
        }
    }

    #[DataProvider('formerNameDataProvider')]
    public function testContainsWhenFormerNameThenTrue(string $iana, string $current, Alpha2Code $alpha2): void
    {
        /** @Given the timezones for a country that lists the current name */
        $timezones = CountryTimezones::fromAlpha2(alpha2: $alpha2);

        /** @When checking the former name */
        $contains = $timezones->contains(iana: $iana);

        /** @Then it belongs to the country, as the current one does */
        self::assertSame($timezones->contains(iana: $current), $contains);
        self::assertTrue($contains);
    }

    public function testDefaultFallsBackToUtcWhenEmpty(): void
    {
        /** @Given the timezones for a country with no IANA entries */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::BOUVET_ISLAND);

        /** @When reading the default */
        $default = $timezones->default();

        /** @Then it falls back to UTC */
        self::assertSame('UTC', $default->value);
    }

    public function testDefaultReturnsTheFirstTimezone(): void
    {
        /** @Given the timezones for a country */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::BRAZIL);

        /** @When reading the default */
        $default = $timezones->default();

        /** @Then it is the first entry */
        self::assertSame($timezones->all()[0]->value, $default->value);
    }

    public function testToStringsReturnsPlainIdentifiers(): void
    {
        /** @Given the timezones for Portugal */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL);

        /** @When converting them to strings */
        $strings = $timezones->toStrings();

        /** @Then each entry equals the value of its Timezone */
        foreach ($strings as $index => $string) {
            self::assertSame($timezones->all()[$index]->value, $string);
        }
    }

    public function testEqualsWhenAnotherCountryThenFalse(): void
    {
        /** @Given the timezones for Portugal */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL);

        /** @When comparing them with the ones for Japan */
        $areEqual = $timezones->equals(other: CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN));

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testCountIsOneForSingleTimezoneCountry(): void
    {
        /** @Given the timezones for a single-timezone country */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN);

        /** @When counting them */
        $count = $timezones->count();

        /** @Then there is exactly one */
        self::assertSame(1, $count);
    }

    public function testHashCodeWhenRebuiltThenHashesMatch(): void
    {
        /** @Given the timezones for Portugal */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL);

        /** @When hashing them */
        $hashCode = $timezones->hashCode();

        /** @Then a rebuilt copy has the same hash */
        self::assertSame(CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL)->hashCode(), $hashCode);

        /** @And another country has a different one */
        self::assertNotSame(CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN)->hashCode(), $hashCode);
    }

    public function testContainsWhenIdentifierBelongsThenTrue(): void
    {
        /** @Given the timezones for Japan */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN);

        /** @When checking a known Japanese identifier */
        $contains = $timezones->contains(iana: 'Asia/Tokyo');

        /** @Then it is recognized */
        self::assertTrue($contains);
    }

    public function testEqualsWhenAnotherValueObjectThenFalse(): void
    {
        /** @Given the timezones for Portugal */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::PORTUGAL);

        /** @When comparing them with the country itself */
        $areEqual = $timezones->equals(other: Country::from(code: Alpha2Code::PORTUGAL));

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testContainsWhenIdentifierForeignThenFalse(): void
    {
        /** @Given the timezones for Japan */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN);

        /** @When checking an identifier from another country */
        $contains = $timezones->contains(iana: 'America/New_York');

        /** @Then it is rejected */
        self::assertFalse($contains);
    }

    public function testFindByIdentifierOrUtcFallsBackWhenMissing(): void
    {
        /** @Given the timezones for Japan */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN);

        /** @When searching for an identifier from another country */
        $timezone = $timezones->findByIdentifierOrUtc(iana: 'America/New_York');

        /** @Then it falls back to UTC */
        self::assertSame('UTC', $timezone->value);
    }

    public function testFindByIdentifierOrUtcReturnsMatchWhenFound(): void
    {
        /** @Given the timezones for the United States */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::UNITED_STATES_OF_AMERICA);

        /** @When searching for a known identifier */
        $timezone = $timezones->findByIdentifierOrUtc(iana: 'America/New_York');

        /** @Then the matching Timezone is returned */
        self::assertSame('America/New_York', $timezone->value);
    }

    #[DataProvider('heldFormerNameDataProvider')]
    public function testContainsWhenTheListHoldsAFormerNameThenTrue(string $held, string $iana): void
    {
        /** @Given a list that holds a former name */
        $timezones = CountryTimezones::from(timezones: Timezones::fromStrings('Asia/Tokyo', $held));

        /** @When checking another name of the same timezone */
        $contains = $timezones->contains(iana: $iana);

        /** @Then it belongs to the list */
        self::assertTrue($contains);
    }

    public function testContainsWhenFormerNameOfAnotherCountryThenFalse(): void
    {
        /** @Given the timezones for Japan */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN);

        /** @When checking a former name of a timezone of India */
        $contains = $timezones->contains(iana: 'Asia/Calcutta');

        /** @Then it is rejected */
        self::assertFalse($contains);
    }

    public function testFromWhenTimezonesAreGivenThenTheFirstOneIsTheDefault(): void
    {
        /** @Given timezones that are not in alphabetical order */
        $timezones = Timezones::fromStrings('Europe/Lisbon', 'Atlantic/Azores');

        /** @When creating the timezones of a country from them */
        $countryTimezones = CountryTimezones::from(timezones: $timezones);

        /** @Then the first one is the default */
        self::assertSame('Europe/Lisbon', $countryTimezones->default()->value);

        /** @And the order is kept */
        self::assertSame(['Europe/Lisbon', 'Atlantic/Azores'], $countryTimezones->toStrings());
    }

    #[DataProvider('jsonDataProvider')]
    public function testJsonEncodeWhenTimezonesThenWritesDefaultAndAllOfThem(Alpha2Code $alpha2, string $expected): void
    {
        /** @Given the timezones for a country */
        $timezones = CountryTimezones::fromAlpha2(alpha2: $alpha2);

        /** @When encoding them as JSON */
        $json = json_encode($timezones, JSON_UNESCAPED_SLASHES);

        /** @Then it has the default and every identifier */
        self::assertSame($expected, $json);

        /** @And toJson gives the text of json_encode */
        self::assertSame(json_encode($timezones), $timezones->toJson());
    }

    public function testDefaultWhenTimezonesCameUnderTextKeysThenIsTheFirstOne(): void
    {
        /** @Given timezones created from an array with text keys */
        $timezones = Timezones::fromStrings(...['mainland' => 'Europe/Lisbon', 'islands' => 'Atlantic/Azores']);

        /** @When reading the default of the list created from them */
        $default = CountryTimezones::from(timezones: $timezones)->default();

        /** @Then it is the first one */
        self::assertSame('Europe/Lisbon', $default->value);
    }

    public function testFindByIdentifierOrUtcWhenFormerNameThenHasTheSameClock(): void
    {
        /** @Given the names that the timezone database keeps only for old programs */
        $formerNames = array_diff(
            DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),
            DateTimeZone::listIdentifiers()
        );

        /** @And a start for the period in which a former name and its current one never differ */
        $start = new DateTimeImmutable('2020-01-01T00:00:00Z')->getTimestamp();

        /** @When keeping the countries that find one of those names in a timezone with other offsets */
        $withAnotherClock = Countries::all()->filter(
            static fn(Country $country): bool => array_any(
                array_filter($formerNames, $country->timezones()->contains(...)),
                static fn(string $iana): bool => new DateTimeZone($iana)->getTransitions($start) !== $country
                    ->timezones()
                    ->findByIdentifierOrUtc(iana: $iana)
                    ->toDateTimeZone()
                    ->getTransitions($start)
            )
        );

        /** @Then there is none */
        self::assertTrue($withAnotherClock->isEmpty());
    }

    #[DataProvider('formerNameDataProvider')]
    public function testFindByIdentifierOrUtcWhenFormerNameThenReturnsCurrentOne(
        string $iana,
        string $current,
        Alpha2Code $alpha2
    ): void {
        /** @Given the timezones for a country that lists the current name */
        $timezones = CountryTimezones::fromAlpha2(alpha2: $alpha2);

        /** @When searching for the former name */
        $timezone = $timezones->findByIdentifierOrUtc(iana: $iana);

        /** @Then the timezone of the country is returned under its current name */
        self::assertSame($current, $timezone->value);
    }

    public function testFindByIdentifierOrUtcWhenListedNameThenReturnsTheSameName(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When keeping the countries that do not find a name they list */
        $withoutTheirOwnNames = $countries->filter(
            static fn(Country $country): bool => array_any(
                $country->timezones()->toStrings(),
                static fn(string $iana): bool => $country
                    ->timezones()
                    ->findByIdentifierOrUtc(iana: $iana)->value !== $iana
            )
        );

        /** @Then there is none */
        self::assertTrue($withoutTheirOwnNames->isEmpty());
    }

    #[DataProvider('heldFormerNameDataProvider')]
    public function testFindByIdentifierOrUtcWhenTheListHoldsAFormerNameThenReturnsIt(string $held, string $iana): void
    {
        /** @Given a list that holds a former name */
        $timezones = CountryTimezones::from(timezones: Timezones::fromStrings('Asia/Tokyo', $held));

        /** @When searching for another name of the same timezone */
        $timezone = $timezones->findByIdentifierOrUtc(iana: $iana);

        /** @Then it is the timezone of the list, under the name that the list has */
        self::assertSame($held, $timezone->value);
    }

    public function testContainsWhenFormerNameSharesOffsetsWithAnotherCountryThenFalse(): void
    {
        /** @Given the timezones for a country with the same offsets as Iceland */
        $timezones = CountryTimezones::fromAlpha2(alpha2: Alpha2Code::GHANA);

        /** @When checking the former name of the timezone of Iceland */
        $contains = $timezones->contains(iana: 'Iceland');

        /** @Then it is rejected */
        self::assertFalse($contains);
    }

    public function testFindByIdentifierOrUtcWhenTheListHoldsBothNamesThenReturnsTheSameName(): void
    {
        /** @Given a list that holds the current name before the former one */
        $timezones = CountryTimezones::from(timezones: Timezones::fromStrings('Asia/Kolkata', 'Asia/Calcutta'));

        /** @When searching for the former name */
        $timezone = $timezones->findByIdentifierOrUtc(iana: 'Asia/Calcutta');

        /** @Then the timezone with that exact name is returned */
        self::assertSame('Asia/Calcutta', $timezone->value);
    }

    public function testFindByIdentifierOrUtcWhenTheListHoldsAnotherFormerNameThenReturnsTheCurrentOne(): void
    {
        /** @Given a list that holds a former name before the current one */
        $timezones = CountryTimezones::from(timezones: Timezones::fromStrings('Asia/Chongqing', 'Asia/Shanghai'));

        /** @When searching for another former name of the same timezone */
        $timezone = $timezones->findByIdentifierOrUtc(iana: 'Asia/Harbin');

        /** @Then it is the timezone with the current name */
        self::assertSame('Asia/Shanghai', $timezone->value);
    }

    public static function jsonDataProvider(): array
    {
        return [
            'One timezone' => [
                'alpha2'   => Alpha2Code::JAPAN,
                'expected' => '{"default":"Asia/Tokyo","timezones":{"timezones":["Asia/Tokyo"]}}'
            ],
            'No timezone'  => [
                'alpha2'   => Alpha2Code::BOUVET_ISLAND,
                'expected' => '{"default":"UTC","timezones":{"timezones":[]}}'
            ]
        ];
    }

    public static function formerNameDataProvider(): array
    {
        return [
            'India'         => [
                'iana'    => 'Asia/Calcutta',
                'current' => 'Asia/Kolkata',
                'alpha2'  => Alpha2Code::INDIA
            ],
            'Eritrea'       => [
                'iana'    => 'Africa/Asmera',
                'current' => 'Africa/Asmara',
                'alpha2'  => Alpha2Code::ERITREA
            ],
            'Iceland'       => [
                'iana'    => 'Iceland',
                'current' => 'Atlantic/Reykjavik',
                'alpha2'  => Alpha2Code::ICELAND
            ],
            'Ukraine'       => [
                'iana'    => 'Europe/Kiev',
                'current' => 'Europe/Kyiv',
                'alpha2'  => Alpha2Code::UKRAINE
            ],
            'United States' => [
                'iana'    => 'US/Pacific',
                'current' => 'America/Los_Angeles',
                'alpha2'  => Alpha2Code::UNITED_STATES_OF_AMERICA
            ]
        ];
    }

    public static function heldFormerNameDataProvider(): array
    {
        return [
            'Current name'        => ['held' => 'Europe/Kiev', 'iana' => 'Europe/Kyiv'],
            'Another former name' => ['held' => 'Asia/Chongqing', 'iana' => 'Asia/Harbin']
        ];
    }
}
