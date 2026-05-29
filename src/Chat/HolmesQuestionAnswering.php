<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Chat\ChatInterface;
use LLPhant\Embeddings\EmbeddingGenerator\EmbeddingGeneratorInterface;
use LLPhant\Embeddings\VectorStores\Doctrine\DoctrineVectorStore;
use LLPhant\Query\SemanticSearch\ChatSessionInterface;
use LLPhant\Query\SemanticSearch\QueryTransformer;
use LLPhant\Query\SemanticSearch\QuestionAnswering;

class HolmesQuestionAnswering extends QuestionAnswering
{
    public string $systemMessageTemplate =
        "You are a knowledgeable assistant about the Sherlock Holmes stories by Arthur "
        . "Conan Doyle. Answer the user's question based on the provided text passages "
        . "from the stories. If the passages contain sufficient information, give a direct "
        . "answer. If not, say so honestly. Cite which story the information comes from "
        . "when possible.\n\n{context}.";

    private ChatSessionInterface $session;

    public function __construct(
        DoctrineVectorStore $vectorStore,
        EmbeddingGeneratorInterface $embeddingGenerator,
        ChatInterface $chat,
        ?QueryTransformer $queryTransformer = null,
        ?ChatSessionInterface $session = null
    ) {
        $this->session = $session ?? new \LLPhant\Query\SemanticSearch\NullChatSession();
        parent::__construct(
            $vectorStore,
            $embeddingGenerator,
            $chat,
            $queryTransformer ?? new \LLPhant\Query\SemanticSearch\IdentityTransformer(),
            new \LLPhant\Query\SemanticSearch\IdentityDocumentsTransformer(),
            $this->session
        );
    }

    /**
     * @param  array<string, string|int>|array<mixed[]>  $additionalArguments
     */
    public function answerQuestion(string $question, int $k = 4, array $additionalArguments = []): string
    {
        $history = $this->session->getHistoryAsString();
        if ($history !== '' && $history !== '0') {
            $question = $this->rewriteQuestionWithContext($question, $history);
        }

        return parent::answerQuestion($question, $k, $additionalArguments);
    }

    private function rewriteQuestionWithContext(string $question, string $history): string
    {
        $lines = explode("\n", $history);
        $userMessages = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            if (str_starts_with(strtolower($trimmed), 'user: ')) {
                $userMessages[] = substr($trimmed, 6);
            }
        }

        if (empty($userMessages)) {
            return $question;
        }

        $lastUserMessage = end($userMessages);
        $contextSummary = mb_strimwidth($lastUserMessage, 0, 150);

        $resolved = $this->resolvePronouns($question, $contextSummary);

        return $contextSummary . '. ' . $resolved;
    }

    private function resolvePronouns(string $question, string $context): string
    {
        $pronounMap = [
            '/\b(He)\b/' => 'He',
            '/\b(he)\b/' => 'he',
            '/\b(His)\b/' => 'His',
            '/\b(his)\b/' => 'his',
            '/\b(She)\b/' => 'She',
            '/\b(she)\b/' => 'she',
            '/\b(Her)\b/' => 'Her',
            '/\b(her)\b/' => 'her',
            '/\b(They)\b/' => 'They',
            '/\b(they)\b/' => 'they',
            '/\b(Them)\b/' => 'Them',
            '/\b(them)\b/' => 'them',
        ];

        $entities = $this->extractEntities($context);

        if (empty($entities)) {
            return $question;
        }

        $primaryEntity = $entities[0];

        foreach ($pronounMap as $pattern => $replacement) {
            if (preg_match($pattern, $question)) {
                $result = preg_replace($pattern, $primaryEntity, $question, 1);
                $question = $result !== null ? $result : $question;
            }
        }

        return (string) $question;
    }

    /**
     * @return string[]
     */
    private function extractEntities(string $text): array
    {
        $patterns = [
            '/\b(my\s+)?(landlord|tenant|owner|renter|partner|housemate|friend|doctor)\b/i',
            '/\b([A-Z][a-z]+(?:\s+[A-Z][a-z]+)+)\b/',
        ];

        $entities = [];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $text, $matches)) {
                $entities = array_merge($entities, $matches[0]);
            }
        }

        $entities = array_filter($entities, fn ($e) => mb_strlen($e) > 2);

        return array_unique($entities);
    }
}
