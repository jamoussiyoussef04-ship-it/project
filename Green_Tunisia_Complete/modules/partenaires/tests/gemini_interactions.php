<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../services/AIService.php';

try {
    $answer = (new AIService())->generate(
        'Introduce yourself as GREEN AI and explain one environmental challenge in Tunisia.'
    );
    fwrite(STDOUT, $answer . PHP_EOL);
} catch (RuntimeException $exception) {
    fwrite(STDERR, 'Gemini test failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
