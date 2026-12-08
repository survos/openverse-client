<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class AudioFile
{
    public function __construct(
        public string $url,
        public string $filetype,
        public ?int $filesize = null,
        public ?int $bitRate = null,
        public ?int $sampleRate = null,
    ) {
    }
}
