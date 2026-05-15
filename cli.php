#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\Console\ChatCommand;
use App\Console\EmbeddingGenerateCommand;
use App\Console\GenerateShelterEmbeddingsCommand;
use App\Console\RagApplication;
use App\Console\ShelterChatCommand;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;

$scriptName = basename($_SERVER['SCRIPT_NAME'] ?? 'cli.php');
$mode = $argv[1] ?? '';

$validModes = ['chat', 'regenerate-embeddings', 'chat:shelter', 'regenerate-shelter-embeddings'];

if ($mode === '' || in_array($mode, $validModes, true) === false) {
    echo "Usage: php {$scriptName} {chat|regenerate-embeddings|chat:shelter|regenerate-shelter-embeddings} [options]\n\n";
    echo "Commands:\n";
    echo "  chat                        Start the Sherlock Holmes RAG chatbot\n";
    echo "  regenerate-embeddings       Generate embeddings for all documents\n";
    echo "  chat:shelter                Start the Shelter housing advice RAG chatbot\n";
    echo "  regenerate-shelter-embeddings  Generate embeddings for Shelter markdown files\n";
    echo "\nOptions for regenerate-embeddings:\n";
    echo "  --text-dir=PATH             Directory containing text files (default: text)\n";
    echo "  --max-length=NUM            Maximum chunk length (default: 200)\n";
    echo "  --separator=CHAR            Chunk separator (default: .)\n";
    echo "  --word-overlap=NUM          Word overlap between chunks (default: 10)\n";
    echo "  --reset-db                  Drop and recreate the chunks table\n";
    echo "\nOptions for regenerate-shelter-embeddings:\n";
    echo "  --shelter-dir=PATH          Directory containing markdown files (default: housing_advice)\n";
    echo "  --max-length=NUM            Maximum chunk length (default: 200)\n";
    echo "  --separator=CHAR            Chunk separator (default: .)\n";
    echo "  --word-overlap=NUM          Word overlap between chunks (default: 10)\n";
    echo "  --reset-db                  Drop and recreate the housing_chunks table\n";
    exit(1);
}

$commandMap = [
    'chat' => 'app:chat',
    'regenerate-embeddings' => 'app:embeddings:generate',
    'chat:shelter' => 'app:chat:shelter',
    'regenerate-shelter-embeddings' => 'app:embeddings:generate:shelter',
];

$commandName = $commandMap[$mode];

// Reconstruct argv with Symfony command name
$reconstructed = ['cli.php', $commandName];
for ($i = 2; $i < count($argv); $i++) {
    $reconstructed[] = $argv[$i];
}

$original = $_SERVER['argv'];
$_SERVER['argv'] = $reconstructed;

$app = new RagApplication();
$app->run();

$_SERVER['argv'] = $original;
