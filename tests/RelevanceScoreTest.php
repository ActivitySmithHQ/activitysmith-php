<?php

declare(strict_types=1);

namespace ActivitySmith\Tests;

use ActivitySmith\LiveActivities;
use ActivitySmith\Generated\Api\LiveActivitiesApi;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class RelevanceScoreTest extends TestCase
{
    private const RESPONSE = '{"success":true,"activity_id":"activity-1","timestamp":"2026-12-06T00:00:00Z"}';

    /**
     * @param array<int,array<string,mixed>> $history
     */
    private function client(array &$history): Client
    {
        $stack = HandlerStack::create(new MockHandler([new Response(200, ['Content-Type' => 'application/json'], self::RESPONSE)]));
        $stack->push(Middleware::history($history));

        return new Client(['handler' => $stack]);
    }

    /**
     * @param array<int,array<string,mixed>> $history
     * @return array<string,mixed>
     */
    private function body(array $history): array
    {
        $this->assertCount(1, $history);

        return json_decode((string) $history[0]['request']->getBody(), true);
    }

    public function testLiveActivityRequestsSerializeTopLevelRelevanceScore(): void
    {
        $state = ['title' => 'Deploy', 'type' => 'segmented_progress', 'number_of_steps' => 3, 'current_step' => 2];
        $calls = [
            'start' => [
                'named' => fn (LiveActivities $r, int|float|null $s) => $r->start(contentState: $state, relevanceScore: $s),
                'array' => fn (LiveActivities $r, int|float|null $s) => $r->start($this->withScore(['content_state' => $state], $s)),
                'alias' => fn (LiveActivities $r, int|float|null $s) => $r->startLiveActivity($this->withScore(['content_state' => $state], $s)),
            ],
            'update' => [
                'named' => fn (LiveActivities $r, int|float|null $s) => $r->update(activityId: 'activity-1', contentState: $state, relevanceScore: $s),
                'array' => fn (LiveActivities $r, int|float|null $s) => $r->update($this->withScore(['activity_id' => 'activity-1', 'content_state' => $state], $s)),
                'alias' => fn (LiveActivities $r, int|float|null $s) => $r->updateLiveActivity($this->withScore(['activity_id' => 'activity-1', 'content_state' => $state], $s)),
            ],
            'stream' => [
                'named' => fn (LiveActivities $r, int|float|null $s) => $r->stream('deploy', contentState: $state, relevanceScore: $s),
                'array' => fn (LiveActivities $r, int|float|null $s) => $r->stream('deploy', $this->withScore(['content_state' => $state], $s)),
                'alias' => fn (LiveActivities $r, int|float|null $s) => $r->reconcileLiveActivityStream('deploy', $this->withScore(['content_state' => $state], $s)),
            ],
        ];

        foreach ([80, 0, null] as $score) {
            foreach ($calls as $method => $forms) {
                foreach ($forms as $form => $call) {
                    $history = [];
                    $call(new LiveActivities(new LiveActivitiesApi($this->client($history))), $score);
                    $body = $this->body($history);
                    $this->assertSame($score !== null, array_key_exists('relevance_score', $body), "$method $form");
                    if ($score !== null) $this->assertEquals($score, $body['relevance_score'], "$method $form");
                    $this->assertArrayNotHasKey('relevance_score', $body['content_state'], "$method $form");
                    $this->assertSame('Deploy', $body['content_state']['title']);
                }
            }
        }
    }

    /**
     * @param array<string,mixed> $request
     * @return array<string,mixed>
     */
    private function withScore(array $request, int|float|null $score): array
    {
        if ($score !== null) $request['relevance_score'] = $score;

        return $request;
    }
}
