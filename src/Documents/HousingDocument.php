<?php

declare(strict_types=1);

namespace App\Documents;

use LLPhant\Embeddings\Document;

class HousingDocument extends Document
{
    public string $url = '';

    public string $title = '';

    public string $description = '';
}
