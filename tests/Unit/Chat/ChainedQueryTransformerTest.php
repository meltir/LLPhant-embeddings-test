<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\ChainedQueryTransformer;
use App\Chat\DomainMultiQueryTransformer;
use App\Chat\LlmChat;
use App\Chat\ShorteningQueryTransformer;
use OpenAI\Testing\ClientFake;
use Tests\Support\TestCase;

class ChainedQueryTransformerTest extends TestCase
{
    public function testChainedTransformerReturnsMultipleQueries(): void
    {
        $shorteningResponses = [
            $this->createChatResponse('Holmes missing pearl'),
        ];
        $multiQueryResponses = [
            $this->createChatResponse(
                "How does Holmes find the missing pearl?\n"
                . "Which story features the missing pearl?\n"
                . "Where does Holmes discover the pearl?"
            ),
        ];
        $fake = new ClientFake(array_merge($shorteningResponses, $multiQueryResponses));
        $chatClient = new \App\Infrastructure\LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $shortener = new ShorteningQueryTransformer($llmChat, 'Shorten this query.');
        $multi = new DomainMultiQueryTransformer($llmChat, 3);
        $transformer = new ChainedQueryTransformer($shortener, $multi);

        $result = $transformer->transformQuery('What story does Holmes find the missing pearl?');

        // Type already known from transformQuery return type
        $this->assertGreaterThan(1, count($result));
    }

    public function testChainedTransformerShortensThenMultiQueries(): void
    {
        $shorteningResponses = [
            $this->createChatResponse('short query'),
        ];
        $multiQueryResponses = [
            $this->createChatResponse("Alternative 1\nAlternative 2\nAlternative 3"),
        ];
        $fake = new ClientFake(array_merge($shorteningResponses, $multiQueryResponses));
        $chatClient = new \App\Infrastructure\LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $shortener = new ShorteningQueryTransformer($llmChat, 'Shorten:');
        $multi = new DomainMultiQueryTransformer($llmChat, 3);
        $transformer = new ChainedQueryTransformer($shortener, $multi);

        $result = $transformer->transformQuery('A very long question that needs shortening');

        $this->assertCount(4, $result);
    }
}
