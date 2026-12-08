<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class Source
{
    public function __construct(
        public string $sourceName,
        public string $displayName,
        public string $sourceUrl,
        public int $mediaCount,
        public ?string $logoUrl,
    ) {
    }
}
