<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';
require_login();

// Portfolio gallery with 10 themes
$portfolio_themes = [
    [
        'id' => 'portfolio01',
        'name' => 'Minimal White',
        'description' => 'Clean, minimal portfolio with white background',
        'color' => '#ffffff',
        'accent' => '#000000',
        'sample' => [
            'name' => 'Avery Davis',
            'title' => 'Software Engineer',
            'location' => 'San Francisco, CA',
            'skills' => ['React', 'PHP', 'AWS', 'SQL', 'Node.js'],
            'social' => ['github', 'linkedin', 'twitter']
        ]
    ],
    [
        'id' => 'portfolio02',
        'name' => 'Black Glass Theme',
        'description' => 'Dark elegant design with glass morphism',
        'color' => '#1a1a1a',
        'accent' => '#00d4ff',
        'sample' => [
            'name' => 'Jordan Chen',
            'title' => 'Full Stack Developer',
            'location' => 'New York, NY',
            'skills' => ['JavaScript', 'Python', 'Docker', 'MongoDB', 'React'],
            'social' => ['github', 'linkedin', 'portfolio']
        ]
    ],
    [
        'id' => 'portfolio03',
        'name' => 'Gradient Neon',
        'description' => 'Vibrant gradient with neon accents',
        'color' => '#0f0f1e',
        'accent' => '#ff006e',
        'sample' => [
            'name' => 'Sam Rodriguez',
            'title' => 'Creative Developer',
            'location' => 'Los Angeles, CA',
            'skills' => ['Vue.js', 'TypeScript', 'WebGL', 'CSS', 'Animation'],
            'social' => ['dribbble', 'github', 'linkedin']
        ]
    ],
    [
        'id' => 'portfolio04',
        'name' => 'Corporate Blue',
        'description' => 'Professional corporate design',
        'color' => '#f5f7fa',
        'accent' => '#003366',
        'sample' => [
            'name' => 'Morgan Taylor',
            'title' => 'Business Analyst',
            'location' => 'Boston, MA',
            'skills' => ['Data Analysis', 'SQL', 'Tableau', 'Excel', 'Python'],
            'social' => ['linkedin', 'email', 'phone']
        ]
    ],
    [
        'id' => 'portfolio05',
        'name' => 'Tech Terminal Green',
        'description' => 'Hacker terminal inspired design',
        'color' => '#0d0d0d',
        'accent' => '#00ff00',
        'sample' => [
            'name' => 'Casey Kim',
            'title' => 'DevOps Engineer',
            'location' => 'Seattle, WA',
            'skills' => ['Kubernetes', 'Linux', 'Terraform', 'CI/CD', 'Python'],
            'social' => ['github', 'stackoverflow', 'linkedin']
        ]
    ],
    [
        'id' => 'portfolio06',
        'name' => 'Photo Header Style',
        'description' => 'Portfolio with prominent header image',
        'color' => '#ffffff',
        'accent' => '#e63946',
        'sample' => [
            'name' => 'Alex Thompson',
            'title' => 'UI/UX Designer',
            'location' => 'Austin, TX',
            'skills' => ['Figma', 'Adobe XD', 'Prototyping', 'User Research', 'UI Design'],
            'social' => ['dribbble', 'behance', 'linkedin']
        ]
    ],
    [
        'id' => 'portfolio07',
        'name' => 'Timeline Vertical Layout',
        'description' => 'Experience timeline based design',
        'color' => '#fafafa',
        'accent' => '#6366f1',
        'sample' => [
            'name' => 'Riley Martinez',
            'title' => 'Project Manager',
            'location' => 'Denver, CO',
            'skills' => ['Project Management', 'Agile', 'Leadership', 'Communication', 'Strategy'],
            'social' => ['linkedin', 'email', 'phone']
        ]
    ],
    [
        'id' => 'portfolio08',
        'name' => 'Modern Card Blocks',
        'description' => 'Contemporary card-based layout',
        'color' => '#ffffff',
        'accent' => '#2dd4bf',
        'sample' => [
            'name' => 'Blake Wilson',
            'title' => 'Data Scientist',
            'location' => 'Chicago, IL',
            'skills' => ['Machine Learning', 'Python', 'TensorFlow', 'SQL', 'Statistics'],
            'social' => ['github', 'kaggle', 'linkedin']
        ]
    ],
    [
        'id' => 'portfolio09',
        'name' => 'Classic Resume Portfolio',
        'description' => 'Traditional resume-inspired layout',
        'color' => '#f9fafb',
        'accent' => '#1f2937',
        'sample' => [
            'name' => 'Jordan Brooks',
            'title' => 'Marketing Director',
            'location' => 'Miami, FL',
            'skills' => ['Marketing Strategy', 'Content', 'Analytics', 'Social Media', 'Branding'],
            'social' => ['linkedin', 'twitter', 'email']
        ]
    ],
    [
        'id' => 'portfolio10',
        'name' => 'Portfolio + Blog Preview',
        'description' => 'Portfolio with integrated blog section',
        'color' => '#ffffff',
        'accent' => '#f59e0b',
        'sample' => [
            'name' => 'Taylor Johnson',
            'title' => 'Technical Writer',
            'location' => 'Portland, OR',
            'skills' => ['Technical Writing', 'Documentation', 'Blogging', 'SEO', 'Content'],
            'social' => ['medium', 'github', 'twitter']
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio Templates Gallery — Resume Builder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-primary: #F8FAFF;
            --bg-secondary: #FFFFFF;
            --text-primary: #111827;
            --text-secondary: #6B7280;
            --border: #E5E7EB;
        }
        html[data-theme="dark"] {
            --bg-primary: #1A1F35;
            --bg-secondary: #262E45;
            --text-primary: #E8EDF7;
            --text-secondary: #B8C5D6;
            --border: #3D4556;
        }
        /* Force light mode for this page */
        body {
            --bg-primary: #F8FAFF !important;
            --bg-secondary: #FFFFFF !important;
            --text-primary: #111827 !important;
            --text-secondary: #6B7280 !important;
            --border: #E5E7EB !important;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: var(--bg-primary); color: var(--text-primary); font-family: 'Inter', sans-serif; transition: background-color 0.3s ease, color 0.3s ease; }
        
        .template-card {
            background: var(--bg-secondary);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.07);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .template-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px rgba(0,0,0,0.15);
            border: 1px solid var(--border);
        }
        
        .preview-section {
            height: 200px;
            overflow: hidden;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            background: linear-gradient(135deg, var(--bg-color) 0%, var(--accent-color) 100%);
        }
        
        .preview-text {
            text-align: center;
            padding: 20px;
            width: 100%;
        }
        
        .preview-text .name {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        
        .preview-text .title {
            font-size: 13px;
            opacity: 0.95;
            margin-bottom: 12px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        
        .preview-text .skills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: center;
            font-size: 11px;
        }
        
        .skill-tag {
            background: rgba(255,255,255,0.2);
            padding: 3px 8px;
            border-radius: 4px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        .card-content {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 6px;
        }
        
        .card-desc {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 12px;
            flex: 1;
        }
        
        .card-footer {
            display: flex;
            gap: 8px;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid var(--border);
        }
        
        .social-icons {
            display: flex;
            gap: 6px;
            flex: 1;
        }
        
        .social-icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: var(--text-secondary);
            transition: all 0.2s;
            border: 1px solid var(--border);
        }
        
        .social-icon:hover {
            background: var(--accent-color);
            color: white;
        }
        
        .use-btn {
            padding: 8px 16px;
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--bg-color) 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }
        
        .use-btn:hover {
            filter: brightness(1.1);
            transform: scale(1.05);
        }
        
        .gallery-header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .gallery-header h1 {
            font-size: 42px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .gallery-header p {
            font-size: 16px;
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 30px;
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .back-btn:hover {
            gap: 12px;
        }
        
        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 28px;
            padding: 0 20px;
        }
    </style>
</head>
<body>
    <div class="min-h-screen py-20 px-4">
        <div class="max-w-7xl mx-auto">
            <a href="<?php echo base_url('dashboard/dashboard.php'); ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            
            <div class="gallery-header">
                <h1>✨ Portfolio Templates</h1>
                <p>Choose from 10 stunning portfolio templates. Each one is customizable with your own information.</p>
            </div>
            
            <div class="grid-container">
                <?php foreach ($portfolio_themes as $theme): ?>
                <div class="template-card" style="--bg-color: <?php echo htmlspecialchars($theme['color']); ?>; --accent-color: <?php echo htmlspecialchars($theme['accent']); ?>;">
                    <div class="preview-section">
                        <div class="preview-text">
                            <div class="name"><?php echo htmlspecialchars($theme['sample']['name']); ?></div>
                            <div class="title"><?php echo htmlspecialchars($theme['sample']['title']); ?></div>
                            <div class="skills">
                                <?php foreach (array_slice($theme['sample']['skills'], 0, 3) as $skill): ?>
                                    <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-content">
                        <div class="card-title"><?php echo htmlspecialchars($theme['name']); ?></div>
                        <div class="card-desc"><?php echo htmlspecialchars($theme['description']); ?></div>
                        
                        <div class="card-footer">
                            <div class="social-icons">
                                <?php foreach ($theme['sample']['social'] as $social): ?>
                                    <div class="social-icon" title="<?php echo htmlspecialchars($social); ?>">
                                        <i class="fab fa-<?php echo htmlspecialchars($social); ?>"></i>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button class="use-btn" onclick="useTemplate('<?php echo htmlspecialchars($theme['id']); ?>')">
                                <i class="fas fa-play"></i> Use Template
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <script>
        function useTemplate(templateId) {
            window.location.href = '<?php echo base_url('portfolio/editor.php'); ?>?template=' + templateId;
        }
    </script>
</body>
</html>
