<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class MediaMetadata
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $indexedOn,
        public string $license,
        public ?string $licenseUrl,
        public ?string $attribution,
        public bool $mature,
        public ?string $thumbnail,
        public string $detailUrl,
        public string $relatedUrl,
        /** @var list<Tag>|null */
        public ?array $tags,
        /** @var list<mixed>|null */
        public ?array $fieldsMatched,
        public ?string $title = null,
        public ?string $creator = null,
        public ?string $creatorUrl = null,
        public ?string $licenseVersion = null,
        public ?string $provider = null,
        public ?string $source = null,
        public ?string $foreignLandingUrl = null,
        public ?string $url = null,
        public ?string $category = null,
        public ?string $filetype = null,
        public ?int $filesize = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?int $duration = null,
        public ?int $bitRate = null,
        public ?int $sampleRate = null,
        /** @var list<string>|null */
        public ?array $genres = null,
        /** @var list<AudioFile>|null */
        public ?array $altFiles = null,
        public ?AudioSet $audioSet = null,
        public ?string $waveform = null,
    ) {
    }
}
