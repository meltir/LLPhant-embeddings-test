<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\HolmesQuestionAnswering;
use LLPhant\Chat\ChatInterface;
use LLPhant\Embeddings\EmbeddingGenerator\EmbeddingGeneratorInterface;
use LLPhant\Query\SemanticSearch\QuestionAnswering;
use Tests\Support\TestCase;

class HolmesQuestionAnsweringTest extends TestCase
{
    public function testQuestionAnsweringExtendsQuestionAnswering(): void
    {
        $qa = new class extends HolmesQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertInstanceOf(QuestionAnswering::class, $qa);
    }

    public function testSystemMessageTemplateContainsHolmesPrompt(): void
    {
        $qa = new class extends HolmesQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertStringContainsString('Sherlock Holmes', $qa->systemMessageTemplate);
        $this->assertStringContainsString('{context}', $qa->systemMessageTemplate);
    }

    public function testSystemMessageTemplateContainsDoyleReference(): void
    {
        $qa = new class extends HolmesQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertStringContainsString('Doyle', $qa->systemMessageTemplate);
    }

    public function testSystemMessageTemplateContainsCitationInstruction(): void
    {
        $qa = new class extends HolmesQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertStringContainsString('story', strtolower($qa->systemMessageTemplate));
    }
}
