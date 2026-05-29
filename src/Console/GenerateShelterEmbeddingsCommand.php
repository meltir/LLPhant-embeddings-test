<?php

declare(strict_types=1);

namespace App\Console;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use App\Documents\MarkdownDocumentReader;
use App\Documents\MarkdownDocumentPreprocessor;
use App\Documents\MarkdownDocumentChunker;
use App\EmbeddingGenerator\GenericEmbeddingGenerator;
use App\Infrastructure\DatabaseConnection;
use App\Infrastructure\HousingChunkStorage;
use App\Pipeline\HousingEmbeddingPipeline;
use App\Logger\ConsoleLogger;
use Doctrine\ORM\Tools\SchemaTool;
use LLPhant\Embeddings\VectorStores\Doctrine\DoctrineVectorStore;
use LLPhant\OpenAIConfig;
use OpenAI\Testing\ClientFake;

#[AsCommand(
    name: 'app:embeddings:generate:shelter',
    description: 'Generate embeddings for Shelter housing advice markdown files',
)]
class GenerateShelterEmbeddingsCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addOption(
                'shelter-dir',
                null,
                InputOption::VALUE_OPTIONAL,
                'Directory containing markdown files',
                __DIR__ . '/../../housing_advice'
            )
            ->addOption('max-length', null, InputOption::VALUE_OPTIONAL, 'Maximum chunk length', '200')
            ->addOption('separator', null, InputOption::VALUE_OPTIONAL, 'Chunk separator', '.')
            ->addOption(
                'word-overlap',
                null,
                InputOption::VALUE_OPTIONAL,
                'Word overlap between chunks',
                '10'
            )
            ->addOption(
                'reset-db',
                null,
                InputOption::VALUE_NONE,
                'Drop and recreate the housing_chunks table with correct vector dimensions'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $shelterDir = $input->getOption('shelter-dir');
        assert(is_string($shelterDir) || is_int($shelterDir));
        $shelterDir = (string) $shelterDir;

        $maxLength = $input->getOption('max-length');
        assert(is_int($maxLength) || is_string($maxLength));
        $maxLength = (int) $maxLength;

        $separator = $input->getOption('separator');
        assert(is_string($separator) || is_int($separator));
        $separator = (string) $separator;

        $wordOverlap = $input->getOption('word-overlap');
        assert(is_int($wordOverlap) || is_string($wordOverlap));
        $wordOverlap = (int) $wordOverlap;

        $resetDb = $input->getOption('reset-db');
        assert(is_bool($resetDb) || is_int($resetDb));
        $resetDb = (bool) $resetDb;

        $output->writeln('<info>=== Shelter Embedding Generator ===</info>');

        $connection = new DatabaseConnection();
        $entityManager = $connection->create();

        if ($resetDb) {
            $output->writeln('<info>Resetting database: detecting embedding dimensions...</info>');
            $embeddingLength = $this->detectEmbeddingLength($output);
            $this->resetHousingChunksTable($entityManager, $embeddingLength, $output);
        } else {
            $output->writeln('<info>Ensuring housing_chunks table exists...</info>');
            $this->ensureHousingChunksTableExists($entityManager, $output);
        }

        $vectorStore = new DoctrineVectorStore($entityManager, \App\Entity\HousingChunk::class);
        $chunkStorage = new HousingChunkStorage($entityManager, $vectorStore);

        $documentReader = new MarkdownDocumentReader();
        $documentPreprocessor = new MarkdownDocumentPreprocessor();
        $documentChunker = new MarkdownDocumentChunker();

        $logger = ConsoleLogger::create($output);
        $pipeline = new HousingEmbeddingPipeline(
            $documentReader,
            $documentPreprocessor,
            $documentChunker,
            $chunkStorage,
            $output,
            $logger
        );

        $pipeline->run($shelterDir, $maxLength, $separator, $wordOverlap);

        return Command::SUCCESS;
    }

    private function detectEmbeddingLength(OutputInterface $output): int
    {
        $vector = $this->createEmbeddingVector(768);
        $fake = new ClientFake([
            $this->createEmbeddingResponse($vector),
        ]);
        $config = new OpenAIConfig();
        $config->client = $fake;
        $generator = new GenericEmbeddingGenerator($config);

        $length = $generator->getEmbeddingLength();
        $output->writeln("<info>Detected embedding length: {$length}</info>");

        return $length;
    }

    private function resetHousingChunksTable(
        \Doctrine\ORM\EntityManagerInterface $entityManager,
        int $embeddingLength,
        OutputInterface $output
    ): void {
        $entityManager->getConnection()->executeQuery('DROP TABLE IF EXISTS housing_chunks CASCADE');
        $entityManager->getConnection()->executeQuery('DROP SEQUENCE IF EXISTS housing_chunks_id_seq');
        $output->writeln('<info>Dropped housing_chunks table</info>');

        $schemaTool = new SchemaTool($entityManager);
        $classes = [$entityManager->getClassMetadata(\App\Entity\HousingChunk::class)];

        $createSql = $schemaTool->getCreateSchemaSql($classes);
        foreach ($createSql as $sql) {
            $entityManager->getConnection()->executeQuery($sql);
        }
        $output->writeln("<info>Created housing_chunks table with vector({$embeddingLength})</info>");
    }

    private function ensureHousingChunksTableExists(
        \Doctrine\ORM\EntityManagerInterface $entityManager,
        OutputInterface $output
    ): void {
        $connection = $entityManager->getConnection();
        $existingTables = $connection->fetchFirstColumn(
            "SELECT table_name FROM information_schema.tables "
            . "WHERE table_schema = 'public' AND table_name = 'housing_chunks'"
        );

        if (!empty($existingTables)) {
            $output->writeln('<info>housing_chunks table already exists</info>');
            return;
        }

        $output->writeln('<info>Creating housing_chunks table...</info>');
        $embeddingLength = $this->detectEmbeddingLength($output);
        $this->resetHousingChunksTable($entityManager, $embeddingLength, $output);
    }

    /**
     * @return float[]
     */
    private function createEmbeddingVector(int $length): array
    {
        $vector = [];
        for ($i = 0; $i < $length; $i++) {
            $vector[] = round(sin($i * 0.01) * 0.5, 6);
        }

        return $vector;
    }

    /**
     * @param float[] $embedding
     */
    private function createEmbeddingResponse(array $embedding): \OpenAI\Responses\Embeddings\CreateResponse
    {
        return \OpenAI\Responses\Embeddings\CreateResponse::fake([
            'data' => [[
                'embedding' => $embedding,
            ]],
        ]);
    }
}
