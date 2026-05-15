<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Chat\Message;
use App\Interfaces\IAnswerGenerator;
use App\Infrastructure\LlmChatClient;

class ShelterAnswerGenerator implements IAnswerGenerator
{
    public function __construct(
        private readonly LlmChatClient $chatClient
    ) {
    }

    public function generate(string $question, string $context): string
    {
        $messages = [
            Message::system(
                "You are a knowledgeable assistant about housing and shelter advice in the UK. "
                . "Answer the user's question based on the provided text passages from Shelter's "
                . "housing advice content. If the passages contain sufficient information, give a "
                . "direct and helpful answer. If not, say so honestly. Cite the source title and URL "
                . "when possible."
            ),
            Message::user("Question: {$question}\n\nRelevant passages:\n{$context}"),
        ];

        return $this->chatClient->chat($messages);
    }
}
