<?php
/**
 * GROK AI Resume Parser
 * Extracts resume data from PDF/DOCX using Grok AI API
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? 'parse';

try {
    // Handle file upload and parsing
    if ($action === 'parse' && isset($_FILES['resume'])) {
        $file = $_FILES['resume'];
        
        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload error: ' . $file['error']);
        }
        
        $file_size = $file['size'];
        if ($file_size > 10 * 1024 * 1024) { // 10MB limit
            throw new Exception('File too large (max 10MB)');
        }
        
        $mime_type = mime_content_type($file['tmp_name']);
        $allowed_types = ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        
        if (!in_array($mime_type, $allowed_types)) {
            throw new Exception('Invalid file type. Only PDF and DOCX allowed.');
        }
        
        // Convert file to base64
        $file_content = file_get_contents($file['tmp_name']);
        $base64_file = base64_encode($file_content);
        
        // Call Grok AI API
        $response_data = callGrokAPI($base64_file, $mime_type);
        
        if (!$response_data) {
            throw new Exception('Failed to parse resume with Grok AI');
        }
        
        // Log the AI request
        logAIRequest($user_id, 'parse_resume', 'File: ' . $file['name'], json_encode($response_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $response_data
        ]);
        exit;
    }
    
    // Handle AI rewrite operations
    elseif ($action === 'improve' || $action === 'rewrite' || $action === 'shorten') {
        $content = $_POST['content'] ?? '';
        $field = $_POST['field'] ?? 'text';
        
        if (empty($content)) {
            throw new Exception('No content provided');
        }
        
        $improved_content = callGrokRewrite($content, $action, $field);
        
        if (!$improved_content) {
            throw new Exception('Failed to improve content with Grok AI');
        }
        
        logAIRequest($user_id, 'improve_content', $field, $improved_content);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'content' => $improved_content
        ]);
        exit;
    }
    
    // Save portfolio to database
    elseif ($action === 'save') {
        $portfolio_data = $_POST['data'] ?? [];
        $template_id = $_POST['template_id'] ?? 1;
        
        if (empty($portfolio_data)) {
            throw new Exception('No portfolio data provided');
        }
        
        // Check if portfolio exists for this user
        $stmt = $pdo->prepare("SELECT portfolio_id FROM portfolios WHERE user_id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $existing = $stmt->fetch();
        
        $portfolio_json = json_encode($portfolio_data);
        
        if ($existing) {
            // Update existing portfolio
            $stmt = $pdo->prepare("UPDATE portfolios SET portfolio_html = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$portfolio_json, $user_id]);
            $portfolio_id = $existing['portfolio_id'];
        } else {
            // Insert new portfolio
            $stmt = $pdo->prepare("INSERT INTO portfolios (user_id, theme_id, portfolio_html, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$user_id, $template_id, $portfolio_json]);
            $portfolio_id = $pdo->lastInsertId();
        }
        
        logAIRequest($user_id, 'save_portfolio', 'Portfolio saved', 'Portfolio ID: ' . $portfolio_id);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'portfolio_id' => $portfolio_id,
            'message' => 'Portfolio saved successfully'
        ]);
        exit;
    }
    
    throw new Exception('Invalid action');
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    exit;
}

// ===============================
// GROQ AI API CONFIGURATION
// ===============================
$cfg = include __DIR__ . '/../config/groq.php';
$groq_api_key = getenv('GROQ_API_KEY') ?: ($cfg['api_key'] ?? '');

/**
 * Call Groq AI API
 */
function callGroqAI($prompt) {
    global $groq_api_key;

    $url = "https://api.groq.com/openai/v1/chat/completions";

    $data = [
        "model" => "llama-3.1-70b-versatile",  // 🔹 GROQ fastest model
        "messages" => [
            ["role" => "system", "content" => "You are a professional resume and portfolio rewriting AI."],
            ["role" => "user", "content" => $prompt]
        ],
        "temperature" => 0.6
    ];

    $options = [
        "http" => [
            "header"  => "Content-Type: application/json\r\n" .
                         "Authorization: Bearer $groq_api_key\r\n",
            "method"  => "POST",
            "content" => json_encode($data),
        ]
    ];

    $context  = stream_context_create($options);
    $result = file_get_contents($url, false, $context);

    if ($result === FALSE) {
        return "AI server unreachable";
    }

    $response = json_decode($result, true);
    
    return $response["choices"][0]["message"]["content"] ?? "AI processing failed";
}

/**
 * Extract resume details from text
 */
function extractResumeDetails($resumeText) {
    $prompt = "
    Extract the following from the resume text and return ONLY valid JSON (no markdown, no extra text):
    
    {
        \"full_name\": \"extracted full name\",
        \"job_title\": \"current job title or desired role\",
        \"summary\": \"professional summary (2-3 sentences)\",
        \"skills\": [\"skill1\", \"skill2\"],
        \"education\": [
            {
                \"degree\": \"degree type\",
                \"field\": \"field of study\",
                \"school\": \"university name\",
                \"year\": \"graduation year\"
            }
        ],
        \"experience\": [
            {
                \"company\": \"company name\",
                \"role\": \"job title\",
                \"duration\": \"2020-Present\",
                \"achievements\": \"bullet points separated by |\"
            }
        ],
        \"projects\": [
            {
                \"title\": \"project name\",
                \"description\": \"brief description\",
                \"link\": \"project URL or empty\"
            }
        ],
        \"certifications\": [
            {
                \"name\": \"certification name\",
                \"issuer\": \"issuing organization\",
                \"date\": \"date obtained\"
            }
        ],
        \"links\": {
            \"email\": \"email\",
            \"phone\": \"phone\",
            \"github\": \"github URL\",
            \"linkedin\": \"linkedin URL\",
            \"website\": \"website URL\"
        }
    }

    Resume Content:
    $resumeText
    
    IMPORTANT: Return ONLY the JSON object, nothing else.
    ";

    return callGroqAI($prompt);
}

/**
 * Parse resume file using Groq AI (base64 → JSON)
 */
function callGrokAPI($base64_file, $mime_type) {
    $prompt = <<<PROMPT
You are a resume parsing assistant.
The resume file is base64-encoded. File type: {$mime_type}.

Steps:
1) Decode the base64.
2) Read the resume text (PDF/DOCX) and ignore formatting artifacts.
3) Return ONLY valid JSON (no markdown, no code fences, no prose) matching exactly:
{
    "full_name": "full name",
    "job_title": "current job title or desired role",
    "summary": "2-3 sentence professional summary",
    "skills": ["skill1", "skill2"],
    "education": [
        {"degree": "degree", "field": "field of study", "school": "school name", "year": "year or range"}
    ],
    "experience": [
        {"company": "company", "role": "job title", "duration": "YYYY-YYYY or Present", "achievements": "bullets separated by |"}
    ],
    "projects": [
        {"title": "project name", "description": "brief description", "link": "URL or empty"}
    ],
    "certifications": [
        {"name": "cert name", "issuer": "issuer", "date": "date or empty"}
    ],
    "links": {"email": "", "phone": "", "github": "", "linkedin": "", "website": ""}
}

Resume file (base64):
{$base64_file}
PROMPT;

    $ai_response = callGroqAI($prompt);

    if (!$ai_response || stripos($ai_response, 'AI server unreachable') !== false) {
        return null;
    }

    $content = $ai_response;
    if (strpos($content, '```json') !== false) {
        preg_match('/```json\s*(.*?)\s*```/s', $content, $matches);
        $content = $matches[1] ?? $content;
    } elseif (strpos($content, '```') !== false) {
        preg_match('/```\s*(.*?)\s*```/s', $content, $matches);
        $content = $matches[1] ?? $content;
    }

    $parsed_data = json_decode(trim($content), true);

    if (!is_array($parsed_data)) {
        error_log("Failed to parse JSON from Groq AI: " . $content);
        return null;
    }

    return $parsed_data;
}

/**
 * Call Groq AI API to improve/rewrite content
 */
function callGrokRewrite($content, $action, $field) {
    $prompt = "";
    
    if ($action == "improve") {
        $prompt = "Rewrite this professionally for a resume:\n\n" . $content;
    } 
    elseif ($action == "rewrite") {
        $prompt = "Make this sound highly professional:\n\n" . $content;
    }
    elseif ($action == "shorten") {
        $prompt = "Make this more concise while keeping key information:\n\n" . $content;
    }
    elseif ($action == "ats") {
        $prompt = "Rewrite this for ATS ranking optimization:\n\n" . $content;
    }
    else {
        $prompt = "Improve this {$field} to be more professional:\n\n" . $content;
    }

    $aiResponse = callGroqAI($prompt);
    return trim($aiResponse);
}

/**
 * Log AI requests and responses
 */
function logAIRequest($user_id, $action_type, $input, $response) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO ai_logs (user_id, action_type, input_excerpt, ai_response_excerpt, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $user_id,
        $action_type,
        substr($input, 0, 255),
        substr($response, 0, 500)
    ]);
}
?>
