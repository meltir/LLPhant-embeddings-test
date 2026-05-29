<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Query\SemanticSearch\MultiQuery;

class DomainMultiQueryTransformer extends MultiQuery
{
    public function __construct(
        LlmChat $chat,
        int $nrOfDifferentQueries = 3
    ) {
        parent::__construct($chat, $nrOfDifferentQueries);
    }
}
