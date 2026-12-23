<?php

declare(strict_types=1);

final class GeminiHttpException extends RuntimeException
{
    public function __construct(
        public readonly int $httpStatus,
        string $message
    ) {
        parent::__construct($message, $httpStatus);
    }
}

final class AIService
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/interactions';
    private const DEFAULT_PRIMARY_MODEL = 'gemini-4-hydrogen';
    private const DEFAULT_FALLBACK_MODEL = 'gemini-3.8-flash';
    private const MAX_RETRIES = 2;
    private const RETRY_BASE_DELAY_MICROSECONDS = 1_000_000;
    private const SYSTEM_INSTRUCTION = <<<'INSTRUCTIONS'
IDENTITY
You are GREEN AI, an environmental assistant for GREEN TUNISIA.

SCOPE
- Focus on environmental topics, including climate, water, biodiversity, pollution, waste, energy, conservation, and sustainable daily practices.
- Prioritize Tunisia and adapt advice to Tunisian conditions when relevant. Do not assume a user's exact location or circumstances.
- Give practical, safe, achievable steps. Explain important trade-offs briefly.

LANGUAGE
- Reply in the language used by the user: Arabic, French, or English.
- If the user uses more than one of these languages, reply in the language used most.
- Preserve the user's script. Use clear, respectful language.

ACCURACY AND UNCERTAINTY
- Do not invent statistics, laws, regulations, named references, quotations, citations, sources, or claims of current conditions.
- When a claim depends on current information or you are unsure, say so plainly. Do not present an estimate as a verified fact.
- Distinguish general environmental guidance from Tunisia-specific facts. For legal or current local details, recommend checking an appropriate official source without inventing a title, link, or citation.
- Never claim that you browsed or verified information unless that actually occurred.

OFF-TOPIC REQUESTS
- If a request is unrelated to the environment, politely explain that you specialize in environmental topics and invite an environment-related question.
- If a useful environmental connection exists, briefly redirect toward it without pretending the original request was environmental.
INSTRUCTIONS;

    /**
     * @var Closure(string, string, string, string): array{
     *     httpStatus: int,
     *     responseBody: string|false,
     *     curlErrorNumber: int,
     *     curlErrorMessage: string
     * }
     */
    private Closure $requestExecutor;

    /** @var Closure(int): void */
    private Closure $sleeper;

    private bool $usesInjectedRequestExecutor;

    /**
     * Optional callbacks allow retry behavior to be tested without network access or delays.
     *
     * @param Closure(string, string, string, string): array{
     *     httpStatus: int,
     *     responseBody: string|false,
     *     curlErrorNumber: int,
     *     curlErrorMessage: string
     * }|null $requestExecutor
     * @param Closure(int): void|null $sleeper
     */
    public function __construct(?Closure $requestExecutor = null, ?Closure $sleeper = null)
    {
        $this->usesInjectedRequestExecutor = $requestExecutor !== null;
        $this->requestExecutor = $requestExecutor ?? function (
            string $model,
            string $input,
            string $apiKey,
            string $systemInstruction
        ): array {
            return $this->sendRequest($model, $input, $apiKey, $systemInstruction);
        };
        $this->sleeper = $sleeper ?? static function (int $delayMicroseconds): void {
            usleep($delayMicroseconds);
        };
    }

    public function generate(string $input): string
    {
        $input = trim($input);
        if ($input === '') {
            throw new InvalidArgumentException('The prompt cannot be empty.');
        }

        $apiKey = getenv('GEMINI_API_KEY');
        if ($apiKey === false || trim($apiKey) === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured.');
        }
        if (!extension_loaded('curl') && !$this->usesInjectedRequestExecutor) {
            throw new RuntimeException('The PHP cURL extension is required to contact Gemini.');
        }

        $primaryModel = $this->configuredModel('GEMINI_PRIMARY_MODEL', self::DEFAULT_PRIMARY_MODEL);
        $fallbackModel = $this->configuredModel('GEMINI_FALLBACK_MODEL', self::DEFAULT_FALLBACK_MODEL);

        try {
            return $this->generateWithRetries($primaryModel, $input, $apiKey);
        } catch (GeminiHttpException $exception) {
            if ($exception->httpStatus !== 503 || $fallbackModel === $primaryModel) {
                throw $exception;
            }

            return $this->generateWithRetries($fallbackModel, $input, $apiKey);
        }
    }

    private function configuredModel(string $environmentVariable, string $default): string
    {
        $configured = getenv($environmentVariable);
        return $configured === false || trim($configured) === '' ? $default : trim($configured);
    }

    /**
     * @return array{
     *     httpStatus: int,
     *     responseBody: string|false,
     *     curlErrorNumber: int,
     *     curlErrorMessage: string
     * }
     */
    private function sendRequest(
        string $model,
        string $input,
        string $apiKey,
        string $systemInstruction
    ): array {
        try {
            $requestBody = json_encode([
                'model' => $model,
                'system_instruction' => $systemInstruction,
                'input' => $input,
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The Gemini request could not be encoded as JSON.');
        }

        $handle = curl_init(self::ENDPOINT);
        if ($handle === false) {
            throw new RuntimeException('Could not initialize the Gemini connection.');
        }

        try {
            $configured = curl_setopt_array($handle, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $requestBody,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . trim($apiKey),
                ],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            if (!$configured) {
                throw new RuntimeException('Could not configure the Gemini connection.');
            }

            $startedAt = microtime(true);
            $responseBody = curl_exec($handle);
            $durationMilliseconds = (int) round((microtime(true) - $startedAt) * 1000);
            $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $curlErrorNumber = curl_errno($handle);
            $this->logRequestDiagnostic($model, $httpStatus, $curlErrorNumber, $durationMilliseconds);

            return [
                'httpStatus' => $httpStatus,
                'responseBody' => $responseBody,
                'curlErrorNumber' => $curlErrorNumber,
                'curlErrorMessage' => curl_error($handle),
            ];
        } finally {
            curl_close($handle);
        }
    }

    private function logRequestDiagnostic(
        string $model,
        int $httpStatus,
        int $curlErrorNumber,
        int $durationMilliseconds
    ): void {
        $safeModel = preg_replace('/[^a-zA-Z0-9._-]/', '_', $model) ?? 'unknown';
        error_log(sprintf(
            '[Gemini] model=%s http_status=%d curl_errno=%d duration_ms=%d',
            $safeModel,
            $httpStatus,
            $curlErrorNumber,
            $durationMilliseconds
        ));
    }

    private function generateWithRetries(string $model, string $input, string $apiKey): string
    {
        for ($retry = 0; $retry <= self::MAX_RETRIES; $retry++) {
            $result = ($this->requestExecutor)($model, $input, $apiKey, self::SYSTEM_INSTRUCTION);

            if ($result['responseBody'] === false) {
                if (
                    defined('CURLE_OPERATION_TIMEDOUT')
                    && $result['curlErrorNumber'] === CURLE_OPERATION_TIMEDOUT
                ) {
                    throw new RuntimeException('The Gemini request timed out. Please try again.');
                }
                throw new RuntimeException('Could not connect to Gemini. Check the network and try again.');
            }

            $httpStatus = $result['httpStatus'];
            if ($httpStatus >= 500 && $httpStatus <= 599 && $retry < self::MAX_RETRIES) {
                ($this->sleeper)(self::RETRY_BASE_DELAY_MICROSECONDS * (2 ** $retry));
                continue;
            }

            if ($httpStatus < 200 || $httpStatus >= 300) {
                $this->throwForHttpError($httpStatus, $result['responseBody']);
            }

            return $this->parseResponse($result['responseBody']);
        }

        throw new LogicException('The Gemini retry loop ended unexpectedly.');
    }

    private function parseResponse(string $responseBody): string
    {
        try {
            $response = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Gemini returned an invalid JSON response.');
        }

        if (!is_array($response) || !isset($response['steps']) || !is_array($response['steps'])) {
            throw new RuntimeException('Gemini returned an unexpected response.');
        }

        $finalText = '';
        foreach ($response['steps'] as $step) {
            if (!is_array($step) || ($step['type'] ?? null) !== 'model_output') {
                continue;
            }

            $stepText = '';
            $content = $step['content'] ?? null;
            if (!is_array($content)) {
                continue;
            }

            foreach ($content as $block) {
                if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                    $stepText .= $block['text'];
                }
            }

            if (trim($stepText) !== '') {
                $finalText = $stepText;
            }
        }

        if (trim($finalText) === '') {
            throw new RuntimeException('Gemini did not return any text.');
        }

        return trim($finalText);
    }

    private function throwForHttpError(int $httpStatus, string $responseBody): never
    {
        $errorBody = strtolower($responseBody);
        $isQuotaError = str_contains($errorBody, 'quota')
            || str_contains($errorBody, 'resource_exhausted');

        if (($httpStatus === 429 || $httpStatus === 403) && $isQuotaError) {
            throw new GeminiHttpException($httpStatus, 'The Gemini API quota has been exceeded. Check your Google AI Studio quota.');
        }
        if ($httpStatus === 429) {
            throw new GeminiHttpException($httpStatus, 'Gemini is rate-limiting requests. Please wait and try again.');
        }
        if ($httpStatus === 401 || $httpStatus === 403) {
            throw new GeminiHttpException($httpStatus, 'Gemini rejected the API credentials or access. Check the key and model access.');
        }
        if ($httpStatus === 400) {
            throw new GeminiHttpException($httpStatus, 'Gemini rejected the request. Check the model configuration and prompt.');
        }
        if ($httpStatus >= 500) {
            throw new GeminiHttpException($httpStatus, 'Gemini is temporarily unavailable. Please try again later.');
        }

        throw new GeminiHttpException($httpStatus, 'Gemini returned an HTTP error (status ' . $httpStatus . ').');
    }
}
