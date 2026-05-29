<?php

declare(strict_types=1);

namespace App\Chat;

class RagPipeline
{
    public function __construct(
        private readonly HolmesQuestionAnswering $qa,
        private readonly ChainedQueryTransformer $queryTransformer,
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

        return [
            'answer' => $answer,
            'refinedQueries' => $refinedQueries,
            'expanded' => false,
        ];
    }
}
