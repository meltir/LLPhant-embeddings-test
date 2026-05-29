<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Embeddings\Document;
use App\Entity\HousingChunk;
use App\Search\ShelterVectorSearchService;

class ShelterRagPipeline
{
    public function __construct(
        private readonly ShelterQuestionAnswering $qa,
        private readonly ChainedQueryTransformer $queryTransformer,
        private readonly ShelterVectorSearchService $vectorSearch,
    ) {
    }

    /**
     * @return array{answer: string, refinedQueries: string[], expanded: bool}
     */
    public function ask(
        string $question,
        ?\LLPhant\Query\SemanticSearch\ChatSessionInterface $history = null,
        int $initialK = 12
    ): array {
        $answer = $this->qa->answerQuestion($question, $initialK);
        $refinedQueries = $this->queryTransformer->transformQuery($question);

        $retrievedDocs = $this->qa->getRetrievedDocuments();
        $expandedDocs = $this->expandToFullArticles($retrievedDocs);
        $expanded = count($expandedDocs) > 0;

        return [
            'answer' => $answer,
            'refinedQueries' => $refinedQueries,
            'expanded' => $expanded,
        ];
    }

    /**
     * @param Document[] $retrievedDocs
     * @return Document[]
     */
    private function expandToFullArticles(array $retrievedDocs): array
    {
        $urls = [];
        foreach ($retrievedDocs as $doc) {
            if ($doc instanceof HousingChunk && $doc->url !== '') {
                $urls[$doc->url] = true;
            }
        }

        $allDocs = [];
        foreach ($urls as $url => $_) {
            $allDocs = array_merge($allDocs, $this->vectorSearch->searchByUrl($url));
        }

        return $allDocs;
    }
}
