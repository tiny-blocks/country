# Country

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/country/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating a country](#creating-a-country)
    + [Country codes](#country-codes)
    + [Subdivisions](#subdivisions)
    + [All countries](#all-countries)
    + [Timezones](#timezones)
    + [JSON](#json)
* [License](#license)
* [Contributing](#contributing)

## Overview

Value objects for the countries of [ISO 3166-1](https://www.iso.org/iso-3166-country-codes.html) and their subdivisions
of [ISO 3166-2](https://www.iso.org/glossary-for-iso-3166.html), such as states and provinces. A `Country` is created
from its Alpha-2, Alpha-3, or numeric code and gives its name, its other codes, its
[IANA timezones](https://www.iana.org/time-zones), and its subdivisions.

Names are the English short names, which for a few countries are shorter than the ISO text, such as `United States`.

## Installation

```bash
composer require tiny-blocks/country
```

## How to use

### Creating a country

`fromString()` accepts any of the three codes and raises `InvalidCountryCode` when none matches. `tryFromString()`
returns `null` instead, which suits input validation. Letters are accepted in upper case only.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;

$country = Country::fromString(code: 'BR');

$country->name();           # Brazil
$country->alpha2()->value;  # BR
$country->alpha3()->value;  # BRA
$country->numeric()->value; # 076

Country::fromString(code: '076')->equals(other: $country); # true
Country::from(code: Alpha2Code::JAPAN)->name();            # Japan
Country::tryFromString(code: 'br');                        # null
```

`from()` takes an `Alpha2Code`, an `Alpha3Code`, or a `NumericCode`. Two countries are equal when their Alpha-2 codes
are equal, whatever code created them. The exceptions of the library are in `TinyBlocks\Country\Exceptions`.

### Country codes

`Alpha2Code`, `Alpha3Code`, and `NumericCode` are enums with one case per country, named the same in the three. All
implement `CountryCode`, so a method can accept any of them.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\NumericCode;

Alpha2Code::BRAZIL->toAlpha3()->value;  # BRA
Alpha2Code::BRAZIL->toNumeric()->value; # 076
NumericCode::BRAZIL->toInteger();       # 76
```

| Method                                    | Returns                                                                  |
|-------------------------------------------|--------------------------------------------------------------------------|
| `fromString()`                            | The case of a code of that kind. Raises `ValueError` when it is unknown. |
| `tryFromString()`                         | The same, or `null` when it is unknown.                                  |
| `toAlpha2()`, `toAlpha3()`, `toNumeric()` | The same country in another code.                                        |
| `toString()`                              | The code as text. The numeric code keeps its leading zeros.              |
| `toInteger()`, only in `NumericCode`      | The code as an integer, without leading zeros.                           |

### Subdivisions

`subdivisions()` returns the subdivisions of a country in the order of their codes. It is empty for territories that
have none.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;
use TinyBlocks\Country\Subdivision;

$subdivisions = Country::fromString(code: 'BR')->subdivisions();

$subdivisions->count();         # 27
$subdivisions->first()->name(); # Acre

$subdivision = Subdivision::fromString(code: 'BR-SP');

$subdivision->code();                                              # BR-SP
$subdivision->name();                                              # São Paulo
$subdivision->country()->name();                                   # Brazil
$subdivision->countryCode()->value;                                # BR
$subdivision->category()->value;                                   # State
$subdivision->category()->isState();                               # true
$subdivision->belongsTo(country: Country::fromString(code: 'BR')); # true
```

`Subdivision::fromString()` raises `InvalidSubdivisionCode` when the code is unknown, and `Subdivision::tryFromString()`
returns `null`. The category is a `SubdivisionCategory`, an enum of the ISO types that also has `isRegion()` and
`isDistrict()`.

### All countries

`Countries::all()` returns every country. `Countries` and `Subdivisions` are collections of
[tiny-blocks/collection](https://github.com/tiny-blocks/collection), with its methods to filter, map, and sort.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;

$countries = Countries::all();

$countries->count(); # 249
$countries->findBy(static fn(Country $country): bool => $country->name() === 'Japan')?->alpha2()->value; # JP
```

### Timezones

`timezones()` returns the IANA timezones of the country, in alphabetical order, from the timezone database of PHP. Each
one is a `Timezone` of [tiny-blocks/time](https://github.com/tiny-blocks/time).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;

$timezones = Country::fromString(code: 'PT')->timezones();

$timezones->count();                                             # 3
$timezones->toStrings();                                         # ["Atlantic/Azores","Atlantic/Madeira","Europe/Lisbon"]
$timezones->default()->value;                                    # Atlantic/Azores
$timezones->contains(iana: 'Europe/Lisbon');                     # true
$timezones->findByIdentifierOrUtc(iana: 'Europe/Lisbon')->value; # Europe/Lisbon
$timezones->findByIdentifierOrUtc(iana: 'Asia/Tokyo')->value;    # UTC
```

**`default()` is not the main timezone of the country.** It is the first in alphabetical order, often a remote place, or
`UTC` when the country has none. When `count()` is greater than 1, let the person or the application choose one of
`all()`.

`contains()` and `findByIdentifierOrUtc()` also accept a former IANA name, such as `Asia/Calcutta`. The timezone found
carries the current name, `Asia/Kolkata`. `CountryTimezones::fromAlpha2()` gives the same collection straight from an
`Alpha2Code`.

### JSON

`json_encode()` writes a country as its Alpha-2 code and a subdivision as its code. `Countries::all()` and
`subdivisions()` become lists of codes. [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) writes the same form
for a value inside another object.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;
use TinyBlocks\Country\Subdivision;

$country = Country::fromString(code: 'AD');

json_encode($country);                               # "AD"
json_encode(Subdivision::fromString(code: 'AD-02')); # "AD-02"
json_encode($country->subdivisions());               # ["AD-02","AD-03","AD-04","AD-05","AD-06","AD-07","AD-08"]
json_encode($country->timezones(), JSON_UNESCAPED_SLASHES);
# {"default":"Europe/Andorra","timezones":{"timezones":["Europe/Andorra"]}}
```

A class that extends `Country` and adds properties is also written as the Alpha-2 code, unless it overrides
`jsonSerialize()`.

## License

**Country** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
