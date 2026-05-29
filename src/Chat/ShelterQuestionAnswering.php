<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Chat\ChatInterface;
use LLPhant\Embeddings\EmbeddingGenerator\EmbeddingGeneratorInterface;
use LLPhant\Embeddings\VectorStores\Doctrine\DoctrineVectorStore;
use LLPhant\Query\SemanticSearch\ChatSessionInterface;
use LLPhant\Query\SemanticSearch\QueryTransformer;
use LLPhant\Query\SemanticSearch\QuestionAnswering;

class ShelterQuestionAnswering extends QuestionAnswering
{
    public string $systemMessageTemplate = "You are a knowledgeable assistant about housing and shelter advice in the UK. Answer the user's question based on the provided text passages from Shelter's housing advice content. If the passages contain sufficient information, give a direct and helpful answer. If not, say so honestly. Cite the source title and URL when possible.\n\n{context}.";

    public function __construct(
        DoctrineVectorStore $vectorStore,
        EmbeddingGeneratorInterface $embeddingGenerator,
        ChatInterface $chat,
        ?QueryTransformer $queryTransformer = null,
        ?ChatSessionInterface $session = null
    ) {
        parent::__construct(
            $vectorStore,
            $embeddingGenerator,
            $chat,
            $queryTransformer ?? new \LLPhant\Query\SemanticSearch\IdentityTransformer(),
            new \LLPhant\Query\SemanticSearch\IdentityDocumentsTransformer(),
            $session ?? new \LLPhant\Query\SemanticSearch\NullChatSession()
        );
    }
}
