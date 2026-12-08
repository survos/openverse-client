<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class SearchQuery
{
    public function __construct(
        public ?string $q = null,
        public ?string $source = null,
        public ?string $license = null,
        public ?string $creator = null,
        public ?string $tags = null,
        public int $page = 1,
        public int $pageSize = 20,
    ) {
        if ($page < 1 || $pageSize < 1) {
            throw new \InvalidArgumentException('Page and page size must be positive.');
        }
    }

    /** @return array<string, string|int> */
    public function parameters(): array
    {
        return array_filter([
            'q' => $this->q,
            'source' => $this->source,
            'license' => $this->license,
            'creator' => $this->creator,
            'tags' => $this->tags,
            'page' => $this->page,
            'page_size' => $this->pageSize,
        ], static fn ($value) => null !== $value);
    }
}
