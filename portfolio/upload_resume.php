<?php
require __DIR__ . '/../ai/ai_resume_parser.php';

header("Content-Type: application/json");

if (!isset($_FILES['resume'])) {
    echo json_encode(["status" => "error", "message" => "No file uploaded"]);
    exit;
}

$uploadDir = __DIR__ . "/../uploads/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$fileName = basename($_FILES['resume']['name']);
$uploadedFilePath = $uploadDir . uniqid() . '_' . $fileName;

if (!move_uploaded_file($_FILES['resume']['tmp_name'], $uploadedFilePath)) {
    echo json_encode(["status" => "error", "message" => "Failed to upload file"]);
    exit;
}

try {
    $text = extractTextFromResume($uploadedFilePath);
    
    if (empty(trim($text))) {
        echo json_encode(["status" => "error", "message" => "Could not extract text from resume"]);
        exit;
    }
    
    $data = callGeminiAI($text);
    
    if ($data === null) {
        echo json_encode(["status" => "error", "message" => "AI extraction failed"]);
        exit;
    }
    
    echo json_encode([
        "status" => "success",
        "data" => $data
    ]);
    
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
} finally {
    // Clean up uploaded file
    if (file_exists($uploadedFilePath)) {
        @unlink($uploadedFilePath);
    }
}
?>

$prompt = "
Extract the following fields from the resume:
- Full Name
- Professional Title
- Summary (3 lines)
- Skills (comma separated)

Return output strictly in JSON:
{
  \"name\": \"\",
  \"title\": \"\",
  \"summary\": \"\",
  \"skills\": \"\"
}

Here is resume content:
$text
";

$payload = [
    "model" => "llama3-8b-8192",
    "messages" => [
        ["role" => "user", "content" => $prompt]
    ]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $apiKey"
]);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

echo $response;

?>
        'education' => []
    ];

    // Email
    if (preg_match('/([a-zA-Z0-9._%-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/i', $content, $m)) {
        $extracted['email'] = $m[1];
    }

    // Phone
    if (preg_match('/(\+?1?\s*)?(\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4})/i', $content, $m)) {
        $extracted['phone'] = trim($m[0]);
    }

    // Name (first 5-60 char line)
    $lines = array_filter(explode("\n", $content), fn($l) => strlen(trim($l)) > 2);
    foreach (array_slice($lines, 0, 10) as $line) {
        $clean = trim($line);
        if (strlen($clean) >= 5 && strlen($clean) <= 60 && !preg_match('/^(email|phone|summary|skills|experience|education|objective|profile)/i', $clean)) {
            $extracted['name'] = $clean;
            break;
        }
    }

    // Title (professional role)
    if (preg_match('/\b(Software Engineer|Developer|Designer|Manager|Analyst|Consultant|Specialist|Architect|Lead|Director|Coordinator|Administrator|Officer|Technician|Support|Intern|Executive|President|CEO|CTO|CFO|VP|Senior|Junior)\b/i', $content, $m)) {
        $extracted['title'] = $m[1];
    }

    // Summary
    if (preg_match('/(Summary|Profile|Objective|About)[:\s]+([^(Experience|Education|Skills)]{30,300})/i', $content, $m)) {
        $extracted['summary'] = substr(trim($m[2]), 0, 250);
    }

    // Skills
    if (preg_match('/(Skills|Technical)[:\s]+([^(Experience|Education|Summary)]{20,500})/i', $content, $m)) {
        $skills = trim($m[2]);
        $skills = preg_replace('/[\n•-]+/', ', ', $skills);
        $extracted['skills'] = substr($skills, 0, 300);
    }

    return $extracted;
}
?>


