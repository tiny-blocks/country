# Country

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/country/blob/main/LICENSE)

Documentation: [tiny-blocks.github.io/country](https://tiny-blocks.github.io/country/)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating](#creating)
        - [from](#from)
        - [fromString](#fromstring)
        - [tryFromString](#tryfromstring)
    + [Reading](#reading)
        - [Accessors](#accessors)
    + [Country codes](#country-codes)
        - [Creating a code](#creating-a-code)
        - [Converting a code](#converting-a-code)
    + [Subdivisions](#subdivisions)
        - [Listing subdivisions](#listing-subdivisions)
        - [Creating a subdivision](#creating-a-subdivision)
        - [Reading a subdivision](#reading-a-subdivision)
        - [parent](#parent)
        - [belongsTo](#belongsto)
        - [category](#category)
    + [Countries](#countries)
        - [all](#all)
        - [names](#names)
    + [Timezones](#timezones)
        - [Listing timezones](#listing-timezones)
        - [Creating a list of timezones](#creating-a-list-of-timezones)
        - [default](#default)
        - [contains](#contains)
        - [findByIdentifierOrUtc](#findbyidentifierorutc)
    + [Comparing](#comparing)
        - [equals](#equals)
        - [hashCode](#hashcode)
    + [Converting](#converting)
        - [JSON](#json)
        - [Mapper](#mapper)
* [License](#license)
* [Contributing](#contributing)

## Overview

Value objects for the countries of [ISO 3166-1](https://www.iso.org/iso-3166-country-codes.html) and their subdivisions
of [ISO 3166-2](https://www.iso.org/glossary-for-iso-3166.html), such as states and provinces. A `Country` is created
from its Alpha-2, Alpha-3, or numeric code and gives its name, its other codes, its
[IANA timezones](https://www.iana.org/time-zones), and its subdivisions.

Names are the English short names, which for a few countries are shorter than the ISO text, such as `United States`. The
data comes from [iso-codes](https://salsa.debian.org/iso-codes-team/iso-codes) 4.20.1, with a few names corrected.

## Installation

```bash
composer require tiny-blocks/country
```

## How to use

Create a `Country` from the code you have, and read everything else from it.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;
use TinyBlocks\Country\Subdivision;

$country = Country::fromString(code: 'BR');

$country->name();                  # Brazil
$country->alpha3()->value;         # BRA
$country->subdivisions()->count(); # 27

Country::from(code: Alpha2Code::JAPAN)->timezones()->toStrings(); # ['Asia/Tokyo']
Subdivision::fromString(code: 'BR-SP')->name();                   # São Paulo
Countries::all()->count();                                        # 249
```

The short examples below use the same imports.

### Creating

#### from

Creates a country from a case of `Alpha2Code`, `Alpha3Code`, or `NumericCode`.

```php
Country::from(code: Alpha2Code::JAPAN)->name(); # Japan
```

#### fromString

Creates a country from the text of any of the three codes. Letters are accepted in upper case only.

```php
Country::fromString(code: 'USA')->name(); # United States
Country::fromString(code: '076')->name(); # Brazil
```

Raises `TinyBlocks\Country\Exceptions\InvalidCountryCode` when the text matches no code.

#### tryFromString

Does the same as [fromString](#fromstring), and returns `null` when the text matches no code. Use it to validate input.

```php
Country::tryFromString(code: 'br'); # null
```

### Reading

#### Accessors

| Method       | Returns                             | For South Korea                                  |
|--------------|-------------------------------------|--------------------------------------------------|
| `name`       | The English short name.             | `Korea, Republic of`                             |
| `alpha2`     | The `Alpha2Code`, of two letters.   | `Alpha2Code::SOUTH_KOREA`, with the value `KR`   |
| `alpha3`     | The `Alpha3Code`, of three letters. | `Alpha3Code::SOUTH_KOREA`, with the value `KOR`  |
| `numeric`    | The `NumericCode`, of three digits. | `NumericCode::SOUTH_KOREA`, with the value `410` |
| `commonName` | The everyday English name.          | `South Korea`                                    |

[subdivisions](#listing-subdivisions) and [timezones](#listing-timezones) have their own topics.

### Country codes

`Alpha2Code`, `Alpha3Code`, and `NumericCode` are enums with one case per country, named the same in the three. All
implement `CountryCode`, so a method can accept any of them.

#### Creating a code

Each enum has `fromString`, and `tryFromString`, which returns `null` when the text is not a code of that kind.

```php
Alpha2Code::fromString(code: 'BR')->name; # BRAZIL
Alpha2Code::tryFromString(code: 'BRA');   # null
```

`NumericCode` also has `fromInteger` and `tryFromInteger`, for a code stored as an integer.

```php
NumericCode::fromInteger(code: 76)->name; # BRAZIL
```

Raises `ValueError`, a native exception of PHP, when `fromString` or `fromInteger` receives an unknown code.

#### Converting a code

Every code converts to the other two kinds and to text.

```php
Alpha2Code::BRAZIL->toAlpha3()->toString();   # BRA
Alpha2Code::BRAZIL->toNumeric()->toString();  # 076
Alpha2Code::BRAZIL->toNumeric()->toInteger(); # 76
```

| Method                              | Returns                                                     |
|-------------------------------------|-------------------------------------------------------------|
| `toAlpha2`, `toAlpha3`, `toNumeric` | The code of the same country in that kind.                  |
| `toString`                          | The code as text. The numeric code keeps its leading zeros. |
| `toInteger`, only in `NumericCode`  | The code as an integer, without leading zeros.              |

### Subdivisions

#### Listing subdivisions

`subdivisions` returns the subdivisions of a country, in the order of their codes. It is empty for the territories that
have none. The result is a [collection](https://github.com/tiny-blocks/collection), with its methods to filter, map, and
sort.

```php
Country::fromString(code: 'BR')->subdivisions()->first()->name(); # Acre
Country::fromString(code: 'AW')->subdivisions()->isEmpty();       # true
```

#### Creating a subdivision

`Subdivision` has `fromString`, and `tryFromString`, which returns `null` when the code is unknown.

```php
Subdivision::fromString(code: 'BR-SP')->name(); # São Paulo
Subdivision::tryFromString(code: 'BR-XX');      # null
```

Raises `InvalidSubdivisionCode` when `fromString` receives an unknown code.

#### Reading a subdivision

| Method        | Returns                           | For `BR-SP`                  |
|---------------|-----------------------------------|------------------------------|
| `code`        | The ISO 3166-2 code.              | `BR-SP`                      |
| `name`        | The name.                         | `São Paulo`                  |
| `parent`      | The [parent](#parent).            | `null`                       |
| `category`    | The [category](#category).        | `SubdivisionCategory::STATE` |
| `country`     | The `Country` it belongs to.      | Brazil                       |
| `countryCode` | The `Alpha2Code` of that country. | `Alpha2Code::BRAZIL`         |

#### parent

Returns the subdivision directly above, such as the region of a province, or `null` when it is directly under the
country.

```php
Subdivision::fromString(code: 'IT-MI')->parent()?->name(); # Lombardia
Subdivision::fromString(code: 'IT-25')->parent();          # null
```

#### belongsTo

Tells whether the subdivision belongs to a country. Use it to check an address.

```php
$brazil = Country::from(code: Alpha2Code::BRAZIL);
Subdivision::fromString(code: 'BR-SP')->belongsTo(country: $brazil); # true
```

#### category

Returns a `SubdivisionCategory`, an enum of the types that ISO publishes. `isState`, `isRegion`, and `isDistrict` test
three of them, and only match that exact type. An `Autonomous region`, for example, is not a region.

```php
Subdivision::fromString(code: 'BR-SP')->category()->value;     # State
Subdivision::fromString(code: 'BR-SP')->category()->isState(); # true
```

### Countries

#### all

Returns every country, in a [collection](https://github.com/tiny-blocks/collection).

```php
$isJapan = static fn(Country $country): bool => $country->name() === 'Japan';
Countries::all()->findBy($isJapan)->alpha2()->value; # JP
```

#### names

Returns the names under their codes, in the order of the collection. Use it to fill a select field. `Subdivisions` has
it too.

```php
Countries::all()->slice(offset: 0, length: 2)->names();            # ['AF' => 'Afghanistan', 'AL' => 'Albania']
Country::fromString(code: 'BR')->subdivisions()->names()['BR-SP']; # São Paulo
```

### Timezones

#### Listing timezones

`timezones` returns a `CountryTimezones`, with the IANA timezones of the country in alphabetical order. They come from
the timezone database of PHP.

```php
Country::fromString(code: 'PT')->timezones()->toStrings(); # ['Atlantic/Azores', 'Atlantic/Madeira', 'Europe/Lisbon']
```

| Method      | Returns                                                                           |
|-------------|-----------------------------------------------------------------------------------|
| `all`       | A list of `Timezone`, of [tiny-blocks/time](https://github.com/tiny-blocks/time). |
| `count`     | The number of timezones.                                                          |
| `toStrings` | A list of names.                                                                  |

#### Creating a list of timezones

`CountryTimezones::fromAlpha2` creates the list of `timezones` from an `Alpha2Code`. `CountryTimezones::from` creates
one from the `Timezones` that you give, in that order. It does not check that they belong to one country.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Alpha2Code;
use TinyBlocks\Country\CountryTimezones;
use TinyBlocks\Time\Timezones;

CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN)->toStrings(); # ['Asia/Tokyo']

$timezones = Timezones::fromStrings('Europe/Lisbon', 'Atlantic/Azores');
CountryTimezones::from(timezones: $timezones)->default()->value; # Europe/Lisbon
```

#### default

Returns the first timezone of the list, or `UTC` when the list is empty.

```php
Country::fromString(code: 'PT')->timezones()->default()->value; # Atlantic/Azores
```

**It is not the main timezone of the country**, and is often a remote place. When there is more than one, let the person
or the application choose one of `all`.

#### contains

Tells whether the country has a timezone. A former IANA name counts as its current one.

```php
$timezones = Country::fromString(code: 'IN')->timezones();
$timezones->contains(iana: 'Asia/Calcutta');    # true
$timezones->contains(iana: 'America/New_York'); # false
```

#### findByIdentifierOrUtc

Returns the timezone with that name, or `UTC` when the country does not have it. A former name finds the current one.

```php
$timezones = Country::fromString(code: 'IN')->timezones();
$timezones->findByIdentifierOrUtc(iana: 'Asia/Calcutta')->value; # Asia/Kolkata
$timezones->findByIdentifierOrUtc(iana: 'Asia/Tokyo')->value;    # UTC
```

### Comparing

#### equals

Tells whether two countries have the same Alpha-2 code, whatever code created them. Subdivisions are compared by their
code, and two lists of timezones by their names.

```php
$brazil = Country::from(code: Alpha2Code::BRAZIL);
$brazil->equals(other: Country::fromString(code: '076')); # true
```

A class that extends `Country` is never equal to a `Country`.

#### hashCode

Returns the same text for equal values. Use it as an array key. Do not store it, since it is only guaranteed to be the
same within one process.

```php
$brazil = Country::from(code: Alpha2Code::BRAZIL);
$brazil->hashCode() === Country::fromString(code: '076')->hashCode(); # true
```

### Converting

#### JSON

`json_encode` writes each value in the form below. [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) writes the
same form for a value inside another object.

```php
json_encode(['country' => Country::fromString(code: 'AD')]); # {"country":"AD"}
```

| Value                       | JSON                                                                        |
|-----------------------------|-----------------------------------------------------------------------------|
| `Country`                   | `"AD"`                                                                      |
| `Subdivision`               | `"AD-02"`                                                                   |
| `Countries`, `Subdivisions` | `["AD-02","AD-03","AD-04"]`                                                 |
| `CountryTimezones`          | `{"default":"Europe/Andorra","timezones":{"timezones":["Europe/Andorra"]}}` |

Each value of the table also has `toJson`, which returns the same JSON as text.

```php
Country::fromString(code: 'AD')->toJson(); # "AD"
```

A collection that was filtered or sorted keeps its keys and may become an object. When the reader expects a list, call
its `toJson` with `TinyBlocks\Collection\KeyPreservation::DISCARD`.

`json_encode` also writes a class that extends `Country` as the Alpha-2 code, unless it overrides `toJson`. The
mapper, and a `Countries` that holds it, write all its properties.

#### Mapper

[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) builds your objects from arrays or JSON, and writes them
back.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\Country;
use TinyBlocks\Country\Subdivision;
use TinyBlocks\Country\Subdivisions;
use TinyBlocks\Mapper\Mapper;

final readonly class Carrier
{
    public function __construct(public Country $country, public Subdivision $hub, public Subdivisions $serves)
    {
    }
}

$mapper = Mapper::create();
$source = '{"country":"BR","hub":"BR-SP","serves":["BR-RJ","BR-SP"]}';
$carrier = $mapper->toObject(type: Carrier::class, source: $source);

$carrier->serves->first()->name(); # Rio de Janeiro
$mapper->toJson(source: $carrier); # {"country":"BR","hub":"BR-SP","serves":["BR-RJ","BR-SP"]}
```

* An unknown subdivision raises `InvalidSubdivisionCode`. An unknown country raises
  `TinyBlocks\Mapper\Exceptions\UnmappableSource`.
* A `Country` is read from its Alpha-2 code only.
* **Every element of `Countries` is read as a `Country`.** An element of a class that extends `Country` loses the
  properties that the class adds.
* The `default` of a `CountryTimezones` is not read. It is the first timezone of the list that is read.

## License

**Country** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
