<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Chat\Message;
use App\Interfaces\IQueryRefiner;
use App\Infrastructure\LlmChatClient;

class ShelterQueryRefiner implements IQueryRefiner
{
    public function __construct(
        private readonly LlmChatClient $chatClient
    ) {
    }

    public function refine(string $question, ?\LLPhant\Query\SemanticSearch\ChatSessionInterface $history = null): string
    {
        $userMessage = "Original question: {$question}";

        if ($history !== null && $history->getHistoryAsString() !== '') {
            $transcript = $history->getHistoryAsString();
            $userMessage = "Previous conversation:\n{$transcript}\n\nOriginal question: {$question}";
        }

        $messages = [
            Message::system(
                "You are a search query refiner. Given a user's question about housing and shelter "
                . "advice in the UK, condense it into a short, focused search query (max 15 words) "
                . "that captures the essential keywords and concepts. The query should be SHORTER or "
                . "the same length as the original question. Remove unnecessary words and do NOT "
                . "include 'shelter' or 'housing' in the query, as all documents are from the Shelter "
                . "housing advice collection. Keep only key entities, actions, and topic-specific "
                . "details. Output ONLY the refined query, nothing else."
            ),
            Message::user($userMessage),
        ];

        $result = $this->chatClient->chat($messages);

        return trim($result);
    }
}
