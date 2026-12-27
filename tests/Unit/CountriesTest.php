<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Collection\Order;
use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;

final class CountriesTest extends TestCase
{
    public function testAllReturnsEveryCountry(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When counting the collection */
        $count = $countries->count();

        /** @Then it contains every ISO 3166-1 country */
        self::assertSame(count(Alpha2Code::cases()), $count);
    }

    public function testEqualsWhenRebuiltThenTrue(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When comparing it with a rebuilt one */
        $areEqual = $countries->equals(other: Countries::all());

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testAllEntriesAreCountryInstances(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When fetching the first entry */
        $first = $countries->first();

        /** @Then it is a Country instance */
        self::assertInstanceOf(Country::class, $first);
    }

    public function testEqualsWhenCountryRemovedThenFalse(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When comparing it with one that lacks a country */
        $areEqual = $countries->equals(other: Countries::all()->remove(element: Country::fromString(code: 'BR')));

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testHashCodeWhenRebuiltThenHashesMatch(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When hashing it */
        $hashCode = $countries->hashCode();

        /** @Then a rebuilt collection has the same hash */
        self::assertSame(Countries::all()->hashCode(), $hashCode);
    }

    public function testNamesWhenEveryCountryThenHasAllOfThem(): void
    {
        /** @Given the collection of every country */
        $countries = Countries::all();

        /** @When reading the names */
        $names = $countries->names();

        /** @Then there is one for each country */
        self::assertCount($countries->count(), $names);
    }

    public function testNamesWhenThereAreNoCountriesThenIsEmpty(): void
    {
        /** @Given a collection without countries */
        $countries = Countries::createFromEmpty();

        /** @When reading the names */
        $names = $countries->names();

        /** @Then there is none */
        self::assertSame([], $names);
    }

    public function testJsonEncodeWhenCountriesThenListsAlpha2Codes(): void
    {
        /** @Given the first two countries */
        $countries = Countries::all()->slice(offset: 0, length: 2);

        /** @When encoding them as JSON */
        $json = json_encode($countries);

        /** @Then it is the list of their Alpha-2 codes */
        self::assertSame('["AF","AL"]', $json);

        /** @And it is the document the mapper writes */
        self::assertSame($countries->toJson(), $json);
    }

    public function testNamesWhenCountriesAreSortedThenKeepsTheirOrder(): void
    {
        /** @Given three countries out of the order of their names */
        $countries = Countries::createFrom(elements: [
            Country::from(code: Alpha2Code::JAPAN),
            Country::from(code: Alpha2Code::BRAZIL),
            Country::from(code: Alpha2Code::SOUTH_KOREA)
        ]);

        /** @And the comparison of two countries by their names */
        $byName = static fn(Country $first, Country $second): int => ($first->name() <=> $second->name());

        /** @When reading the names of the sorted countries */
        $names = $countries->sort(order: Order::ASCENDING_VALUE, comparator: $byName)->names();

        /** @Then each name is under its Alpha-2 code, in the order of the collection */
        self::assertSame(['BR' => 'Brazil', 'JP' => 'Japan', 'KR' => 'Korea, Republic of'], $names);
    }
}
