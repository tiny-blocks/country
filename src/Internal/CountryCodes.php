<?php

declare(strict_types=1);

namespace TinyBlocks\Country\Internal;

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Alpha3Code;
use TinyBlocks\Country\CountryCode;
use TinyBlocks\Country\NumericCode;

final class CountryCodes
{
    private const int ALPHA2_LENGTH = 2;
    private const int ALPHA3_LENGTH = 3;

    private function __construct()
    {
    }

    public static function find(string $code): ?CountryCode
    {
        return match (strlen($code)) {
            self::ALPHA2_LENGTH => Alpha2Code::tryFrom($code),
            self::ALPHA3_LENGTH => is_numeric($code) ? NumericCode::tryFrom($code) : Alpha3Code::tryFrom($code),
            default             => null
        };
    }
}
