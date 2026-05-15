<?php

declare(strict_types=1);

namespace App\Pipeline;

use LLPhant\Embeddings\Document;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use App\Documents\HousingDocument;
use App\Documents\MarkdownDocumentReader;
use App\Documents\MarkdownDocumentPreprocessor;
use App\Documents\MarkdownDocumentChunker;
use App\Infrastructure\HousingChunkStorage;

class HousingEmbeddingPipeline
{
    public function __construct(
        private readonly MarkdownDocumentReader $documentReader,
        private readonly MarkdownDocumentPreprocessor $documentPreprocessor,
        private readonly MarkdownDocumentChunker $documentChunker,
        private readonly HousingChunkStorage $chunkStorage,
        private readonly OutputInterface $output,
        private readonly LoggerInterface $logger,
        private readonly ?\App\EmbeddingGenerator\GenericEmbeddingGenerator $embeddingGenerator = null,
    ) {
    }

    public function run(string $directory, int $maxLength = 200, string $separator = '.', int $wordOverlap = 10): void
    {
        $stats = new EmbeddingStats();

        $documents = $this->documentReader->read($directory);
        $this->output->writeln("Found <info>" . count($documents) . "</info> document(s).\n");
        $this->logger->info('Housing documents loaded', ['count' => count($documents)]);

        $generator = $this->embeddingGenerator ?? new \App\EmbeddingGenerator\GenericEmbeddingGenerator();

        $totalChunks = 0;
        $filePaths = [];
        $dirBasename = basename($directory);

        foreach ($documents as $i => $doc) {
            $filePaths[$i] = $dirBasename . '/' . basename($doc->sourceName);
            $doc = $this->documentPreprocessor->preprocess($doc, $doc->title);
            $splitDocs = $this->documentChunker->chunk($doc, $maxLength, $separator, $wordOverlap);
            $totalChunks += count($splitDocs);
        }

        if ($totalChunks > 0) {
            $progressBar = new ProgressBar($this->output, $totalChunks);
            $progressBar->setFormat(
                ' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %message:50s%'
            );
            $progressBar->start();

            foreach ($documents as $i => $doc) {
                $filePath = $filePaths[$i];
                $doc = $this->documentPreprocessor->preprocess($doc, $doc->title);
                $splitDocs = $this->documentChunker->chunk($doc, $maxLength, $separator, $wordOverlap);

                $progressBar->setMessage("{$filePath}: " . count($splitDocs) . " chunks");

                foreach ($splitDocs as $chunkDoc) {
                    if (!$chunkDoc instanceof HousingDocument) {
                        continue;
                    }
                    $stats->total++;
                    $progressBar->setMessage("{$filePath}: chunk {$chunkDoc->chunkNumber}");

                    if ($this->chunkStorage->exists($chunkDoc->url, $chunkDoc->chunkNumber, $chunkDoc->content)) {
                        $stats->skipped++;
                        $progressBar->advance();
                        $this->logger->debug('Housing chunk already exists, skipping', [
                            'url' => $chunkDoc->url,
                            'index' => $chunkDoc->chunkNumber,
                        ]);
                        continue;
                    }

                    $generator->embedDocument($chunkDoc);

                    $this->chunkStorage->persist($chunkDoc, $chunkDoc->url, $chunkDoc->chunkNumber);
                    $stats->inserted++;
                    $progressBar->advance();

                    if ($stats->inserted % 100 === 0) {
                        $this->chunkStorage->clear();
                        $this->logger->debug('EntityManager cleared for memory management');
                    }
                }

                unset($splitDocs);
            }

            $progressBar->finish();
            $this->output->writeln('');
        }

        $this->output->writeln("\n<info>=== Embedding generation complete ===</info>");
        $this->output->writeln(
            "Total chunks: <info>{$stats->total}</info>, "
            . "Inserted: <info>{$stats->inserted}</info>, "
            . "Skipped: <info>{$stats->skipped}</info>"
        );
        $this->output->writeln("Total chunks in database: <info>{$this->chunkStorage->count()}</info>");
        $this->logger->info('Housing embedding generation complete', [
            'total' => $stats->total,
            'inserted' => $stats->inserted,
            'skipped' => $stats->skipped,
            'in_database' => $this->chunkStorage->count(),
        ]);
    }
}
