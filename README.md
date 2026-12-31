# Country

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/country/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Country](#country-1)
    + [Subdivision](#subdivision)
    + [SubdivisionCategory](#subdivisioncategory-1)
    + [Subdivisions](#subdivisions)
    + [Countries](#countries)
    + [CountryTimezones](#countrytimezones-1)
    + [CountryCode](#countrycode)
    + [Alpha2Code](#alpha2code)
    + [Alpha3Code](#alpha3code)
    + [NumericCode](#numericcode)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Country](https://tiny-blocks.github.io/country/) gives value objects for the countries of
[ISO 3166-1](https://www.iso.org/iso-3166-country-codes.html) and their subdivisions of
[ISO 3166-2](https://www.iso.org/glossary-for-iso-3166.html), such as states and provinces. A `Country` is created from
its Alpha-2, Alpha-3, or numeric code and gives its name, its other codes, its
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

The short examples below use the classes of the same namespace, `TinyBlocks\Country`.

The exceptions are in `TinyBlocks\Country\Exceptions`.

### Country

A country of ISO 3166-1. It can be extended by a class that adds methods, or properties with a default value. That class
cannot declare a constructor.

#### Country::from

Creates a country from a case of [Alpha2Code](#alpha2code), [Alpha3Code](#alpha3code), or [NumericCode](#numericcode).

```php
Country::from(code: Alpha2Code::JAPAN)->name(); # Japan
```

#### Country::fromString

Creates a country from the text of any of the three codes. Letters are accepted in upper case only.

```php
Country::fromString(code: 'USA')->name(); # United States
Country::fromString(code: '076')->name(); # Brazil
```

Raises `InvalidCountryCode` when the text matches no code.

#### Country::tryFromString

Does the same as [Country::fromString](#countryfromstring), and returns `null` when the text matches no code. Use it to
validate input.

```php
Country::tryFromString(code: 'br'); # null
```

#### Country::name

Returns the English short name.

```php
Country::fromString(code: 'KR')->name(); # Korea, Republic of
```

#### Country::commonName

Returns the everyday English name. It differs from [Country::name](#countryname) only where that one is formal or
inverted.

```php
Country::fromString(code: 'KR')->commonName(); # South Korea
```

#### Country::alpha2

Returns the code of two letters, as an [Alpha2Code](#alpha2code).

```php
Country::fromString(code: 'KR')->alpha2();        # Alpha2Code::SOUTH_KOREA
Country::fromString(code: 'KR')->alpha2()->value; # KR
```

#### Country::alpha3

Returns the code of three letters, as an [Alpha3Code](#alpha3code).

```php
Country::fromString(code: 'KR')->alpha3();        # Alpha3Code::SOUTH_KOREA
Country::fromString(code: 'KR')->alpha3()->value; # KOR
```

#### Country::numeric

Returns the code of three digits, as a [NumericCode](#numericcode).

```php
Country::fromString(code: 'KR')->numeric();        # NumericCode::SOUTH_KOREA
Country::fromString(code: 'KR')->numeric()->value; # 410
```

#### Country::subdivisions

Returns the [Subdivisions](#subdivisions) of the country, in the order of their codes. It is empty for the territories
that have none.

```php
Country::fromString(code: 'BR')->subdivisions()->first()->name(); # Acre
Country::fromString(code: 'AW')->subdivisions()->isEmpty();       # true
```

#### Country::timezones

Returns the timezones of the country in alphabetical order, as a [CountryTimezones](#countrytimezones-1). They come from
the timezone database of PHP.

```php
Country::fromString(code: 'PT')->timezones()->toStrings(); # ['Atlantic/Azores', 'Atlantic/Madeira', 'Europe/Lisbon']
```

#### Country::equals

Tells whether two countries have the same Alpha-2 code, whatever code created them.

```php
$brazil = Country::from(code: Alpha2Code::BRAZIL);
$brazil->equals(other: Country::fromString(code: '076')); # true
```

A class that extends `Country` is never equal to a `Country`.

#### Country::hashCode

Returns the same text for equal values. Use it as an array key. Do not store it, since it is only guaranteed to be the
same within one process.

```php
$brazil = Country::from(code: Alpha2Code::BRAZIL);
$brazil->hashCode() === Country::fromString(code: '076')->hashCode(); # true
```

#### Country::toJson

Returns the Alpha-2 code as JSON, the same form that `json_encode` writes.

```php
Country::fromString(code: 'AD')->toJson();                   # "AD"
json_encode(['country' => Country::fromString(code: 'AD')]); # {"country":"AD"}
```

`json_encode` also writes a class that extends `Country` as the Alpha-2 code, unless it overrides `toJson`.
[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), and a [Countries](#countries) that holds it, write all its
properties.

### Subdivision

A subdivision of ISO 3166-2, such as a state or a province.

#### Subdivision::fromString

Creates a subdivision from its ISO 3166-2 code.

```php
Subdivision::fromString(code: 'BR-SP')->name(); # São Paulo
```

Raises `InvalidSubdivisionCode` when the code is unknown.

#### Subdivision::tryFromString

Does the same as [Subdivision::fromString](#subdivisionfromstring), and returns `null` when the code is unknown.

```php
Subdivision::tryFromString(code: 'BR-XX'); # null
```

#### Subdivision::code

Returns the ISO 3166-2 code.

```php
$isSaoPaulo = static fn(Subdivision $subdivision): bool => $subdivision->name() === 'São Paulo';
Country::fromString(code: 'BR')->subdivisions()->findBy($isSaoPaulo)->code(); # BR-SP
```

#### Subdivision::name

Returns the name.

```php
Subdivision::fromString(code: 'JP-13')->name(); # Tokyo
```

#### Subdivision::category

Returns the type of the subdivision, as a [SubdivisionCategory](#subdivisioncategory-1).

```php
Subdivision::fromString(code: 'BR-SP')->category(); # SubdivisionCategory::STATE
```

#### Subdivision::parent

Returns the subdivision directly above, such as the region of a province, or `null` when it is directly under the
country.

```php
Subdivision::fromString(code: 'IT-MI')->parent()?->name(); # Lombardia
Subdivision::fromString(code: 'IT-25')->parent();          # null
```

#### Subdivision::country

Returns the [Country](#country-1) it belongs to.

```php
Subdivision::fromString(code: 'BR-SP')->country()->name(); # Brazil
```

#### Subdivision::countryCode

Returns the [Alpha2Code](#alpha2code) of the country it belongs to.

```php
Subdivision::fromString(code: 'BR-SP')->countryCode(); # Alpha2Code::BRAZIL
```

#### Subdivision::belongsTo

Tells whether the subdivision belongs to a country. Use it to check an address.

```php
$brazil = Country::from(code: Alpha2Code::BRAZIL);
Subdivision::fromString(code: 'BR-SP')->belongsTo(country: $brazil); # true
```

#### Subdivision::equals

Tells whether two subdivisions have the same code.

```php
$state = Subdivision::fromString(code: 'BR-SP');
$state->equals(other: Subdivision::fromString(code: 'BR-RJ')); # false
```

#### Subdivision::hashCode

Returns the same text for equal subdivisions, by the rules of [Country::hashCode](#countryhashcode).

```php
$region = Subdivision::fromString(code: 'IT-MI')->parent();
$region->hashCode() === Subdivision::fromString(code: 'IT-25')->hashCode(); # true
```

#### Subdivision::toJson

Returns the code as JSON, the same form that `json_encode` writes.

```php
Subdivision::fromString(code: 'AD-02')->toJson(); # "AD-02"
```

### SubdivisionCategory

An enum of the types that ISO publishes. The value of a case is the text of ISO, such as `State` for `STATE`, `Province`
for `PROVINCE`, and `Autonomous region` for `AUTONOMOUS_REGION`.

The three methods below match only that exact type. An `Autonomous region`, for example, is not a region. For any other
type, compare the case with `===`.

#### SubdivisionCategory::isState

Tells whether the type is `State`.

```php
Subdivision::fromString(code: 'BR-SP')->category()->isState(); # true
```

#### SubdivisionCategory::isRegion

Tells whether the type is `Region`.

```php
Subdivision::fromString(code: 'IT-25')->category()->isRegion(); # true
SubdivisionCategory::AUTONOMOUS_REGION->isRegion();             # false
```

#### SubdivisionCategory::isDistrict

Tells whether the type is `District`.

```php
Subdivision::fromString(code: 'BR-SP')->category()->isDistrict(); # false
```

### Subdivisions

A list of [Subdivision](#subdivision). It is a [collection](https://github.com/tiny-blocks/collection), with its methods
to filter, map, and sort. In JSON, it is the list of the codes, by the rules of [Countries](#countries).

#### Subdivisions::names

Returns the names under their codes, in the order of the collection. Use it to fill a select field.

```php
Country::fromString(code: 'BR')->subdivisions()->names()['BR-SP']; # São Paulo
```

The elements must still be subdivisions, which is not the case after a `map` that returned something else.

### Countries

A list of [Country](#country-1). It is a [collection](https://github.com/tiny-blocks/collection), with its methods to
filter, map, and sort.

In JSON, it is the list of the Alpha-2 codes. A collection that was filtered or sorted keeps its keys and may become an
object. When the reader expects a list, call its `toJson` with `KeyPreservation::DISCARD`:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Collection\KeyPreservation;
use TinyBlocks\Country\Countries;
use TinyBlocks\Country\Country;

$isIberian = static fn(Country $country): bool => in_array($country->alpha2()->value, ['ES', 'PT'], strict: true);
$countries = Countries::all()->filter($isIberian);

$countries->toJson();                                          # {"177":"PT","208":"ES"}
$countries->toJson(keyPreservation: KeyPreservation::DISCARD); # ["PT","ES"]
```

#### Countries::all

Returns every country.

```php
$isJapan = static fn(Country $country): bool => $country->name() === 'Japan';
Countries::all()->findBy($isJapan)->alpha2()->value; # JP
```

#### Countries::names

Returns the names under their Alpha-2 codes, in the order of the collection. Use it to fill a select field.

```php
Countries::all()->slice(offset: 0, length: 2)->names(); # ['AF' => 'Afghanistan', 'AL' => 'Albania']
```

The elements must still be countries, which is not the case after a `map` that returned something else.

### CountryTimezones

The IANA timezones of a country. [Country::timezones](#countrytimezones) returns one. Each timezone is a `Timezone` of
[tiny-blocks/time](https://github.com/tiny-blocks/time).

#### CountryTimezones::from

Creates the list from the `Timezones` that you give, in that order. It does not check that they belong to one country.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Country\CountryTimezones;
use TinyBlocks\Time\Timezones;

$timezones = Timezones::fromStrings('Europe/Lisbon', 'Atlantic/Azores');

CountryTimezones::from(timezones: $timezones)->default()->value; # Europe/Lisbon
```

#### CountryTimezones::fromAlpha2

Creates the same list as [Country::timezones](#countrytimezones), from an [Alpha2Code](#alpha2code).

```php
CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN)->toStrings(); # ['Asia/Tokyo']
```

#### CountryTimezones::default

Returns the first timezone of the list, or `UTC` when the list is empty.

```php
Country::fromString(code: 'PT')->timezones()->default()->value; # Atlantic/Azores
```

**It is not the main timezone of the country**, and is often a remote place. When there is more than one, let the person
or the application choose one of [CountryTimezones::all](#countrytimezonesall).

#### CountryTimezones::all

Returns the timezones as an array of `Timezone`.

```php
Country::fromString(code: 'PT')->timezones()->all()[2]->value; # Europe/Lisbon
```

#### CountryTimezones::count

Returns the number of timezones.

```php
Country::fromString(code: 'PT')->timezones()->count(); # 3
```

#### CountryTimezones::contains

Tells whether the country has a timezone. A former IANA name counts as its current one.

```php
$timezones = Country::fromString(code: 'IN')->timezones();
$timezones->contains(iana: 'Asia/Calcutta');    # true
$timezones->contains(iana: 'America/New_York'); # false
```

#### CountryTimezones::findByIdentifierOrUtc

Returns the timezone with that name, or `UTC` when the country does not have it. A former name finds the current one.

```php
$timezones = Country::fromString(code: 'IN')->timezones();
$timezones->findByIdentifierOrUtc(iana: 'Asia/Calcutta')->value; # Asia/Kolkata
$timezones->findByIdentifierOrUtc(iana: 'Asia/Tokyo')->value;    # UTC
```

#### CountryTimezones::equals

Tells whether two lists have the same names in the same order.

```php
$timezones = Country::fromString(code: 'JP')->timezones();
$timezones->equals(other: CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN)); # true
```

#### CountryTimezones::hashCode

Returns the same text for equal lists, by the rules of [Country::hashCode](#countryhashcode).

```php
$timezones = Country::fromString(code: 'JP')->timezones();
$timezones->hashCode() === CountryTimezones::fromAlpha2(alpha2: Alpha2Code::JAPAN)->hashCode(); # true
```

#### CountryTimezones::toStrings

Returns the names as an array of texts.

```php
Country::fromString(code: 'IN')->timezones()->toStrings(); # ['Asia/Kolkata']
```

#### CountryTimezones::toJson

Returns the default and the list as JSON, the same form that `json_encode` writes.

```php
$timezones = Country::fromString(code: 'AD')->timezones();
$timezones->toJson(); # {"default":"Europe\/Andorra","timezones":{"timezones":["Europe\/Andorra"]}}
```

### CountryCode

The interface of [Alpha2Code](#alpha2code), [Alpha3Code](#alpha3code), and [NumericCode](#numericcode), so a method can
accept any of them. The three are enums with one case per country, named the same in all of them. `LIBYA` is a constant
with the case `LIBYAN_ARAB_JAMAHIRIYA`.

#### CountryCode::toAlpha2

Returns the [Alpha2Code](#alpha2code) of the same country.

```php
Alpha3Code::BRAZIL->toAlpha2(); # Alpha2Code::BRAZIL
```

#### CountryCode::toAlpha3

Returns the [Alpha3Code](#alpha3code) of the same country.

```php
Alpha2Code::BRAZIL->toAlpha3()->toString(); # BRA
```

#### CountryCode::toNumeric

Returns the [NumericCode](#numericcode) of the same country.

```php
Alpha2Code::BRAZIL->toNumeric(); # NumericCode::BRAZIL
```

#### CountryCode::toString

Returns the code as text. The numeric code keeps its leading zeros.

```php
Alpha2Code::BRAZIL->toNumeric()->toString(); # 076
```

### Alpha2Code

An enum of the codes of two letters. It implements [CountryCode](#countrycode).

#### Alpha2Code::fromString

Returns the case of a code.

```php
Alpha2Code::fromString(code: 'BR')->name; # BRAZIL
```

Raises `ValueError`, a native exception of PHP, when the text is not a code of this kind.

#### Alpha2Code::tryFromString

Does the same as [Alpha2Code::fromString](#alpha2codefromstring), and returns `null` when the text is not a code of this
kind.

```php
Alpha2Code::tryFromString(code: 'BRA'); # null
```

### Alpha3Code

An enum of the codes of three letters. It implements [CountryCode](#countrycode).

#### Alpha3Code::fromString

Returns the case of a code.

```php
Alpha3Code::fromString(code: 'BRA')->name; # BRAZIL
```

Raises `ValueError` when the text is not a code of this kind.

#### Alpha3Code::tryFromString

Does the same as [Alpha3Code::fromString](#alpha3codefromstring), and returns `null` when the text is not a code of this
kind.

```php
Alpha3Code::tryFromString(code: 'BR'); # null
```

### NumericCode

An enum of the codes of three digits, which are texts because of their leading zeros. It implements
[CountryCode](#countrycode).

#### NumericCode::fromString

Returns the case of a code.

```php
NumericCode::fromString(code: '076')->name; # BRAZIL
```

Raises `ValueError` when the text is not a code of this kind.

#### NumericCode::tryFromString

Does the same as [NumericCode::fromString](#numericcodefromstring), and returns `null` when the text is not a code of
this kind.

```php
NumericCode::tryFromString(code: '76'); # null
```

#### NumericCode::fromInteger

Returns the case of a code that is stored as an integer.

```php
NumericCode::fromInteger(code: 76)->name; # BRAZIL
```

Raises `ValueError` when the number is not a code.

#### NumericCode::tryFromInteger

Does the same as [NumericCode::fromInteger](#numericcodefrominteger), and returns `null` when the number is not a code.

```php
NumericCode::tryFromInteger(code: 999); # null
```

#### NumericCode::toInteger

Returns the code as an integer, without leading zeros.

```php
NumericCode::BRAZIL->toInteger(); # 76
```

## FAQ

### 01. How are countries read from JSON into my objects?

With [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), which builds your objects from arrays or JSON, and
writes them back in the same form as `json_encode`.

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

An unknown subdivision raises `InvalidSubdivisionCode`. An unknown country raises
`TinyBlocks\Mapper\Exceptions\UnmappableSource`.

A `Country` is read from its Alpha-2 code only.

**Every element of `Countries` is read as a `Country`.** An element of a class that extends `Country` loses the
properties that the class adds.

The `default` of a `CountryTimezones` is not read. It is the first timezone of the list that is read.

## License

**Country** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
