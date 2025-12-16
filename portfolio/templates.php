<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

// Portfolio templates data
$portfolio_templates = [
    [
        'id' => 1,
        'name' => 'Modern Developer Portfolio',
        'category' => 'Developer',
        'color' => '#3b82f6',
        'icon' => 'fas fa-code',
        'description' => 'Clean and modern portfolio perfect for developers',
        'sample' => [
            'name' => 'Alex Johnson',
            'title' => 'Full Stack Developer',
            'about' => 'Passionate about building scalable web applications with modern tech stack',
            'skills' => ['JavaScript', 'React', 'Node.js', 'Python', 'MongoDB', 'AWS'],
            'email' => 'alex@example.com',
            'github' => 'github.com/alexjohnson'
        ]
    ],
    [
        'id' => 2,
        'name' => 'Photographer Showcase',
        'category' => 'Creative',
        'color' => '#ec4899',
        'icon' => 'fas fa-camera',
        'description' => 'Beautiful gallery-style portfolio for photographers',
        'sample' => [
            'name' => 'Emma Wilson',
            'title' => 'Professional Photographer',
            'about' => 'Capturing moments that tell stories. Specializing in portrait and travel photography.',
            'skills' => ['Portrait Photography', 'Landscape', 'Wedding', 'Post-Processing', 'Adobe Suite'],
            'email' => 'emma@photo.com',
            'instagram' => '@emmawilson'
        ]
    ],
    [
        'id' => 3,
        'name' => 'UI/UX Designer Portfolio',
        'category' => 'Design',
        'color' => '#f59e0b',
        'icon' => 'fas fa-palette',
        'description' => 'Modern design portfolio showcasing UI/UX projects',
        'sample' => [
            'name' => 'Maya Patel',
            'title' => 'UI/UX Designer',
            'about' => 'Creating beautiful and intuitive user experiences. 5+ years of design expertise.',
            'skills' => ['Figma', 'Wireframing', 'Prototyping', 'User Research', 'Visual Design'],
            'email' => 'maya@design.com',
            'portfolio' => 'mayapatel.design'
        ]
    ],
    [
        'id' => 4,
        'name' => 'Content Writer Profile',
        'category' => 'Writer',
        'color' => '#8b5cf6',
        'icon' => 'fas fa-pen',
        'description' => 'Elegant portfolio for writers and content creators',
        'sample' => [
            'name' => 'Sarah Chen',
            'title' => 'Content Strategist & Writer',
            'about' => 'Crafting compelling narratives that drive engagement and conversions.',
            'skills' => ['Copywriting', 'SEO', 'Content Strategy', 'Blogging', 'Technical Writing'],
            'email' => 'sarah@content.com',
            'blog' => 'sarahwrites.blog'
        ]
    ],
    [
        'id' => 5,
        'name' => 'Cybersecurity Specialist Portfolio',
        'category' => 'Tech',
        'color' => '#ef4444',
        'icon' => 'fas fa-shield',
        'description' => 'Professional security portfolio with technical focus',
        'sample' => [
            'name' => 'Marcus Foster',
            'title' => 'Cybersecurity Specialist',
            'about' => 'Securing systems and protecting data. Certified ethical hacker with proven expertise.',
            'skills' => ['Penetration Testing', 'Network Security', 'Incident Response', 'CEH', 'CISSP'],
            'email' => 'marcus@security.com',
            'linkedin' => 'linkedin.com/in/marcusfoster'
        ]
    ],
    [
        'id' => 6,
        'name' => 'Data Scientist Portfolio',
        'category' => 'Data',
        'color' => '#06b6d4',
        'icon' => 'fas fa-chart-bar',
        'description' => 'Analytical portfolio for data professionals',
        'sample' => [
            'name' => 'Dr. Priya Kumar',
            'title' => 'Data Scientist',
            'about' => 'Transforming raw data into actionable insights. PhD in Computer Science.',
            'skills' => ['Python', 'Machine Learning', 'TensorFlow', 'SQL', 'Tableau', 'Statistics'],
            'email' => 'priya@datasci.com',
            'github' => 'github.com/priyakumar'
        ]
    ],
    [
        'id' => 7,
        'name' => 'Marketing Professional Profile',
        'category' => 'Marketing',
        'color' => '#06b6d4',
        'icon' => 'fas fa-megaphone',
        'description' => 'Dynamic portfolio for marketing professionals',
        'sample' => [
            'name' => 'James Mitchell',
            'title' => 'Marketing Director',
            'about' => 'Driving growth through strategic marketing and brand development.',
            'skills' => ['Digital Marketing', 'Social Media', 'Analytics', 'Brand Strategy', 'SEO/SEM'],
            'email' => 'james@marketing.com',
            'linkedin' => 'linkedin.com/in/jamesmitchell'
        ]
    ],
    [
        'id' => 8,
        'name' => 'Student Portfolio',
        'category' => 'Education',
        'color' => '#10b981',
        'icon' => 'fas fa-graduation-cap',
        'description' => 'Perfect for students showcasing projects and achievements',
        'sample' => [
            'name' => 'Alex Rodriguez',
            'title' => 'Computer Science Student',
            'about' => 'Final year student showcasing academic projects and internship experience.',
            'skills' => ['Java', 'C++', 'Web Development', 'Database Design', 'Team Leadership'],
            'email' => 'alex.rodriguez@uni.edu',
            'github' => 'github.com/alexrodriguez'
        ]
    ],
    [
        'id' => 9,
        'name' => 'Startup Founder Profile',
        'category' => 'Entrepreneur',
        'color' => '#f97316',
        'icon' => 'fas fa-rocket',
        'description' => 'Bold portfolio for founders and entrepreneurs',
        'sample' => [
            'name' => 'Isabella Torres',
            'title' => 'Founder & CEO',
            'about' => 'Building innovative solutions. 2 successful exits. Passionate about tech and impact.',
            'skills' => ['Business Strategy', 'Product Development', 'Fundraising', 'Leadership', 'Innovation'],
            'email' => 'isabella@startup.com',
            'website' => 'isabella.ventures'
        ]
    ],
    [
        'id' => 10,
        'name' => 'Trainer / Influencer Portfolio',
        'category' => 'Education',
        'color' => '#06b6d4',
        'icon' => 'fas fa-star',
        'description' => 'Engaging portfolio for trainers and influencers',
        'sample' => [
            'name' => 'Chris Anderson',
            'title' => 'Fitness Coach & Influencer',
            'about' => 'Transforming lives through fitness and wellness. Certified trainer and lifestyle coach.',
            'skills' => ['Fitness Training', 'Nutrition Planning', 'Social Media', 'Content Creation', 'Coaching'],
            'email' => 'chris@fitness.com',
            'instagram' => '@chrisanderson'
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio Templates — Resume Builder</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .header h1 {
            font-size: 2.5em;
            color: #1f2937;
            margin-bottom: 10px;
            font-family: 'Poppins', sans-serif;
        }
        
        .header p {
            font-size: 1.1em;
            color: #6b7280;
        }
        
        .templates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .template-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .template-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
        }
        
        .template-preview {
            position: relative;
            height: 280px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 30px;
            text-align: center;
            color: white;
        }
        
        .template-preview::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 0;
        }
        
        .preview-content {
            position: relative;
            z-index: 1;
        }
        
        .preview-icon {
            font-size: 3.5em;
            margin-bottom: 15px;
            opacity: 0.9;
        }
        
        .preview-name {
            font-size: 1.3em;
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .preview-title {
            font-size: 0.95em;
            opacity: 0.95;
            margin-bottom: 20px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
        }
        
        .preview-skills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            margin-top: 15px;
        }
        
        .skill-badge {
            background: rgba(255, 255, 255, 0.3);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75em;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        
        .template-info {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .template-name {
            font-size: 1.2em;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 5px;
        }
        
        .template-category {
            display: inline-block;
            font-size: 0.8em;
            background: #f3f4f6;
            color: #6b7280;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 12px;
            width: fit-content;
        }
        
        .template-description {
            font-size: 0.95em;
            color: #6b7280;
            margin-bottom: 20px;
            flex: 1;
        }
        
        .template-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-use-template {
            flex: 1;
            padding: 10px 16px;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95em;
        }
        
        .btn-use-template:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        .btn-preview {
            padding: 10px 16px;
            background: white;
            color: #3b82f6;
            border: 2px solid #3b82f6;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95em;
        }
        
        .btn-preview:hover {
            background: #f0f4ff;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: white;
            color: #3b82f6;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            margin-bottom: 30px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        
        .back-button:hover {
            background: #f3f4f6;
        }
        
        @media (max-width: 768px) {
            .templates-grid {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 1.8em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <button class="back-button" onclick="history.back()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
        
        <div class="header">
            <h1>Portfolio Templates</h1>
            <p>Choose from 10 professionally designed portfolio templates</p>
        </div>
        
        <div class="templates-grid">
            <?php foreach ($portfolio_templates as $template): 
                $sample = $template['sample'];
                $color = $template['color'];
            ?>
            <div class="template-card">
                <div class="template-preview" style="background: linear-gradient(135deg, <?php echo $color; ?> 0%, <?php echo adjustBrightness($color, -20); ?> 100%);">
                    <div class="preview-content">
                        <div class="preview-icon">
                            <i class="<?php echo $template['icon']; ?>"></i>
                        </div>
                        <div class="preview-name"><?php echo htmlspecialchars($sample['name']); ?></div>
                        <div class="preview-title"><?php echo htmlspecialchars($sample['title']); ?></div>
                        <div class="preview-skills">
                            <?php 
                            $skills = array_slice($sample['skills'], 0, 3);
                            foreach ($skills as $skill): 
                            ?>
                            <span class="skill-badge"><?php echo htmlspecialchars($skill); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="template-info">
                    <div class="template-name"><?php echo htmlspecialchars($template['name']); ?></div>
                    <span class="template-category"><?php echo htmlspecialchars($template['category']); ?></span>
                    <p class="template-description"><?php echo htmlspecialchars($template['description']); ?></p>
                    
                    <div class="template-actions">
                        <button class="btn-use-template" onclick="useTemplate(<?php echo $template['id']; ?>)">
                            <i class="fas fa-arrow-right"></i> Use Template
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <script>
        function useTemplate(templateId) {
            window.location.href = `<?php echo base_url('portfolio/create.php'); ?>?template_id=${templateId}`;
        }
    </script>
</body>
</html>

<?php
function adjustBrightness($color, $percent) {
    $color = ltrim($color, '#');
    $r = hexdec(substr($color, 0, 2));
    $g = hexdec(substr($color, 2, 2));
    $b = hexdec(substr($color, 4, 2));
    
    $r = intval($r * (1 + $percent / 100));
    $g = intval($g * (1 + $percent / 100));
    $b = intval($b * (1 + $percent / 100));
    
    $r = max(0, min(255, $r));
    $g = max(0, min(255, $g));
    $b = max(0, min(255, $b));
    
    return '#' . dechex($r) . dechex($g) . dechex($b);
}
?>
