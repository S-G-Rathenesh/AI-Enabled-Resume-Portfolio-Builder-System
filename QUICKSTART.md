# 🚀 Quick Start Guide - Build-it Resume & Portfolio Builder

Get up and running in minutes!

## ⚡ Super Quick Start (Windows + XAMPP)

### Prerequisites
✅ XAMPP installed
✅ Composer installed

### Installation (3 Steps)

1. **Clone & Navigate**
```bash
git clone https://github.com/yourusername/resume_builder.git
cd resume_builder
```

2. **Run Setup Script**
```batch
setup.bat
```

3. **Open in Browser**
```
http://localhost/resume_builder/
```

That's it! 🎉

## 📖 Detailed Steps

### 1. System Requirements Check

Ensure you have:
- PHP 7.4+
- MySQL 5.7+
- Apache Server
- Composer

**Check PHP:**
```bash
php --version
```

**Check Composer:**
```bash
composer --version
```

### 2. Installation Options

#### Option A: Automated (Recommended)
```batch
# Run the setup script
setup.bat

# Follow the prompts:
# - MySQL credentials
# - API keys (optional)
# - Launch browser
```

#### Option B: Manual
```bash
# 1. Install dependencies
composer install

# 2. Create database
mysql -u root -p
CREATE DATABASE resume_builder;
exit;

# 3. Import schema
mysql -u root -p resume_builder < database/schema.sql

# 4. Configure
# Edit config/db.php with your credentials

# 5. Open browser
http://localhost/resume_builder/
```

### 3. First Use

1. **Register Account**
   - Click "Register" on homepage
   - Fill in your details
   - Verify email (if enabled)

2. **Create Resume**
   - Go to Dashboard
   - Click "Create Resume"
   - Choose a template
   - Fill in your information

3. **Generate Portfolio**
   - Navigate to Portfolio section
   - Select a theme
   - Upload resume or fill form
   - Download your portfolio

## 🔧 Configuration

### Database Configuration
Edit `config/db.php`:
```php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'resume_builder';
$DB_USER = 'root';
$DB_PASS = 'your_password';
```

### AI Features (Optional)

**Groq AI:**
```php
// config/groq.php
'api_key' => 'your_groq_api_key'

// OR set environment variable
GROQ_API_KEY=your_key
```

Get API key: https://console.groq.com/

## 🎯 Common Tasks

### Export Resume as PDF
```
Dashboard → Select Resume → Export → PDF
```

### Create Portfolio
```
Portfolio → Templates → Choose Theme → Upload Resume → Generate
```

### Edit Existing Resume
```
Dashboard → My Resumes → Select → Edit → Save
```

## 🔍 Troubleshooting

### Issue: "Database connection failed"
**Solution:**
1. Check MySQL is running (XAMPP Control Panel)
2. Verify credentials in `config/db.php`
3. Ensure database `resume_builder` exists

### Issue: "Composer not found"
**Solution:**
1. Download: https://getcomposer.org/download/
2. Install Composer
3. Restart terminal
4. Run setup again

### Issue: "Permission denied" on uploads
**Solution (Windows):**
```batch
# Run as Administrator
icacls uploads /grant Everyone:F /T
icacls generated_resumes /grant Everyone:F /T
icacls generated_portfolios /grant Everyone:F /T
icacls logs /grant Everyone:F /T
```

### Issue: "PHP not found"
**Solution:**
1. Add PHP to PATH:
   - Windows: `C:\xampp\php`
2. Restart terminal
3. Verify: `php --version`

### Issue: AI features not working
**Solution:**
1. Get API key from https://console.groq.com/
2. Set in `config/groq.php`
3. Clear browser cache
4. Try again

### Issue: Export PDF/DOCX fails
**Solution:**
1. Check `vendor/` directory exists
2. Run: `composer install`
3. Ensure write permissions on output directories

## 📱 Access Points

| Service | URL |
|---------|-----|
| Application | http://localhost/resume_builder/ |
| phpMyAdmin | http://localhost/phpmyadmin/ |
| Dashboard | http://localhost/resume_builder/dashboard/ |
| Portfolio | http://localhost/resume_builder/portfolio/ |

## 🎓 Learning Resources

### Video Tutorials (Coming Soon)
- Creating Your First Resume
- Portfolio Generation Guide
- Using AI Features
- Exporting and Downloading

### Documentation
- [README.md](README.md) - Full documentation
- [CONTRIBUTING.md](CONTRIBUTING.md) - How to contribute
- [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md) - Project architecture

## 💡 Tips & Tricks

1. **Keyboard Shortcuts**
   - `Ctrl + S` - Save resume (in editor)
   - `Ctrl + P` - Preview resume

2. **Best Practices**
   - Save your work frequently
   - Preview before exporting
   - Use AI suggestions for better content
   - Test ATS compatibility

3. **Pro Tips**
   - Upload existing resume for quick start
   - Try different templates to find best fit
   - Use portfolio themes to match your style
   - Keep API keys in environment variables

## 🆘 Getting Help

**Issues?**
- Check [Troubleshooting](#-troubleshooting) section
- Search existing [GitHub Issues](https://github.com/yourusername/resume_builder/issues)
- Create new issue with details

**Questions?**
- Email: ratheneshsg@gmail.com
- GitHub Discussions
- Check documentation

## 🎉 You're Ready!

Now you can:
- ✅ Create professional resumes
- ✅ Generate stunning portfolios
- ✅ Export to PDF/DOCX
- ✅ Use AI-powered features
- ✅ Share your work

Happy building! 🚀

---

**Next Steps:**
- [Read Full Documentation](README.md)
- [Contribute to Project](CONTRIBUTING.md)
- [Report Issues](https://github.com/yourusername/resume_builder/issues)
