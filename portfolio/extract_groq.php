<?php
/**
 * Resume Extraction with Gemini AI
 * Extracts resume data from PDF/DOCX files using Gemini
 */
require __DIR__ . '/../vendor/autoload.php';

header("Content-Type: application/json");

if(!isset($_FILES['resume'])){
    echo json_encode(["status"=>"error","success"=>false,"message"=>"No file received"]);
    exit;
}

$fileTmp = $_FILES["resume"]["tmp_name"];
$ext = strtolower(pathinfo($_FILES["resume"]["name"], PATHINFO_EXTENSION));
$text = "";

// Read PDF
if($ext === "pdf"){
    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($fileTmp);
        $text = $pdf->getText();
    } catch (Exception $e) {
        echo json_encode(["status"=>"error","success"=>false, "message"=>"PDF extraction error: " . $e->getMessage()]);
        exit;
    }
}
// Read DOCX
else if($ext === "docx"){
    try {
        $zip = new ZipArchive;
        if ($zip->open($fileTmp)) {
            $xml = $zip->getFromName("word/document.xml");
            $text = strip_tags($xml);
            $zip->close();
        }
    } catch (Exception $e) {
        echo json_encode(["status"=>"error","success"=>false, "message"=>"DOCX extraction error: " . $e->getMessage()]);
        exit;
    }
}
else {
    echo json_encode(["status"=>"error","success"=>false, "message"=>"Unsupported file format: " . $ext]);
    exit;
}

if(trim($text)==""){
    echo json_encode(["status"=>"error","success"=>false, "message"=>"Unable to extract text from file"]);
    exit;
}

// Load Gemini helper
require_once __DIR__ . '/../ai/gemini_api.php';

// Send text to Gemini LLM
$prompt = "Extract the following information from this resume and return ONLY a JSON object with these keys: name, title, summary, skills, experience, education, email, phone. If a field is not found, use an empty string.\n\nResume text:\n\n" . $text;

$geminiResult = callGemini($prompt, 'llama-3.1-8b-instant', 0.1, 1000);

if ($geminiResult['status'] !== 'success') {
    http_response_code(502);
    echo json_encode([
        "status" => "error",
        "success" => false,
        "message" => "Gemini API error: " . $geminiResult['message']
    ]);
    exit;
}

$aiText = $geminiResult['output'];

// Try to parse JSON directly
$jsonMatch = preg_match('/\{[\s\S]*\}/', $aiText, $matches);
if ($jsonMatch) {
    $parsed = json_decode($matches[0], true);
    if ($parsed) {
        echo json_encode([
            "status" => "success",
            "success" => true,
            "data" => $parsed,
            "source" => "gemini_ai"
        ]);
        exit;
    }
}

// Fallback: Extract field values
echo json_encode([
    "status" => "success",
    "success" => true,
    "data" => [
        "name" => extractValue("Name", $aiText),
        "title" => extractValue("Title", $aiText),
        "summary" => extractValue("Summary", $aiText),
        "skills" => extractValue("Skills", $aiText),
        "experience" => extractValue("Experience", $aiText),
        "education" => extractValue("Education", $aiText),
        "email" => extractValue("Email", $aiText),
        "phone" => extractValue("Phone", $aiText),
    ],
    "source" => "gemini_ai"
]);

function extractValue($label, $text){
    if(preg_match("/$label\s*[:\-]?\s*(.*?)(?=\n[A-Z]|$)/s", $text, $match)){
        return trim($match[1]);
    }
    return "";
}
?>
