<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Chat\Message;
use LLPhant\Query\SemanticSearch\ChatSession;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ShelterChatSession
{
    private const MAX_TURNS = 5;

    public function __construct(
        private readonly ShelterRagPipeline $ragPipeline,
        private readonly OutputInterface $output,
        private readonly LoggerInterface $logger
    ) {
    }

    private ChatSession $history;

    private function pruneHistory(): void
    {
        $reflection = new \ReflectionClass($this->history);
        $property = $reflection->getProperty('messages');
        $property->setAccessible(true);
        $messages = $property->getValue($this->history);

        while (count($messages) > self::MAX_TURNS * 2) {
            array_shift($messages);
        }

        $property->setValue($this->history, $messages);
    }

    public function run(): void
    {
        $this->output->writeln([
            '<info>=== Shelter RAG Chatbot ===</info>',
            'Type your question about housing advice, or <comment>quit</comment> to exit.',
            '',
        ]);

        $this->history = new ChatSession();

        while (true) {
            $this->output->write('<question>> </question>');
            $input = trim(fgets(STDIN) ?: '');

            if ($input === '' || strtolower($input) === 'quit' || strtolower($input) === 'exit') {
                $this->output->writeln('Goodbye!');
                $this->logger->info('Shelter chat session ended');
                break;
            }

            $result = $this->ragPipeline->ask($input, $this->history);

            $this->output->writeln(['', '<info>Refining query...</info>']);
            $this->output->writeln('  Refined to: <comment>"' . $result['refinedQuery'] . '"</comment>');
            $this->output->writeln('  Generating embedding...');
            $this->logger->debug('Query refined', ['original' => $input, 'refined' => $result['refinedQuery']]);

            $k = $result['expanded'] ? 12 : 4;
            $this->output->writeln("  Searching vector store (k={$k}, expanding to full articles)...");
            $this->logger->debug('Vector search performed', ['k' => $k, 'expanded' => $result['expanded']]);

            if ($result['expanded']) {
                $this->output->writeln('  Not enough context, expanding search...');
                $this->logger->info('Context insufficient, expanding search');
            }

            $this->output->writeln('  Generating answer...');
            $this->output->writeln([
                '', '<info>--- Answer ---</info>', $result['answer'], '--------------', '',
            ]);
            $this->logger->debug('Answer generated', [
                'question' => $input,
                'answer_length' => strlen($result['answer']),
            ]);

            $this->history->addMessage(Message::user($input));
            $this->history->addMessage(Message::assistant($result['answer']));

            $this->pruneHistory();
        }
    }
}
