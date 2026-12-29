<?php

declare(strict_types=1);

namespace TinyBlocks\Country;

use JsonSerializable;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Country\Internal\JsonBehavior;
use TinyBlocks\Mapper\ElementType;

/**
 * Collection of ISO 3166-2 subdivisions.
 *
 * @extends Collection<Subdivision>
 */
#[ElementType(type: Subdivision::class)]
final class Subdivisions extends Collection implements JsonSerializable
{
    use JsonBehavior;

    /**
     * Returns the name of each subdivision under its ISO 3166-2 code, as a select field needs them.
     *
     * <p>The elements must be subdivisions, which a collection changed by <code>map</code> may not have.</p>
     *
     * @return array<string, string> The names, in the order of the collection (e.g. 'BR-SP' => 'São Paulo').
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->elements() as $subdivision) {
            $names[$subdivision->code()] = $subdivision->name();
        }

        return $names;
    }
}
