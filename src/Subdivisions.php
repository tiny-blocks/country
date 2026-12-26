<?php

declare(strict_types=1);

namespace TinyBlocks\Country;

use JsonSerializable;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ElementType;

/**
 * Collection of ISO 3166-2 subdivisions.
 *
 * @extends Collection<Subdivision>
 */
#[ElementType(type: Subdivision::class)]
final class Subdivisions extends Collection implements JsonSerializable
{
    /**
     * Returns the collection as the structure the mapper writes.
     *
     * @return array<int|string, mixed> The ISO 3166-2 codes, under the keys of the collection.
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
