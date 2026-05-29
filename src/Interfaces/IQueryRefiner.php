<?php

declare(strict_types=1);

namespace App\Interfaces;

interface IQueryRefiner
{
    public function refine(string $question, ?\LLPhant\Query\SemanticSearch\ChatSessionInterface $history = null): string;
}
