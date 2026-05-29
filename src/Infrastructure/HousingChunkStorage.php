<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Documents\HousingDocument;
use App\Entity\HousingChunk;
use Doctrine\ORM\EntityManagerInterface;
use LLPhant\Embeddings\VectorStores\Doctrine\DoctrineVectorStore;

class HousingChunkStorage
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DoctrineVectorStore $vectorStore
    ) {
    }

    public function exists(string $url, int $chunkNumber, string $content): bool
    {
        $existing = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(HousingChunk::class, 'c')
            ->where('c.url = :url')
            ->andWhere('c.chunkNumber = :chunkNumber')
            ->andWhere('c.content = :content')
            ->setParameter('url', $url)
            ->setParameter('chunkNumber', $chunkNumber)
            ->setParameter('content', $content)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $existing !== null;
    }

    public function persist(HousingDocument $document, string $url, int $chunkNumber): void
    {
        $chunk = new HousingChunk();
        $chunk->content = $document->content;
        $chunk->embedding = $document->embedding;
        $chunk->url = $url;
        $chunk->title = $document->title;
        $chunk->description = $document->description;
        $chunk->sourceName = $document->sourceName;
        $chunk->sourceType = 'housing';
        $chunk->chunkNumber = $chunkNumber;

        $this->vectorStore->addDocument($chunk);
    }

    public function clear(): void
    {
        $this->entityManager->clear();
        gc_collect_cycles();
    }

    public function count(): int
    {
        return (int) $this->entityManager
            ->createQuery('SELECT COUNT(c) FROM App\Entity\HousingChunk c')
            ->getSingleScalarResult();
    }
}
