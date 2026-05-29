<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Query\SemanticSearch\ChatSession;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ShelterChatSession
{
    // @phpstan-ignore classConstant.unused
    private const MAX_HISTORY_MESSAGES = 10;

    public function __construct(
        private readonly ShelterRagPipeline $ragPipeline,
        private readonly OutputInterface $output,
        private readonly LoggerInterface $logger,
        private readonly string $historyFile = '.shelter_history.json',
        private readonly bool $dryRun = false,
        private readonly ?string $singleMessage = null,
    ) {
    }

    public function run(): void
    {
        $qaSession = $this->loadHistory();

        if ($this->singleMessage !== null) {
            $this->processMessage($this->singleMessage, $qaSession);
            $this->saveHistory($qaSession);
            return;
        }

        $this->output->writeln([
            '<info>=== Shelter RAG Chatbot ===</info>',
            'Type your question about housing advice, or <comment>quit</comment> to exit.',
            '',
        ]);

        while (true) {
            $this->output->write('<question>> </question>');
            $input = trim(fgets(STDIN) ?: '');

            if ($input === '' || strtolower($input) === 'quit' || strtolower($input) === 'exit') {
                $this->output->writeln('Goodbye!');
                $this->logger->info('Shelter chat session ended');
                break;
            }

            $this->processMessage($input, $qaSession);
        }

        $this->saveHistory($qaSession);
    }

    private function processMessage(string $input, ChatSession $qaSession): void
    {
        $result = $this->ragPipeline->ask($input, $qaSession);

        $this->output->writeln(['', '<info>Transforming query...</info>']);
        $this->output->writeln('  Generated ' . count($result['refinedQueries']) . ' query variants:');
        foreach ($result['refinedQueries'] as $i => $q) {
            $this->output->writeln('    ' . ($i + 1) . '. <comment>"' . $q . '"</comment>');
        }
        $this->output->writeln('  Searching vector store (k=12, expanding to full articles)...');
        $this->logger->debug('Query transformed', ['original' => $input, 'variants' => $result['refinedQueries']]);

        if ($result['expanded']) {
            $this->output->writeln('  Expanded to full articles.');
            $this->logger->info('Expanded to full articles');
        }

        if ($this->dryRun) {
            $this->output->writeln('  [DRY RUN - skipping answer generation]');
        } else {
            $this->output->writeln('  Generating answer...');
            $this->output->writeln([
                '', '<info>--- Answer ---</info>', $result['answer'], '--------------', '',
            ]);
        }
        $this->logger->debug('Answer generated', [
            'question' => $input,
            'answer_length' => strlen($result['answer']),
        ]);
    }

    private function loadHistory(): ChatSession
    {
        if (! file_exists($this->historyFile)) {
            return new ChatSession();
        }

        $json = file_get_contents($this->historyFile);
        if ($json === false || $json === '') {
            return new ChatSession();
        }

        try {
            return ChatSession::fromJson($json);
        } catch (\Throwable $e) {
            $this->output->writeln('<warning>Could not load history: ' . $e->getMessage() . '</warning>');

            return new ChatSession();
        }
    }

    private function saveHistory(ChatSession $qaSession): void
    {
        $json = json_encode($qaSession, JSON_THROW_ON_ERROR);
        file_put_contents($this->historyFile, $json);
    }
}
