<?php

declare(strict_types=1);

namespace Survos\Openverse;

final class OpenverseApiException extends \RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        public readonly ?string $retryAfter,
        string $reason,
    ) {
        parent::__construct(sprintf('Openverse returned HTTP %d: %s', $statusCode, $reason), $statusCode);
    }
}
