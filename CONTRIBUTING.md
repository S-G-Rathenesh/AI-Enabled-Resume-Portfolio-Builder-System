# Contributing to Build-it Resume & Portfolio Builder

Thank you for your interest in contributing to Build-it! This document provides guidelines and instructions for contributing.

## 🤝 How to Contribute

### Reporting Bugs

Before creating bug reports, please check existing issues to avoid duplicates. When creating a bug report, include:

- **Clear title and description**
- **Steps to reproduce** the behavior
- **Expected behavior** vs actual behavior
- **Screenshots** if applicable
- **Environment details** (PHP version, MySQL version, OS, browser)

### Suggesting Enhancements

Enhancement suggestions are tracked as GitHub issues. When creating an enhancement suggestion, include:

- **Clear title and description**
- **Use case** explaining why this enhancement would be useful
- **Possible implementation** if you have ideas

### Pull Requests

1. **Fork the repository** and create your branch from `main`
2. **Follow coding standards** (see below)
3. **Test your changes** thoroughly
4. **Update documentation** if needed
5. **Write clear commit messages**
6. **Submit the pull request**

## 📝 Development Guidelines

### Coding Standards

#### PHP
- Follow PSR-12 coding standards
- Use meaningful variable and function names
- Add PHPDoc comments for functions and classes
- Use type hints where applicable
- Validate and sanitize all user inputs
- Use prepared statements for database queries

```php
/**
 * Get user by ID
 * 
 * @param int $userId User ID
 * @return array|null User data or null if not found
 */
function getUserById(int $userId): ?array {
    // Implementation
}
```

#### JavaScript
- Use ES6+ features where appropriate
- Use `const` and `let` instead of `var`
- Add JSDoc comments for functions
- Use meaningful variable names
- Follow consistent indentation (2 or 4 spaces)

```javascript
/**
 * Update resume preview
 * @param {Object} data - Resume data object
 * @returns {void}
 */
function updatePreview(data) {
    // Implementation
}
```

#### CSS
- Use consistent naming conventions (BEM recommended)
- Group related properties
- Add comments for complex styles
- Use CSS variables for theme colors

```css
/* Resume Card Component */
.resume-card {
    /* Layout */
    display: flex;
    flex-direction: column;
    
    /* Spacing */
    padding: 1rem;
    margin: 0.5rem;
    
    /* Visual */
    background: var(--card-bg);
    border-radius: 8px;
}
```

### Git Commit Messages

- Use present tense ("Add feature" not "Added feature")
- Use imperative mood ("Move cursor to..." not "Moves cursor to...")
- Limit first line to 72 characters
- Reference issues and pull requests

Examples:
```
Add AI-powered resume suggestions feature

- Implement Groq API integration
- Add suggestion UI components
- Update database schema
- Fixes #123
```

### Branch Naming

- `feature/` - New features
- `bugfix/` - Bug fixes
- `hotfix/` - Urgent fixes
- `refactor/` - Code refactoring
- `docs/` - Documentation updates

Examples:
- `feature/ai-portfolio-generator`
- `bugfix/pdf-export-formatting`
- `refactor/database-queries`

## 🧪 Testing

Before submitting a pull request:

1. **Test all affected features**
2. **Test on different browsers** (Chrome, Firefox, Safari, Edge)
3. **Test responsive design** on mobile devices
4. **Check for PHP errors** in error logs
5. **Verify database queries** work correctly
6. **Test with different user roles** if applicable

### Test Checklist

- [ ] User registration and login
- [ ] Resume creation and editing
- [ ] Portfolio generation
- [ ] PDF/DOCX export
- [ ] AI features (if modified)
- [ ] File uploads
- [ ] Database operations
- [ ] Error handling
- [ ] Security (XSS, SQL injection, CSRF)

## 📚 Documentation

When adding new features or making significant changes:

1. Update README.md if needed
2. Add inline code comments
3. Update API documentation
4. Add examples where helpful
5. Update PROJECT_STRUCTURE.md if structure changes

## 🔒 Security

- **Never commit sensitive information** (API keys, passwords, etc.)
- **Use environment variables** for configuration
- **Validate and sanitize** all user inputs
- **Use prepared statements** for database queries
- **Implement CSRF protection** on forms
- **Hash passwords** properly (use `password_hash()`)
- Report security vulnerabilities privately to ratheneshsg@gmail.com

## 📋 Code Review Process

1. Pull requests require review before merging
2. Address all review comments
3. Keep pull requests focused (one feature/fix per PR)
4. Rebase on main before final merge
5. Squash commits if requested

## 🎯 Development Setup

1. Clone the repository
2. Run `setup.bat` (Windows) or follow manual installation
3. Create a feature branch
4. Make your changes
5. Test thoroughly
6. Submit pull request

## 💬 Questions?

- Open an issue for questions
- Email: ratheneshsg@gmail.com
- Check existing documentation

## 📄 License

By contributing, you agree that your contributions will be licensed under the MIT License.

---

Thank you for contributing to Build-it! 🚀
