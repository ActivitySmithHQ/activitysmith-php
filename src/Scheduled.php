<?php

declare(strict_types=1);

namespace ActivitySmith;

use ActivitySmith\Generated\Api\SchedulingApi;
use InvalidArgumentException;

/**
 * Push Notifications and Live Activity updates scheduled with `sendAt` or `sendInSeconds`.
 */
final class Scheduled
{
    public function __construct(private SchedulingApi $api)
    {
    }

    /**
     * Lists the Push Notifications and Live Activity updates you scheduled.
     * Filter by status `scheduled` to see what is still waiting.
     *
     * @param string|null $status `scheduled`, `sending`, `sent`, `failed`, or `cancelled`.
     * @param string|null $kind `push_notification`, `live_activity_stream_set`, or `live_activity_stream_end`.
     * @param string|null $streamKey Only updates for this Live Activity stream.
     * @param int|null $limit Maximum number to return, 1 to 100. The API default is 50.
     * @param int|null $offset Number to skip, for paging. Use `meta.next_offset` from the previous page.
     */
    public function list(
        ?string $status = null,
        ?string $kind = null,
        ?string $streamKey = null,
        ?int $limit = null,
        ?int $offset = null
    ): mixed {
        return $this->api->listScheduledSends($status, $kind, $streamKey, $limit, $offset);
    }

    /**
     * Returns one scheduled send with its status and, after it goes out, its result.
     */
    public function get(string $scheduleId): mixed
    {
        return $this->api->getScheduledSend($scheduleId);
    }

    /**
     * Cancels a scheduled send before it goes out.
     */
    public function cancel(string $scheduleId): mixed
    {
        return $this->api->cancelScheduledSend($scheduleId);
    }

    // Generated-style aliases.
    public function listScheduledSends(
        ?string $status = null,
        ?string $kind = null,
        ?string $streamKey = null,
        ?int $limit = null,
        ?int $offset = null,
        string $contentType = SchedulingApi::contentTypes['listScheduledSends'][0]
    ): mixed {
        return $this->api->listScheduledSends($status, $kind, $streamKey, $limit, $offset, $contentType);
    }

    public function getScheduledSend(
        string $scheduleId,
        string $contentType = SchedulingApi::contentTypes['getScheduledSend'][0]
    ): mixed {
        return $this->api->getScheduledSend($scheduleId, $contentType);
    }

    public function cancelScheduledSend(
        string $scheduleId,
        string $contentType = SchedulingApi::contentTypes['cancelScheduledSend'][0]
    ): mixed {
        return $this->api->cancelScheduledSend($scheduleId, $contentType);
    }

    public function __call(string $name, array $arguments): mixed
    {
        return $this->api->{$name}(...$arguments);
    }

    /**
     * Checks `send_at` and `send_in_seconds` in a request and writes a date-time `send_at`
     * as ISO 8601 in UTC.
     *
     * @internal
     */
    public static function normalizeTiming(mixed $request): mixed
    {
        if (is_array($request)) {
            $sendAt = $request['send_at'] ?? null;
            $sendInSeconds = $request['send_in_seconds'] ?? null;
        } elseif (is_object($request) && method_exists($request, 'getSendAt') && method_exists($request, 'getSendInSeconds')) {
            $sendAt = $request->getSendAt();
            $sendInSeconds = $request->getSendInSeconds();
        } else {
            return $request;
        }

        if ($sendAt !== null && $sendInSeconds !== null) {
            throw new InvalidArgumentException('ActivitySmith: send either send_at or send_in_seconds, not both');
        }

        if (is_array($request) && $sendAt instanceof \DateTimeInterface) {
            $request['send_at'] = self::formatSendAt($sendAt);
        }

        return $request;
    }

    /**
     * @internal
     */
    public static function formatSendAt(string|\DateTimeInterface|null $sendAt): ?string
    {
        if (!$sendAt instanceof \DateTimeInterface) {
            return $sendAt;
        }

        return \DateTimeImmutable::createFromInterface($sendAt)
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s.v\Z');
    }
}
