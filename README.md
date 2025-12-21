# 🚀 Build-it — AI-Powered Resume & Portfolio Builder

[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-blue)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-orange)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

Build-it is a comprehensive web application for creating professional resumes and portfolios with AI-powered features. Built with PHP, MySQL, JavaScript, and integrated with Groq AI and Google Gemini for intelligent content generation.

## ✨ Features

### 🎯 Core Features
- **User Authentication** - Secure registration and login system with PHP sessions
- **Resume Builder** - Create, edit, and preview resumes with real-time updates
- **Portfolio Generator** - Build stunning portfolio websites with 10+ modern themes
- **Template Gallery** - Choose from multiple professional resume and portfolio templates
- **Export Options** - Download resumes as PDF, DOCX, or HTML

### 🤖 AI-Powered Features
- **AI Resume Parser** - Extract information from uploaded PDF/DOCX resumes
- **Content Improvement** - AI-powered suggestions to enhance your content
- **Auto-fill** - Automatically populate resume fields from uploaded documents
- **Smart Rewriting** - Improve writing quality with AI assistance
- **ATS Optimization** - Optimize resumes for Applicant Tracking Systems

### 💾 Technical Features
- **Responsive Design** - Mobile-friendly interface
- **Real-time Preview** - See changes instantly as you edit
- **Secure File Upload** - Support for PDF and DOCX files
- **Database-driven** - Efficient data management with MySQL
- **Session Management** - Secure user sessions and data protection

## 📋 Requirements

### System Requirements
- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher
- **Apache**: 2.4 or higher
- **Composer**: Latest version
- **Web Server**: XAMPP, WAMP, or LAMP

### PHP Extensions
- PDO (PHP Data Objects)
- PDO_MySQL
- mbstring
- zip
- gd or imagick (for image processing)
- curl (for API calls)

## 🔧 Installation

### Option 1: Automated Installation (Windows)

Simply run the provided batch file:

```batch
setup.bat
```

This will:
1. Check for PHP and Composer
2. Install all dependencies
3. Create the database and tables
4. Set up configuration files
5. Start the application

### Option 2: Manual Installation

#### Step 1: Clone the Repository
```bash
git clone https://github.com/yourusername/resume_builder.git
cd resume_builder
```

#### Step 2: Install Dependencies
```bash
composer install
```

#### Step 3: Database Setup
1. Start Apache and MySQL via XAMPP Control Panel
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a database named `resume_builder`
4. Import the database schema:
   - Navigate to the database
   - Click "Import" tab
   - Select `database/schema.sql`
   - Click "Go"

#### Step 4: Configure Database Connection
Edit `config/db.php` with your database credentials:

```php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'resume_builder';
$DB_USER = 'root';
$DB_PASS = ''; // Your MySQL password
```

#### Step 5: Configure AI APIs (Optional)
Set up your API keys for AI features:

**For Groq AI:**
Edit `config/groq.php` or set environment variable:
```php
'api_key' => 'your_groq_api_key_here'
```
Get your free API key at: https://console.groq.com/

**For Google Gemini:**
Set environment variable or update configuration in relevant files.

#### Step 6: Set Permissions
Ensure these directories are writable:
```bash
chmod -R 755 uploads/
chmod -R 755 generated_resumes/
chmod -R 755 generated_portfolios/
chmod -R 755 logs/
```

#### Step 7: Access the Application
Open your browser and navigate to:
```
http://localhost/resume_builder/
```

## 📁 Project Structure

```
resume_builder/
├── 📄 index.html              # Landing page
├── 📁 auth/                   # Authentication system
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── 📁 dashboard/              # User dashboard
│   ├── dashboard.php
│   └── templates.php
├── 📁 resume/                 # Resume management
├── 📁 portfolio/              # Portfolio builder
│   ├── templates.php
│   ├── create.php
│   ├── choose_theme.php
│   └── themes/
├── 📁 api/                    # Backend APIs
│   ├── save_resume.php
│   ├── export_pdf.php
│   ├── export_docx.php
│   ├── portfolio_generate.php
│   └── ai_*.php              # AI integration endpoints
├── 📁 ai/                     # AI services
│   ├── gemini_api.php
│   ├── ats.php
│   └── suggest.php
├── 📁 config/                 # Configuration files
│   ├── db.php
│   ├── groq.php
│   └── app.php
├── 📁 database/               # Database schemas
│   └── schema.sql
├── 📁 assets/                 # Static assets
│   ├── css/
│   ├── js/
│   └── templates/
├── 📁 uploads/                # User uploads
├── 📁 generated_resumes/      # Generated resume files
├── 📁 generated_portfolios/   # Generated portfolio files
├── 📁 vendor/                 # Composer dependencies
├── 📄 composer.json           # PHP dependencies
└── 📄 setup.bat              # Automated setup script
```

## 🎯 Usage

### Creating a Resume
1. Register/Login to your account
2. Navigate to "Create Resume" from dashboard
3. Choose a template from the gallery
4. Fill in your information or upload existing resume
5. Preview and edit in real-time
6. Export as PDF, DOCX, or HTML

### Building a Portfolio
1. Go to "Portfolio" section
2. Select a theme from 10+ available options
3. Upload your resume or fill the form manually
4. AI will help structure your portfolio
5. Preview and customize
6. Download your portfolio website

### Using AI Features
- **Auto-fill**: Upload a resume to automatically extract data
- **AI Improve**: Click "Improve with AI" on any section
- **ATS Check**: Analyze your resume for ATS compatibility
- **Suggestions**: Get AI-powered content suggestions

## 🔒 Security

- All user passwords are hashed using PHP's password_hash()
- SQL injection protection using PDO prepared statements
- XSS protection on all user inputs
- CSRF token validation on forms
- Secure file upload validation
- Session-based authentication

## 🛠️ Development

### Running in Development Mode
```bash
# Start XAMPP services
# Apache and MySQL should be running

# Access the application
http://localhost/resume_builder/
```

### Database Migrations
To apply additional database changes:
```bash
# Run migration files in order
mysql -u root -p resume_builder < database/migrations/add_user_meta.sql
```

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 👨‍💻 Author

**Rathenesh S G**
- Email: ratheneshsg@gmail.com
- GitHub: [@S-G-Rathenesh](https://github.com/S-G-Rathenesh)

## 🙏 Acknowledgments

- [Groq](https://groq.com/) - For AI-powered content generation
- [Google Gemini](https://ai.google.dev/) - For AI capabilities
- [DomPDF](https://github.com/dompdf/dompdf) - PDF generation
- [PHPWord](https://github.com/PHPOffice/PHPWord) - DOCX generation
- [PDF Parser](https://github.com/smalot/pdfparser) - Resume parsing

## 📞 Support

If you encounter any issues or have questions:
- Open an issue on GitHub
- Email: ratheneshsg@gmail.com

## 🔄 Updates & Changelog

### Version 1.0.0 (Current)
- Initial release
- Resume builder with templates
- Portfolio generator
- AI-powered features
- Export to PDF/DOCX/HTML
- User authentication system

---

Made with ❤️ by Rathenesh S G
