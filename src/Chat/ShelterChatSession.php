<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Chat\Message;
use LLPhant\Query\SemanticSearch\ChatSession;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ShelterChatSession
{
    private const MAX_HISTORY_MESSAGES = 10;

    public function __construct(
        private readonly ShelterRagPipeline $ragPipeline,
        private readonly OutputInterface $output,
        private readonly LoggerInterface $logger
    ) {
    }

    public function run(): void
    {
        $this->output->writeln([
            '<info>=== Shelter RAG Chatbot ===</info>',
            'Type your question about housing advice, or <comment>quit</comment> to exit.',
            '',
        ]);

        $history = new ChatSession();

        while (true) {
            $this->output->write('<question>> </question>');
            $input = trim(fgets(STDIN) ?: '');

            if ($input === '' || strtolower($input) === 'quit' || strtolower($input) === 'exit') {
                $this->output->writeln('Goodbye!');
                $this->logger->info('Shelter chat session ended');
                break;
            }

            $result = $this->ragPipeline->ask($input, $history);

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

            $this->output->writeln('  Generating answer...');
            $this->output->writeln([
                '', '<info>--- Answer ---</info>', $result['answer'], '--------------', '',
            ]);
            $this->logger->debug('Answer generated', [
                'question' => $input,
                'answer_length' => strlen($result['answer']),
            ]);
        }
    }
}
