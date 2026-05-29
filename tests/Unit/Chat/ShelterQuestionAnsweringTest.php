<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\ShelterQuestionAnswering;
use LLPhant\Query\SemanticSearch\QuestionAnswering;
use Tests\Support\TestCase;

class ShelterQuestionAnsweringTest extends TestCase
{
    public function testQuestionAnsweringExtendsQuestionAnswering(): void
    {
        $qa = new class extends ShelterQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertInstanceOf(QuestionAnswering::class, $qa);
    }

    public function testSystemMessageTemplateContainsHousingPrompt(): void
    {
        $qa = new class extends ShelterQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertStringContainsString('housing', $qa->systemMessageTemplate);
        $this->assertStringContainsString('{context}', $qa->systemMessageTemplate);
    }

    public function testSystemMessageTemplateContainsShelterReference(): void
    {
        $qa = new class extends ShelterQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertStringContainsString('Shelter', $qa->systemMessageTemplate);
    }

    public function testSystemMessageTemplateContainsUrlCitationInstruction(): void
    {
        $qa = new class extends ShelterQuestionAnswering {
            public function __construct()
            {
                // Skip parent constructor
            }
        };

        $this->assertStringContainsString('URL', $qa->systemMessageTemplate);
    }
}
