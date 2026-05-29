<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\ShorteningQueryTransformer;
use App\Chat\LlmChat;
use OpenAI\Testing\ClientFake;
use Tests\Support\TestCase;

class ShorteningQueryTransformerTest extends TestCase
{
    public function testTransformerReturnsSingleQuery(): void
    {
        $fake = new ClientFake([$this->createChatResponse('shortened query')]);
        $chatClient = new \App\Infrastructure\LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $transformer = new ShorteningQueryTransformer($llmChat, 'Shorten this.');

        $result = $transformer->transformQuery('A very long question about something');

        // Type already known from transformQuery return type
        $this->assertCount(1, $result);
        $this->assertEquals('shortened query', $result[0]);
    }

    public function testTransformerTrimsResult(): void
    {
        $fake = new ClientFake([$this->createChatResponse('  trimmed query  ')]);
        $chatClient = new \App\Infrastructure\LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $transformer = new ShorteningQueryTransformer($llmChat, 'Shorten.');

        $result = $transformer->transformQuery('Long question');

        $this->assertEquals('trimmed query', $result[0]);
    }
}
