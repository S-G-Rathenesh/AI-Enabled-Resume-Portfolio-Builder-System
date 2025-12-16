<?php
/**
 * Groq API Helper Function
 * Universal function for all Groq API calls
 */

function callGemini($prompt, $model = 'llama-3.1-8b-instant', $temperature = 0.3, $maxTokens = 1000)
{
    // Try to get API key from environment or config
    $apiKey = getenv('GROQ_API_KEY');
    
    // If no environment variable, check for config file
    if (!$apiKey) {
        $configFile = __DIR__ . '/../config/groq.php';
        if (file_exists($configFile)) {
            $config = include $configFile;
            $apiKey = $config['api_key'] ?? null;
        }
    }
    
    // Fallback to hardcoded key (TEMPORARY - should be removed and use config/env)
    if (!$apiKey) {
        $apiKey = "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";
    }
    
    if (!$apiKey || $apiKey === 'YOUR_GROQ_API_KEY_HERE') {
        error_log('GROQ API Key not configured');
        return [
            'status' => 'error',
            'message' => 'AI API not configured. Please contact administrator.',
            'output' => null
        ];
    }

    $url = "https://api.groq.com/openai/v1/chat/completions";

    $payload = json_encode([
        "model" => $model,
        "messages" => [
            ["role" => "user", "content" => $prompt]
        ],
        "temperature" => $temperature,
        "max_tokens" => $maxTokens
    ]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: Bearer " . $apiKey
        ],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        error_log('GROQ CURL Error: ' . $error);
        return [
            'status' => 'error',
            'message' => 'Network error: ' . $error,
            'output' => null
        ];
    }

    $result = json_decode($response, true);

    if ($httpCode !== 200) {
        $errorMsg = 'Groq API error (HTTP ' . $httpCode . '): ' . ($result['error']['message'] ?? json_encode($result));
        error_log('GROQ API Error: ' . $errorMsg);
        return [
            'status' => 'error',
            'message' => 'API Error: ' . ($result['error']['message'] ?? 'Please try again'),
            'output' => null
        ];
    }

    if (!isset($result['choices'][0]['message']['content'])) {
        error_log('Invalid Groq response format: ' . json_encode($result));
        return [
            'status' => 'error',
            'message' => 'Invalid response from API',
            'output' => null
        ];
    }

    return [
        'status' => 'success',
        'message' => 'OK',
        'output' => $result['choices'][0]['message']['content']
    ];
}
?>
