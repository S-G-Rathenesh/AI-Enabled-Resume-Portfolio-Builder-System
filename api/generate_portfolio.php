<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['name'], $input['template_id'], $input['data'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $pdo = get_db_connection();
    
    // Create table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS generated_portfolios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        name VARCHAR(255),
        template_id INT,
        template_name VARCHAR(100),
        data LONGTEXT,
        html LONGTEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id)
    )");
    
    $user_id = $_SESSION['user_id'];
    $name = $input['name'];
    $template_id = intval($input['template_id']);
    $data = $input['data'];
    
    // Load template
    $template_file = __DIR__ . '/../portfolio_templates/template' . str_pad($template_id, 2, '0', STR_PAD_LEFT) . '.html';
    
    if (!file_exists($template_file)) {
        throw new Exception('Template not found');
    }
    
    $html = file_get_contents($template_file);
    
    // Process data for template rendering
    $processedData = processPortfolioData($data);
    
    // Replace placeholders
    $html = replaceTemplatePlaceholders($html, $processedData);
    
    // Save to database
    $templateNames = [
        1 => 'Minimal',
        2 => 'Modern Dark',
        3 => 'Gradient',
        4 => 'Classic CV',
        5 => 'Creative',
        6 => 'Corporate',
        7 => 'Neon',
        8 => 'Photo',
        9 => 'Sidebar',
        10 => 'Timeline'
    ];
    
    $stmt = $pdo->prepare("INSERT INTO generated_portfolios (user_id, name, template_id, template_name, data, html) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $user_id,
        $name,
        $template_id,
        $templateNames[$template_id] ?? 'Portfolio',
        json_encode($processedData),
        $html
    ]);
    
    $portfolio_id = $pdo->lastInsertId();
    
    // Save HTML file
    $upload_dir = __DIR__ . '/../generated_portfolios/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $filename = 'portfolio_' . $user_id . '_' . $portfolio_id . '_' . time() . '.html';
    file_put_contents($upload_dir . $filename, $html);
    
    echo json_encode([
        'success' => true,
        'message' => 'Portfolio generated successfully',
        'portfolio_id' => $portfolio_id,
        'filename' => $filename
    ]);
    
} catch (Exception $e) {
    error_log("Portfolio generation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function processPortfolioData($data) {
    $processed = [
        'name' => $data['name'] ?? 'Portfolio',
        'title' => $data['title'] ?? '',
        'summary' => $data['summary'] ?? '',
        'email' => $data['email'] ?? '',
        'phone' => $data['phone'] ?? '',
        'github' => $data['github'] ?? '',
        'linkedin' => $data['linkedin'] ?? '',
        'portfolio' => $data['portfolio'] ?? '',
        'skills' => !empty($data['skills']),
        'skillsList' => parseArray($data['skills'] ?? ''),
        'experience' => !empty($data['experience']),
        'expList' => parseExperience($data['experience'] ?? ''),
        'education' => !empty($data['education']),
        'eduList' => parseEducation($data['education'] ?? ''),
        'nameInitial' => strtoupper(substr($data['name'] ?? 'P', 0, 1))
    ];
    
    return $processed;
}

function parseArray($text) {
    return array_filter(array_map('trim', explode(',', $text)));
}

function parseExperience($text) {
    $items = [];
    $lines = array_filter(array_map('trim', explode("\n", $text)));
    
    foreach (array_chunk($lines, 4) as $chunk) {
        if (count($chunk) >= 2) {
            $items[] = [
                'title' => $chunk[0] ?? 'Position',
                'company' => $chunk[1] ?? 'Company',
                'duration' => $chunk[2] ?? '2023-2024',
                'description' => $chunk[3] ?? ''
            ];
        }
    }
    
    return $items;
}

function parseEducation($text) {
    $items = [];
    $lines = array_filter(array_map('trim', explode("\n", $text)));
    
    foreach (array_chunk($lines, 3) as $chunk) {
        if (count($chunk) >= 2) {
            $items[] = [
                'degree' => $chunk[0] ?? 'Degree',
                'school' => $chunk[1] ?? 'School',
                'year' => $chunk[2] ?? '2024'
            ];
        }
    }
    
    return $items;
}

function replaceTemplatePlaceholders($html, $data) {
    $html = str_replace('{{name}}', htmlspecialchars($data['name']), $html);
    $html = str_replace('{{title}}', htmlspecialchars($data['title']), $html);
    $html = str_replace('{{summary}}', htmlspecialchars($data['summary']), $html);
    $html = str_replace('{{email}}', htmlspecialchars($data['email']), $html);
    $html = str_replace('{{phone}}', htmlspecialchars($data['phone']), $html);
    $html = str_replace('{{github}}', htmlspecialchars($data['github']), $html);
    $html = str_replace('{{linkedin}}', htmlspecialchars($data['linkedin']), $html);
    $html = str_replace('{{nameInitial}}', $data['nameInitial'], $html);
    
    // Build skills section
    if (!empty($data['skillsList'])) {
        $skillsBlock = '';
        foreach ($data['skillsList'] as $skill) {
            $skillsBlock .= renderSkillItem($skill);
        }
        
        $html = preg_replace('/{{#skillsList}}.*?{{\/skillsList}}/s', $skillsBlock, $html);
    }
    
    // Build experience section
    if (!empty($data['expList'])) {
        $expBlock = '';
        foreach ($data['expList'] as $exp) {
            $expBlock .= renderExpItem($exp);
        }
        
        $html = preg_replace('/{{#expList}}.*?{{\/expList}}/s', $expBlock, $html);
    }
    
    // Build education section
    if (!empty($data['eduList'])) {
        $eduBlock = '';
        foreach ($data['eduList'] as $edu) {
            $eduBlock .= renderEduItem($edu);
        }
        
        $html = preg_replace('/{{#eduList}}.*?{{\/eduList}}/s', $eduBlock, $html);
    }
    
    // Conditional sections
    $html = str_replace('{{#email}}', $data['email'] ? '' : '<!-- ', $html);
    $html = str_replace('{{/email}}', $data['email'] ? '' : ' -->', $html);
    $html = str_replace('{{#phone}}', $data['phone'] ? '' : '<!-- ', $html);
    $html = str_replace('{{/phone}}', $data['phone'] ? '' : ' -->', $html);
    $html = str_replace('{{#github}}', $data['github'] ? '' : '<!-- ', $html);
    $html = str_replace('{{/github}}', $data['github'] ? '' : ' -->', $html);
    $html = str_replace('{{#linkedin}}', $data['linkedin'] ? '' : '<!-- ', $html);
    $html = str_replace('{{/linkedin}}', $data['linkedin'] ? '' : ' -->', $html);
    
    return $html;
}

function renderSkillItem($skill) {
    return '<span class="skill-badge">' . htmlspecialchars($skill) . '</span>';
}

function renderExpItem($exp) {
    return '<div class="exp-item">
        <div class="exp-title">' . htmlspecialchars($exp['title']) . '</div>
        <div class="exp-company">' . htmlspecialchars($exp['company']) . '</div>
        <div class="exp-date">' . htmlspecialchars($exp['duration']) . '</div>
        <div class="exp-desc">' . htmlspecialchars($exp['description']) . '</div>
    </div>';
}

function renderEduItem($edu) {
    return '<div class="edu-item">
        <div class="edu-title">' . htmlspecialchars($edu['degree']) . '</div>
        <div class="edu-meta">' . htmlspecialchars($edu['school']) . '</div>
        <div class="edu-year">' . htmlspecialchars($edu['year']) . '</div>
    </div>';
}
?>