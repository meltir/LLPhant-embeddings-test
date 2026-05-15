<?php

declare(strict_types=1);

namespace App\Documents;

use LLPhant\Embeddings\Document;
use LLPhant\Embeddings\DocumentSplitter\DocumentSplitter;
use App\Interfaces\IDocumentChunker;

class MarkdownDocumentChunker implements IDocumentChunker
{
    /**
     * @return Document[]
     */
    public function chunk(Document $document, int $maxLength, string $separator, int $wordOverlap): array
    {
        if (!$document instanceof HousingDocument) {
            throw new \InvalidArgumentException('Expected HousingDocument');
        }

        $content = $document->content ?? '';

        $sections = preg_split('/(?=^## )/m', $content, -1, PREG_SPLIT_NO_EMPTY);
        if ($sections === false) {
            return [];
        }

        $documents = [];
        $chunkNum = 0;

        foreach ($sections as $section) {
            if (trim($section) === '') {
                continue;
            }

            $trimmed = trim($section);

            if (mb_strlen($trimmed) <= $maxLength) {
                $doc = new HousingDocument();
                $doc->content = $trimmed;
                $doc->embedding = $document->embedding;
                $doc->sourceName = $document->sourceName;
                $doc->sourceType = $document->sourceType;
                $doc->url = $document->url;
                $doc->title = $document->title;
                $doc->description = $document->description;
                $doc->chunkNumber = $chunkNum++;

                $documents[] = $doc;
            } else {
                $baseDoc = new HousingDocument();
                $baseDoc->content = $trimmed;
                $baseDoc->embedding = $document->embedding;
                $baseDoc->sourceName = $document->sourceName;
                $baseDoc->sourceType = $document->sourceType;
                $baseDoc->url = $document->url;
                $baseDoc->title = $document->title;
                $baseDoc->description = $document->description;

                $subChunks = DocumentSplitter::splitDocument($baseDoc, $maxLength, $separator, $wordOverlap);

                foreach ($subChunks as $subChunk) {
                    if (trim($subChunk->content ?? '') === '') {
                        continue;
                    }

                    $doc = new HousingDocument();
                    $doc->content = $subChunk->content;
                    $doc->embedding = $document->embedding;
                    $doc->sourceName = $document->sourceName;
                    $doc->sourceType = $document->sourceType;
                    $doc->url = $document->url;
                    $doc->title = $document->title;
                    $doc->description = $document->description;
                    $doc->chunkNumber = $chunkNum++;

                    $documents[] = $doc;
                }
            }
        }

        return $documents;
    }
}
