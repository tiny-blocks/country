<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Country\Models;

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Alpha3Code;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\CountryTimezones;
use TinyBlocks\Country\NumericCode;
use TinyBlocks\Country\Subdivision;
use TinyBlocks\Country\SubdivisionCategory;
use TinyBlocks\Country\Subdivisions;

final readonly class ShippingZone
{
    public function __construct(
        public Subdivision $hub,
        public Alpha2Code $alpha2,
        public Alpha3Code $alpha3,
        public Country $origin,
        public NumericCode $numeric,
        public Subdivisions $regions,
        public CountryTimezones $timezones,
        public SubdivisionCategory $hubCategory,
        public Countries $destinations
    ) {
    }
}
