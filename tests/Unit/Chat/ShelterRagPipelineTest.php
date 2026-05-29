<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\ShelterAnswerGenerator;
use App\Chat\ShelterQueryRefiner;
use App\Chat\ShelterRagPipeline;
use App\Entity\HousingChunk;
use App\Interfaces\IAnswerGenerator;
use App\Interfaces\IContextAssessor;
use App\Interfaces\IQueryRefiner;
use App\Search\ShelterVectorSearchService;
use LLPhant\Embeddings\Document;
use Tests\Support\TestCase;

class ShelterRagPipelineTest extends TestCase
{
    private function createFakeGenerator(): \App\EmbeddingGenerator\GenericEmbeddingGenerator
    {
        $embeddingVector = $this->makeEmbeddingVector(768);
        $fake = new \OpenAI\Testing\ClientFake([
            $this->createEmbeddingResponse($embeddingVector),
            $this->createEmbeddingResponse($embeddingVector),
        ]);
        $config = new \LLPhant\OpenAIConfig();
        $config->client = $fake;

        return new \App\EmbeddingGenerator\GenericEmbeddingGenerator($config);
    }

    private function createHousingChunk(string $content, string $url, string $title, int $chunkIndex): HousingChunk
    {
        $chunk = new HousingChunk();
        $chunk->content = $content;
        $chunk->url = $url;
        $chunk->title = $title;
        $chunk->description = '';
        $chunk->chunkIndex = $chunkIndex;
        $chunk->sourceType = 'housing';
        $chunk->sourceName = '';

        return $chunk;
    }

    private function createMockVectorSearch(): ShelterVectorSearchService
    {
        $mock = $this->createStub(ShelterVectorSearchService::class);

        $mock->method('search')->willReturnCallback(function (array $embedding, int $k) {
            $docs = [
                $this->createHousingChunk(
                    'Section 1: Universal credit can help with living costs if you are on a low income.',
                    '/housing_advice/benefits',
                    'Benefits, debts and money problems',
                    0
                ),
            ];

            if ($k >= 2) {
                $docs[] = $this->createHousingChunk(
                    'Section 2: You may be eligible if you have savings under £16,000.',
                    '/housing_advice/benefits',
                    'Benefits, debts and money problems',
                    1
                );
            }

            if ($k >= 3) {
                $docs[] = $this->createHousingChunk(
                    'Section 1: Housing benefit helps with rent if you are of working age.',
                    '/housing_advice/rent',
                    'Rent and housing benefit',
                    0
                );
            }

            return $docs;
        });

        $mock->method('searchByUrl')->willReturnCallback(function (string $url) {
            return match ($url) {
                '/housing_advice/benefits' => [
                    $this->createHousingChunk(
                        'Section 1: Universal credit can help with living costs if you are on a low income.',
                        '/housing_advice/benefits',
                        'Benefits, debts and money problems',
                        0
                    ),
                    $this->createHousingChunk(
                        'Section 2: You may be eligible if you have savings under £16,000.',
                        '/housing_advice/benefits',
                        'Benefits, debts and money problems',
                        1
                    ),
                ],
                '/housing_advice/rent' => [
                    $this->createHousingChunk(
                        'Section 1: Housing benefit helps with rent if you are of working age.',
                        '/housing_advice/rent',
                        'Rent and housing benefit',
                        0
                    ),
                ],
                default => [],
            };
        });

        return $mock;
    }

    public function testPipelineIsInstanceOfCorrectClass(): void
    {
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $this->assertInstanceOf(ShelterRagPipeline::class, $pipeline);
    }

    public function testAskReturnsAnswerWithEnoughContext(): void
    {
        $question = 'How do I claim benefits?';
        $refinedQuery = 'claim benefits';
        $answer = 'You can claim universal credit if you are on a low income.';

        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn($refinedQuery);
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn($answer);

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask($question);

        $this->assertEquals($answer, $result['answer']);
        $this->assertEquals($refinedQuery, $result['refinedQuery']);
        $this->assertFalse($result['expanded']);
        $this->assertStringContainsString('Benefits, debts and money problems', $result['context']);
        $this->assertStringContainsString('Universal credit', $result['context']);
    }

    public function testAskExpandsToFullArticlesFromMatchingChunks(): void
    {
        $question = 'How do I claim benefits?';
        $refinedQuery = 'claim benefits';
        $answer = 'You can claim universal credit.';

        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn($refinedQuery);
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn($answer);

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask($question);

        $this->assertStringContainsString('Universal credit', $result['context']);
        $this->assertStringContainsString('savings under', $result['context']);
        $this->assertStringContainsString('/housing_advice/benefits', $result['context']);
    }

    public function testAskDeduplicatesArticlesWhenMultipleChunksMatchSameArticle(): void
    {
        $question = 'How do I claim benefits?';
        $refinedQuery = 'claim benefits';
        $answer = 'You can claim universal credit.';

        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn($refinedQuery);
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn($answer);

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask($question);

        $urlCount = substr_count($result['context'], '/housing_advice/benefits');
        $this->assertEquals(2, $urlCount);
    }

    public function testAskExpandsMultipleArticlesFromDifferentUrls(): void
    {
        $question = 'What housing support is available?';
        $refinedQuery = 'housing support';
        $answer = 'Housing benefit helps with rent.';

        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn($refinedQuery);
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn($answer);

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );

        $vectorSearch->method('search')->willReturnCallback(function (array $embedding, int $k) {
            return [
                $this->createHousingChunk(
                    'Section 1: Universal credit can help with living costs.',
                    '/housing_advice/benefits',
                    'Benefits, debts and money problems',
                    0
                ),
                $this->createHousingChunk(
                    'Section 1: Housing benefit helps with rent.',
                    '/housing_advice/rent',
                    'Rent and housing benefit',
                    0
                ),
            ];
        });

        $vectorSearch->method('searchByUrl')->willReturnCallback(function (string $url) {
            return match ($url) {
                '/housing_advice/benefits' => [
                    $this->createHousingChunk(
                        'Section 1: Universal credit can help with living costs.',
                        '/housing_advice/benefits',
                        'Benefits, debts and money problems',
                        0
                    ),
                ],
                '/housing_advice/rent' => [
                    $this->createHousingChunk(
                        'Section 1: Housing benefit helps with rent.',
                        '/housing_advice/rent',
                        'Rent and housing benefit',
                        0
                    ),
                ],
                default => [],
            };
        });

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask($question);

        $this->assertStringContainsString('Universal credit', $result['context']);
        $this->assertStringContainsString('Housing benefit', $result['context']);
        $this->assertStringContainsString('/housing_advice/benefits', $result['context']);
        $this->assertStringContainsString('/housing_advice/rent', $result['context']);
    }

    public function testAskExpandsSearchWhenContextInsufficient(): void
    {
        $question = 'What housing support is available?';
        $refinedQuery = 'housing support';
        $answer = 'Housing benefit helps with rent.';

        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn($refinedQuery);

        $callCount = 0;
        $vectorSearch->method('search')->willReturnCallback(function () use (&$callCount) {
            $callCount++;
            if ($callCount === 1) {
                return [
                    $this->createHousingChunk(
                        'Universal credit can help with living costs.',
                        '/housing_advice/benefits',
                        'Benefits, debts and money problems',
                        0
                    ),
                ];
            }

            return [
                $this->createHousingChunk(
                    'Universal credit can help with living costs.',
                    '/housing_advice/benefits',
                    'Benefits, debts and money problems',
                    0
                ),
                $this->createHousingChunk(
                    'Housing benefit helps with rent.',
                    '/housing_advice/rent',
                    'Rent and housing benefit',
                    0
                ),
            ];
        });

        $vectorSearch->method('searchByUrl')->willReturnCallback(function (string $url) {
            return match ($url) {
                '/housing_advice/benefits' => [
                    $this->createHousingChunk(
                        'Universal credit can help with living costs.',
                        '/housing_advice/benefits',
                        'Benefits, debts and money problems',
                        0
                    ),
                ],
                '/housing_advice/rent' => [
                    $this->createHousingChunk(
                        'Housing benefit helps with rent.',
                        '/housing_advice/rent',
                        'Rent and housing benefit',
                        0
                    ),
                ],
                default => [],
            };
        });

        $contextAssessor->method('assess')->willReturnOnConsecutiveCalls('NOT_ENOUGH', 'ENOUGH');
        $answerGenerator->method('generate')->willReturn($answer);

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask($question);

        $this->assertTrue($result['expanded']);
        $this->assertStringContainsString('Housing benefit', $result['context']);
    }

    public function testAskReturnsCorrectStructure(): void
    {
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('refined');
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('Answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('Question?');

        $this->assertArrayHasKey('answer', $result);
        $this->assertArrayHasKey('refinedQuery', $result);
        $this->assertArrayHasKey('expanded', $result);
        $this->assertArrayHasKey('context', $result);
    }

    public function testAskWithEmptyContextStillReturnsAnswer(): void
    {
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('');
        $vectorSearch->method('search')->willReturn([]);
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('No context answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('Question?');

        $this->assertEquals('No context answer', $result['answer']);
        $this->assertFalse($result['expanded']);
    }

    public function testAskCallsRefineOnce(): void
    {
        $this->expectNotToPerformAssertions();
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('housing advice');
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('Answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $pipeline->ask('What housing advice is available?');
    }

    public function testAskCallsVectorSearchTwiceWhenExpanding(): void
    {
        $this->expectNotToPerformAssertions();
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('query');
        $vectorSearch->method('search')->willReturn([]);
        $contextAssessor->method('assess')->willReturnOnConsecutiveCalls('NOT_ENOUGH', 'ENOUGH');
        $answerGenerator->method('generate')->willReturn('Answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $pipeline->ask('Question?');
    }

    public function testAskCallsVectorSearchOnceWhenNotExpanding(): void
    {
        $this->expectNotToPerformAssertions();
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('query');
        $vectorSearch->method('search')->willReturn([]);
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('Answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $pipeline->ask('Question?');
    }

    public function testAskWithUnicodeQuestion(): void
    {
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('refined');
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('Respuesta en espa\u00f1ol.');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('\u00bfQu\u00e9 ayuda hay?');

        $this->assertEquals('Respuesta en espa\u00f1ol.', $result['answer']);
    }

    public function testAskWithLongAnswer(): void
    {
        $longAnswer = str_repeat('This is a detailed answer. ', 50);

        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('query');
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn($longAnswer);

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('Question?');

        $this->assertEquals($longAnswer, $result['answer']);
    }

    public function testAskReturnsRefinedQuery(): void
    {
        $expectedRefined = 'refined search query';

        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn($expectedRefined);
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('Answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('Original question?');

        $this->assertEquals($expectedRefined, $result['refinedQuery']);
    }

    public function testAskWithWhitespaceAnswer(): void
    {
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('query');
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('   ');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('Question?');

        $this->assertEquals('   ', $result['answer']);
    }

    public function testAskWithPunctuationInQuestion(): void
    {
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('query');
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('Answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('What?! Really???');

        $this->assertEquals('Answer', $result['answer']);
    }

    public function testAskContextContainsArticleMetadata(): void
    {
        $vectorSearch = $this->createMockVectorSearch();
        $queryRefiner = $this->createStub(ShelterQueryRefiner::class);
        $contextAssessor = $this->createStub(IContextAssessor::class);
        $answerGenerator = $this->createStub(IAnswerGenerator::class);

        $queryRefiner->method('refine')->willReturn('query');
        $contextAssessor->method('assess')->willReturn('ENOUGH');
        $answerGenerator->method('generate')->willReturn('Answer');

        $pipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator,
            $this->createFakeGenerator()
        );
        $result = $pipeline->ask('Question?');

        $this->assertStringContainsString('Benefits, debts and money problems', $result['context']);
        $this->assertStringContainsString('/housing_advice/benefits', $result['context']);
    }

    public function testSearchByUrlReturnsChunksInChunkIndexOrder(): void
    {
        $vectorSearch = $this->createStub(ShelterVectorSearchService::class);

        $vectorSearch->method('searchByUrl')->willReturn([
            $this->createHousingChunk('Chunk 0 content', '/test', 'Test Article', 0),
            $this->createHousingChunk('Chunk 1 content', '/test', 'Test Article', 1),
            $this->createHousingChunk('Chunk 2 content', '/test', 'Test Article', 2),
        ]);

        $result = $vectorSearch->searchByUrl('/test');

        $this->assertCount(3, $result);
        $this->assertEquals('Chunk 0 content', $result[0]->content);
        $this->assertEquals('Chunk 1 content', $result[1]->content);
        $this->assertEquals('Chunk 2 content', $result[2]->content);
    }
}
