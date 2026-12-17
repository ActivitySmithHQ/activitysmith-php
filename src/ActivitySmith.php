<?php

declare(strict_types=1);

namespace ActivitySmith;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use InvalidArgumentException;
use RuntimeException;

final class ActivitySmith
{
    private const CONFIGURATION_CLASS = 'ActivitySmith\\Generated\\Configuration';
    private const PUSH_API_CLASS = 'ActivitySmith\\Generated\\Api\\PushNotificationsApi';
    private const LIVE_API_CLASS = 'ActivitySmith\\Generated\\Api\\LiveActivitiesApi';
    private const METRICS_API_CLASS = 'ActivitySmith\\Generated\\Api\\MetricsApi';
    private const APP_ICON_BADGES_API_CLASS = 'ActivitySmith\\Generated\\Api\\AppIconBadgesApi';
    private const DEVICES_API_CLASS = 'ActivitySmith\\Generated\\Api\\DevicesApi';
    private const SCHEDULING_API_CLASS = 'ActivitySmith\\Generated\\Api\\SchedulingApi';
    private const SDK_HEADER_NAME = 'X-ActivitySmith-SDK';

    /** @var Notifications */
    public $notifications;

    /** @var LiveActivities */
    public $liveActivities;

    /** @var Metrics */
    public $metrics;

    /** @var Devices */
    public $devices;

    /** @var Scheduled */
    public $scheduled;

    private $appIconBadges;

    /**
     * @param array<string,mixed> $httpOptions Guzzle client options, such as `timeout`, `proxy`, or a `handler`.
     */
    public function __construct(string $apiKey, array $httpOptions = [])
    {
        if ($apiKey === '') {
            throw new InvalidArgumentException('ActivitySmith: apiKey is required');
        }

        $this->assertGeneratedClientIsPresent();

        $configurationClass = self::CONFIGURATION_CLASS;
        $pushApiClass = self::PUSH_API_CLASS;
        $liveApiClass = self::LIVE_API_CLASS;
        $metricsApiClass = self::METRICS_API_CLASS;
        $appIconBadgesApiClass = self::APP_ICON_BADGES_API_CLASS;
        $devicesApiClass = self::DEVICES_API_CLASS;
        $schedulingApiClass = self::SCHEDULING_API_CLASS;

        $configuration = $configurationClass::getDefaultConfiguration();
        $configuration->setAccessToken($apiKey);
        $configuration->setUserAgent('activitysmith-php/' . Version::VERSION);
        // The API reads boolean query parameters as "true" / "false", not 1 / 0.
        $configuration->setBooleanFormatForQueryString($configurationClass::BOOLEAN_FORMAT_STRING);

        $stack = HandlerStack::create($httpOptions['handler'] ?? null);
        $stack->push(self::connectionErrors());
        $stack->push(Middleware::mapRequest(
            static fn ($request) => $request->withHeader(
                self::SDK_HEADER_NAME,
                'php-v' . Version::VERSION
            )
        ));
        $httpClient = new Client(['handler' => $stack] + $httpOptions);

        $this->notifications = new Notifications(new $pushApiClass($httpClient, $configuration));
        $this->liveActivities = new LiveActivities(new $liveApiClass($httpClient, $configuration));
        $this->metrics = new Metrics(new $metricsApiClass($httpClient, $configuration));
        $this->devices = new Devices(new $devicesApiClass($httpClient, $configuration));
        $this->scheduled = new Scheduled(new $schedulingApiClass($httpClient, $configuration));
        $this->appIconBadges = new $appIconBadgesApiClass($httpClient, $configuration);
    }

    /**
     * @param array<int,string>|string|null $channels
     */
    public function badgeCount(int $value, array|string|null $channels = null): mixed
    {
        $request = ['badge' => $value];
        $channels = $this->normalizeChannels($channels);
        if ($channels !== []) {
            $request['target'] = ['channels' => $channels];
        }

        return $this->appIconBadges->updateAppIconBadgeCount($request);
    }

    /**
     * The generated client turns Guzzle 7's exceptions into ApiException. Guzzle 8 has more classes
     * for requests without a response, such as read timeouts, so pass those on as connection errors.
     */
    private static function connectionErrors(): callable
    {
        return static fn (callable $handler) => static fn ($request, array $options) => $handler($request, $options)->then(
            null,
            static function (\Throwable $error) use ($request): void {
                $hasResponse = $error instanceof RequestException && method_exists($error, 'getResponse');
                if ($error instanceof TransferException && !$error instanceof ConnectException && !$hasResponse) {
                    throw new ConnectException($error->getMessage(), $request, $error);
                }

                throw $error;
            }
        );
    }

    private function assertGeneratedClientIsPresent(): void
    {
        if (
            !class_exists(self::CONFIGURATION_CLASS)
            || !class_exists(self::PUSH_API_CLASS)
            || !class_exists(self::LIVE_API_CLASS)
            || !class_exists(self::METRICS_API_CLASS)
            || !class_exists(self::APP_ICON_BADGES_API_CLASS)
            || !class_exists(self::DEVICES_API_CLASS)
            || !class_exists(self::SCHEDULING_API_CLASS)
        ) {
            throw new RuntimeException(
                'Generated PHP client not found. Run SDK regeneration so /generated contains OpenAPI output.'
            );
        }
    }

    /**
     * @param array<int,string>|string|null $channels
     * @return array<int,string>
     */
    private function normalizeChannels(array|string|null $channels): array
    {
        if (is_string($channels)) {
            $channels = explode(',', $channels);
        }

        if (!is_array($channels)) {
            return [];
        }

        return array_values(
            array_filter(
                array_map('trim', $channels),
                static fn (string $channel): bool => $channel !== ''
            )
        );
    }
}
