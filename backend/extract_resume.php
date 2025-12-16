<?php
require __DIR__ . '/../vendor/autoload.php';

use Smalot\PdfParser\Parser;
use PhpOffice\PhpWord\IOFactory;

header("Content-Type: application/json");

$uploadDir = __DIR__ . "/../uploads/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$filePath = $uploadDir . basename($_FILES["resume"]["name"]);

if (!move_uploaded_file($_FILES["resume"]["tmp_name"], $filePath)) {
    echo json_encode(["error" => "Failed to upload"]);
    exit;
}

function extractTextFromPDF($path) {
    $parser = new Parser();
    $pdf = $parser->parseFile($path);
    return $pdf->getText();
}

function extractTextFromDOCX($path) {
    $phpWord = IOFactory::load($path);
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

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

$text = ($extension === "pdf")
    ? extractTextFromPDF($filePath)
    : extractTextFromDOCX($filePath);

// GROQ API
$cfg = include __DIR__ . '/../config/groq.php';
$apiKey = getenv('GROQ_API_KEY') ?: ($cfg['api_key'] ?? '');

$prompt = "Extract these fields into JSON:
Full Name:
Professional Title:
Professional Summary:
Skills (comma separated):
Experience:
From the following resume text:\n$text";

$data = [
  "model" => "llama3-8b-8192",
  "messages" => [
      ["role"=>"user", "content"=>$prompt]
  ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.groq.com/openai/v1/chat/completions");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
  "Content-Type: application/json",
  "Authorization: Bearer $apiKey"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$decoded = json_decode($response, true);
$output = $decoded["choices"][0]["message"]["content"] ?? "";

// return ONLY JSON formatted section
echo $output;
exit;
?>

        
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($file['tmp_name']);
        $text = $pdf->getText();
        
    } elseif ($isDocx) {
        if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
            throw new Exception('DOCX parser not installed');
        }
        require_once __DIR__ . '/../vendor/autoload.php';
        
        if (!class_exists('ZipArchive')) {
            throw new Exception('ZIP extension required');
        }
        
        $zip = new \ZipArchive();
        if ($zip->open($file['tmp_name']) === true) {
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            
            if ($xml) {
                $xml = str_replace('</w:t>', ' ', $xml);
                $xml = str_replace('</w:p>', "\n", $xml);
                $text = strip_tags($xml);
                $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
    }
    
    if (empty($text)) {
        throw new Exception('Could not extract text from file');
    }
    
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);
    
    $data = parseResumeText($text);
    
    echo json_encode([
        'success' => true,
        'data' => $data,
        'message' => 'Resume uploaded successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

function parseResumeText($text) {
    $lines = explode("\n", $text);
    $data = [
        'name' => '',
        'email' => '',
        'phone' => '',
        'title' => '',
        'summary' => '',
        'skills' => '',
        'education' => '',
        'experience' => ''
    ];
    
    // Extract email
    if (preg_match('/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $text, $matches)) {
        $data['email'] = $matches[1];
    }
    
    // Extract phone
    if (preg_match('/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}/', $text, $matches)) {
        $data['phone'] = $matches[0];
    }
    
    // Extract name (usually first non-empty line)
    foreach ($lines as $line) {
        $line = trim($line);
        if (strlen($line) > 2 && strlen($line) < 50 && !preg_match('/@/', $line)) {
            $data['name'] = $line;
            break;
        }
    }
    
    // Extract title (line after name, if short)
    $nameFound = false;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($nameFound && strlen($line) > 5 && strlen($line) < 60) {
            $data['title'] = $line;
            break;
        }
        if ($line === $data['name']) {
            $nameFound = true;
        }
    }
    
    // Extract sections
    $sections = [
        'summary' => ['summary', 'profile', 'objective', 'about'],
        'skills' => ['skills', 'expertise', 'competencies', 'technologies'],
        'education' => ['education', 'academic', 'qualification'],
        'experience' => ['experience', 'work history', 'employment', 'career']
    ];
    
    $currentSection = null;
    $sectionContent = [];
    
    foreach ($lines as $line) {
        $line = trim($line);
        $lineLower = strtolower($line);
        
        foreach ($sections as $key => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($lineLower, $keyword) !== false && strlen($line) < 30) {
                    $currentSection = $key;
                    $sectionContent[$currentSection] = [];
                    continue 3;
                }
            }
        }
        
        if ($currentSection && strlen($line) > 10) {
            $sectionContent[$currentSection][] = $line;
        }
    }
    
    foreach ($sectionContent as $key => $content) {
        $data[$key] = implode("\n", array_slice($content, 0, 10));
    }
    
    // Extract skills as comma-separated if pattern found
    if (!empty($data['skills'])) {
        $skillText = $data['skills'];
        if (strpos($skillText, ',') !== false || strpos($skillText, '•') !== false) {
            $skillText = str_replace(['•', '·', '-'], ',', $skillText);
            $skillText = preg_replace('/\s+/', ' ', $skillText);
            $skills = array_map('trim', explode(',', $skillText));
            $skills = array_filter($skills, function($s) { return strlen($s) > 1; });
            $data['skills'] = implode(', ', array_slice($skills, 0, 15));
        }
    }
    
    return $data;
}
