<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class AudioSet
{
    public function __construct(
        public ?string $title = null,
        public ?string $foreignLandingUrl = null,
        public ?string $creator = null,
        public ?string $creatorUrl = null,
        public ?string $url = null,
        public ?int $filesize = null,
        public ?string $filetype = null,
    ) {
    }
}
