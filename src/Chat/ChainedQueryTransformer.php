<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Query\SemanticSearch\QueryTransformer;

class ChainedQueryTransformer implements QueryTransformer
{
    public function __construct(
        private readonly ShorteningQueryTransformer $shortener,
        private readonly DomainMultiQueryTransformer $multiQuery
    ) {
    }

    public function transformQuery(string $query): array
    {
        $shortened = $this->shortener->transformQuery($query);
        $shortenedText = $shortened[0] ?? $query;

        return $this->multiQuery->transformQuery($shortenedText);
    }
}
