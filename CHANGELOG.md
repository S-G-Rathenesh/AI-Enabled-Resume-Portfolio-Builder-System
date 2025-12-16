# Changelog

All notable changes to the Build-it Resume & Portfolio Builder project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Planned Features
- Email notifications for account verification
- Resume templates import from external sources
- Collaborative editing features
- Resume analytics and tracking
- Mobile application
- More AI-powered features

---

## [1.0.0] - 2025-12-16

### Added - Initial Release

#### Core Features
- User authentication system (register, login, logout)
- Session management with PHP sessions
- Secure password hashing
- User dashboard with overview
- Profile management

#### Resume Builder
- Create new resumes from scratch
- Edit existing resumes
- Real-time preview functionality
- Multiple professional templates
- Resume data stored as JSON in MySQL
- Section-based editing (personal info, education, experience, skills, etc.)
- Auto-save functionality
- Resume duplication feature

#### Portfolio Generator
- 10+ modern portfolio themes
- Upload resume for auto-fill
- Manual data entry option
- Theme preview before selection
- Responsive portfolio output
- Portfolio customization options
- Generated HTML download

#### Export Features
- Export resume as PDF
- Export resume as DOCX (Microsoft Word)
- Export resume as HTML
- Export portfolio as HTML
- Batch export functionality
- Custom styling in exports

#### AI-Powered Features
- AI resume parser (extract data from PDF/DOCX)
- Auto-fill form fields from uploaded resume
- Content improvement suggestions (Groq AI)
- Resume rewriting with AI
- ATS (Applicant Tracking System) optimization
- Smart suggestions for resume content
- AI-powered portfolio generation

#### File Management
- Secure file upload (PDF, DOCX)
- File validation and sanitization
- Organized storage structure
- Automatic file cleanup
- File size limits and restrictions

#### Database
- Complete database schema
- User management tables
- Resume storage tables
- Portfolio storage tables
- Template and theme management
- Upload tracking
- Migration scripts

#### Security
- SQL injection protection (PDO prepared statements)
- XSS protection on inputs
- CSRF token validation
- Secure file upload handling
- Session security
- Password hashing (bcrypt)
- Input validation and sanitization

#### UI/UX
- Responsive design (mobile-friendly)
- Modern, clean interface
- Intuitive navigation
- Toast notifications
- Loading indicators
- Error handling and user feedback
- Template gallery with previews
- Theme gallery with previews

#### Developer Features
- Composer dependency management
- PSR-4 autoloading
- Configuration management
- Environment variable support
- Error logging system
- Modular code structure
- API endpoint organization

#### Documentation
- Comprehensive README.md
- Quick start guide
- Installation guide (Windows, Linux, macOS)
- Contributing guidelines
- Project structure documentation
- API documentation
- Code comments and PHPDoc

#### Installation & Setup
- Automated setup script for Windows (setup.bat)
- Database auto-creation
- Dependency auto-installation
- Configuration wizard
- Directory permission setup
- .env.example template
- .gitignore configuration

#### Third-Party Integrations
- Groq AI integration (llama-3.1-8b-instant)
- Google Gemini API support
- DomPDF for PDF generation
- PHPWord for DOCX generation
- PDF Parser for resume extraction

### Dependencies
- PHP 7.4+
- MySQL 5.7+
- smalot/pdfparser: ^2.12 (PDF parsing)
- phpoffice/phpword: ^1.4 (DOCX generation)
- dompdf/dompdf: ^3.1 (PDF generation)

### File Structure
```
resume_builder/
├── auth/          - Authentication system
├── dashboard/     - User dashboard
├── resume/        - Resume management
├── portfolio/     - Portfolio builder
├── api/           - Backend APIs
├── ai/            - AI services
├── config/        - Configuration files
├── database/      - Database schemas and migrations
├── assets/        - CSS, JS, images
├── uploads/       - User uploads
├── generated_*/   - Generated files
├── vendor/        - Composer dependencies
└── tools/         - Utility scripts
```

### Configuration Files
- `composer.json` - PHP dependencies
- `.env.example` - Environment template
- `.gitignore` - Git ignore rules
- `setup.bat` - Automated setup
- `LICENSE` - MIT License

### Known Issues
- None at initial release

### Notes
- First stable release
- Tested on Windows 10/11 with XAMPP
- Compatible with PHP 7.4 - 8.2
- MySQL 5.7 and 8.0 supported

---

## Release History

### Version Numbering
- **Major version (X.0.0)**: Incompatible API changes
- **Minor version (0.X.0)**: New features, backwards compatible
- **Patch version (0.0.X)**: Bug fixes, backwards compatible

### Support Policy
- Latest major version receives full support
- Previous major version receives security updates for 6 months
- Older versions are unsupported

---

## How to Update

### From 0.x.x to 1.0.0
This is the initial release. No upgrade path needed.

### Future Updates
Instructions for updating will be provided with each release:
1. Backup your database
2. Backup your files
3. Pull latest code
4. Run `composer update`
5. Apply database migrations
6. Clear cache

---

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for how to contribute to this project.

## Questions?

- GitHub Issues: https://github.com/yourusername/resume_builder/issues
- Email: ratheneshsg@gmail.com

---

[Unreleased]: https://github.com/yourusername/resume_builder/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/yourusername/resume_builder/releases/tag/v1.0.0
