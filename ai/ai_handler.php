<?php

// GROQ API CONFIG
$api_key = getenv('GROQ_API_KEY') ?: ($_ENV['GROQ_API_KEY'] ?? null);
if (!$api_key) {
    // Try loading from config
    $config = @include __DIR__ . '/../config/groq.php';
    $api_key = $config['api_key'] ?? null;
}
$groq_url = "https://api.groq.com/openai/v1/chat/completions";

function callGeminiAI($promptText) {
    global $groq_url, $api_key;

    $data = [
        "model" => "llama-3.1-8b-instant",
        "messages" => [
            ["role" => "user", "content" => $promptText]
        ]
    ];

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $groq_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: Bearer " . $api_key
        ],
        CURLOPT_POSTFIELDS => json_encode($data)
    ]);

    $response = curl_exec($curl);
    curl_close($curl);

    $result = json_decode($response, true);
    return $result["choices"][0]["message"]["content"] ?? "AI Error: Unable to generate response";
}

// Handle resume extraction request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['resume'])) {
    require_once __DIR__ . '/../vendor/autoload.php';
       
    header("Content-Type: application/json");

    $fileTmp = $_FILES["resume"]["tmp_name"];
    $ext = strtolower(pathinfo($_FILES["resume"]["name"], PATHINFO_EXTENSION));
    $resumeText = "";

    // Extract text from PDF
    if($ext === "pdf"){
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($fileTmp);
        $resumeText = $pdf->getText();
    }
    // Extract text from DOCX
    else if($ext === "docx"){
        $zip = new ZipArchive;
        if ($zip->open($fileTmp)) {
            $xml = $zip->getFromName("word/document.xml");
            $resumeText = strip_tags($xml);
            $zip->close();
        }
    }

    if(trim($resumeText) === ""){
        echo json_encode(["status" => "error", "message" => "Unable to extract text"]);
        exit;
    }

    // Extract resume data using Groq AI
    $name = callGeminiAI("Extract candidate Full Name only:\n\n" . $resumeText);
    $title = callGeminiAI("Extract candidate Job Title only:\n\n" . $resumeText);
    $summary = callGeminiAI("Extract Bio Summary from this resume:\n\n" . $resumeText);
    $skills = callGeminiAI("List skills separated by comma:\n\n" . $resumeText);

    echo json_encode([
        "status" => "success",
        "name" => trim($name),
        "title" => trim($title),
        "summary" => trim($summary),
        "skills" => trim($skills)
    ]);
    exit;
}
?>
