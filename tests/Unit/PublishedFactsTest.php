<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\Collection\Order;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\Subdivision;

final class PublishedFactsTest extends TestCase
{
    public function testFactsWhenEveryCountryIsReadThenAreThePublishedOnes(): void
    {
        /** @Given a template for the facts of a country, whose digest make compare-tables prints */
        $template = '%s|%s|%s|%s';

        /** @And the collection of every country */
        $countries = Countries::all();

        /** @When reading every fact of each country and of its subdivisions, in the order of the codes */
        $facts = $countries
            ->map(static fn(Country $country): string => $country
                ->subdivisions()
                ->reduce(
                    accumulator: static fn(string $facts, Subdivision $subdivision): string => sprintf(
                        "%s\n%s",
                        $facts,
                        sprintf(
                            $template,
                            $subdivision->code(),
                            $subdivision->name(),
                            $subdivision->category()->value,
                            $subdivision->parent()?->code()
                        )
                    ),
                    initial: sprintf(
                        $template,
                        $country->alpha2()->value,
                        $country->alpha3()->value,
                        $country->numeric()->value,
                        $country->name()
                    )
                ))
            ->sort(order: Order::ASCENDING_VALUE)
            ->joinToString(separator: "\n");

        /** @Then none of them changed since the tables were compared with the published files */
        self::assertSame('46405235e263efa21a5618d39f6ee898a41acf5b019ce6b1fbba5d04775f7d70', hash('sha256', $facts));
    }
}
