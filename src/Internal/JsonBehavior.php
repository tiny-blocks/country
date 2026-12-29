<?php

declare(strict_types=1);

namespace TinyBlocks\Country\Internal;

trait JsonBehavior
{
    public function jsonSerialize(): mixed
    {
        return json_decode($this->toJson(), true);
    }
}
