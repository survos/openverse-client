<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class Tag
{
    public function __construct(
        public string $name,
        public ?float $accuracy = null,
    ) {
    }
}
