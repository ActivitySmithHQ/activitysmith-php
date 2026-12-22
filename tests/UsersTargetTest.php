<?php

declare(strict_types=1);

namespace ActivitySmith\Tests;

use ActivitySmith\ActivitySmith;
use ActivitySmith\Generated\Model\ChannelTarget;
use ActivitySmith\Generated\Model\PushNotificationRequest;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class UsersTargetTest extends TestCase
{
    private static function sent(): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'success' => true,
            'notification_id' => 'ntf_1',
            'devices_notified' => 1,
            'users_notified' => 1,
            'timestamp' => '2027-01-05T09:00:00.000Z',
        ], JSON_THROW_ON_ERROR));
    }

    private static function scheduled(): Response
    {
        return new Response(202, ['Content-Type' => 'application/json'], json_encode([
            'success' => true,
            'scheduled' => true,
            'schedule_id' => 'sch_1',
            'kind' => 'push_notification',
            'status' => 'scheduled',
            'status_reason' => null,
            'send_at' => '2027-01-05T09:00:00.000Z',
            'stream_key' => null,
            'request' => ['title' => 'Deploy window opens'],
            'result' => null,
            'created_at' => '2027-01-04T09:00:00.000Z',
            'finished_at' => null,
            'message' => 'Scheduled for 2027-01-05T09:00:00.000Z',
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string,mixed>
     */
    private static function body(RequestInterface $request): array
    {
        return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testNamedUsersBecomeTargetUsers(): void
    {
        foreach (['send', 'sendPushNotification'] as $method) {
            $handler = new MockHandler([self::sent(), self::sent()]);
            $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

            $activitysmith->notifications->{$method}(
                title: 'Build Failed',
                users: ['alex@example.com', 'sam@example.com']
            );
            $request = $handler->getLastRequest();
            $this->assertSame('https://activitysmith.com/api/push-notification', (string) $request->getUri());
            $this->assertSame(
                ['title' => 'Build Failed', 'target' => ['users' => ['alex@example.com', 'sam@example.com']]],
                self::body($request)
            );

            $activitysmith->notifications->{$method}(title: 'Build Failed', users: 'alex@example.com, sam@example.com');
            $this->assertSame(
                ['title' => 'Build Failed', 'target' => ['users' => ['alex@example.com', 'sam@example.com']]],
                self::body($handler->getLastRequest())
            );
        }
    }

    public function testUsersKeyInArrayRequestBecomesTargetUsers(): void
    {
        $handler = new MockHandler([self::sent()]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        $activitysmith->notifications->send(['title' => 'Build Failed', 'users' => ['alex@example.com']]);

        $this->assertSame(
            ['title' => 'Build Failed', 'target' => ['users' => ['alex@example.com']]],
            self::body($handler->getLastRequest())
        );
    }

    public function testExplicitTargetUsersPassesThrough(): void
    {
        $handler = new MockHandler([self::sent(), self::sent()]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        $activitysmith->notifications->send(title: 'Build Failed', target: ['users' => ['alex@example.com']]);
        $this->assertSame(
            ['title' => 'Build Failed', 'target' => ['users' => ['alex@example.com']]],
            self::body($handler->getLastRequest())
        );

        $activitysmith->notifications->send(new PushNotificationRequest([
            'title' => 'Build Failed',
            'target' => new ChannelTarget(['users' => ['alex@example.com']]),
        ]));
        $this->assertSame(
            ['title' => 'Build Failed', 'target' => ['users' => ['alex@example.com']]],
            self::body($handler->getLastRequest())
        );
    }

    public function testScheduledSendWithUsers(): void
    {
        $handler = new MockHandler([self::scheduled(), self::scheduled()]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        $activitysmith->notifications->send(
            title: 'Deploy window opens',
            users: ['alex@example.com'],
            sendAt: new \DateTimeImmutable('2027-01-05 10:00:00', new \DateTimeZone('Europe/Prague'))
        );
        $this->assertSame([
            'title' => 'Deploy window opens',
            'send_at' => '2027-01-05T09:00:00.000Z',
            'target' => ['users' => ['alex@example.com']],
        ], self::body($handler->getLastRequest()));

        $response = $activitysmith->notifications->send(
            title: 'Deploy window opens',
            users: ['alex@example.com'],
            sendInSeconds: 600
        );
        $this->assertSame([
            'title' => 'Deploy window opens',
            'send_in_seconds' => 600,
            'target' => ['users' => ['alex@example.com']],
        ], self::body($handler->getLastRequest()));
        $this->assertSame('sch_1', $response->getScheduleId());
    }

    public function testUsersAndChannelsCannotBeCombined(): void
    {
        $cases = [
            'named' => static fn (ActivitySmith $a) => $a->notifications->send(
                title: 'Build Failed',
                channels: ['ops'],
                users: ['alex@example.com']
            ),
            'alias' => static fn (ActivitySmith $a) => $a->notifications->sendPushNotification(
                title: 'Build Failed',
                channels: 'ops',
                users: 'alex@example.com'
            ),
            'users with target channels' => static fn (ActivitySmith $a) => $a->notifications->send(
                title: 'Build Failed',
                target: ['channels' => ['ops']],
                users: ['alex@example.com']
            ),
            'target with both' => static fn (ActivitySmith $a) => $a->notifications->send(
                title: 'Build Failed',
                target: ['channels' => ['ops'], 'users' => ['alex@example.com']]
            ),
            'model with both' => static fn (ActivitySmith $a) => $a->notifications->send(new PushNotificationRequest([
                'title' => 'Build Failed',
                'target' => new ChannelTarget(['channels' => ['ops'], 'users' => ['alex@example.com']]),
            ])),
        ];

        foreach ($cases as $name => $call) {
            $handler = new MockHandler([self::sent()]);
            $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

            try {
                $call($activitysmith);
                $this->fail("{$name}: expected an InvalidArgumentException");
            } catch (InvalidArgumentException $exception) {
                $this->assertSame(
                    'ActivitySmith: send either channels or users, not both',
                    $exception->getMessage(),
                    $name
                );
            }
            $this->assertNull($handler->getLastRequest(), "{$name}: nothing is sent");
        }
    }

    public function testEmptyUsersFailsInsteadOfReachingEveryone(): void
    {
        $cases = [
            'named empty array' => static fn (ActivitySmith $a) => $a->notifications->send(title: 'Build Failed', users: []),
            'named empty string' => static fn (ActivitySmith $a) => $a->notifications->send(title: 'Build Failed', users: ''),
            'named commas only' => static fn (ActivitySmith $a) => $a->notifications->sendPushNotification(title: 'Build Failed', users: ' , '),
            'array request' => static fn (ActivitySmith $a) => $a->notifications->send(['title' => 'Build Failed', 'users' => []]),
            'explicit target' => static fn (ActivitySmith $a) => $a->notifications->send(
                title: 'Build Failed',
                target: ['users' => []]
            ),
            'model target' => static fn (ActivitySmith $a) => $a->notifications->send(new PushNotificationRequest([
                'title' => 'Build Failed',
                'target' => new ChannelTarget(['users' => []]),
            ])),
        ];

        foreach ($cases as $name => $call) {
            $handler = new MockHandler([self::sent()]);
            $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

            try {
                $call($activitysmith);
                $this->fail("{$name}: expected an InvalidArgumentException");
            } catch (InvalidArgumentException $exception) {
                $this->assertSame(
                    'ActivitySmith: users must contain at least one email',
                    $exception->getMessage(),
                    $name
                );
            }
            $this->assertNull($handler->getLastRequest(), "{$name}: nothing is sent");
        }
    }

    public function testEmptyChannelsStillMeanTheWholeAccount(): void
    {
        $handler = new MockHandler([self::sent()]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        $activitysmith->notifications->send(title: 'Build Failed', channels: []);

        $this->assertSame(['title' => 'Build Failed'], self::body($handler->getLastRequest()));
    }

    public function testEmptyChannelsWithUsersSendsToUsers(): void
    {
        $handler = new MockHandler([self::sent()]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        $activitysmith->notifications->send(title: 'Build Failed', channels: [], users: ['alex@example.com']);

        $this->assertSame(
            ['title' => 'Build Failed', 'target' => ['users' => ['alex@example.com']]],
            self::body($handler->getLastRequest())
        );
    }

    public function testGeneratedTargetAcceptsUsersWithoutChannels(): void
    {
        $target = new ChannelTarget(['users' => ['alex@example.com']]);
        $this->assertTrue($target->valid());
        $this->assertNull($target->getChannels());
        $this->assertSame(['alex@example.com'], $target->getUsers());
    }
}
