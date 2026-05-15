<?php

declare(strict_types=1);

namespace App\Console;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use App\Chat\ShelterChatSession;
use App\Chat\ShelterRagPipeline;
use App\Chat\ShelterQueryRefiner;
use App\Chat\ContextAssessor;
use App\Chat\ShelterAnswerGenerator;
use App\Search\ShelterVectorSearchService;
use App\Infrastructure\DatabaseConnection;
use App\Infrastructure\LlmChatClient;
use App\Logger\ConsoleLogger;

#[AsCommand(
    name: 'app:chat:shelter',
    description: 'Start the Shelter housing advice RAG chatbot',
)]
class ShelterChatCommand extends Command
{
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

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $chatModel = $this->getRequiredEnv('CHAT_MODEL');

        $connection = new DatabaseConnection();
        $entityManager = $connection->create();

        $chatClient = new LlmChatClient(
            \OpenAI::factory()
                ->withApiKey($this->getRequiredEnv('LLM_API_KEY'))
                ->withBaseUri($this->getRequiredEnv('LLM_URL'))
                ->make(),
            $chatModel
        );

        $queryRefiner = new ShelterQueryRefiner($chatClient);
        $contextAssessor = new ContextAssessor($chatClient);
        $answerGenerator = new ShelterAnswerGenerator($chatClient);

        $vectorSearch = new ShelterVectorSearchService($entityManager);

        $ragPipeline = new ShelterRagPipeline(
            $vectorSearch,
            $queryRefiner,
            $contextAssessor,
            $answerGenerator
        );

        $logger = ConsoleLogger::create($output);
        $session = new ShelterChatSession($ragPipeline, $output, $logger);
        $session->run();

        return Command::SUCCESS;
    }
}
