# Country

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/country/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Country codes](#country-codes)
    + [Country](#country)
        - [Creating from objects](#creating-from-objects)
        - [Creating from string](#creating-from-string)
        - [Safe creation](#safe-creation)
    + [Subdivisions](#subdivisions)
    + [All countries](#all-countries)
    + [Timezones](#timezones)
    + [JSON](#json)
* [License](#license)
* [Contributing](#contributing)

## Overview

Provides [ISO 3166-1](https://www.iso.org/iso-3166-country-codes.html) country and
[ISO 3166-2](https://www.iso.org/glossary-for-iso-3166.html) subdivision value objects for PHP. A `Country` is a lazy
handle over an Alpha-2 code that resolves its name, its Alpha-3 and numeric codes, its
[IANA timezones](https://www.iana.org), and its subdivisions on demand. A `Subdivision` is the same kind of handle one
level down, resolving its name, its category, and its owning country from the ISO 3166-2 code.

Construction works from any of the three code variants (Alpha-2, Alpha-3, or numeric), with automatic conversion between
them. Codes, names, and categories follow the ISO 3166 standard. Country names are English short names, which for a few
countries are shorter than the text ISO publishes, such as `United States` for `United States of America`. The library
builds on the tiny-blocks value-object contract for immutability and structural equality, on tiny-blocks/time for
timezones, and on tiny-blocks/collection for the country and subdivision collections.

## Installation

```bash
composer require tiny-blocks/country
```

## How to use

### Country codes

Each country has three ISO 3166-1 representations: a two-letter `Alpha2Code`, a three-letter `Alpha3Code`, and a
three-digit `NumericCode`. Every code converts to the other two and to its string value.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;

$alpha2 = Alpha2Code::BRAZIL;

$alpha2->value;              # BR
$alpha2->toAlpha3()->value;  # BRA
$alpha2->toNumeric()->value; # 076
$alpha2->toString();         # BR
```

The numeric code keeps the ISO leading zeros as a string and exposes them as an integer through `toInteger`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\NumericCode;

$numeric = NumericCode::BRAZIL;

$numeric->value;             # 076
$numeric->toInteger();       # 76
$numeric->toAlpha2()->value; # BR
$numeric->toAlpha3()->value; # BRA
```

### Country

A `Country` can be created from any code object with `from`, or from a string with `fromString`. The name, both alpha
codes, the numeric code, the timezones, and the subdivisions are read through methods.

#### Creating from objects

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;

$country = Country::from(code: Alpha2Code::BRAZIL);

$country->name();           # Brazil
$country->alpha2()->value;  # BR
$country->alpha3()->value;  # BRA
$country->numeric()->value; # 076
```

The same country is produced from its Alpha-3 or numeric code, since `from` canonicalizes to the Alpha-2 code.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;
use TinyBlocks\Country\NumericCode;

$country = Country::from(code: NumericCode::UNITED_STATES_OF_AMERICA);

$country->name();           # United States
$country->alpha2()->value;  # US
$country->alpha3()->value;  # USA
```

#### Creating from string

`fromString` accepts an Alpha-2, Alpha-3, or numeric code as a string. It throws `InvalidCountryCode` when the string
matches no known code.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;

Country::fromString(code: 'BR')->name();   # Brazil
Country::fromString(code: 'USA')->name();  # United States
Country::fromString(code: '076')->name();  # Brazil
```

#### Safe creation

Use `tryFromString` to validate external input without handling exceptions. It returns `null` when the code matches no
known Alpha-2, Alpha-3, or numeric code.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;

Country::tryFromString(code: 'BR')?->alpha2()->value; # BR
Country::tryFromString(code: 'XYZ');                  # null
```

### Subdivisions

Each `Country` exposes its ISO 3166-2 subdivisions as a `Subdivisions` collection, which may be empty for territories
that have none. A `Subdivision` can also be created directly from its code with `fromString` or `tryFromString`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;
use TinyBlocks\Country\Subdivision;

$subdivision = Subdivision::fromString(code: 'BR-SP');

$subdivision->code();                                              # BR-SP
$subdivision->name();                                              # São Paulo
$subdivision->category()->value;                                   # State
$subdivision->category()->isState();                               # true
$subdivision->country()->name();                                   # Brazil
$subdivision->belongsTo(country: Country::fromString(code: 'BR')); # true
```

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;

$subdivisions = Country::from(code: Alpha2Code::BRAZIL)->subdivisions();

$subdivisions->count();      # 27
$subdivisions->isEmpty();    # false
```

The subdivisions form a list in the order of their codes, with keys that start at zero.

### All countries

`Countries::all` returns every ISO 3166-1 country as a collection of `Country` handles.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Countries;

$countries = Countries::all();

$countries->count(); # 249
```

### Timezones

Every `Country` exposes a `CountryTimezones` collection, built from the IANA timezone database through PHP, in the
alphabetical order of the identifiers.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;

$timezones = Country::from(code: Alpha2Code::JAPAN)->timezones();

$timezones->count();                                 # 1
$timezones->default()->value;                        # Asia/Tokyo
$timezones->contains(iana: 'Asia/Tokyo');            # true
$timezones->contains(iana: 'America/New_York');      # false
$timezones->findByIdentifierOrUtc(iana: 'X')->value; # UTC
```

`default` returns the first identifier, or `UTC` for territories without an assigned timezone. **It is not the main
timezone of the country.** When a country has more than one, the first in alphabetical order is often a remote place, so
do not use it to set the local time of a person. Let the person or the application choose one of `all`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;

$timezones = Country::from(code: Alpha2Code::PORTUGAL)->timezones();

$timezones->count();          # 3
$timezones->toStrings();      # ['Atlantic/Azores', 'Atlantic/Madeira', 'Europe/Lisbon']
$timezones->default()->value; # Atlantic/Azores
```

`contains` and `findByIdentifierOrUtc` also take a former name that the IANA database keeps for backward compatibility.
The timezone found carries the current name.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;

$timezones = Country::from(code: Alpha2Code::INDIA)->timezones();

$timezones->contains(iana: 'Asia/Calcutta');                     # true
$timezones->findByIdentifierOrUtc(iana: 'Asia/Calcutta')->value; # Asia/Kolkata
```

### JSON

Every public value is written by `json_encode` in the form that
[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) gives it inside another object. A class that extends
`Country` and adds properties is also written as the Alpha-2 code, unless it overrides `jsonSerialize`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\Subdivision;

$country = Country::from(code: Alpha2Code::ANDORRA);

json_encode($country);                               # "AD"
json_encode($country->subdivisions());               # ["AD-02","AD-03","AD-04","AD-05","AD-06","AD-07","AD-08"]
json_encode(Subdivision::fromString(code: 'AD-02')); # "AD-02"
json_encode($country->timezones(), JSON_UNESCAPED_SLASHES);
# {"default":"Europe/Andorra","timezones":{"timezones":["Europe/Andorra"]}}
```

## License

Country is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
