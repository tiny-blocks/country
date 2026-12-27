<?php

declare(strict_types=1);

namespace TinyBlocks\Country;

use JsonSerializable;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ElementType;

/**
 * Collection of every ISO 3166-1 country, resolved on demand.
 *
 * @extends Collection<Country>
 */
#[ElementType(type: Country::class)]
final class Countries extends Collection implements JsonSerializable
{
    /**
     * Creates a Countries collection with every ISO 3166-1 country.
     *
     * @return Countries Every country.
     */
    public static function all(): Countries
    {
        $countries = array_map(
            static fn(Alpha2Code $code): Country => Country::from(code: $code),
            Alpha2Code::cases()
        );

        return Countries::createFrom(elements: $countries);
    }

    /**
     * Returns the name of each country under its Alpha-2 code, as a select field needs them.
     *
     * <p>The elements must be countries, which a collection changed by <code>map</code> may not have.</p>
     *
     * @return array<string, string> The names, in the order of the collection (e.g. 'BR' => 'Brazil').
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->elements() as $country) {
            $names[$country->alpha2()->value] = $country->name();
        }

        return $names;
    }

    /**
     * Returns the collection as the structure the mapper writes.
     *
     * @return array<int|string, mixed> The Alpha-2 codes, under the keys of the collection.
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
