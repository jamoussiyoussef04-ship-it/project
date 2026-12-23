<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../services/AIService.php';

function assertGreenAIIdentitySame(mixed $expected, mixed $actual, string $message): void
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
function greenAIIdentityResponse(string $text): array
{
    return [
        'httpStatus' => 200,
        'responseBody' => json_encode([
            'steps' => [[
                'type' => 'model_output',
                'content' => [['type' => 'text', 'text' => $text]],
            ]],
        ], JSON_THROW_ON_ERROR),
        'curlErrorNumber' => 0,
        'curlErrorMessage' => '',
    ];
}

$originalEnvironment = [
    'GEMINI_API_KEY' => getenv('GEMINI_API_KEY'),
    'GEMINI_PRIMARY_MODEL' => getenv('GEMINI_PRIMARY_MODEL'),
    'GEMINI_FALLBACK_MODEL' => getenv('GEMINI_FALLBACK_MODEL'),
];

putenv('GEMINI_API_KEY=identity-test-only');
putenv('GEMINI_PRIMARY_MODEL=identity-test-model');
putenv('GEMINI_FALLBACK_MODEL=identity-test-model');

try {
    $cases = [
        [
            'input' => 'كيف يمكنني ترشيد استهلاك الماء في المنزل؟',
            'response' => 'يمكنك إصلاح التسربات، واستخدام المياه باعتدال، وريّ النباتات في الصباح الباكر.',
        ],
        [
            'input' => 'Comment réduire les déchets plastiques à la maison ?',
            'response' => 'Privilégiez les sacs réutilisables, achetez en vrac lorsque c’est possible et triez les emballages.',
        ],
        [
            'input' => 'How can I support urban biodiversity in Tunis?',
            'response' => 'Choose native plants, avoid pesticides, and provide water and shelter for local wildlife.',
        ],
        [
            'input' => 'Who won the football match last night?',
            'response' => 'I focus on environmental topics, so I can’t verify match results. I can help with an environmental question instead.',
        ],
    ];
    $requests = [];
    $nextResponse = '';
    $service = new AIService(
        static function (
            string $model,
            string $input,
            string $apiKey,
            string $systemInstruction
        ) use (&$requests, &$nextResponse): array {
            $requests[] = [
                'model' => $model,
                'input' => $input,
                'apiKey' => $apiKey,
                'systemInstruction' => $systemInstruction,
            ];
            return greenAIIdentityResponse($nextResponse);
        },
        static function (int $delayMicroseconds): void {}
    );

    foreach ($cases as $case) {
        $nextResponse = $case['response'];
        $actual = $service->generate($case['input']);
        assertGreenAIIdentitySame($case['response'], $actual, 'The mocked response changed.');
    }

    assertGreenAIIdentitySame(count($cases), count($requests), 'The service did not make one mocked call per prompt.');
    foreach ($cases as $index => $case) {
        $request = $requests[$index];
        assertGreenAIIdentitySame('identity-test-model', $request['model'], 'The configured model changed.');
        assertGreenAIIdentitySame($case['input'], $request['input'], 'The user message changed.');
        assertGreenAIIdentitySame('identity-test-only', $request['apiKey'], 'The test key was not passed to the transport.');
        assertGreenAIIdentitySame(
            false,
            str_contains($request['systemInstruction'], $case['input']),
            'The system instruction and user message were combined.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'You are GREEN AI'),
            'The system instruction does not define the GREEN AI identity.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'Focus on environmental topics'),
            'The system instruction does not define its environmental scope.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'Prioritize Tunisia'),
            'The system instruction does not prioritize Tunisia.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'Give practical, safe, achievable steps'),
            'The system instruction does not request practical advice.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'Reply in the language used by the user'),
            'The system instruction does not specify language matching.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'Do not invent statistics, laws'),
            'The system instruction does not prohibit invented facts.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'When a claim depends on current information or you are unsure, say so plainly'),
            'The system instruction does not require acknowledging uncertainty.'
        );
        assertGreenAIIdentitySame(
            true,
            str_contains($request['systemInstruction'], 'politely explain that you specialize'),
            'The system instruction does not redirect unrelated requests.'
        );
    }

    echo "GREEN AI identity tests passed for Arabic, French, English, and an unrelated question; no live API calls were made.\n";
} finally {
    foreach ($originalEnvironment as $name => $value) {
        if ($value === false) {
            putenv($name);
        } else {
            putenv($name . '=' . $value);
        }
    }
}
