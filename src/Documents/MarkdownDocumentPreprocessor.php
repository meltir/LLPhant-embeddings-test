<?php

declare(strict_types=1);

namespace App\Documents;

use LLPhant\Embeddings\Document;
use App\Interfaces\IDocumentPreprocessor;

class MarkdownDocumentPreprocessor implements IDocumentPreprocessor
{
    public function preprocess(Document $document, string $title): Document
    {
        if (!$document instanceof HousingDocument) {
            throw new \InvalidArgumentException('Expected HousingDocument');
        }

        $content = $document->content ?? '';

        $content = preg_replace('/\s+$/', '', $content) ?? $content;
        $content = preg_replace("/\n{3,}/", "\n\n", $content) ?? $content;
        $content = ltrim($content);

        $document->content = $content;

        return $document;
    }
}
