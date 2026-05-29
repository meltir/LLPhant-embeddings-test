<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use LLPhant\Embeddings\VectorStores\Doctrine\DoctrineEmbeddingEntityBase;
use LLPhant\Embeddings\VectorStores\Doctrine\VectorType;

#[ORM\Entity]
#[ORM\Table(name: 'housing_chunks')]
class HousingChunk extends DoctrineEmbeddingEntityBase
{
    #[ORM\Column(type: 'string', length: 512, name: 'url')]
    public string $url = '';

    #[ORM\Column(type: 'string', length: 255, name: 'title')]
    public string $title = '';

    #[ORM\Column(type: 'text', name: 'description')]
    public string $description = '';

    #[ORM\Column(type: 'integer', name: 'chunk_number')]
    public int $chunkNumber;

    #[ORM\Column(type: VectorType::VECTOR, length: 768)]
    public ?array $embedding;

    #[ORM\Column(type: 'string', length: 255, name: 'source_type')]
    public string $sourceType = 'housing';

    #[ORM\Column(type: 'string', length: 255, name: 'source_name')]
    public string $sourceName = '';
}
