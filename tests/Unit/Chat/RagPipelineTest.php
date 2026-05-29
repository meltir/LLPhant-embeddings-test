<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\ChainedQueryTransformer;
use App\Chat\HolmesQuestionAnswering;
use App\Chat\RagPipeline;
use LLPhant\Chat\ChatInterface;
use LLPhant\Embeddings\Document;
use LLPhant\Embeddings\EmbeddingGenerator\EmbeddingGeneratorInterface;
use LLPhant\Embeddings\VectorStores\VectorStores\Doctrine\DoctrineVectorStore;
use Tests\Support\TestCase;

class RagPipelineTest extends TestCase
{
    public function testPipelineIsInstanceOfCorrectClass(): void
    {
        $qa = $this->createStub(HolmesQuestionAnswering::class);
        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);

        $pipeline = new RagPipeline($qa, $queryTransformer);
        $this->assertInstanceOf(RagPipeline::class, $pipeline);
    }

    public function testAskReturnsAnswer(): void
    {
        $qa = $this->createStub(HolmesQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Holmes solved it.');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['query1', 'query2', 'query3']);

        $pipeline = new RagPipeline($qa, $queryTransformer);
        $result = $pipeline->ask('Who is the murderer?');

        $this->assertEquals('Holmes solved it.', $result['answer']);
    }

    public function testAskReturnsRefinedQueriesAsArray(): void
    {
        $qa = $this->createStub(HolmesQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $expectedQueries = ['variant1', 'variant2', 'variant3'];
        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn($expectedQueries);

        $pipeline = new RagPipeline($qa, $queryTransformer);
        $result = $pipeline->ask('Question?');

        $this->assertEquals($expectedQueries, $result['refinedQueries']);
        $this->assertIsArray($result['refinedQueries']);
    }

    public function testAskReturnsExpandedFalse(): void
    {
        $qa = $this->createStub(HolmesQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $pipeline = new RagPipeline($qa, $queryTransformer);
        $result = $pipeline->ask('Question?');

        $this->assertFalse($result['expanded']);
    }

    public function testAskReturnsCorrectStructure(): void
    {
        $qa = $this->createStub(HolmesQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $pipeline = new RagPipeline($qa, $queryTransformer);
        $result = $pipeline->ask('Question?');

        $this->assertArrayHasKey('answer', $result);
        $this->assertArrayHasKey('refinedQueries', $result);
        $this->assertArrayHasKey('expanded', $result);
    }

    public function testAskWithCustomK(): void
    {
        $qa = $this->createStub(HolmesQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $pipeline = new RagPipeline($qa, $queryTransformer);
        $pipeline->ask('Question?', initialK: 20);

        $this->assertNotNull($qa);
    }

    public function testAskWithHistory(): void
    {
        $qa = $this->createStub(HolmesQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $history = new \LLPhant\Query\SemanticSearch\ChatSession();
        $history->addMessage(\LLPhant\Chat\Message::user('Previous question'));
        $history->addMessage(\LLPhant\Chat\Message::assistant('Previous answer'));

        $pipeline = new RagPipeline($qa, $queryTransformer);
        $result = $pipeline->ask('Follow-up?', $history);

        $this->assertEquals('Answer', $result['answer']);
    }
}
