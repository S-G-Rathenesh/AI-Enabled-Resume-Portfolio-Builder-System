<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON input']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $template_id = intval($input['template_id'] ?? 1);
    
    // Validate required fields
    $name = trim($input['name'] ?? '');
    $title = trim($input['title'] ?? '');
    
    if (!$name || !$title) {
        http_response_code(400);
        echo json_encode(['error' => 'Name and title are required']);
        exit;
    }
    
    // Prepare portfolio data
    $data = [
        'name' => $name,
        'title' => $title,
        'summary' => trim($input['summary'] ?? ''),
        'email' => trim($input['email'] ?? ''),
        'phone' => trim($input['phone'] ?? ''),
        'github' => trim($input['github'] ?? ''),
        'linkedin' => trim($input['linkedin'] ?? ''),
        'skills' => array_filter(array_map('trim', explode(',', $input['skills'] ?? ''))),
        'experience' => array_filter(array_map('trim', explode("\n", $input['experience'] ?? ''))),
        'education' => array_filter(array_map('trim', explode("\n", $input['education'] ?? '')))
    ];
    
    // Generate HTML portfolio
    $html = generatePortfolioHTML($template_id, $data);
    
    // Create generated_portfolios table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS generated_portfolios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        template_id INT,
        portfolio_name VARCHAR(255),
        html_content LONGTEXT,
        pdf_path VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id)
    )");
    
    // Save to database
    $filename = sanitizeFilename($name) . '_' . time() . '.html';
    $filepath = __DIR__ . '/../generated_portfolios/' . $filename;
    
    // Create directory if needed
    @mkdir(__DIR__ . '/../generated_portfolios', 0755, true);
    
    // Write HTML file
    file_put_contents($filepath, $html);
    
    // Insert into database
    $stmt = $pdo->prepare('INSERT INTO generated_portfolios (user_id, template_id, portfolio_name, html_content, created_at) VALUES (?, ?, ?, ?, NOW())');
    $stmt->execute([$user_id, $template_id, $name, $html]);
    $portfolio_id = $pdo->lastInsertId();
    
    // Return success with download URL
    echo json_encode([
        'success' => true,
        'portfolio_id' => $portfolio_id,
        'download_url' => base_url('api/portfolio_download.php?id=' . $portfolio_id)
    ]);
    
} catch (Throwable $e) {
    error_log("Portfolio Generation Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to generate portfolio: ' . $e->getMessage()]);
}

function generatePortfolioHTML($template_id, $data) {
    $name = htmlspecialchars($data['name']);
    $title = htmlspecialchars($data['title']);
    $summary = htmlspecialchars($data['summary']);
    $email = htmlspecialchars($data['email']);
    $phone = htmlspecialchars($data['phone']);
    $github = htmlspecialchars($data['github']);
    $linkedin = htmlspecialchars($data['linkedin']);
    
    $skills = array_slice($data['skills'], 0, 10);
    $skillsHTML = '';
    foreach ($skills as $skill) {
        $skillsHTML .= '<span class="skill-badge">' . htmlspecialchars($skill) . '</span>';
    }
    
    $experience = array_slice($data['experience'], 0, 5);
    $experienceHTML = '';
    foreach ($experience as $exp) {
        $experienceHTML .= '<div class="exp-item">' . htmlspecialchars($exp) . '</div>';
    }
    
    $education = array_slice($data['education'], 0, 5);
    $educationHTML = '';
    foreach ($education as $edu) {
        $educationHTML .= '<div class="edu-item">' . htmlspecialchars($edu) . '</div>';
    }
    
    $socialLinks = '';
    if ($email) {
        $socialLinks .= '<a href="mailto:' . $email . '" class="social-link" title="Email"><i class="fas fa-envelope"></i></a>';
    }
    if ($github) {
        $socialLinks .= '<a href="https://' . $github . '" class="social-link" title="GitHub"><i class="fas fa-github"></i></a>';
    }
    if ($linkedin) {
        $socialLinks .= '<a href="https://' . $linkedin . '" class="social-link" title="LinkedIn"><i class="fas fa-linkedin"></i></a>';
    }
    
    // Template selection
    $templateColors = [
        1 => '#3b82f6',
        2 => '#ec4899',
        3 => '#f59e0b',
        4 => '#8b5cf6',
        5 => '#ef4444',
        6 => '#06b6d4',
        7 => '#06b6d4',
        8 => '#10b981',
        9 => '#f97316',
        10 => '#06b6d4'
    ];
    
    $color = $templateColors[$template_id] ?? '#3b82f6';
    
    // Generate HTML based on template
    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>$name - Portfolio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f8faff;
            color: #1f2937;
            line-height: 1.6;
        }
        
        .portfolio-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        
        .header {
            background: linear-gradient(135deg, $color 0%, rgba(0, 0, 0, 0.1) 100%);
            color: white;
            padding: 60px 40px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            font-family: 'Poppins', sans-serif;
            margin-bottom: 10px;
        }
        
        .header .title {
            font-size: 1.3em;
            opacity: 0.95;
            margin-bottom: 20px;
        }
        
        .header .summary {
            font-size: 1em;
            opacity: 0.9;
            max-width: 600px;
            margin: 20px auto;
        }
        
        .contact-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .social-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .social-link:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: translateY(-3px);
        }
        
        .content {
            padding: 40px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section h2 {
            font-size: 1.5em;
            color: $color;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid $color;
            font-family: 'Poppins', sans-serif;
        }
        
        .skills {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .skill-badge {
            background: linear-gradient(135deg, $color 0%, rgba(0, 0, 0, 0.05) 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
        }
        
        .exp-item,
        .edu-item {
            margin-bottom: 15px;
            padding: 15px;
            background: #f9fafb;
            border-left: 3px solid $color;
            border-radius: 4px;
        }
        
        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .contact-item {
            padding: 10px;
            background: #f9fafb;
            border-radius: 6px;
        }
        
        .contact-item i {
            color: $color;
            margin-right: 10px;
        }
        
        @media print {
            body { background: white; }
            .portfolio-container { box-shadow: none; }
        }
        
        @media (max-width: 768px) {
            .header { padding: 40px 20px; }
            .header h1 { font-size: 2em; }
            .content { padding: 20px; }
            .contact-links { gap: 10px; }
            .contact-info { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="portfolio-container">
        <div class="header">
            <h1>$name</h1>
            <div class="title">$title</div>
            <div class="summary">$summary</div>
            <div class="contact-links">
                $socialLinks
            </div>
        </div>
        
        <div class="content">
            <!-- Contact Information -->
            <div class="section">
                <h2><i class="fas fa-phone"></i> Contact</h2>
                <div class="contact-info">
                    ${ $email ? '<div class="contact-item"><i class="fas fa-envelope"></i> ' . $email . '</div>' : ''}
                    ${ $phone ? '<div class="contact-item"><i class="fas fa-phone"></i> ' . $phone . '</div>' : ''}
                </div>
            </div>
            
            <!-- Skills -->
            <div class="section">
                <h2><i class="fas fa-star"></i> Skills</h2>
                <div class="skills">
                    $skillsHTML
                </div>
            </div>
            
            <!-- Experience -->
            ${ $experience ? '<div class="section">
                <h2><i class="fas fa-briefcase"></i> Experience</h2>
                ' . $experienceHTML . '
            </div>' : ''}
            
            <!-- Education -->
            ${ $education ? '<div class="section">
                <h2><i class="fas fa-graduation-cap"></i> Education</h2>
                ' . $educationHTML . '
            </div>' : ''}
        </div>
    </div>
</body>
</html>
HTML;
    
    return $html;
}

function sanitizeFilename($filename) {
    $filename = preg_replace('/[^a-zA-Z0-9-_]/', '_', $filename);
    return substr($filename, 0, 50);
}
?>
