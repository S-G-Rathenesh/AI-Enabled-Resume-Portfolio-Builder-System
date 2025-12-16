<?php
/**
 * Auto-Fill Resume - Gemini API
 * Extract resume data using Gemini AI
 */
require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../ai/gemini_api.php';

header("Content-Type: application/json");

if(!isset($_FILES['resume'])) {
    echo json_encode(["status" => "error", "error" => "No file uploaded"]);
    exit;
}

$fileName = $_FILES['resume']['name'];
$fileTmp = $_FILES['resume']['tmp_name'];
$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

// Convert resume to raw text
$text = "";

if ($extension === "pdf") {
    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($fileTmp);
        $text = $pdf->getText();
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "error" => "PDF parsing error: " . $e->getMessage()]);
        exit;
    }
} elseif($extension === "docx") {
    try {
        $zip = new ZipArchive();
        if ($zip->open($fileTmp)) {
            $xml = $zip->getFromName("word/document.xml");
            $text = strip_tags($xml);
            $zip->close();
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "error" => "DOCX parsing error: " . $e->getMessage()]);
        exit;
    }
} elseif($extension === "doc") {
    try {
        $reader = \PhpOffice\PhpWord\IOFactory::createReader('MsDoc');
        $phpWord = $reader->load($fileTmp);
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');
        ob_start();
        $writer->save('php://output');
        $html = ob_get_clean();
        $text = strip_tags($html);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "error" => "DOC parsing error: " . $e->getMessage()]);
        exit;
    }
} else {
    echo json_encode(["status" => "error", "error" => "Only PDF, DOCX, or DOC allowed"]);
    exit;
}

if (trim($text) === "") {
    echo json_encode(["status" => "error", "error" => "No text extracted from file"]);
    exit;
}

// Send to Gemini API
$prompt = "Extract the following fields from this resume text and return ONLY a JSON object with these keys: name, title, summary, skills, experience, education, email, phone. If a field is not found, use an empty string.\n\nResume:\n\n" . $text;

$result = callGemini($prompt, 'llama-3.1-8b-instant', 0.1, 1000);

if ($result['status'] !== 'success') {
    http_response_code(502);
    echo json_encode([
        "status" => "error",
        "error" => "Gemini API error: " . $result['message']
    ]);
    exit;
}

// Try to parse JSON response
$aiText = $result['output'];
$jsonMatch = preg_match('/\{[\s\S]*\}/', $aiText, $matches);

if ($jsonMatch) {
    $parsed = json_decode($matches[0], true);
    if ($parsed) {
        echo json_encode([
            "status" => "success",
            "data" => $parsed,
            "source" => "gemini_ai"
        ]);
        exit;
    }
}

// Fallback extraction
echo json_encode([
    "status" => "success",
    "data" => [
        "name" => extractField("Name", $aiText),
        "title" => extractField("Title", $aiText),
        "summary" => extractField("Summary", $aiText),
        "skills" => extractField("Skills", $aiText),
        "experience" => extractField("Experience", $aiText),
        "education" => extractField("Education", $aiText),
        "email" => extractField("Email", $aiText),
        "phone" => extractField("Phone", $aiText)
    ],
    "source" => "gemini_fallback"
]);

function extractField($label, $text) {
    if (preg_match("/$label\s*[:\-]?\s*(.*?)(?=\n[A-Z]|$)/s", $text, $match)) {
        return trim($match[1]);
    }
    return "";
}
?>
