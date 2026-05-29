<?php

declare(strict_types=1);

namespace App\Console;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use App\Chat\HolmesChatSession;
use App\Chat\RagPipeline;
use App\Chat\HolmesQuestionAnswering;
use App\Chat\LlmChat;
use App\Chat\ChainedQueryTransformer;
use App\Chat\ShorteningQueryTransformer;
use App\Chat\DomainMultiQueryTransformer;
use App\EmbeddingGenerator\GenericEmbeddingGenerator;
use App\Infrastructure\DatabaseConnection;
use App\Infrastructure\LlmChatClient;
use App\Logger\ConsoleLogger;
use LLPhant\Query\SemanticSearch\ChatSession;

#[AsCommand(
    name: 'app:chat',
    description: 'Start the Sherlock Holmes RAG chatbot',
)]
class ChatCommand extends Command
{
    private const HISTORY_FILE = '.holmes_history.json';

    private function getRequiredEnv(string $key): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            throw new \RuntimeException("Environment variable '{$key}' is not set.");
        }

        return $value;
    }

    public function __construct()
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'history-file',
                null,
                InputOption::VALUE_OPTIONAL,
                'Path to persist conversation history between runs',
                self::HISTORY_FILE
            )
            ->addOption(
                'dry-run',
                null,
                InputOption::VALUE_NONE,
                'Show rewritten question and search queries without generating answer'
            )
            ->addArgument(
                'message',
                InputArgument::OPTIONAL,
                'Single message to process (non-interactive mode)'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $chatModel = $this->getRequiredEnv('CHAT_MODEL');
        $historyFile = $input->getOption('history-file');
        $dryRun = $input->getOption('dry-run');
        $message = $input->getArgument('message');

        $connection = new DatabaseConnection();
        $entityManager = $connection->create();

        $chatClient = new LlmChatClient(
            \OpenAI::factory()
                ->withApiKey($this->getRequiredEnv('LLM_API_KEY'))
                ->withBaseUri($this->getRequiredEnv('LLM_URL'))
                ->make(),
            $chatModel
        );

        $llmChat = new LlmChat($chatClient);

        $embeddingGenerator = new GenericEmbeddingGenerator();

        $vectorStore = new \LLPhant\Embeddings\VectorStores\Doctrine\DoctrineVectorStore(
            $entityManager,
            \App\Entity\Chunk::class
        );

        $holmesQA = new HolmesQuestionAnswering(
            $vectorStore,
            $embeddingGenerator,
            $llmChat,
            session: new ChatSession()
        );

        $holmesShorteningPrompt =
            "You are a search query refiner. Given a user's question about the Sherlock Holmes "
            . "stories, condense it into a short, focused search query (max 15 words) that "
            . "captures the essential keywords and concepts. The query should be SHORTER or the "
            . "same length as the original question. Remove unnecessary words and do NOT include "
            . "'Sherlock Holmes' or 'Holmes' in the query, as all documents are from the Sherlock "
            . "Holmes collection. Keep only key entities, actions, and story-specific details. "
            . "If the input contains context from a previous conversation, preserve key entities "
            . "(like character names, story titles) from that context. "
            . "Output ONLY the refined query, nothing else.";

        $shortener = new ShorteningQueryTransformer($llmChat, $holmesShorteningPrompt);
        $multiQuery = new DomainMultiQueryTransformer($llmChat, 3);
        $queryTransformer = new ChainedQueryTransformer($shortener, $multiQuery);

        $ragPipeline = new RagPipeline(
            $holmesQA,
            $queryTransformer,
        );

        $logger = ConsoleLogger::create($output);
        assert(is_string($historyFile));
        assert(is_bool($dryRun));
        assert(is_string($message) || $message === null);
        $session = new HolmesChatSession(
            $ragPipeline,
            $output,
            $logger,
            (string) $historyFile,
            (bool) $dryRun,
            $message
        );
        $session->run();

        return Command::SUCCESS;
    }
}
