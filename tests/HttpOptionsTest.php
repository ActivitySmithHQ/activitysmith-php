<?php

declare(strict_types=1);

namespace ActivitySmith\Tests;

use ActivitySmith\ActivitySmith;
use ActivitySmith\Generated\ApiException;
use ActivitySmith\Version;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class HttpOptionsTest extends TestCase
{
    public function testOptionsReachTheHttpClient(): void
    {
        $handler = new MockHandler([new Response(200, [], '{"success":true,"timestamp":"2026-12-02T00:00:00Z"}')]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler, 'timeout' => 10]);

        $response = $activitysmith->notifications->send(title: 'Hello');

        $this->assertTrue($response->getSuccess());
        $this->assertSame(10, $handler->getLastOptions()['timeout']);
        $request = $handler->getLastRequest();
        $this->assertSame('Bearer test-api-key', $request->getHeaderLine('Authorization'));
        $this->assertSame('php-v' . Version::VERSION, $request->getHeaderLine('X-ActivitySmith-SDK'));
    }

    public function testApiErrorsKeepTheirStatusAndBody(): void
    {
        $handler = new MockHandler([new Response(422, [], '{"error":"No recipients"}')]);
        $activitysmith = new ActivitySmith('test-api-key', ['handler' => $handler]);

        try {
            $activitysmith->notifications->send(title: 'Hello');
            $this->fail('No exception');
        } catch (ApiException $error) {
            $this->assertSame(422, $error->getCode());
            $this->assertSame('{"error":"No recipients"}', $error->getResponseBody());
        }
    }

    public function testRequestsWithoutAResponseBecomeApiExceptions(): void
    {
        $request = new Request('POST', 'https://activitysmith.com/api/push-notification');
        $errors = [new ConnectException('Connection refused', $request), new RequestException('Connection reset', $request)];
        if (class_exists(NetworkTimeoutException::class)) {
            $errors[] = new NetworkTimeoutException('Operation timed out', $request);
        }

        foreach ($errors as $error) {
            $activitysmith = new ActivitySmith('test-api-key', ['handler' => new MockHandler([$error])]);
            try {
                $activitysmith->notifications->send(title: 'Hello');
                $this->fail('No exception');
            } catch (ApiException $exception) {
                $this->assertSame(0, $exception->getCode());
                $this->assertStringContainsString($error->getMessage(), $exception->getMessage());
            }
        }
    }
}
