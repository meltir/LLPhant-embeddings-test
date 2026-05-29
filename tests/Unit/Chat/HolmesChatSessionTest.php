<?php

declare(strict_types=1);

namespace Tests\Unit\Chat;

use App\Chat\HolmesChatSession;
use App\Chat\RagPipeline;
use Monolog\Logger as MonologLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Tests\Support\TestCase;

class HolmesChatSessionTest extends TestCase
{
    public function testSessionIsInstanceOfCorrectClass(): void
    {
        $pipeline = $this->createStub(RagPipeline::class);
        $output = $this->createStub(OutputInterface::class);
        $logger = $this->createStub(LoggerInterface::class);

        $session = new HolmesChatSession($pipeline, $output, $logger);
        $this->assertInstanceOf(HolmesChatSession::class, $session);
    }

    public function testRunMethodExists(): void
    {
        $pipeline = $this->createStub(RagPipeline::class);
        $output = $this->createStub(OutputInterface::class);
        $logger = $this->createStub(LoggerInterface::class);

        $session = new HolmesChatSession($pipeline, $output, $logger);
        $reflection = new \ReflectionClass($session);
        $this->assertTrue($reflection->hasMethod('run'));
    }

    public function testRunMethodReturnsVoid(): void
    {
        $pipeline = $this->createStub(RagPipeline::class);
        $output = $this->createStub(OutputInterface::class);
        $logger = $this->createStub(LoggerInterface::class);

        $session = new HolmesChatSession($pipeline, $output, $logger);
        $reflection = new \ReflectionClass($session);
        $method = $reflection->getMethod('run');
        $returnType = $method->getReturnType();

        $this->assertNotNull($returnType);
        $this->assertEquals('void', $returnType instanceof \ReflectionNamedType
            ? $returnType->getName()
            : (string) $returnType);
    }

    public function testSessionWithMonologLogger(): void
    {
        $pipeline = $this->createStub(RagPipeline::class);
        $output = $this->createStub(OutputInterface::class);
        $monologLogger = new MonologLogger('test');

        $session = new HolmesChatSession($pipeline, $output, $monologLogger);
        $this->assertInstanceOf(HolmesChatSession::class, $session);
    }
}
