<?php

declare(strict_types=1);

namespace ActivitySmith;

use ActivitySmith\Generated\Api\PushNotificationsApi;
use InvalidArgumentException;

final class Notifications
{
    public function __construct(private PushNotificationsApi $api)
    {
    }

    /**
     * Sends a Push Notification. With `sendAt` or `sendInSeconds` it is scheduled instead:
     * the result is the scheduled send with its `schedule_id`, and nothing is sent yet.
     * Use one of the two, not both.
     *
     * @param array<int,array<string,mixed>>|null $actions
     * @param array<string,mixed>|null $target
     * @param array<int,string>|string|null $channels
     * @param array<int,string>|null $tags
     * @param string|null $sound A bundled sound id, `default` for the device's pick, or `none` for silence.
     * @param string|\DateTimeInterface|null $sendAt Send it at this time, up to 30 days ahead.
     *     Use a date-time or an ISO 8601 string with a time zone.
     * @param int|null $sendInSeconds Send it this many seconds from now, up to 2592000 (30 days).
     * @param array<int,string>|string|null $users Team member emails. Only their devices get the
     *     Push Notification. Use either `channels` or `users`, not both.
     */
    public function send(
        mixed $request = null,
        ?string $title = null,
        ?string $message = null,
        ?string $subtitle = null,
        ?string $media = null,
        ?string $redirection = null,
        ?array $actions = null,
        ?array $target = null,
        array|string|null $channels = null,
        ?array $tags = null,
        array|\stdClass|null $metadata = null,
        ?string $icon = null,
        ?string $interruptionLevel = null,
        ?string $sound = null,
        string|\DateTimeInterface|null $sendAt = null,
        ?int $sendInSeconds = null,
        array|string|null $users = null
    ): mixed
    {
        $request = $this->buildRequest(
            $request,
            [
                'title' => $title,
                'message' => $message,
                'subtitle' => $subtitle,
                'media' => $media,
                'redirection' => $redirection,
                'actions' => $actions,
                'target' => $target,
                'channels' => $channels,
                'tags' => $tags,
                'metadata' => $metadata,
                'icon' => $icon,
                'interruption_level' => $interruptionLevel,
                'sound' => $sound,
                'send_at' => Scheduled::formatSendAt($sendAt),
                'send_in_seconds' => $sendInSeconds,
                'users' => $users,
            ]
        );
        $normalized = Metadata::normalizeRequest($this->normalizeTarget($request));
        $this->assertValidMediaActionsCombination($normalized);
        $this->assertValidInterruptionLevel($normalized);
        $normalized = Scheduled::normalizeTiming($normalized);

        return $this->api->sendPushNotification($normalized);
    }

    // Backward-compatible alias.
    public function sendPushNotification(
        mixed $pushNotificationRequest = null,
        string $contentType = PushNotificationsApi::contentTypes['sendPushNotification'][0],
        ?string $title = null,
        ?string $message = null,
        ?string $subtitle = null,
        ?string $media = null,
        ?string $redirection = null,
        ?array $actions = null,
        ?array $target = null,
        array|string|null $channels = null,
        ?array $tags = null,
        array|\stdClass|null $metadata = null,
        ?string $icon = null,
        ?string $interruptionLevel = null,
        ?string $sound = null,
        string|\DateTimeInterface|null $sendAt = null,
        ?int $sendInSeconds = null,
        array|string|null $users = null
    ): mixed {
        $pushNotificationRequest = $this->buildRequest(
            $pushNotificationRequest,
            [
                'title' => $title,
                'message' => $message,
                'subtitle' => $subtitle,
                'media' => $media,
                'redirection' => $redirection,
                'actions' => $actions,
                'target' => $target,
                'channels' => $channels,
                'tags' => $tags,
                'metadata' => $metadata,
                'icon' => $icon,
                'interruption_level' => $interruptionLevel,
                'sound' => $sound,
                'send_at' => Scheduled::formatSendAt($sendAt),
                'send_in_seconds' => $sendInSeconds,
                'users' => $users,
            ]
        );
        $normalized = Metadata::normalizeRequest($this->normalizeTarget($pushNotificationRequest));
        $this->assertValidMediaActionsCombination($normalized);
        $this->assertValidInterruptionLevel($normalized);
        $normalized = Scheduled::normalizeTiming($normalized);

        return $this->api->sendPushNotification(
            $normalized,
            $contentType
        );
    }

    /**
     * Silently replaces a sent Push Notification, using the notification_id returned by send().
     *
     * @param array<int,array<string,mixed>>|null $actions
     * @param array<int,string>|null $tags
     */
    public function replace(
        string $notificationId,
        mixed $request = null,
        ?string $title = null,
        ?string $message = null,
        ?string $subtitle = null,
        ?string $media = null,
        ?string $redirection = null,
        ?array $actions = null,
        ?array $tags = null,
        array|\stdClass|null $metadata = null,
        ?string $icon = null
    ): mixed {
        $request = $this->buildRequest(
            $request,
            [
                'title' => $title,
                'message' => $message,
                'subtitle' => $subtitle,
                'media' => $media,
                'redirection' => $redirection,
                'actions' => $actions,
                'tags' => $tags,
                'metadata' => $metadata,
                'icon' => $icon,
            ]
        );
        $normalized = Metadata::normalizeRequest($request);
        $this->assertValidMediaActionsCombination($normalized);

        return $this->api->replacePushNotification($notificationId, $normalized);
    }

    // Generated-style alias.
    public function replacePushNotification(
        string $notificationId,
        mixed $pushNotificationReplaceRequest = null,
        string $contentType = PushNotificationsApi::contentTypes['replacePushNotification'][0]
    ): mixed {
        $normalized = Metadata::normalizeRequest($pushNotificationReplaceRequest);
        $this->assertValidMediaActionsCombination($normalized);

        return $this->api->replacePushNotification($notificationId, $normalized, $contentType);
    }

    /**
     * Clears a sent Push Notification from the Lock Screen and Notification Center,
     * using the notification_id returned by send(). History keeps it.
     */
    public function dismiss(string $notificationId): mixed
    {
        return $this->api->dismissPushNotification($notificationId);
    }

    // Generated-style alias.
    public function dismissPushNotification(
        string $notificationId,
        string $contentType = PushNotificationsApi::contentTypes['dismissPushNotification'][0]
    ): mixed {
        return $this->api->dismissPushNotification($notificationId, $contentType);
    }

    public function __call(string $name, array $arguments): mixed
    {
        return $this->api->{$name}(...$arguments);
    }

    /**
     * @param array<string,mixed> $fields
     */
    private function buildRequest(mixed $request, array $fields): mixed
    {
        $fields = array_filter(
            $fields,
            static fn (mixed $value): bool => $value !== null
        );

        if ($fields === []) {
            return $request;
        }

        if ($request === null) {
            $request = [];
        }

        if (!is_array($request)) {
            throw new InvalidArgumentException('ActivitySmith: named push notification fields can only be combined with an array request');
        }

        return array_merge($request, $fields);
    }

    /**
     * Moves top-level `channels` or `users` into `target`. An explicit `target` is sent as given.
     */
    private function normalizeTarget(mixed $request): mixed
    {
        $this->assertSingleAudience($request);

        if (!is_array($request)) {
            return $request;
        }

        if (array_key_exists('users', $request)) {
            if ($request['users'] === null) {
                unset($request['users']);
            } else {
                $request['users'] = self::toList($request['users']);
                if ($request['users'] === []) {
                    throw new InvalidArgumentException('ActivitySmith: users must contain at least one email');
                }
            }
        }

        if (array_key_exists('target', $request)) {
            return $request;
        }

        if (array_key_exists('channels', $request)) {
            $channels = self::toList($request['channels']);
            unset($request['channels']);

            if (is_array($channels) && $channels !== []) {
                $request['target'] = ['channels' => $channels];
            }
        }

        if (array_key_exists('users', $request)) {
            $request['target'] = ['users' => $request['users']];
            unset($request['users']);
        }

        return $request;
    }

    private function assertSingleAudience(mixed $request): void
    {
        $target = $this->getRequestField($request, 'target');
        $hasChannels = self::isFilled($this->getRequestField($request, 'channels'))
            || self::isFilled($this->getRequestField($target, 'channels'));
        $hasUsers = self::isFilled($this->getRequestField($request, 'users'))
            || self::isFilled($this->getRequestField($target, 'users'));

        if ($hasChannels && $hasUsers) {
            throw new InvalidArgumentException('ActivitySmith: send either channels or users, not both');
        }

        // An empty list must never fall back to the whole account.
        $targetUsers = $this->getRequestField($target, 'users');
        if (is_countable($targetUsers) && count($targetUsers) === 0) {
            throw new InvalidArgumentException('ActivitySmith: users must contain at least one email');
        }
    }

    /**
     * Turns a comma-separated string into a list. Arrays are returned as given.
     */
    private static function toList(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        return array_values(
            array_filter(
                array_map('trim', explode(',', $value)),
                static fn (string $item): bool => $item !== ''
            )
        );
    }

    private static function isFilled(mixed $value): bool
    {
        if (is_string($value)) {
            return trim(str_replace(',', '', $value)) !== '';
        }

        return is_countable($value) ? count($value) > 0 : $value !== null;
    }

    private function assertValidMediaActionsCombination(mixed $request): void
    {
        $media = $this->getRequestField($request, 'media');
        $actions = $this->getRequestField($request, 'actions');

        $hasMedia = is_string($media) ? trim($media) !== '' : $media !== null;
        $hasActions = is_countable($actions) ? count($actions) > 0 : $actions !== null;

        if ($hasMedia && $hasActions) {
            throw new InvalidArgumentException('ActivitySmith: media cannot be combined with actions');
        }
    }

    private function assertValidInterruptionLevel(mixed $request): void
    {
        $level = $this->getRequestField($request, 'interruption_level');
        if ($level instanceof \BackedEnum) {
            $level = $level->value;
        }
        if ($level !== null && !in_array($level, PushInterruptionLevel::VALUES, true)) {
            throw new InvalidArgumentException('ActivitySmith: interruption_level must be passive, active, or time-sensitive');
        }
    }

    private function getRequestField(mixed $request, string $field): mixed
    {
        if (is_array($request)) {
            return $request[$field] ?? null;
        }

        if (!is_object($request)) {
            return null;
        }

        $getter = 'get' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field)));
        if (method_exists($request, $getter)) {
            return $request->{$getter}();
        }

        return property_exists($request, $field) ? $request->{$field} : null;
    }
}
