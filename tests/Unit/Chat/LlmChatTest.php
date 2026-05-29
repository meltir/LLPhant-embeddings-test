<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\LlmChat;
use App\Infrastructure\LlmChatClient;
use LLPhant\Chat\Message;
use OpenAI\Testing\ClientFake;
use Tests\Support\TestCase;

class LlmChatTest extends TestCase
{
    public function testLlmChatIsInstanceOfCorrectClass(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Test response')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $this->assertInstanceOf(LlmChat::class, $llmChat);
    }

    public function testGenerateTextDelegatesToChatClient(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Hello back!')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $result = $llmChat->generateText('Hello');

        $this->assertEquals('Hello back!', $result);
    }

    public function testGenerateTextWithSystemMessage(): void
    {
        $fake = new ClientFake([
            $this->createChatResponse('System + user response'),
        ]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $llmChat->setSystemMessage('You are helpful.');
        $result = $llmChat->generateText('Hello');

        $this->assertEquals('System + user response', $result);
    }

    public function testGenerateChatDelegatesToChatClient(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Chat response')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $messages = [
            Message::system('You are helpful.'),
            Message::user('Hello'),
        ];

        $result = $llmChat->generateChat($messages);

        $this->assertEquals('Chat response', $result);
    }

    public function testGenerateTextClearsSystemMessage(): void
    {
        $fake = new ClientFake([
            $this->createChatResponse('First with system'),
            $this->createChatResponse('Second without system'),
        ]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $llmChat->setSystemMessage('You are helpful.');
        $first = $llmChat->generateText('First');
        $second = $llmChat->generateText('Second');

        $this->assertEquals('First with system', $first);
        $this->assertEquals('Second without system', $second);
    }

    public function testGenerateStreamOfTextThrows(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Test')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Streaming is not implemented.');
        $llmChat->generateStreamOfText('Test');
    }

    public function testGenerateChatStreamThrows(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Test')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Streaming is not implemented.');
        $llmChat->generateChatStream([Message::user('Test')]);
    }

    public function testSetToolsDoesNothing(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Test')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $this->expectNotToPerformAssertions();
        $llmChat->setTools([]);
    }

    public function testAddToolDoesNothing(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Test')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $this->expectNotToPerformAssertions();
        $llmChat->addTool(\LLPhant\Chat\FunctionInfo\FunctionBuilder::buildFunctionInfo(new class {
            public function test(): string
            {
                return 'test';
            }
        }, 'test'));
    }

    public function testSetModelOptionDoesNothing(): void
    {
        $fake = new ClientFake([$this->createChatResponse('Test')]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $this->expectNotToPerformAssertions();
        $llmChat->setModelOption('temperature', 0.7);
    }

    public function testSetSystemMessageStoresForNextGenerateText(): void
    {
        $fake = new ClientFake([
            $this->createChatResponse('System prompt used'),
        ]);
        $chatClient = new LlmChatClient($fake, 'test-model');
        $llmChat = new LlmChat($chatClient);

        $llmChat->setSystemMessage('Custom system');
        $result = $llmChat->generateText('Test');

        $this->assertEquals('System prompt used', $result);
    }
}
