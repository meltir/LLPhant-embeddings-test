<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Query\SemanticSearch\QueryTransformer;

class ShorteningQueryTransformer implements QueryTransformer
{
    private readonly string $systemPrompt;

    public function __construct(
        private readonly LlmChat $chat,
        string $systemPrompt
    ) {
        $this->systemPrompt = $systemPrompt;
    }

    public function transformQuery(string $query): array
    {
        $this->chat->setSystemMessage($this->systemPrompt);
        $result = $this->chat->generateText($query);

        return [trim($result)];
    }
}
