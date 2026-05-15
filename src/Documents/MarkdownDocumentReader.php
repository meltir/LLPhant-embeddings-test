<?php

declare(strict_types=1);

namespace App\Documents;

use App\Interfaces\IDocumentReader;

class MarkdownDocumentReader implements IDocumentReader
{
    /**
     * @return HousingDocument[]
     */
    public function read(string $directory): array
    {
        $documents = [];
        $files = $this->findMarkdownFiles($directory);

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                continue;
            }

            $frontmatter = $this->parseFrontmatter($content);
            $body = $this->stripFrontmatter($content);

            if (empty(trim($body))) {
                continue;
            }

            $doc = new HousingDocument();
            $doc->content = $body;
            $doc->sourceName = $file;
            $doc->url = $frontmatter['url'] ?? '';
            $doc->title = $frontmatter['title'] ?? '';
            $doc->description = $frontmatter['description'] ?? '';

            $documents[] = $doc;
        }

        return $documents;
    }

    /**
     * @return string[]
     */
    private function findMarkdownFiles(string $directory): array
    {
        $files = [];
        if (!is_dir($directory)) {
            return $files;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo) {
                continue;
            }
            if ($file->isFile() && $file->getExtension() === 'md') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @return array<string, string>
     */
    private function parseFrontmatter(string $content): array
    {
        if (!preg_match('/^---\s*\n(.*?)\n---\s*\n?/s', $content, $matches)) {
            return [];
        }

        $fm = [];
        foreach (explode("\n", $matches[1]) as $line) {
            if (preg_match('/^\s*(\w+):\s*"?(.*?)"?\s*$/', $line, $m)) {
                $fm[$m[1]] = $m[2];
            }
        }

        return $fm;
    }

    private function stripFrontmatter(string $content): string
    {
        return preg_replace('/^---\s*\n(.*?)\n---\s*\n?/s', '', $content) ?? $content;
    }
}
