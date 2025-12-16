<?php
/**
 * Portfolio Template Renderer
 * Generates HTML for 10 different portfolio themes
 */

// Handle POST requests for AJAX preview
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: text/html; charset=utf-8');
    error_reporting(E_ALL);
    ini_set('display_errors', 0); // Don't show errors in output
    
    try {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (!$data) {
            http_response_code(400);
            echo '<!-- Error: Invalid JSON -->Error: Could not parse JSON data';
            exit;
        }
        
        if (!isset($data['template']) || !isset($data['portfolio'])) {
            http_response_code(400);
            echo '<!-- Error: Missing template or portfolio -->Error: Missing required fields';
            exit;
        }
        
        $renderer = new PortfolioTemplateRenderer($data['template'], $data['portfolio']);
        echo $renderer->render();
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo '<!-- Error: ' . htmlspecialchars($e->getMessage()) . ' -->';
        exit;
    }
}

class PortfolioTemplateRenderer {
    private $template;
    private $portfolio;
    
    public function __construct($template, $portfolio) {
        $this->template = $template;
        $this->portfolio = $portfolio;
    }
    
    public function render() {
        $method = 'render' . ucfirst($this->template);
        if (method_exists($this, $method)) {
            return $this->injectEnhancements($this->$method());
        }
        return $this->injectEnhancements($this->renderPortfolio01());
    }

    // Inject shared assets (AOS + GSAP) and startup animations
    private function injectEnhancements($html) {
        $assets = $this->animationAssets();
        $boot = $this->animationBootScript();

        if (stripos($html, '</head>') !== false) {
            $html = preg_replace('/<\/head>/i', $assets . '</head>', $html, 1);
        } else {
            $html = $assets . $html;
        }

        if (stripos($html, '</body>') !== false) {
            $html = preg_replace('/<\/body>/i', $boot . '</body>', $html, 1);
        } else {
            $html .= $boot;
        }

        return $html;
    }
    
    // Portfolio 01: Minimal White
    private function renderPortfolio01() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #1a1a1a;
            line-height: 1.6;
        }
        
        /* Hero Section with Animated Cover */
        header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 80px 40px;
            position: relative;
            overflow: hidden;
            min-height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            animation: heroSlideIn 0.8s ease-out;
        }
        
        header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        
        header::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -5%;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            animation: float 8s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(30px); }
        }
        
        @keyframes heroSlideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .header-content {
            position: relative;
            z-index: 1;
            animation: fadeInUp 1s ease-out 0.3s both;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 30px;
            border: 5px solid white;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            object-fit: cover;
            animation: scaleIn 0.8s ease-out;
        }
        
        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.5);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
        
        .name {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 12px;
            letter-spacing: -1px;
        }
        
        .title {
            font-size: 24px;
            font-weight: 300;
            margin-bottom: 20px;
            opacity: 0.95;
        }
        
        .contact {
            display: flex;
            justify-content: center;
            gap: 25px;
            flex-wrap: wrap;
            font-size: 14px;
        }
        
        .contact a {
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            border: 2px solid rgba(255,255,255,0.3);
        }
        
        .contact a:hover {
            background: rgba(255,255,255,0.1);
            border-color: white;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 60px 20px;
        }
        
        section {
            margin-bottom: 60px;
            animation: fadeInUp 0.8s ease-out both;
        }
        
        section:nth-child(1) { animation-delay: 0.1s; }
        section:nth-child(2) { animation-delay: 0.2s; }
        section:nth-child(3) { animation-delay: 0.3s; }
        section:nth-child(4) { animation-delay: 0.4s; }
        
        .section-title {
            font-size: 18px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 24px;
            color: #667eea;
            border-bottom: 3px solid;
            border-image: linear-gradient(135deg, #667eea 0%, #764ba2 100%) 1;
            padding-bottom: 12px;
        }
        
        .summary {
            font-size: 16px;
            line-height: 1.8;
            color: #444;
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-left: 4px solid #667eea;
        }
        
        .skills {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .skill-tag {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 18px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
            animation: scaleIn 0.6s ease-out both;
        }
        
        .skill-tag:nth-child(1) { animation-delay: 0.1s; }
        .skill-tag:nth-child(2) { animation-delay: 0.15s; }
        .skill-tag:nth-child(3) { animation-delay: 0.2s; }
        .skill-tag:nth-child(4) { animation-delay: 0.25s; }
        .skill-tag:nth-child(5) { animation-delay: 0.3s; }
        
        .skill-tag:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        
        .item {
            margin-bottom: 32px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid #667eea;
        }
        
        .item:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .item-title {
            font-weight: 700;
            font-size: 18px;
            color: #1a1a1a;
            margin-bottom: 6px;
        }
        
        .item-meta {
            font-size: 13px;
            color: #667eea;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .item-desc {
            margin-top: 10px;
            font-size: 14px;
            color: #555;
            line-height: 1.7;
        }
        
        @media (max-width: 768px) {
            header { padding: 60px 20px; min-height: auto; }
            .name { font-size: 36px; }
            .title { font-size: 18px; }
            .profile-image { width: 120px; height: 120px; }
            .container { padding: 40px 20px; }
            .section-title { font-size: 16px; }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            {$this->renderProfileImage()}
            <div class="name">{$this->esc($this->portfolio['name'])}</div>
            <div class="title">{$this->esc($this->portfolio['title'])}</div>
            <div class="contact">
                {$this->renderContacts()}
            </div>
        </div>
    </header>
    
    <div class="container">
        {$this->renderSection('Summary', 'summary')}
        {$this->renderSkillsSection()}
        {$this->renderExperienceSection()}
        {$this->renderProjectsSection()}
        {$this->renderCertificationsSection()}
        {$this->renderAchievementsSection()}
        {$this->renderLanguagesSection()}
        {$this->renderInterestsSection()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 02: Black Glass Theme
    private function renderPortfolio02() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, sans-serif; background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); color: #e0e0e0; line-height: 1.6; min-height: 100vh; }
        .container { max-width: 900px; margin: 0 auto; padding: 60px 20px; }
        header { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; padding: 40px; margin-bottom: 40px; }
        .name { font-size: 42px; font-weight: 800; margin-bottom: 8px; background: linear-gradient(135deg, #00d4ff 0%, #7c3aed 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .title { font-size: 18px; color: #00d4ff; margin-bottom: 20px; }
        .contact { display: flex; gap: 20px; flex-wrap: wrap; }
        .contact-item { display: flex; align-items: center; gap: 8px; font-size: 14px; }
        .contact a { color: #00d4ff; text-decoration: none; }
        section { background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 30px; margin-bottom: 30px; }
        .section-title { font-size: 16px; font-weight: 700; color: #00d4ff; margin-bottom: 20px; text-transform: uppercase; }
        .item { margin-bottom: 25px; padding-bottom: 25px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .item:last-child { border-bottom: none; margin-bottom: 0; }
        .item-title { font-weight: 700; font-size: 16px; color: #fff; }
        .item-meta { font-size: 13px; color: #00d4ff; margin-top: 4px; }
        .skills { display: flex; flex-wrap: wrap; gap: 10px; }
        .skill-tag { background: rgba(0, 212, 255, 0.1); border: 1px solid #00d4ff; color: #00d4ff; padding: 8px 14px; border-radius: 8px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="name">{$this->esc($this->portfolio['name'])}</div>
            <div class="title">{$this->esc($this->portfolio['title'])}</div>
            <div class="contact">
                {$this->renderContactsGlass()}
            </div>
        </header>
        
        {$this->renderSectionGlass('Summary', 'summary')}
        {$this->renderSkillsSectionGlass()}
        {$this->renderExperienceSectionGlass()}
        {$this->renderProjectsSectionGlass()}
        {$this->renderCertificationsSectionGlass()}
        {$this->renderAchievementsSectionGlass()}
        {$this->renderLanguagesSectionGlass()}
        {$this->renderInterestsSectionGlass()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 03: Gradient Neon
    private function renderPortfolio03() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'IBM Plex Mono', monospace; background: linear-gradient(135deg, #0f0f1e 0%, #1a0033 50%, #330033 100%); color: #fff; line-height: 1.6; min-height: 100vh; }
        .container { max-width: 900px; margin: 0 auto; padding: 60px 20px; }
        header { border-left: 4px solid #ff006e; padding-left: 20px; margin-bottom: 50px; display:flex; align-items:center; gap:20px; }
        .avatar { width:90px; height:90px; border-radius:50%; overflow:hidden; border:3px solid #00f5ff; box-shadow:0 0 25px rgba(0,245,255,0.4); flex-shrink:0; }
        .avatar img { width:100%; height:100%; object-fit:cover; display:block; }
        .name { font-size: 48px; font-weight: 900; margin-bottom: 8px; text-shadow: 0 0 20px rgba(255, 0, 110, 0.5); }
        .title { font-size: 20px; color: #00f5ff; margin-bottom: 20px; text-shadow: 0 0 10px rgba(0, 245, 255, 0.5); }
        .contact { display: flex; gap: 20px; flex-wrap: wrap; font-size: 13px; }
        .contact a { color: #00f5ff; text-decoration: none; }
        section { border: 2px solid #ff006e; border-radius: 8px; padding: 30px; margin-bottom: 30px; position: relative; background: rgba(255, 0, 110, 0.05); }
        .section-title { font-size: 18px; font-weight: 900; color: #ff006e; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 20px; }
        .item { margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px dashed #00f5ff; }
        .item:last-child { border-bottom: none; }
        .item-title { font-weight: 900; font-size: 16px; color: #00f5ff; }
        .item-meta { font-size: 12px; color: #ff006e; margin-top: 4px; }
        .skills { display: flex; flex-wrap: wrap; gap: 12px; }
        .skill-tag { border: 2px solid #00f5ff; color: #00f5ff; padding: 8px 12px; border-radius: 0; font-size: 11px; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="avatar">{$this->renderProfileImage()}</div>
            <div>
                <div class="name">{$this->esc($this->portfolio['name'])}</div>
                <div class="title">{$this->esc($this->portfolio['title'])}</div>
                <div class="contact">
                    {$this->renderContactsNeon()}
                </div>
            </div>
        </header>
        
        {$this->renderSectionNeon('Summary', 'summary')}
        {$this->renderSkillsSectionNeon()}
        {$this->renderExperienceSectionNeon()}
        {$this->renderProjectsSectionNeon()}
        {$this->renderCertificationsSectionNeon()}
            {$this->renderAchievementsSectionNeon()}
            {$this->renderLanguagesSectionNeon()}
            {$this->renderInterestsSectionNeon()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 04: Corporate Blue
    private function renderPortfolio04() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; color: #1a3a52; line-height: 1.6; }
        .container { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
        header { background: linear-gradient(135deg, #003d7a 0%, #004fa3 100%); color: white; padding: 50px; border-radius: 12px; margin-bottom: 40px; }
        .name { font-size: 40px; font-weight: 800; margin-bottom: 8px; }
        .title { font-size: 18px; opacity: 0.95; margin-bottom: 20px; }
        .contact { display: flex; gap: 25px; flex-wrap: wrap; font-size: 14px; }
        .contact a { color: #fff; text-decoration: none; }
        section { background: white; padding: 30px; margin-bottom: 25px; border-radius: 8px; border-left: 4px solid #003d7a; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .section-title { font-size: 16px; font-weight: 700; color: #003d7a; margin-bottom: 20px; text-transform: uppercase; }
        .item { margin-bottom: 25px; }
        .item-title { font-weight: 700; font-size: 16px; color: #1a3a52; }
        .item-meta { font-size: 13px; color: #666; margin-top: 4px; }
        .skills { display: flex; flex-wrap: wrap; gap: 10px; }
        .skill-tag { background: #e8f0f8; color: #003d7a; padding: 8px 16px; border-radius: 20px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="name">{$this->esc($this->portfolio['name'])}</div>
            <div class="title">{$this->esc($this->portfolio['title'])}</div>
            <div class="contact">
                {$this->renderContactsCorporate()}
            </div>
        </header>
        
        {$this->renderSectionCorporate('Summary', 'summary')}
        {$this->renderSkillsSectionCorporate()}
        {$this->renderExperienceSectionCorporate()}
        {$this->renderProjectsSectionCorporate()}
        {$this->renderCertificationsSectionCorporate()}
        {$this->renderAchievementsSectionCorporate()}
        {$this->renderLanguagesSectionCorporate()}
        {$this->renderInterestsSectionCorporate()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 05: Tech Terminal Green
    private function renderPortfolio05() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; background: #0d0d0d; color: #00ff00; line-height: 1.6; min-height: 100vh; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; border: 2px solid #00ff00; background: #1a1a1a; padding: 30px; }
        header { margin-bottom: 30px; border-bottom: 2px solid #00ff00; padding-bottom: 20px; }
        .profile-image { width: 120px; height: 120px; border-radius: 50%; border: 2px solid #00ff00; object-fit: cover; display: block; margin-bottom: 14px; box-shadow: 0 0 12px rgba(0,255,0,0.35); }
        .header-block { display: flex; flex-direction: column; gap: 6px; }
        .name { font-size: 28px; font-weight: bold; margin-bottom: 8px; }
        .title { font-size: 16px; color: #00cc00; margin-bottom: 15px; }
        .contact { display: flex; gap: 15px; flex-wrap: wrap; font-size: 13px; }
        .contact a { color: #00ff00; text-decoration: none; }
        section { margin-bottom: 25px; border: 1px solid #00ff00; padding: 20px; }
        .section-title { color: #00ff00; font-weight: bold; margin-bottom: 15px; text-transform: uppercase; }
        .item { margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #003300; }
        .item:last-child { border-bottom: none; }
        .item-title { font-weight: bold; }
        .item-meta { font-size: 12px; color: #00cc00; }
        .skills { display: flex; flex-wrap: wrap; gap: 10px; }
        .skill-tag { border: 1px solid #00ff00; padding: 6px 10px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-block">
                {$this->renderProfileImage()}
                <div class="name">> {$this->esc($this->portfolio['name'])}</div>
                <div class="title">> {$this->esc($this->portfolio['title'])}</div>
                <div class="contact">
                    {$this->renderContactsTerminal()}
                </div>
            </div>
        </header>
        
        {$this->renderSectionTerminal('Summary', 'summary')}
        {$this->renderSkillsSectionTerminal()}
        {$this->renderExperienceSectionTerminal()}
        {$this->renderProjectsSectionTerminal()}
        {$this->renderCertificationsSectionTerminal()}
        {$this->renderAchievementsSectionTerminal()}
        {$this->renderLanguagesSectionTerminal()}
        {$this->renderInterestsSectionTerminal()}
        
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 06: Photo Header Style
    private function renderPortfolio06() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f9fafb; color: #1f2937; line-height: 1.6; }
        .hero { background: linear-gradient(135deg, #e63946 0%, #a4161a 100%); color: white; padding: 80px 20px; text-align: center; }
        .name { font-size: 48px; font-weight: 800; margin-bottom: 12px; }
        .title { font-size: 20px; opacity: 0.95; margin-bottom: 20px; }
        .contact { display: flex; gap: 20px; justify-content: center; flex-wrap: wrap; font-size: 14px; }
        .contact a { color: white; text-decoration: none; }
        .container { max-width: 900px; margin: 0 auto; padding: 60px 20px; }
        section { margin-bottom: 50px; }
        .section-title { font-size: 24px; font-weight: 700; color: #1f2937; margin-bottom: 20px; border-bottom: 3px solid #e63946; padding-bottom: 10px; }
        .item { margin-bottom: 30px; }
        .item-title { font-weight: 700; font-size: 18px; color: #1f2937; }
        .item-meta { font-size: 14px; color: #e63946; margin-top: 4px; }
        .skills { display: flex; flex-wrap: wrap; gap: 12px; }
        .skill-tag { background: #fee2e2; color: #991b1b; padding: 10px 16px; border-radius: 20px; font-size: 13px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="hero">
        <div class="name">{$this->esc($this->portfolio['name'])}</div>
        <div class="title">{$this->esc($this->portfolio['title'])}</div>
        <div class="contact">
            {$this->renderContactsPhoto()}
        </div>
    </div>
    
    <div class="container">
        {$this->renderSectionPhoto('Summary', 'summary')}
        {$this->renderSkillsSectionPhoto()}
        {$this->renderExperienceSectionPhoto()}
        {$this->renderProjectsSectionPhoto()}
        {$this->renderCertificationsSectionPhoto()}
        {$this->renderAchievementsSectionPhoto()}
        {$this->renderLanguagesSectionPhoto()}
        {$this->renderInterestsSectionPhoto()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 07: Timeline Vertical Layout
    private function renderPortfolio07() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #fafafa; color: #1f2937; line-height: 1.6; }
        .container { max-width: 900px; margin: 0 auto; padding: 60px 20px; }
        header { text-align: center; margin-bottom: 60px; }
        .name { font-size: 42px; font-weight: 800; margin-bottom: 8px; }
        .title { font-size: 18px; color: #6b7280; margin-bottom: 20px; }
        .contact { display: flex; gap: 20px; justify-content: center; flex-wrap: wrap; font-size: 13px; }
        .contact a { color: #6366f1; text-decoration: none; }
        .timeline { position: relative; padding: 0 20px; }
        .timeline::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 2px; background: #6366f1; }
        .timeline-item { position: relative; margin-bottom: 40px; padding-left: 40px; }
        .timeline-item::before { content: ''; position: absolute; left: -7px; top: 0; width: 16px; height: 16px; background: #6366f1; border-radius: 50%; border: 3px solid #fafafa; }
        .timeline-item-title { font-weight: 700; font-size: 16px; color: #1f2937; }
        .timeline-item-meta { font-size: 13px; color: #6366f1; margin-top: 2px; }
        .timeline-item-desc { margin-top: 8px; font-size: 14px; color: #6b7280; }
        .skills { display: flex; flex-wrap: wrap; gap: 10px; }
        .skill-tag { background: #e0e7ff; color: #4f46e5; padding: 8px 14px; border-radius: 20px; font-size: 12px; }
        section { margin-bottom: 50px; }
        .section-title { font-size: 20px; font-weight: 700; color: #1f2937; margin-bottom: 30px; text-align: center; border-bottom: 2px solid #6366f1; padding-bottom: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="name">{$this->esc($this->portfolio['name'])}</div>
            <div class="title">{$this->esc($this->portfolio['title'])}</div>
            <div class="contact">
                {$this->renderContactsTimeline()}
            </div>
        </header>
        
        {$this->renderSectionTimeline('Summary', 'summary')}
        {$this->renderSkillsSectionTimeline()}
        {$this->renderExperienceSectionTimeline()}
        {$this->renderProjectsSectionTimeline()}
        {$this->renderCertificationsSectionTimeline()}
        {$this->renderAchievementsSectionTimeline()}
        {$this->renderLanguagesSectionTimeline()}
        {$this->renderInterestsSectionTimeline()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 08: Modern Card Blocks
    private function renderPortfolio08() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #e8eef5 100%); color: #1f2937; line-height: 1.6; }
        .container { max-width: 1000px; margin: 0 auto; padding: 40px 20px; }
        header { background: white; padding: 40px; border-radius: 16px; margin-bottom: 40px; box-shadow: 0 4px 6px rgba(0,0,0,0.07); }
        .name { font-size: 42px; font-weight: 800; margin-bottom: 8px; }
        .title { font-size: 18px; color: #6b7280; margin-bottom: 20px; }
        .contact { display: flex; gap: 20px; flex-wrap: wrap; font-size: 13px; }
        .contact a { color: #2dd4bf; text-decoration: none; font-weight: 600; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; }
        .card { background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.07); border-top: 4px solid #2dd4bf; }
        .card-title { font-size: 16px; font-weight: 700; color: #1f2937; margin-bottom: 12px; }
        .card-subtitle { font-size: 13px; color: #6b7280; }
        .card-item { margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb; }
        .card-item:last-child { border-bottom: none; margin-bottom: 0; }
        .skills { display: flex; flex-wrap: wrap; gap: 8px; }
        .skill-tag { background: #f0fdfa; color: #0d9488; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="name">{$this->esc($this->portfolio['name'])}</div>
            <div class="title">{$this->esc($this->portfolio['title'])}</div>
            <div class="contact">
                {$this->renderContactsCards()}
            </div>
        </header>
        
        <div class="grid">
            {$this->renderCardsSection()}
        </div>

        {$this->renderExperienceSection()}
        {$this->renderProjectsSection()}
        {$this->renderCertificationsSection()}
        {$this->renderAchievementsSection()}
        {$this->renderLanguagesSection()}
        {$this->renderInterestsSection()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 09: Classic Resume Portfolio
    private function renderPortfolio09() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Times New Roman', Times, serif; background: white; color: #1f2937; line-height: 1.7; }
        .container { max-width: 850px; margin: 0 auto; padding: 40px; border: 1px solid #d1d5db; }
        header { text-align: center; border-bottom: 3px solid #1f2937; padding-bottom: 20px; margin-bottom: 25px; }
        .name { font-size: 32px; font-weight: bold; }
        .title { font-size: 14px; margin-top: 4px; }
        .contact { font-size: 12px; margin-top: 8px; }
        .contact a { color: #1f2937; text-decoration: none; }
        section { margin-bottom: 25px; }
        .section-title { font-size: 14px; font-weight: bold; text-transform: uppercase; border-bottom: 1px solid #1f2937; margin-bottom: 10px; padding-bottom: 4px; letter-spacing: 1px; }
        .item { margin-bottom: 12px; }
        .item-title { font-weight: bold; font-size: 13px; }
        .item-meta { font-size: 12px; font-style: italic; }
        .skills { font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="name">{$this->esc($this->portfolio['name'])}</div>
            <div class="title">{$this->esc($this->portfolio['title'])}</div>
            <div class="contact">
                {$this->renderContactsClassic()}
            </div>
        </header>
        
        {$this->renderSectionClassic('Professional Summary', 'summary')}
        {$this->renderSkillsSectionClassic()}
        {$this->renderExperienceSectionClassic()}
        {$this->renderProjectsSectionClassic()}
        {$this->renderCertificationsSectionClassic()}
        {$this->renderAchievementsSectionClassic()}
        {$this->renderLanguagesSectionClassic()}
        {$this->renderInterestsSectionClassic()}
    </div>
</body>
</html>
HTML;
    }
    
    // Portfolio 10: Portfolio + Blog Preview Cards
    private function renderPortfolio10() {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$this->esc($this->portfolio['name'])} - Portfolio</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: linear-gradient(135deg, #fff9e6 0%, #fff 100%); color: #1a1a1a; line-height: 1.6; }
        .container { max-width: 1000px; margin: 0 auto; padding: 60px 20px; }
        header { text-align: center; margin-bottom: 60px; }
        .name { font-size: 48px; font-weight: 800; margin-bottom: 8px; }
        .title { font-size: 20px; color: #f59e0b; margin-bottom: 20px; }
        .contact { display: flex; gap: 25px; justify-content: center; flex-wrap: wrap; font-size: 14px; }
        .contact a { color: #f59e0b; text-decoration: none; font-weight: 600; }
        .section { margin-bottom: 60px; }
        .section-title { font-size: 24px; font-weight: 700; color: #1a1a1a; margin-bottom: 25px; border-left: 4px solid #f59e0b; padding-left: 15px; }
        .card-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 24px; margin-bottom: 30px; }
        .card { background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border: 1px solid #ffe4b5; }
        .card-title { font-weight: 700; font-size: 16px; color: #1a1a1a; margin-bottom: 8px; }
        .card-meta { font-size: 12px; color: #f59e0b; }
        .card-content { font-size: 13px; line-height: 1.7; margin-top: 12px; color: #666; }
        .skills { display: flex; flex-wrap: wrap; gap: 10px; }
        .skill-tag { background: #fff8e1; border: 1px solid #f59e0b; color: #f59e0b; padding: 8px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="name">{$this->esc($this->portfolio['name'])}</div>
            <div class="title">{$this->esc($this->portfolio['title'])}</div>
            <div class="contact">
                {$this->renderContactsBlog()}
            </div>
        </header>
        
        {$this->renderSectionBlog('About Me', 'summary')}
        {$this->renderSkillsSectionBlog()}
        {$this->renderExperienceSectionBlog()}
        {$this->renderProjectsSectionBlog()}
        {$this->renderCertificationsSectionBlog()}
        {$this->renderAchievementsSectionBlog()}
        {$this->renderLanguagesSectionBlog()}
        {$this->renderInterestsSectionBlog()}
    </div>
</body>
</html>
HTML;
    }

    private function animationAssets() {
        return <<<HTML
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <style>
        .profile-photo { width: 130px; height: 130px; border-radius: 50%; overflow: hidden; object-fit: cover; border: 3px solid rgba(255,255,255,0.6); box-shadow: 0 10px 30px rgba(0,0,0,0.15); margin-bottom: 16px; background: linear-gradient(145deg, rgba(255,255,255,0.08), rgba(0,0,0,0.06)); }
        .profile-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    </style>
HTML;
    }

    private function animationBootScript() {
        return <<<HTML
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        if (window.AOS) {
          AOS.init({ once: true, duration: 900, easing: 'ease-out-cubic' });
        }
        if (window.gsap) {
          gsap.from('.hero-title', { y: -50, opacity: 0, duration: 1.1, ease: 'bounce' });
        }
      });
    </script>
HTML;
    }

    private function renderProfileImage() {
        $src = !empty($this->portfolio['profile_image'])
            ? $this->portfolio['profile_image']
            : 'https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=300&q=80';
        $escaped = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
        return '<img src="' . $escaped . '" alt="Profile" class="profile-image">';
    }

    private function renderProfileImageBlock() {
        $src = !empty($this->portfolio['profile_image'])
            ? $this->portfolio['profile_image']
            : 'https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=300&q=80';
        $escaped = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
        return '<div class="profile-photo" data-aos="fade-down" data-aos-duration="800"><img src="' . $escaped . '" alt="Profile photo"></div>';
    }
    
    // Helper methods for rendering sections
    private function renderContacts() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<a href="mailto:' . $this->esc($this->portfolio['email']) . '">' . $this->esc($this->portfolio['email']) . '</a>';
        if (!empty($this->portfolio['phone'])) $html .= '<span>' . $this->esc($this->portfolio['phone']) . '</span>';
        if (!empty($this->portfolio['github'])) $html .= '<a href="https://' . $this->esc($this->portfolio['github']) . '">GitHub</a>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<a href="https://' . $this->esc($this->portfolio['linkedin']) . '">LinkedIn</a>';
        return $html;
    }
    
    private function renderContactsGlass() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<div class="contact-item"><i>✉</i> <a href="mailto:' . $this->esc($this->portfolio['email']) . '">' . $this->esc($this->portfolio['email']) . '</a></div>';
        if (!empty($this->portfolio['phone'])) $html .= '<div class="contact-item"><i>📞</i> ' . $this->esc($this->portfolio['phone']) . '</div>';
        if (!empty($this->portfolio['github'])) $html .= '<div class="contact-item"><i>⚙</i> <a href="https://' . $this->esc($this->portfolio['github']) . '">GitHub</a></div>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<div class="contact-item"><i>💼</i> <a href="https://' . $this->esc($this->portfolio['linkedin']) . '">LinkedIn</a></div>';
        return $html;
    }
    
    private function renderContactsNeon() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<div>[ ' . $this->esc($this->portfolio['email']) . ' ]</div>';
        if (!empty($this->portfolio['phone'])) $html .= '<div>[ ' . $this->esc($this->portfolio['phone']) . ' ]</div>';
        if (!empty($this->portfolio['github'])) $html .= '<div>[ <a href="https://' . $this->esc($this->portfolio['github']) . '">github</a> ]</div>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<div>[ <a href="https://' . $this->esc($this->portfolio['linkedin']) . '">linkedin</a> ]</div>';
        return $html;
    }
    
    private function renderContactsCorporate() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<a href="mailto:' . $this->esc($this->portfolio['email']) . '">' . $this->esc($this->portfolio['email']) . '</a>';
        if (!empty($this->portfolio['phone'])) $html .= '<span>' . $this->esc($this->portfolio['phone']) . '</span>';
        if (!empty($this->portfolio['github'])) $html .= '<a href="https://' . $this->esc($this->portfolio['github']) . '">GitHub</a>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<a href="https://' . $this->esc($this->portfolio['linkedin']) . '">LinkedIn</a>';
        return $html;
    }
    
    private function renderContactsTerminal() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<div>> email: ' . $this->esc($this->portfolio['email']) . '</div>';
        if (!empty($this->portfolio['phone'])) $html .= '<div>> phone: ' . $this->esc($this->portfolio['phone']) . '</div>';
        if (!empty($this->portfolio['github'])) $html .= '<div>> github: <a href="https://' . $this->esc($this->portfolio['github']) . '">' . $this->esc($this->portfolio['github']) . '</a></div>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<div>> linkedin: <a href="https://' . $this->esc($this->portfolio['linkedin']) . '">' . $this->esc($this->portfolio['linkedin']) . '</a></div>';
        return $html;
    }
    
    private function renderContactsPhoto() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<a href="mailto:' . $this->esc($this->portfolio['email']) . '">' . $this->esc($this->portfolio['email']) . '</a>';
        if (!empty($this->portfolio['phone'])) $html .= '<span>' . $this->esc($this->portfolio['phone']) . '</span>';
        if (!empty($this->portfolio['github'])) $html .= '<a href="https://' . $this->esc($this->portfolio['github']) . '">GitHub</a>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<a href="https://' . $this->esc($this->portfolio['linkedin']) . '">LinkedIn</a>';
        return $html;
    }
    
    private function renderContactsTimeline() {
        $html = '<div style="display: flex; gap: 15px; flex-wrap: wrap; font-size: 13px;">';
        if (!empty($this->portfolio['email'])) $html .= '<a href="mailto:' . $this->esc($this->portfolio['email']) . '" style="color: #6366f1;">' . $this->esc($this->portfolio['email']) . '</a>';
        if (!empty($this->portfolio['phone'])) $html .= '<span>' . $this->esc($this->portfolio['phone']) . '</span>';
        if (!empty($this->portfolio['github'])) $html .= '<a href="https://' . $this->esc($this->portfolio['github']) . '" style="color: #6366f1;">GitHub</a>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<a href="https://' . $this->esc($this->portfolio['linkedin']) . '" style="color: #6366f1;">LinkedIn</a>';
        $html .= '</div>';
        return $html;
    }
    
    private function renderContactsCards() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<a href="mailto:' . $this->esc($this->portfolio['email']) . '">' . $this->esc($this->portfolio['email']) . '</a>';
        if (!empty($this->portfolio['phone'])) $html .= '<span>' . $this->esc($this->portfolio['phone']) . '</span>';
        if (!empty($this->portfolio['github'])) $html .= '<a href="https://' . $this->esc($this->portfolio['github']) . '">GitHub</a>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<a href="https://' . $this->esc($this->portfolio['linkedin']) . '">LinkedIn</a>';
        return $html;
    }
    
    private function renderContactsClassic() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<span>' . $this->esc($this->portfolio['email']) . '</span> | ';
        if (!empty($this->portfolio['phone'])) $html .= '<span>' . $this->esc($this->portfolio['phone']) . '</span> | ';
        if (!empty($this->portfolio['github'])) $html .= '<a href="https://' . $this->esc($this->portfolio['github']) . '">GitHub</a> | ';
        if (!empty($this->portfolio['linkedin'])) $html .= '<a href="https://' . $this->esc($this->portfolio['linkedin']) . '">LinkedIn</a>';
        // Remove trailing pipes
        return rtrim($html, ' | ');
    }
    
    private function renderContactsBlog() {
        $html = '';
        if (!empty($this->portfolio['email'])) $html .= '<a href="mailto:' . $this->esc($this->portfolio['email']) . '">' . $this->esc($this->portfolio['email']) . '</a>';
        if (!empty($this->portfolio['phone'])) $html .= '<span>' . $this->esc($this->portfolio['phone']) . '</span>';
        if (!empty($this->portfolio['github'])) $html .= '<a href="https://' . $this->esc($this->portfolio['github']) . '">GitHub</a>';
        if (!empty($this->portfolio['linkedin'])) $html .= '<a href="https://' . $this->esc($this->portfolio['linkedin']) . '">LinkedIn</a>';
        return $html;
    }
    
    // Render summary section for different themes
    private function renderSection($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div class="summary">' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionGlass($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div style="font-size: 14px; line-height: 1.8;">' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionNeon($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div style="font-size: 13px;">' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionCorporate($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div style="font-size: 14px; line-height: 1.8;">' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionTerminal($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">$ ' . strtolower(str_replace(' ', '_', $title)) . '</div><div>' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionPhoto($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div style="font-size: 15px; line-height: 1.8;">' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionTimeline($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div style="font-size: 14px; line-height: 1.8;">' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionClassic($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div>' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></section>';
    }
    
    private function renderSectionBlog($title, $field) {
        if (empty($this->portfolio[$field])) return '';
        return '<div class="section" data-aos="fade-up" data-aos-duration="900"><div class="section-title">' . $title . '</div><div style="font-size: 15px; line-height: 1.8;">' . nl2br(htmlspecialchars($this->portfolio[$field])) . '</div></div>';
    }
    
    // Skills section renderers
    private function renderSkillsSection() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Skills</div><div class="skills">';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }
    
    private function renderSkillsSectionGlass() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Skills</div><div class="skills">';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }
    
    private function renderSkillsSectionNeon() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">[ SKILLS ]</div><div class="skills">';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }
    
    private function renderSkillsSectionCorporate() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Skills</div><div class="skills">';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }
    
    private function renderSkillsSectionTerminal() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<section><div class="section-title">$ skills</div>';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div>> ' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</section>';
        return $html;
    }
    
    private function renderSkillsSectionPhoto() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Skills</div><div class="skills">';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }
    
    private function renderSkillsSectionTimeline() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Skills</div><div class="skills">';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</div></section>';
        return $html;
    }
    
    private function renderSkillsSectionClassic() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = $this->portfolio['skills'];
        return '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Skills</div><div class="skills">' . htmlspecialchars($skills) . '</div></section>';
    }
    
    private function renderSkillsSectionBlog() {
        if (empty($this->portfolio['skills'])) return '';
        $skills = array_map('trim', explode(',', $this->portfolio['skills']));
        $html = '<div class="section" data-aos="fade-up" data-aos-duration="900"><div class="section-title">Skills</div><div class="skills">';
        foreach ($skills as $skill) {
            if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
        }
        $html .= '</div></div>';
        return $html;
    }
    
    // Experience section renderers
    private function renderExperienceSection() {
        $items = $this->getItems('experience');
        if (empty($items)) return '';
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Experience</div>';
        foreach ($items as $exp) {
            $html .= '<div class="item">';
            $html .= '<div class="item-title">' . $this->esc($exp['position'] ?? '') . ' @ ' . $this->esc($exp['company'] ?? '') . '</div>';
            if (!empty($exp['duration'])) $html .= '<div class="item-meta">' . $this->esc($exp['duration']) . '</div>';
            if (!empty($exp['description'])) $html .= '<div class="item-desc">' . nl2br($this->esc($exp['description'])) . '</div>';
            $html .= '</div>';
        }
        $html .= '</section>';
        return $html;
    }

    private function renderExperienceSectionGlass() { return $this->renderExperienceSection(); }
    private function renderExperienceSectionNeon() { return $this->renderExperienceSection(); }
    private function renderExperienceSectionCorporate() { return $this->renderExperienceSection(); }
    private function renderExperienceSectionTerminal() { return $this->renderExperienceSection(); }
    private function renderExperienceSectionPhoto() { return $this->renderExperienceSection(); }
    private function renderExperienceSectionTimeline() { return $this->renderExperienceSection(); }
    private function renderExperienceSectionClassic() { return $this->renderExperienceSection(); }
    private function renderExperienceSectionBlog() { return $this->renderExperienceSection(); }
    
    // Projects section renderers
    private function renderProjectsSection() {
        $items = $this->getItems('projects');
        if (empty($items)) return '';
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Projects</div>';
        foreach ($items as $proj) {
            $html .= '<div class="item">';
            $html .= '<div class="item-title">' . $this->esc($proj['title'] ?? '') . '</div>';
            if (!empty($proj['description'])) $html .= '<div class="item-desc">' . nl2br($this->esc($proj['description'])) . '</div>';
            if (!empty($proj['link'])) $html .= '<div class="item-meta"><a href="' . $this->esc($proj['link']) . '" target="_blank">' . $this->esc($proj['link']) . '</a></div>';
            $html .= '</div>';
        }
        $html .= '</section>';
        return $html;
    }

    private function renderProjectsSectionGlass() { return $this->renderProjectsSection(); }
    private function renderProjectsSectionNeon() { return $this->renderProjectsSection(); }
    private function renderProjectsSectionCorporate() { return $this->renderProjectsSection(); }
    private function renderProjectsSectionTerminal() { return $this->renderProjectsSection(); }
    private function renderProjectsSectionPhoto() { return $this->renderProjectsSection(); }
    private function renderProjectsSectionTimeline() { return $this->renderProjectsSection(); }
    private function renderProjectsSectionClassic() { return $this->renderProjectsSection(); }
    private function renderProjectsSectionBlog() { return $this->renderProjectsSection(); }
    
    // Certifications section renderers
    private function renderCertificationsSection() {
        $items = $this->getItems('certifications');
        if (empty($items)) return '';
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Certifications</div>';
        foreach ($items as $cert) {
            $html .= '<div class="item">';
            $html .= '<div class="item-title">' . $this->esc($cert['name'] ?? '') . '</div>';
            $meta = [];
            if (!empty($cert['issuer'])) $meta[] = $this->esc($cert['issuer']);
            if (!empty($cert['date'])) $meta[] = $this->esc($cert['date']);
            if (!empty($meta)) $html .= '<div class="item-meta">' . implode(' • ', $meta) . '</div>';
            $html .= '</div>';
        }
        $html .= '</section>';
        return $html;
    }

    private function renderCertificationsSectionGlass() { return $this->renderCertificationsSection(); }
    private function renderCertificationsSectionNeon() { return $this->renderCertificationsSection(); }
    private function renderCertificationsSectionCorporate() { return $this->renderCertificationsSection(); }
    private function renderCertificationsSectionTerminal() { return $this->renderCertificationsSection(); }
    private function renderCertificationsSectionPhoto() { return $this->renderCertificationsSection(); }
    private function renderCertificationsSectionTimeline() { return $this->renderCertificationsSection(); }
    private function renderCertificationsSectionClassic() { return $this->renderCertificationsSection(); }
    private function renderCertificationsSectionBlog() { return $this->renderCertificationsSection(); }

    // Achievements
    private function renderAchievementsSection() {
        $items = $this->getItems('achievements');
        if (empty($items)) return '';
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Achievements</div>';
        foreach ($items as $ach) {
            $html .= '<div class="item">';
            $html .= '<div class="item-title">' . $this->esc($ach['title'] ?? '') . '</div>';
            if (!empty($ach['description'])) $html .= '<div class="item-desc">' . nl2br($this->esc($ach['description'])) . '</div>';
            $html .= '</div>';
        }
        $html .= '</section>';
        return $html;
    }
    private function renderAchievementsSectionGlass() { return $this->renderAchievementsSection(); }
    private function renderAchievementsSectionNeon() { return $this->renderAchievementsSection(); }
    private function renderAchievementsSectionCorporate() { return $this->renderAchievementsSection(); }
    private function renderAchievementsSectionTerminal() { return $this->renderAchievementsSection(); }
    private function renderAchievementsSectionPhoto() { return $this->renderAchievementsSection(); }
    private function renderAchievementsSectionTimeline() { return $this->renderAchievementsSection(); }
    private function renderAchievementsSectionClassic() { return $this->renderAchievementsSection(); }
    private function renderAchievementsSectionBlog() { return $this->renderAchievementsSection(); }

    // Languages
    private function renderLanguagesSection() {
        $items = $this->getItems('languages');
        if (empty($items)) return '';
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Languages</div><div class="skills">';
        foreach ($items as $lang) {
            $label = trim(($lang['name'] ?? '') . ' ' . (!empty($lang['level']) ? '(' . $lang['level'] . ')' : ''));
            if ($label !== '') {
                $html .= '<div class="skill-tag">' . $this->esc($label) . '</div>';
            }
        }
        $html .= '</div></section>';
        return $html;
    }
    private function renderLanguagesSectionGlass() { return $this->renderLanguagesSection(); }
    private function renderLanguagesSectionNeon() { return $this->renderLanguagesSection(); }
    private function renderLanguagesSectionCorporate() { return $this->renderLanguagesSection(); }
    private function renderLanguagesSectionTerminal() { return $this->renderLanguagesSection(); }
    private function renderLanguagesSectionPhoto() { return $this->renderLanguagesSection(); }
    private function renderLanguagesSectionTimeline() { return $this->renderLanguagesSection(); }
    private function renderLanguagesSectionClassic() { return $this->renderLanguagesSection(); }
    private function renderLanguagesSectionBlog() { return $this->renderLanguagesSection(); }

    // Interests
    private function renderInterestsSection() {
        $items = $this->getItems('interests');
        if (empty($items)) return '';
        $html = '<section data-aos="fade-up" data-aos-duration="900"><div class="section-title">Interests</div><div class="skills">';
        foreach ($items as $interest) {
            if (!empty($interest['name'])) {
                $html .= '<div class="skill-tag">' . $this->esc($interest['name']) . '</div>';
            }
        }
        $html .= '</div></section>';
        return $html;
    }
    private function renderInterestsSectionGlass() { return $this->renderInterestsSection(); }
    private function renderInterestsSectionNeon() { return $this->renderInterestsSection(); }
    private function renderInterestsSectionCorporate() { return $this->renderInterestsSection(); }
    private function renderInterestsSectionTerminal() { return $this->renderInterestsSection(); }
    private function renderInterestsSectionPhoto() { return $this->renderInterestsSection(); }
    private function renderInterestsSectionTimeline() { return $this->renderInterestsSection(); }
    private function renderInterestsSectionClassic() { return $this->renderInterestsSection(); }
    private function renderInterestsSectionBlog() { return $this->renderInterestsSection(); }
    
    // Cards section for portfolio 08
    private function renderCardsSection() {
        $html = '';
        if (!empty($this->portfolio['summary'])) {
            $html .= '<div class="card"><div class="card-title">Summary</div><div class="card-content">' . htmlspecialchars(substr($this->portfolio['summary'], 0, 150)) . '...</div></div>';
        }
        if (!empty($this->portfolio['skills'])) {
            $html .= '<div class="card"><div class="card-title">Top Skills</div><div class="skills" style="margin-top: 12px;">';
            $skills = array_slice(array_map('trim', explode(',', $this->portfolio['skills'])), 0, 3);
            foreach ($skills as $skill) {
                if (!empty($skill)) $html .= '<div class="skill-tag">' . htmlspecialchars($skill) . '</div>';
            }
            $html .= '</div></div>';
        }
        $html .= '<div class="card"><div class="card-title">Experience</div><div class="card-meta">Add your work experience</div></div>';
        $html .= '<div class="card"><div class="card-title">Projects</div><div class="card-meta">Showcase your work</div></div>';
        $html .= '<div class="card"><div class="card-title">Certifications</div><div class="card-meta">Professional credentials</div></div>';
        return $html;
    }

    private function getItems($key) {
        if (!isset($this->portfolio[$key])) return [];
        $raw = $this->portfolio[$key];
        if (is_array($raw)) return $raw;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }
    
    private function esc($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

// Handle requests
$template = $_POST['template'] ?? 'portfolio01';
$portfolio = $_POST['portfolio'] ?? [];

$renderer = new PortfolioTemplateRenderer($template, $portfolio);
echo $renderer->render();
