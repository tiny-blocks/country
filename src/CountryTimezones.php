<?php

declare(strict_types=1);

namespace TinyBlocks\Country;

use Countable;
use DateTimeZone;
use JsonSerializable;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Country\Internal\FormerTimezoneNames;
use TinyBlocks\Time\Timezone;
use TinyBlocks\Time\Timezones;
use TinyBlocks\Vo\ValueObject;

/**
 * Collection of Timezone objects for a country.
 *
 * <p>Built from PHP's ICU/IANA timezone database, the authoritative source for timezone data. The entries come in
 * the alphabetical order of their identifiers, which says nothing about how many people live in each one.</p>
 *
 * <p>Two instances are equal when they hold the same identifiers in the same order.</p>
 */
final readonly class CountryTimezones implements ValueObject, Countable, JsonSerializable
{
    private function __construct(private Timezone $default, private Timezones $timezones)
    {
    }

    /**
     * Creates a CountryTimezones from an Alpha-2 country code.
     *
     * @param Alpha2Code $alpha2 The Alpha-2 country code (e.g. "US" for United States).
     * @return CountryTimezones A new instance containing the timezones for the specified country.
     */
    public static function fromAlpha2(Alpha2Code $alpha2): CountryTimezones
    {
        $identifiers = DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $alpha2->value);
        $timezones = Timezones::fromStrings(...$identifiers);
        $default = ($timezones->all()[0] ?? Timezone::utc());

        return new CountryTimezones(default: $default, timezones: $timezones);
    }

    /**
     * Returns all Timezone objects for this country.
     *
     * @return list<Timezone> The list of all timezone objects.
     */
    public function all(): array
    {
        return $this->timezones->all();
    }

    /**
     * Returns the number of timezones for this country.
     *
     * @return int The total number of timezone identifiers.
     */
    public function count(): int
    {
        return $this->timezones->count();
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof CountryTimezones && $this->toStrings() === $other->toStrings();
    }

    /**
     * Returns the first Timezone of this country in alphabetical order.
     *
     * <p>It is not the main timezone of the country. When the country has more than one, the first is often a remote
     * place, such as <code>America/Adak</code> for the United States and <code>Atlantic/Azores</code> for Portugal.
     * Use it only when {@see CountryTimezones::count()} is 1, and otherwise let the user or the application pick one
     * of {@see CountryTimezones::all()}.</p>
     *
     * @return Timezone The first timezone of the country, or UTC when the country has none.
     */
    public function default(): Timezone
    {
        return $this->default;
    }

    /**
     * Tells whether the given IANA identifier belongs to this country's timezones.
     *
     * <p>A former name counts as its current one, so India contains <code>Asia/Calcutta</code>.</p>
     *
     * @param string $iana The IANA timezone identifier to check (e.g. America/New_York).
     * @return bool True if the identifier belongs to this country, false otherwise.
     */
    public function contains(string $iana): bool
    {
        return $this->timezones->contains(iana: $iana)
            || $this->timezones->contains(iana: FormerTimezoneNames::currentNameOf(iana: $iana));
    }

    public function hashCode(): string
    {
        return Collection::createFrom(elements: $this->toStrings())->hashCode();
    }

    /**
     * Returns all timezone identifiers as plain strings.
     *
     * @return list<string> The list of IANA timezone identifier strings.
     */
    public function toStrings(): array
    {
        return $this->timezones->toStrings();
    }

    /**
     * Returns the timezones as the structure the mapper writes.
     *
     * @return array{default: string, timezones: array{timezones: list<string>}} The first identifier under the key
     *     <code>default</code>, and all of them under <code>timezones</code>.
     */
    public function jsonSerialize(): array
    {
        return ['default' => $this->default->value, 'timezones' => $this->timezones->jsonSerialize()];
    }

    /**
     * Finds a Timezone object by its IANA identifier.
     *
     * <p>A former name finds its current one, so <code>Asia/Calcutta</code> returns <code>Asia/Kolkata</code>.</p>
     *
     * @param string $iana The IANA timezone identifier to find (e.g. America/New_York).
     * @return Timezone The corresponding Timezone object if found, or UTC if not found.
     */
    public function findByIdentifierOrUtc(string $iana): Timezone
    {
        $timezone = $this->timezones->findByIdentifier(iana: $iana);

        return is_null($timezone)
            ? $this->timezones->findByIdentifierOrUtc(iana: FormerTimezoneNames::currentNameOf(iana: $iana))
            : $timezone;
    }
}
