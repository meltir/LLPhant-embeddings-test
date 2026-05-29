<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\DomainMultiQueryTransformer;
use App\Chat\LlmChat;
use OpenAI\Testing\ClientFake;
use Tests\Support\TestCase;

class DomainMultiQueryTransformerTest extends TestCase
{
    public function testTransformerReturnsMultipleQueries(): void
    {
        $fake = new ClientFake([
            $this->createChatResponse("Alternative 1\nAlternative 2\nAlternative 3"),
        ]);
        $chatClient = new \App\Infrastructure\LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $transformer = new DomainMultiQueryTransformer($llmChat, 3);

        $result = $transformer->transformQuery('Original question');

        // Type already known from transformQuery return type
        $this->assertGreaterThan(1, count($result));
    }

    public function testTransformerIncludesOriginalQuery(): void
    {
        $fake = new ClientFake([
            $this->createChatResponse("Alt 1\nAlt 2"),
        ]);
        $chatClient = new \App\Infrastructure\LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $transformer = new DomainMultiQueryTransformer($llmChat, 2);

        $result = $transformer->transformQuery('Original question');

        $this->assertEquals('Original question', $result[0]);
    }
}
