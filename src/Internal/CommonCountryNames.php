<?php

declare(strict_types=1);

namespace TinyBlocks\Country\Internal;

use TinyBlocks\Country\Alpha2Code;

final class CommonCountryNames
{
    private const array NAMES = [
        'BN' => 'Brunei',
        'BO' => 'Bolivia',
        'CD' => 'Democratic Republic of the Congo',
        'FM' => 'Micronesia',
        'IR' => 'Iran',
        'KP' => 'North Korea',
        'KR' => 'South Korea',
        'LA' => 'Laos',
        'MD' => 'Moldova',
        'NR' => 'Nauru',
        'PS' => 'Palestine',
        'RU' => 'Russia',
        'SY' => 'Syria',
        'TW' => 'Taiwan',
        'TZ' => 'Tanzania',
        'VE' => 'Venezuela',
        'VG' => 'British Virgin Islands',
        'VI' => 'U.S. Virgin Islands',
        'VN' => 'Vietnam'
    ];

    private function __construct()
    {
    }

    public static function nameOf(Alpha2Code $alpha2): string
    {
        return (self::NAMES[$alpha2->value] ?? CountryNames::nameOf(alpha2: $alpha2));
    }
}
