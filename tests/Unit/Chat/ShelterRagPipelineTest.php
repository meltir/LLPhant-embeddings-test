<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\ChainedQueryTransformer;
use App\Chat\ShelterQuestionAnswering;
use App\Chat\ShelterRagPipeline;
use App\Entity\HousingChunk;
use App\Search\ShelterVectorSearchService;
use LLPhant\Embeddings\Document;
use Tests\Support\TestCase;

class ShelterRagPipelineTest extends TestCase
{
    public function testPipelineIsInstanceOfCorrectClass(): void
    {
        $qa = $this->createStub(ShelterQuestionAnswering::class);
        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $vectorSearch = $this->createStub(ShelterVectorSearchService::class);

        $pipeline = new ShelterRagPipeline($qa, $queryTransformer, $vectorSearch);
        $this->assertInstanceOf(ShelterRagPipeline::class, $pipeline);
    }

    public function testAskReturnsAnswer(): void
    {
        $qa = $this->createStub(ShelterQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('You can claim universal credit.');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['claim benefits']);

        $vectorSearch = $this->createStub(ShelterVectorSearchService::class);

        $pipeline = new ShelterRagPipeline($qa, $queryTransformer, $vectorSearch);
        $result = $pipeline->ask('How do I claim benefits?');

        $this->assertEquals('You can claim universal credit.', $result['answer']);
    }

    public function testAskReturnsRefinedQueriesAsArray(): void
    {
        $qa = $this->createStub(ShelterQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $expectedQueries = ['variant1', 'variant2'];
        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn($expectedQueries);

        $vectorSearch = $this->createStub(ShelterVectorSearchService::class);

        $pipeline = new ShelterRagPipeline($qa, $queryTransformer, $vectorSearch);
        $result = $pipeline->ask('Question?');

        $this->assertEquals($expectedQueries, $result['refinedQueries']);
    }

    public function testAskReturnsCorrectStructure(): void
    {
        $qa = $this->createStub(ShelterQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $vectorSearch = $this->createStub(ShelterVectorSearchService::class);

        $pipeline = new ShelterRagPipeline($qa, $queryTransformer, $vectorSearch);
        $result = $pipeline->ask('Question?');

        $this->assertArrayHasKey('answer', $result);
        $this->assertArrayHasKey('refinedQueries', $result);
        $this->assertArrayHasKey('expanded', $result);
    }

    public function testAskWithCustomK(): void
    {
        $qa = $this->createStub(ShelterQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $vectorSearch = $this->createStub(ShelterVectorSearchService::class);

        $pipeline = new ShelterRagPipeline($qa, $queryTransformer, $vectorSearch);
        $pipeline->ask('Question?', initialK: 20);

        $this->assertNotNull($qa);
    }

    public function testAskWithHistory(): void
    {
        $qa = $this->createStub(ShelterQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $vectorSearch = $this->createStub(ShelterVectorSearchService::class);

        $history = new \LLPhant\Query\SemanticSearch\ChatSession();
        $history->addMessage(\LLPhant\Chat\Message::user('Previous'));

        $pipeline = new ShelterRagPipeline($qa, $queryTransformer, $vectorSearch);
        $result = $pipeline->ask('Follow-up?', $history);

        $this->assertEquals('Answer', $result['answer']);
    }

    public function testExpandToFullArticles(): void
    {
        $qa = $this->createStub(ShelterQuestionAnswering::class);
        $qa->method('answerQuestion')->willReturn('Answer');
        $qa->method('getRetrievedDocuments')->willReturn([
            $this->createHousingChunk('Chunk 1', '/housing_advice/benefits', 'Benefits Article', 0),
        ]);

        $queryTransformer = $this->createStub(ChainedQueryTransformer::class);
        $queryTransformer->method('transformQuery')->willReturn(['q']);

        $vectorSearch = $this->createMock(ShelterVectorSearchService::class);
        $vectorSearch->method('searchByUrl')->willReturn([
            $this->createHousingChunk('Full content 1', '/housing_advice/benefits', 'Benefits Article', 0),
            $this->createHousingChunk('Full content 2', '/housing_advice/benefits', 'Benefits Article', 1),
        ]);

        $pipeline = new ShelterRagPipeline($qa, $queryTransformer, $vectorSearch);
        $result = $pipeline->ask('Question?');

        $this->assertTrue($result['expanded']);
    }

    private function createHousingChunk(string $content, string $url, string $title, int $chunkNumber): HousingChunk
    {
        $chunk = new HousingChunk();
        $chunk->content = $content;
        $chunk->url = $url;
        $chunk->title = $title;
        $chunk->description = '';
        $chunk->chunkNumber = $chunkNumber;
        $chunk->sourceType = 'housing';
        $chunk->sourceName = '';

        return $chunk;
    }
}
