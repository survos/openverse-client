<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class MediaRecord
{
    public function __construct(
        public MediaType $type,
        public MediaMetadata $metadata,
        /** @var array<string, mixed> */
        public array $raw,
    ) {
    }
}
