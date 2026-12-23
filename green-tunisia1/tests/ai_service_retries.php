<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../services/AIService.php';

function assertGeminiTestSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

/**
 * @return array{
 *     httpStatus: int,
 *     responseBody: string|false,
 *     curlErrorNumber: int,
 *     curlErrorMessage: string
 * }
 */
function geminiTestResponse(int $httpStatus, string $responseBody): array
{
    return [
        'httpStatus' => $httpStatus,
        'responseBody' => $responseBody,
        'curlErrorNumber' => 0,
        'curlErrorMessage' => '',
    ];
}

$environment = [
    'GEMINI_API_KEY' => getenv('GEMINI_API_KEY'),
    'GEMINI_PRIMARY_MODEL' => getenv('GEMINI_PRIMARY_MODEL'),
    'GEMINI_FALLBACK_MODEL' => getenv('GEMINI_FALLBACK_MODEL'),
];

putenv('GEMINI_API_KEY=unit-test-only');
putenv('GEMINI_PRIMARY_MODEL=primary-test-model');
putenv('GEMINI_FALLBACK_MODEL=fallback-test-model');

try {
    $fallbackBody = json_encode([
        'steps' => [[
            'type' => 'model_output',
            'content' => [['type' => 'text', 'text' => 'Fallback response']],
        ]],
    ], JSON_THROW_ON_ERROR);

    $responses = [
        geminiTestResponse(503, '{"error":{"status":"UNAVAILABLE"}}'),
        geminiTestResponse(503, '{"error":{"status":"UNAVAILABLE"}}'),
        geminiTestResponse(503, '{"error":{"status":"UNAVAILABLE"}}'),
        geminiTestResponse(200, $fallbackBody),
    ];
    $models = [];
    $delays = [];
    $service = new AIService(
        static function (string $model, string $input, string $apiKey, string $systemInstruction) use (&$responses, &$models): array {
            assertGeminiTestSame('unit-test-only', $apiKey, 'The request key was not passed to the transport.');
            assertGeminiTestSame('test prompt', $input, 'The prompt changed before transport.');
            $models[] = $model;
            return array_shift($responses);
        },
        static function (int $delayMicroseconds) use (&$delays): void {
            $delays[] = $delayMicroseconds;
        }
    );

    assertGeminiTestSame('Fallback response', $service->generate('test prompt'), 'Fallback response was not parsed.');
    assertGeminiTestSame(
        ['primary-test-model', 'primary-test-model', 'primary-test-model', 'fallback-test-model'],
        $models,
        'The service did not retry the primary twice and then use the configured fallback.'
    );
    assertGeminiTestSame([1_000_000, 2_000_000], $delays, 'The retry backoff was not exponential.');

    $responses = [
        geminiTestResponse(500, '{"error":{"status":"INTERNAL"}}'),
        geminiTestResponse(500, '{"error":{"status":"INTERNAL"}}'),
        geminiTestResponse(500, '{"error":{"status":"INTERNAL"}}'),
    ];
    $models = [];
    $delays = [];
    $service = new AIService(
        static function (string $model, string $input, string $apiKey, string $systemInstruction) use (&$responses, &$models): array {
            $models[] = $model;
            return array_shift($responses);
        },
        static function (int $delayMicroseconds) use (&$delays): void {
            $delays[] = $delayMicroseconds;
        }
    );

    try {
        $service->generate('test prompt');
        throw new RuntimeException('An HTTP 500 response was unexpectedly accepted.');
    } catch (GeminiHttpException $exception) {
        assertGeminiTestSame(500, $exception->httpStatus, 'The final server error status was not preserved.');
    }
    assertGeminiTestSame(
        ['primary-test-model', 'primary-test-model', 'primary-test-model'],
        $models,
        'The service should stop after two retries for a non-503 server error.'
    );
    assertGeminiTestSame([1_000_000, 2_000_000], $delays, 'The server-error retry delays were incorrect.');

    foreach ([401, 400] as $nonRetryableStatus) {
        $responses = [geminiTestResponse($nonRetryableStatus, '{"error":{"status":"INVALID"}}')];
        $models = [];
        $delays = [];
        $service = new AIService(
            static function (string $model, string $input, string $apiKey, string $systemInstruction) use (&$responses, &$models): array {
                $models[] = $model;
                return array_shift($responses);
            },
            static function (int $delayMicroseconds) use (&$delays): void {
                $delays[] = $delayMicroseconds;
            }
        );

        try {
            $service->generate('test prompt');
            throw new RuntimeException('A non-retryable HTTP response was unexpectedly accepted.');
        } catch (GeminiHttpException $exception) {
            assertGeminiTestSame($nonRetryableStatus, $exception->httpStatus, 'The HTTP error status changed.');
        }

        assertGeminiTestSame(['primary-test-model'], $models, 'An invalid key or request triggered another model call.');
        assertGeminiTestSame([], $delays, 'An invalid key or request triggered a retry delay.');
    }

    echo "Gemini retry and fallback tests passed.\n";
} finally {
    foreach ($environment as $name => $value) {
        if ($value === false) {
            putenv($name);
        } else {
            putenv($name . '=' . $value);
        }
    }
}
