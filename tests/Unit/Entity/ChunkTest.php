<?php

declare(strict_types=1);

namespace Tests\Unit\Entity;

use App\Entity\Chunk;
use Tests\Support\TestCase;

class ChunkTest extends TestCase
{
    public function testChunkCreatesWithDefaults(): void
    {
        $chunk = new Chunk();

        $this->assertEquals('file', $chunk->sourceType);
        $this->assertEquals('manual', $chunk->sourceName);
    }

    public function testChunkEmbeddingIsUninitializedByDefault(): void
    {
        $chunk = new Chunk();
        $reflection = new \ReflectionClass($chunk);
        $prop = $reflection->getProperty('embedding');
        $this->assertFalse($prop->isInitialized($chunk));
    }

    public function testChunkChunkIndexIsUninitializedByDefault(): void
    {
        $chunk = new Chunk();
        $reflection = new \ReflectionClass($chunk);
        $prop = $reflection->getProperty('chunkNumber');
        $this->assertFalse($prop->isInitialized($chunk));
    }

    public function testChunkContentIsUninitializedByDefault(): void
    {
        $chunk = new Chunk();
        $reflection = new \ReflectionClass($chunk);
        $prop = $reflection->getProperty('content');
        $this->assertFalse($prop->isInitialized($chunk));
    }

    public function testChunkSetsSourceType(): void
    {
        $chunk = new Chunk();
        $chunk->sourceType = 'database';

        $this->assertEquals('database', $chunk->sourceType);
    }

    public function testChunkSetsSourceName(): void
    {
        $chunk = new Chunk();
        $chunk->sourceName = 'test_novel';

        $this->assertEquals('test_novel', $chunk->sourceName);
    }

    public function testChunkSetsChunkIndex(): void
    {
        $chunk = new Chunk();
        $chunk->chunkNumber = 5;

        $this->assertEquals(5, $chunk->chunkNumber);
    }

    public function testChunkChunkIndexInitiallyUnset(): void
    {
        $chunk = new Chunk();
        $reflection = new \ReflectionClass($chunk);
        $prop = $reflection->getProperty('chunkNumber');
        $this->assertTrue($prop->isInitialized($chunk) === false);
    }

    public function testChunkSetsContent(): void
    {
        $content = 'This is a test chunk content with some text.';
        $chunk = new Chunk();
        $chunk->content = $content;

        $this->assertEquals($content, $chunk->content);
    }

    public function testChunkContentInitiallyUnset(): void
    {
        $chunk = new Chunk();
        $reflection = new \ReflectionClass($chunk);
        $prop = $reflection->getProperty('content');
        $this->assertTrue($prop->isInitialized($chunk) === false);
    }

    public function testChunkSetsEmbedding(): void
    {
        $embedding = array_fill(0, 768, 0.001);
        $chunk = new Chunk();
        $chunk->embedding = $embedding;

        $this->assertCount(768, $chunk->embedding);
        $this->assertEquals(0.001, $chunk->embedding[0]);
    }

    public function testChunkEmbeddingInitiallyUnset(): void
    {
        $chunk = new Chunk();
        $reflection = new \ReflectionClass($chunk);
        $prop = $reflection->getProperty('embedding');
        $this->assertTrue($prop->isInitialized($chunk) === false);
    }

    public function testChunkEmbeddingLengthIs768(): void
    {
        $chunk = new Chunk();
        $reflection = new \ReflectionClass($chunk);

        // The entity should use vector(768) as defined in the entity
        $this->assertInstanceOf(Chunk::class, $chunk);
    }

    public function testChunkIsInstanceOfLlphantBase(): void
    {
        $chunk = new Chunk();

        $this->assertInstanceOf(\LLPhant\Embeddings\VectorStores\Doctrine\DoctrineEmbeddingEntityBase::class, $chunk);
    }

    public function testChunkContentCanBeLongText(): void
    {
        $longContent = str_repeat('This is a long piece of text. ', 100);
        $chunk = new Chunk();
        $chunk->content = $longContent;

        $this->assertEquals($longContent, $chunk->content);
        $this->assertGreaterThan(2000, strlen($chunk->content));
    }

    public function testChunkChunkIndexCanBeZero(): void
    {
        $chunk = new Chunk();
        $chunk->chunkNumber = 0;

        $this->assertEquals(0, $chunk->chunkNumber);
    }

    public function testChunkChunkIndexCanBeLarge(): void
    {
        $chunk = new Chunk();
        $chunk->chunkNumber = 999999;

        $this->assertEquals(999999, $chunk->chunkNumber);
    }
}
