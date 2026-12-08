<?php

declare(strict_types=1);

namespace Survos\Openverse;

final readonly class SearchPage
{
    public function __construct(
        public int $page,
        public int $pageCount,
        public int $pageSize,
        public int $resultCount,
        /** @var list<MediaRecord> */
        public array $results,
        /** @var list<array<string, mixed>> */
        public array $warnings,
    ) {
    }
}
