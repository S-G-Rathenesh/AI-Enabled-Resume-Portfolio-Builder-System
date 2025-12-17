<?php
/**
 * AI Handler - Groq API Integration
 * Provides professional text enhancement using Groq AI
 */
header('Content-Type: application/json; charset=utf-8');

// Load Groq API helper
require_once __DIR__ . '/../ai/gemini_api.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$text = trim($data['text'] ?? $data['input'] ?? '');
$mode = strtolower($data['mode'] ?? 'improve');

if ($text === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No text provided']);
    exit;
}

// Build prompt based on mode
$prompts = [
    'improve' => "Rewrite this resume text to be more impactful and professional. Return ONLY the improved text, no explanations:\n\n$text",
    'professional' => "Rewrite this in a highly professional resume tone with strong action verbs. Return ONLY the rewritten text:\n\n$text",
    'ats' => "Rewrite this to be ATS-friendly with keywords. Return ONLY the optimized text:\n\n$text",
    'shorten' => "Make this text more concise. Return ONLY the shortened version:\n\n$text",
    'expand' => "Expand this with more professional detail. Return ONLY the expanded text:\n\n$text",
    'title_summary' => "Write a 2-3 sentence professional resume summary. Return ONLY the summary text:\n\n$text"
];

$prompt = $prompts[$mode] ?? $prompts['improve'];

// Call Groq API with system message to enforce concise output
try {
    $apiKey = getenv('GROQ_API_KEY') ?: ($_ENV['GROQ_API_KEY'] ?? null);
    if (!$apiKey) {
        $config = @include __DIR__ . '/../config/groq.php';
        $apiKey = $config['api_key'] ?? null;
    }
    $url = "https://api.groq.com/openai/v1/chat/completions";
    
    $payload = json_encode([
        "model" => "llama-3.1-8b-instant",
        "messages" => [
            [
                "role" => "system", 
                "content" => "You are a professional resume writer. Return ONLY the improved text without any explanations, suggestions, or additional commentary. Do not include phrases like 'Here's a rewritten version' or 'To optimize'. Just return the improved text directly."
            ],
            [
                "role" => "user", 
                "content" => $prompt
            ]
        ],
        "temperature" => 0.3,
        "max_tokens" => 300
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
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        $improved = $result['choices'][0]['message']['content'] ?? '';
        
        // Clean up any remaining explanatory text
        $improved = preg_replace('/^(Here\'s|Here is|This is).*?:\s*/i', '', $improved);
        $improved = preg_replace('/^"(.*)"$/s', '$1', $improved); // Remove quotes if wrapped
        $improved = trim($improved);
        
        if (!empty($improved)) {
            echo json_encode([
                'status' => 'success',
                'message' => 'OK',
                'output' => $improved,
                'suggestion' => $improved,
                'response' => $improved,
                'success' => true
            ]);
            exit;
        }
    }
    
    // If API fails, fall through to local processing
    $improved = improveTextLocal($text, $mode);
    echo json_encode([
        'status' => 'success',
        'message' => 'Using local processing',
        'output' => $improved,
        'suggestion' => $improved,
        'response' => $improved,
        'success' => true,
        'fallback' => true
    ]);
    
} catch (Exception $e) {
    // Fallback to local processing on exception
    $improved = improveTextLocal($text, $mode);
    echo json_encode([
        'status' => 'success',
        'message' => 'Using local processing',
        'output' => $improved,
        'suggestion' => $improved,
        'response' => $improved,
        'success' => true,
        'fallback' => true
    ]);
}

function improveTextLocal($text, $mode = 'improve') {
    $text = trim($text);
    
    switch ($mode) {
        case 'professional':
            return makeProfessional($text);
        case 'shorten':
            return shortenText($text);
        case 'expand':
            return expandText($text);
        case 'ats':
            return optimizeForATS($text);
        case 'title_summary':
            return generateSummaryFromTitle($text);
        default:
            return improveWriting($text);
    }
}

function improveWriting($text) {
    // Remove redundancies and improve clarity
    $text = preg_replace('/\b(\w+)\s+\1\b/i', '$1', $text); // Remove duplicate words
    $text = preg_replace('/\s+/u', ' ', $text); // Remove extra spaces
    
    // Split into sentences and improve each one
    $sentences = preg_split('/([.!?]+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $improved = [];
    
    for ($i = 0; $i < count($sentences); $i += 2) {
        $sentence = trim($sentences[$i]);
        if (strlen($sentence) < 3) continue;
        
        // Improve weak openings
        $sentence = preg_replace('/^I think\s+/i', '', $sentence);
        $sentence = preg_replace('/^It is\s+/i', '', $sentence);
        $sentence = preg_replace('/^There is\s+/i', '', $sentence);
        $sentence = preg_replace('/^There are\s+/i', '', $sentence);
        
        // Remove filler words
        $sentence = preg_replace('/\b(basically|literally|actually|really|very)\s+/i', '', $sentence);
        
        $improved[] = ucfirst(trim($sentence));
    }
    
    return implode('. ', $improved) . (count($improved) > 0 ? '.' : '');
}

function makeProfessional($text) {
    $text = improveWriting($text);
    
    // Replace informal words with professional ones
    $replacements = [
        '/\b(got|have got)\b/i' => 'obtained',
        '/\b(really|very|quite)\b/i' => 'significantly',
        '/\b(nice|good)\b/i' => 'excellent',
        '/\b(bad|poor)\b/i' => 'suboptimal',
        '/\b(stuff|things)\b/i' => 'elements',
        '/\b(a lot of|lots of)\b/i' => 'numerous',
        '/\b(can do)\b/i' => 'capable of',
        '/\b(help)\b/i' => 'contribute to',
        '/\b(use)\b/i' => 'leverage',
        '/\b(like)\b/i' => 'such as',
    ];
    
    foreach ($replacements as $pattern => $replacement) {
        $text = preg_replace($pattern, $replacement, $text);
    }
    
    // Enhance with professional language
    $text = preg_replace('/building\s+/i', 'architecting ', $text);
    $text = preg_replace('/making\s+/i', 'delivering ', $text);
    $text = preg_replace('/working with\s+/i', 'collaborating on ', $text);
    
    return $text;
}

function shortenText($text) {
    $text = improveWriting($text);
    
    // Remove unnecessary adjectives and adverbs
    $text = preg_replace('/\b(very|really|quite|somewhat|fairly|rather|clearly|simply)\s+/i', '', $text);
    $text = preg_replace('/\b(additional|extra|further|moreover)\s+/i', '', $text);
    $text = preg_replace('/,\s*which.*?(\.|$)/', '.', $text);
    $text = preg_replace('/,\s*that.*?(\.|$)/', '.', $text);
    
    // Keep only the most essential information
    $sentences = preg_split('/([.!?]+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $shortened = [];
    $maxLength = 0;
    
    for ($i = 0; $i < count($sentences) && count($shortened) < 2; $i += 2) {
        $sentence = trim($sentences[$i]);
        if (strlen($sentence) > 15) {
            $shortened[] = $sentence;
        }
    }
    
    return implode('. ', $shortened) . (count($shortened) > 0 ? '.' : $text);
}

function expandText($text) {
    $text = improveWriting($text);
    
    // Add more context and detail
    $expanded = [];
    
    if (strpos(strtolower($text), 'years') !== false) {
        $text .= ' with demonstrated expertise and measurable business impact';
    }
    if (strpos(strtolower($text), 'built') !== false || strpos(strtolower($text), 'developed') !== false) {
        $text .= ' from initial concept through production deployment';
    }
    if (strpos(strtolower($text), 'experience') !== false && strpos(strtolower($text), 'across') === false) {
        $text .= ' across multiple domains and technology stacks';
    }
    if (strpos(strtolower($text), 'passionate') !== false) {
        $text .= ' and committed to continuous learning and growth';
    }
    
    return $text;
}

function optimizeForATS($text) {
    // Remove special characters and formatting for ATS compatibility
    $text = preg_replace('/[★•◆■♦◇]+/', '-', $text);
    $text = preg_replace('/[^a-zA-Z0-9\s.,\-()]/u', '', $text);
    $text = preg_replace('/\s+/', ' ', $text);
    
    // Replace weak verbs with strong action verbs
    $replacements = [
        '/\b(worked on|worked with)\b/i' => 'Led',
        '/\b(helped|assisted|supported)\b/i' => 'Managed',
        '/\b(made|did)\b/i' => 'Improved',
        '/\b(used|utilized)\b/i' => 'Leveraged',
        '/\b(responsible for)\b/i' => 'Owned',
        '/\b(in charge of)\b/i' => 'Directed',
    ];
    
    foreach ($replacements as $pattern => $replacement) {
        $text = preg_replace($pattern, $replacement, $text);
    }
    
    return makeProfessional($text);
}

function generateSummaryFromTitle($text) {
    // Parse the input for title, skills, and current summary
    $lines = explode("\n", $text);
    $title = '';
    $skills = '';
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (strpos(strtolower($line), 'title:') === 0) {
            $title = trim(substr($line, 6));
        } elseif (strpos(strtolower($line), 'skills:') === 0) {
            $skills = trim(substr($line, 7));
        }
    }
    
    if (!$title) $title = 'Professional';
    if (!$skills) $skills = 'various technologies';
    
    // Generate professional summary based on title and skills
    $skillsPreview = strlen($skills) > 40 ? substr($skills, 0, 40) . '...' : $skills;
    
    $summaries = [
        'Experienced ' . strtolower($title) . ' with expertise in ' . strtolower($skillsPreview) . '. Proven ability to deliver scalable solutions and drive technical innovation.',
        'Results-driven ' . strtolower($title) . ' specializing in ' . strtolower($skillsPreview) . '. Committed to writing clean, maintainable code and leading high-impact projects.',
        'Accomplished ' . strtolower($title) . ' with comprehensive knowledge of ' . strtolower($skillsPreview) . '. Passionate about problem-solving and continuous improvement.',
        'Dedicated ' . strtolower($title) . ' skilled in ' . strtolower($skillsPreview) . '. Track record of delivering robust solutions and collaborating effectively with teams.',
    ];
    
    return $summaries[array_rand($summaries)];
}
