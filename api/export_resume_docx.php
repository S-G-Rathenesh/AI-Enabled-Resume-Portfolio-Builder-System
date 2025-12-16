<?php
/**
 * Enhanced Word Document Export API
 * Receives POST: resume_id, html, name, fields
 * Uses PHPWord to generate professional DOCX
 * Returns: Downloadable DOCX file
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

// Validate input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

$resume_id = (int)($input['id'] ?? 0);
$html = $input['html'] ?? null;
$resume_name = $input['name'] ?? 'resume';
$fields = $input['fields'] ?? [];

if (!$resume_id || !$html) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing resume_id or html']);
    exit;
}

// Verify user owns this resume
$stmt = $pdo->prepare('SELECT user_id FROM resumes WHERE resume_id = ? LIMIT 1');
$stmt->execute([$resume_id]);
$resume = $stmt->fetch();

if (!$resume || $resume['user_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

// Ensure generated_resumes folder exists
$generated_dir = __DIR__ . '/../generated_resumes';
if (!is_dir($generated_dir)) {
    @mkdir($generated_dir, 0755, true);
}

try {
    // Check if Composer dependencies are available
    if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
        throw new Exception('PHPWord library not installed. Run: composer install');
    }

    require_once __DIR__ . '/../vendor/autoload.php';

    // Check if ZipArchive extension is enabled (required by PHPWord)
    if (!extension_loaded('zip')) {
        throw new Exception('PHP ZIP extension is not enabled. Please enable it in php.ini');
    }

    // Create new Word document
    $phpWord = new \PhpOffice\PhpWord\PhpWord();

    // Add section
    $section = $phpWord->addSection(array(
        'marginTop'    => 1440,
        'marginBottom' => 1440,
        'marginLeft'   => 1440,
        'marginRight'  => 1440,
    ));

    // Extract and format content from fields
    if (!empty($fields['name'])) {
        $section->addText(
            $fields['name'],
            array(
                'name'  => 'Calibri',
                'size'  => 28,
                'bold'  => true,
                'color' => '1F4E78',
            )
        );
    }

    if (!empty($fields['headline'])) {
        $section->addText(
            $fields['headline'],
            array(
                'name'  => 'Calibri',
                'size'  => 11,
                'italic' => true,
                'color' => '595959',
            )
        );
        $section->addTextBreak(1);
    }

    // Summary section
    if (!empty($fields['summary'])) {
        $section->addText(
            'SUMMARY',
            array('name' => 'Calibri', 'size' => 12, 'bold' => true)
        );
        $section->addText(
            $fields['summary'],
            array('name' => 'Calibri', 'size' => 11)
        );
        $section->addTextBreak(1);
    }

    // Skills section
    if (!empty($fields['skills'])) {
        $section->addText(
            'SKILLS',
            array('name' => 'Calibri', 'size' => 12, 'bold' => true)
        );
        $skills = array_map('trim', explode('•', $fields['skills']));
        foreach ($skills as $skill) {
            if (!empty($skill)) {
                $section->addText(
                    '• ' . $skill,
                    array('name' => 'Calibri', 'size' => 11)
                );
            }
        }
        $section->addTextBreak(1);
    }

    // Experience section
    if (!empty($fields['experience'])) {
        $section->addText(
            'EXPERIENCE',
            array('name' => 'Calibri', 'size' => 12, 'bold' => true)
        );
        $experiences = explode("\n", $fields['experience']);
        foreach ($experiences as $exp) {
            if (!empty(trim($exp))) {
                $section->addText(
                    $exp,
                    array('name' => 'Calibri', 'size' => 11)
                );
            }
        }
        $section->addTextBreak(1);
    }

    // Education section
    if (!empty($fields['education'])) {
        $section->addText(
            'EDUCATION',
            array('name' => 'Calibri', 'size' => 12, 'bold' => true)
        );
        $section->addText(
            $fields['education'],
            array('name' => 'Calibri', 'size' => 11)
        );
    }

    // Generate filename
    $filename = sanitize_filename($resume_name) . '_' . date('Y-m-d_Hi') . '.docx';
    $filepath = $generated_dir . '/' . $filename;

    // Save document
    $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
    $objWriter->save($filepath);

    // Send as download
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: private, must-revalidate');
    header('Expires: 0');

    readfile($filepath);
    exit;

} catch (\PhpOffice\PhpWord\Exception\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Word generation failed: ' . $e->getMessage()]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}

/**
 * Sanitize filename for safe filesystem use
 */
function sanitize_filename($name) {
    $name = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
    $name = preg_replace('/_+/', '_', $name);
    return trim($name, '_');
}
?>
