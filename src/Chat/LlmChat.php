<?php

declare(strict_types=1);

namespace App\Chat;

use LLPhant\Chat\ChatInterface;
use LLPhant\Chat\FunctionInfo\FunctionInfo;
use LLPhant\Chat\Message;
use Psr\Http\Message\StreamInterface;
use App\Infrastructure\LlmChatClient;

use RuntimeException;

final class LlmChat implements ChatInterface
{
    private ?string $systemMessage = null;

    public function __construct(
        private readonly LlmChatClient $chatClient
    ) {
    }

    public function generateText(string $prompt): string
    {
        if ($this->systemMessage !== null) {
            $messages = [
                Message::system($this->systemMessage),
                Message::user($prompt),
            ];
            $result = $this->chatClient->chat($messages);
            $this->systemMessage = null;

            return $result;
        }

        return $this->chatClient->chat([Message::user($prompt)]);
    }

    public function generateTextOrReturnFunctionCalled(string $prompt): string|array
    {
        return $this->generateText($prompt);
    }

    public function generateStreamOfText(string $prompt): StreamInterface
    {
        throw new RuntimeException('Streaming is not implemented.');
    }

    public function generateChat(array $messages): string
    {
        return $this->chatClient->chat($messages);
    }

    public function generateChatOrReturnFunctionCalled(array $messages): string|array
    {
        return $this->chatClient->chat($messages);
    }

    public function generateChatStream(array $messages): StreamInterface
    {
        throw new RuntimeException('Streaming is not implemented.');
    }

    public function setSystemMessage(string $message): void
    {
        $this->systemMessage = $message;
    }

    public function setTools(array $tools): void
    {
    }

    public function addTool(FunctionInfo $functionInfo): void
    {
    }

    public function setFunctions(array $functions): void
    {
    }

    public function addFunction(FunctionInfo $functionInfo): void
    {
    }

    public function setModelOption(string $option, mixed $value): void
    {
    }
}
