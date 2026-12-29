<?php

declare(strict_types=1);

namespace TinyBlocks\Country;

use JsonSerializable;
use TinyBlocks\Country\Exceptions\InvalidSubdivisionCode;
use TinyBlocks\Country\Internal\JsonBehavior;
use TinyBlocks\Country\Internal\SubdivisionCatalog;
use TinyBlocks\Country\Internal\SubdivisionParents;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * Subdivision of a country identified by its ISO 3166-2 code.
 *
 * <p>A lazy handle that stores only the code. The name, the category, and the owning country are
 * resolved on demand. Equality is by the code alone.</p>
 *
 * @see https://www.iso.org/glossary-for-iso-3166.html
 */
#[Factory(method: 'fromString')]
final readonly class Subdivision implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private function __construct(private string $code)
    {
    }

    /**
     * Creates a Subdivision from an ISO 3166-2 code.
     *
     * @param string $code The subdivision code (e.g. 'BR-SP').
     * @return Subdivision The created Subdivision.
     * @throws InvalidSubdivisionCode If the code matches no known subdivision.
     */
    public static function fromString(string $code): Subdivision
    {
        if (!SubdivisionCatalog::exists(code: $code)) {
            throw new InvalidSubdivisionCode(code: $code);
        }

        return new Subdivision(code: $code);
    }

    /**
     * Creates a Subdivision from an ISO 3166-2 code, or null when the code is unknown.
     *
     * @param string $code The subdivision code (e.g. 'BR-SP').
     * @return Subdivision|null The created Subdivision, or null when the code matches nothing.
     */
    public static function tryFromString(string $code): ?Subdivision
    {
        return SubdivisionCatalog::exists(code: $code) ? new Subdivision(code: $code) : null;
    }

    /**
     * Returns the code.
     *
     * @return string The ISO 3166-2 code (e.g. 'BR-SP').
     */
    public function code(): string
    {
        return $this->code;
    }

    /**
     * Returns the name.
     *
     * @return string The subdivision name (e.g. 'São Paulo').
     */
    public function name(): string
    {
        return SubdivisionCatalog::nameOf(code: $this->code);
    }

    /**
     * Returns the subdivision that this one is part of.
     *
     * <p>It is the level directly above, which may have a parent of its own.</p>
     *
     * @return Subdivision|null The parent, or null when the subdivision is directly under the country.
     */
    public function parent(): ?Subdivision
    {
        return SubdivisionParents::parentOf(code: $this->code);
    }

    /**
     * Returns the Subdivision as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The ISO 3166-2 code, quotes included (e.g. '"BR-SP"').
     */
    public function toJson(): string
    {
        $template = '"%s"';

        return sprintf($template, $this->code);
    }

    /**
     * Returns the country this subdivision belongs to.
     *
     * @return Country The owning country, derived from the code prefix.
     */
    public function country(): Country
    {
        return Country::from(code: $this->countryCode());
    }

    /**
     * Returns the category.
     *
     * @return SubdivisionCategory The subdivision category (the ISO type).
     */
    public function category(): SubdivisionCategory
    {
        return SubdivisionCatalog::categoryOf(code: $this->code);
    }

    /**
     * Tells whether this subdivision belongs to the given country.
     *
     * @param Country $country The country to test ownership against.
     * @return bool True when the owning country and the given one have the same Alpha-2 code.
     */
    public function belongsTo(Country $country): bool
    {
        return $this->countryCode() === $country->alpha2();
    }

    /**
     * Returns the Alpha-2 code of the country this subdivision belongs to.
     *
     * @return Alpha2Code The owning country's Alpha-2 code, derived from the code prefix.
     */
    public function countryCode(): Alpha2Code
    {
        [$prefix] = explode('-', $this->code);

        return Alpha2Code::from($prefix);
    }
}
