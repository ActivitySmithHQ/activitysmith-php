<?php

declare(strict_types=1);

namespace ActivitySmith\Tests;

use ActivitySmith\ActivitySmith;
use ActivitySmith\Generated\Model\PushNotificationRequest;
use ActivitySmith\Generated\Model\ScheduledSendAcceptedResponse;
use ActivitySmith\Generated\Model\ScheduledSendCancelResponse;
use ActivitySmith\Generated\Model\ScheduledSendDetailResponse;
use ActivitySmith\Generated\Model\ScheduledSendListResponse;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class ScheduledTest extends TestCase
{
    private const SCHEDULE_ID = 'sch_3f9a2c7d1e';

    private static function scheduledSend(string $kind, ?string $streamKey = null, string $status = 'scheduled'): string
    {
        return json_encode([
            'schedule_id' => self::SCHEDULE_ID,
            'kind' => $kind,
            'status' => $status,
            'status_reason' => null,
            'send_at' => '2027-01-05T09:00:00.000Z',
            'stream_key' => $streamKey,
            'request' => ['title' => 'Deploy window opens'],
            'result' => null,
            'created_at' => '2027-01-04T09:00:00.000Z',
            'finished_at' => $status === 'cancelled' ? '2027-01-04T10:00:00.000Z' : null,
        ], JSON_THROW_ON_ERROR);
    }

    private static function accepted(string $kind, ?string $streamKey = null): Response
    {
        $body = json_decode(self::scheduledSend($kind, $streamKey), true, 512, JSON_THROW_ON_ERROR);
        $body = ['success' => true, 'scheduled' => true] + $body + ['message' => 'Scheduled for 2027-01-05T09:00:00.000Z'];

        return new Response(202, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    private static function json(string $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], $body);
    }

    /**
     * @return array<string,mixed>
     */
    private static function body(RequestInterface $request): array
    {
        return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string,string>
     */
    private static function query(RequestInterface $request): array
    {
        parse_str($request->getUri()->getQuery(), $query);

        return $query;
    }

    public function testSendWithSendAtReturnsTheScheduledSend(): void
    {
        foreach (['send', 'sendPushNotification'] as $method) {
            $handler = new MockHandler([self::accepted('push_notification')]);
            $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

            $response = $activitysmith->notifications->{$method}(
                title: 'Deploy window opens',
                channels: ['ops'],
                sendAt: new \DateTimeImmutable('2027-01-05 10:00:00', new \DateTimeZone('Europe/Prague'))
            );

            $request = $handler->getLastRequest();
            $this->assertSame('POST', $request->getMethod());
            $this->assertSame('https://activitysmith.com/api/push-notification', (string) $request->getUri());
            $this->assertEquals([
                'title' => 'Deploy window opens',
                'target' => ['channels' => ['ops']],
                'send_at' => '2027-01-05T09:00:00.000Z',
            ], self::body($request));

            $this->assertInstanceOf(ScheduledSendAcceptedResponse::class, $response);
            $this->assertSame(self::SCHEDULE_ID, $response->getScheduleId());
            $this->assertTrue($response->getScheduled());
            $this->assertSame('push_notification', $response->getKind());
            $this->assertSame('scheduled', $response->getStatus());
        }
    }

    public function testSendInSecondsAndStringSendAtAreSentAsGiven(): void
    {
        $handler = new MockHandler([self::accepted('push_notification'), self::accepted('push_notification')]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        $activitysmith->notifications->send(['title' => 'Stand up'], sendInSeconds: 600);
        $this->assertSame(['title' => 'Stand up', 'send_in_seconds' => 600], self::body($handler->getLastRequest()));

        $activitysmith->notifications->send(['title' => 'Stand up', 'send_at' => '2027-01-05T10:00:00+01:00']);
        $this->assertSame(
            ['title' => 'Stand up', 'send_at' => '2027-01-05T10:00:00+01:00'],
            self::body($handler->getLastRequest())
        );
    }

    public function testADateTimeInsideTheRequestArrayIsSentInUtc(): void
    {
        $handler = new MockHandler([self::accepted('push_notification')]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        $activitysmith->notifications->send([
            'title' => 'Stand up',
            'send_at' => new \DateTime('2027-01-05T04:00:00-05:00'),
        ]);

        $this->assertSame('2027-01-05T09:00:00.000Z', self::body($handler->getLastRequest())['send_at']);
    }

    public function testStreamAndEndStreamCanBeScheduled(): void
    {
        $handler = new MockHandler([
            self::accepted('live_activity_stream_set', 'nightly-backup'),
            self::accepted('live_activity_stream_set', 'nightly-backup'),
            self::accepted('live_activity_stream_end', 'nightly-backup'),
            self::accepted('live_activity_stream_end', 'nightly-backup'),
        ]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);
        $history = [];

        $responses = [];
        $responses[] = $activitysmith->liveActivities->stream(
            'nightly-backup',
            title: 'Nightly backup',
            type: 'progress',
            percentage: 0,
            sendAt: '2027-01-05T09:00:00Z'
        );
        $history[] = $handler->getLastRequest();
        $responses[] = $activitysmith->liveActivities->reconcileLiveActivityStream('nightly-backup', [
            'content_state' => ['title' => 'Nightly backup', 'type' => 'progress', 'percentage' => 0],
            'send_in_seconds' => 60,
        ]);
        $history[] = $handler->getLastRequest();
        $responses[] = $activitysmith->liveActivities->endStream('nightly-backup', sendInSeconds: 3600);
        $history[] = $handler->getLastRequest();
        $responses[] = $activitysmith->liveActivities->endLiveActivityStream('nightly-backup', [
            'send_at' => new \DateTimeImmutable('2027-01-05T09:00:00Z'),
        ]);
        $history[] = $handler->getLastRequest();

        $this->assertSame(['PUT', 'PUT', 'DELETE', 'DELETE'], array_map(
            static fn (RequestInterface $request): string => $request->getMethod(),
            $history
        ));
        foreach ($history as $request) {
            $this->assertSame(
                'https://activitysmith.com/api/live-activity/stream/nightly-backup',
                (string) $request->getUri()
            );
        }
        $this->assertSame([
            'content_state' => ['title' => 'Nightly backup', 'type' => 'progress', 'percentage' => 0],
            'send_at' => '2027-01-05T09:00:00Z',
        ], self::body($history[0]));
        $this->assertSame(60, self::body($history[1])['send_in_seconds']);
        $this->assertSame(['send_in_seconds' => 3600], self::body($history[2]));
        $this->assertSame(['send_at' => '2027-01-05T09:00:00.000Z'], self::body($history[3]));

        foreach ($responses as $index => $response) {
            $this->assertInstanceOf(ScheduledSendAcceptedResponse::class, $response);
            $this->assertSame(self::SCHEDULE_ID, $response->getScheduleId());
            $this->assertSame('nightly-backup', $response->getStreamKey());
            $this->assertSame(
                $index < 2 ? 'live_activity_stream_set' : 'live_activity_stream_end',
                $response->getKind()
            );
        }
    }

    public function testBothTimingFieldsFailBeforeAnyRequest(): void
    {
        $handler = new MockHandler([]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);
        $model = new PushNotificationRequest([
            'title' => 'Stand up',
            'sendAt' => new \DateTime('2027-01-05T09:00:00Z'),
            'sendInSeconds' => 60,
        ]);

        $calls = [
            fn () => $activitysmith->notifications->send(title: 'Stand up', sendAt: '2027-01-05T09:00:00Z', sendInSeconds: 60),
            fn () => $activitysmith->notifications->send(['title' => 'Stand up', 'send_in_seconds' => 60], sendAt: '2027-01-05T09:00:00Z'),
            fn () => $activitysmith->notifications->sendPushNotification($model),
            fn () => $activitysmith->liveActivities->stream('nightly-backup', title: 'Backup', sendAt: '2027-01-05T09:00:00Z', sendInSeconds: 60),
            fn () => $activitysmith->liveActivities->endStream('nightly-backup', sendAt: '2027-01-05T09:00:00Z', sendInSeconds: 60),
            fn () => $activitysmith->liveActivities->endLiveActivityStream('nightly-backup', ['send_at' => '2027-01-05T09:00:00Z', 'send_in_seconds' => 60]),
        ];

        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('No exception');
            } catch (InvalidArgumentException $error) {
                $this->assertSame('ActivitySmith: send either send_at or send_in_seconds, not both', $error->getMessage());
            }
        }

        $this->assertNull($handler->getLastRequest());
    }

    public function testListSendsFiltersAsQueryParameters(): void
    {
        $listBody = json_encode([
            'scheduled' => [json_decode(self::scheduledSend('live_activity_stream_set', 'nightly-backup'), true)],
            'meta' => ['total' => 1, 'limit' => 10, 'offset' => 0, 'has_more' => false, 'next_offset' => null],
            'server_time' => '2027-01-04T09:00:00.000Z',
        ], JSON_THROW_ON_ERROR);

        foreach (['list', 'listScheduledSends'] as $method) {
            $handler = new MockHandler([self::json($listBody), self::json($listBody)]);
            $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

            $response = $activitysmith->scheduled->{$method}(
                status: 'scheduled',
                kind: 'live_activity_stream_set',
                streamKey: 'nightly-backup',
                limit: 10,
                offset: 0
            );

            $request = $handler->getLastRequest();
            $this->assertSame('GET', $request->getMethod());
            $this->assertSame('/api/scheduled', $request->getUri()->getPath());
            $this->assertSame([
                'status' => 'scheduled',
                'kind' => 'live_activity_stream_set',
                'stream_key' => 'nightly-backup',
                'limit' => '10',
                'offset' => '0',
            ], self::query($request));
            $this->assertInstanceOf(ScheduledSendListResponse::class, $response);
            $this->assertSame(self::SCHEDULE_ID, $response->getScheduled()[0]->getScheduleId());
            $this->assertSame(1, $response->getMeta()->getTotal());

            $activitysmith->scheduled->{$method}();
            $this->assertSame('', $handler->getLastRequest()->getUri()->getQuery());
        }
    }

    public function testGetAndCancelUseTheScheduleId(): void
    {
        $detail = json_decode(self::scheduledSend('push_notification'), true);
        $cancelled = json_decode(self::scheduledSend('push_notification', null, 'cancelled'), true);

        foreach ([['get', 'cancel'], ['getScheduledSend', 'cancelScheduledSend']] as [$get, $cancel]) {
            $handler = new MockHandler([
                self::json(json_encode($detail + ['server_time' => '2027-01-04T09:00:00.000Z'])),
                self::json(json_encode(['success' => true] + $cancelled + ['server_time' => '2027-01-04T10:00:00.000Z'])),
            ]);
            $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

            $response = $activitysmith->scheduled->{$get}(self::SCHEDULE_ID);
            $request = $handler->getLastRequest();
            $this->assertSame('GET', $request->getMethod());
            $this->assertSame('https://activitysmith.com/api/scheduled/' . self::SCHEDULE_ID, (string) $request->getUri());
            $this->assertInstanceOf(ScheduledSendDetailResponse::class, $response);
            $this->assertSame(self::SCHEDULE_ID, $response->getScheduleId());

            $response = $activitysmith->scheduled->{$cancel}(self::SCHEDULE_ID);
            $request = $handler->getLastRequest();
            $this->assertSame('DELETE', $request->getMethod());
            $this->assertSame('https://activitysmith.com/api/scheduled/' . self::SCHEDULE_ID, (string) $request->getUri());
            $this->assertInstanceOf(ScheduledSendCancelResponse::class, $response);
            $this->assertSame('cancelled', $response->getStatus());
        }
    }
}
