<?php

declare(strict_types=1);

namespace App\Search;

use Doctrine\ORM\EntityManagerInterface;
use LLPhant\Embeddings\Document;
use LLPhant\Embeddings\VectorStores\Doctrine\DoctrineVectorStore;
use App\Entity\HousingChunk;
use App\Interfaces\IVectorSearch;

class ShelterVectorSearchService implements IVectorSearch
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    /**
     * @param float[] $embedding
     * @return Document[]
     */
    public function search(array $embedding, int $k = 4): array
    {
        $vectorStore = new DoctrineVectorStore($this->entityManager, HousingChunk::class);

        return $vectorStore->similaritySearch($embedding, $k);
    }

    /**
     * @return Document[]
     */
    public function searchByUrl(string $url): array
    {
        /** @var Document[] $result */
        $result = $this->entityManager
            ->createQueryBuilder()
            ->select('h')
            ->from(HousingChunk::class, 'h')
            ->where('h.url = :url')
            ->setParameter('url', $url)
            ->orderBy('h.chunkNumber', 'ASC')
            ->getQuery()
            ->getResult();

        return $result;
    }
}
