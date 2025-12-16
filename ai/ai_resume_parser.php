<?php
require_once __DIR__ . '/../vendor/autoload.php';

function extractTextFromResume($filePath) {
    $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    
    if ($extension === 'pdf') {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);
        return $pdf->getText();
    } 
    elseif ($extension === 'docx') {
        $phpWord = \PhpOffice\PhpWord\IOFactory::load($filePath);
        $text = "";
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $text .= $element->getText() . "\n";
                }
            }
        }
        return $text;
    }

    return "";
}

function callGeminiAI($text) {
    $cfg = include __DIR__ . '/../config/groq.php';
    $apiKey = getenv('GROQ_API_KEY') ?: ($cfg['api_key'] ?? '');
    $url = "https://api.groq.com/openai/v1/chat/completions";

    $prompt = "
Extract the following fields in JSON:
{
  \"full_name\": \"\",
  \"professional_title\": \"\",
  \"summary\": \"\",
  \"skills\": [],
  \"experience\": \"\"
}
Resume text:
$text
";

    $payload = json_encode([
        "model" => "llama-3.1-8b-instant",
        "messages" => [
            ["role" => "user", "content" => $prompt]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer " . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    
    if (isset($result["choices"][0]["message"]["content"])) {
        $aiText = $result["choices"][0]["message"]["content"];
        
        // Try to extract JSON from response
        $jsonStart = strpos($aiText, '{');
        $jsonEnd = strrpos($aiText, '}');
        if ($jsonStart !== false && $jsonEnd !== false) {
            $jsonStr = substr($aiText, $jsonStart, $jsonEnd - $jsonStart + 1);
            return json_decode($jsonStr, true);
        }
    }

    return null;
}
?>
