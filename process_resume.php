<?php
header('Content-Type: application/json');

// Load Composer
require __DIR__ . "/vendor/autoload.php";

// Groq API KEY
$cfg = include __DIR__ . '/config/groq.php';
$apiKey = getenv('GROQ_API_KEY') ?: ($cfg['api_key'] ?? '');

// File validation
if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(["error" => "File upload failed", "code" => $_FILES['resume']['error'] ?? 0]);
    exit;
}

$filePath = $_FILES['resume']['tmp_name'];
$extension = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));

$textContent = "";

// Extract TEXT from PDF
if ($extension === "pdf") {
    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);
        $textContent = $pdf->getText();
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["error" => "PDF parsing failed: " . $e->getMessage()]);
        exit;
    }
} 
elseif ($extension === "docx") {
    try {
        $zip = new ZipArchive;
        if ($zip->open($filePath)) {
            $content = $zip->getFromName("word/document.xml");
            $textContent = strip_tags($content);
            $zip->close();
        } else {
            throw new Exception("Could not open DOCX file");
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(["error" => "DOCX parsing failed: " . $e->getMessage()]);
        exit;
    }
} 
else {
    http_response_code(400);
    echo json_encode(["error" => "Only PDF or DOCX accepted"]);
    exit;
}

// If text could not be extracted
if (strlen(trim($textContent)) < 50) {
    http_response_code(400);
    echo json_encode(["error" => "Could not extract readable text from file"]);
    exit;
}

// Groq Prompt - Extract structured data including dynamic sections
$prompt = "You are a resume parser. Extract information from the resume text and format your response with clear field names followed by colons.

Extract these fields:
- Full Name: [name]
- Professional Title: [job title]
- Professional Summary: [2-3 sentences]
- Skills: [comma-separated skills]

Then, if present in resume, extract these as JSON arrays:

Experience: [{\"company\": \"Company Name\", \"position\": \"Job Title\", \"duration\": \"2020-2023\", \"description\": \"Brief description\"}]

Projects: [{\"title\": \"Project Name\", \"description\": \"Brief description\", \"link\": \"URL if available\"}]

Education: [{\"school\": \"University Name\", \"degree\": \"Degree Type\", \"year\": \"Graduation year\"}]

Certifications: [{\"name\": \"Certification Name\", \"issuer\": \"Organization\", \"date\": \"2024\"}]

Languages: [{\"name\": \"Language\", \"level\": \"Proficiency Level\"}]

Achievements: [{\"title\": \"Achievement\", \"description\": \"Details\"}]

Interests: [\"Interest1\", \"Interest2\", \"Interest3\"]

Resume Text:
---
$textContent
---

IMPORTANT: 
- Only extract information that actually exists in the resume
- For array fields, provide valid JSON format
- Be concise and clear
- If a section doesn't exist, don't include it";

// Groq API call with system message for structured output
$data = [
    "model" => "llama-3.1-8b-instant",
    "temperature" => 0.3,
    "messages" => [
        [
            "role" => "system",
            "content" => "You are a professional resume parser. Extract information from resumes and format it clearly with field names followed by colons. Be concise and extract only what exists in the resume."
        ],
        ["role" => "user", "content" => $prompt]
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.groq.com/openai/v1/chat/completions");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $apiKey
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(["error" => "API request failed: " . $curlError]);
    exit;
}

$result = json_decode($response, true);

if ($httpCode !== 200 || !isset($result['choices'][0]['message']['content'])) {
    http_response_code(500);
    echo json_encode(["error" => "Groq API error: " . json_encode($result)]);
    exit;
}

// Return to front-end
echo json_encode([
    "status" => "success",
    "ai" => $result['choices'][0]['message']['content']
]);
?>
