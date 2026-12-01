<?php

declare(strict_types=1);

namespace ActivitySmith;

final class LiveActivityAction
{
    /**
     * @param array<string,mixed>|null $body
     * @return array<string,mixed>
     */
    public static function make(
        string $title,
        string $type,
        string $url,
        ?string $method = null,
        ?array $body = null,
        ?bool $dismissAfterAction = null
    ): array {
        return array_filter(
            [
                'title' => $title,
                'type' => $type,
                'url' => $url,
                'method' => $method,
                'body' => $body,
                'dismiss_after_action' => $dismissAfterAction,
            ],
            static fn (mixed $value): bool => $value !== null
        );
    }
}
