# 🔒 Security Policy

## Reporting a Vulnerability

The security of Build-it Resume & Portfolio Builder is important to us. If you discover a security vulnerability, please follow these guidelines:

### How to Report

**Please DO NOT create a public GitHub issue for security vulnerabilities.**

Instead, report security issues privately:

1. **Email:** ratheneshsg@gmail.com
2. **Subject:** [SECURITY] Brief description of the issue
3. **Include:**
   - Type of vulnerability
   - Steps to reproduce
   - Potential impact
   - Suggested fix (if any)

### What to Expect

- **Acknowledgment:** Within 48 hours
- **Assessment:** Within 7 days
- **Fix & Disclosure:** Coordinated disclosure after fix

### Responsible Disclosure

We request that you:
- Give us reasonable time to fix the issue before public disclosure
- Make a good faith effort to avoid privacy violations
- Don't exploit the vulnerability beyond proof of concept

### Bounty Program

Currently, we don't have a bug bounty program, but we greatly appreciate your efforts and will:
- Credit you in our security acknowledgments
- Recognize your contribution in our changelog
- Provide a letter of appreciation if desired

---

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 1.0.x   | ✅ Full support    |
| < 1.0   | ❌ Not supported   |

---

## Security Features

### Current Security Measures

#### 1. Authentication & Authorization
- **Password Hashing:** bcrypt with cost factor 10
- **Session Management:** Secure PHP sessions with HTTP-only cookies
- **Session Timeout:** Automatic logout after inactivity
- **CSRF Protection:** Token-based CSRF protection on forms
- **Login Rate Limiting:** (Recommended to implement)

#### 2. Data Protection
- **SQL Injection Prevention:** PDO prepared statements
- **XSS Prevention:** Input sanitization and output encoding
- **File Upload Security:** Type validation, size limits, secure storage
- **Sensitive Data:** Never store passwords in plain text
- **Database Security:** Parameterized queries only

#### 3. File Security
- **Upload Validation:** File type and size checks
- **Storage Location:** Uploads stored outside web root (recommended)
- **File Naming:** Randomized filenames to prevent enumeration
- **Access Control:** User-specific file access validation

#### 4. API Security
- **Authentication Required:** Most endpoints require valid session
- **Input Validation:** All inputs validated and sanitized
- **Error Handling:** Generic error messages (no sensitive info)
- **Rate Limiting:** (Recommended to implement)

#### 5. Configuration Security
- **Environment Variables:** Sensitive data in .env files
- **Config Files:** No hardcoded credentials
- **API Keys:** Stored securely, never in version control
- **Error Reporting:** Disabled in production

---

## Security Best Practices

### For Deployment

#### 1. Database Security
```php
// Use strong passwords
$DB_PASS = 'strong_random_password_here';

// Restrict database user privileges
GRANT SELECT, INSERT, UPDATE, DELETE ON resume_builder.* TO 'app_user'@'localhost';

// Never use root in production
```

#### 2. File Permissions
```bash
# Set proper permissions
chmod 644 *.php
chmod 755 directories/
chmod 750 config/
chmod 700 logs/

# Protect sensitive files
chmod 600 .env
chmod 600 config/db.php
```

#### 3. Apache Security
```apache
# .htaccess for sensitive directories
<Directory /path/to/uploads>
    Options -Indexes
    php_flag engine off
    AddType application/octet-stream .pdf .doc .docx
</Directory>

# Disable directory listing
Options -Indexes

# Protect config files
<Files "*.php">
    Order Deny,Allow
    Deny from all
</Files>
```

#### 4. PHP Configuration
```ini
; php.ini security settings
display_errors = Off
log_errors = On
error_log = /path/to/logs/php_errors.log

expose_php = Off
allow_url_fopen = Off
allow_url_include = Off

session.cookie_httponly = 1
session.cookie_secure = 1  ; If using HTTPS
session.use_strict_mode = 1
```

#### 5. Environment Variables
```bash
# Never commit .env file
# Use strong, unique values

APP_KEY=generate_random_32_char_string
GROQ_API_KEY=your_api_key
DB_PASS=strong_database_password
```

### For Developers

#### 1. Input Validation
```php
// Always validate and sanitize inputs
$email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
$name = htmlspecialchars($_POST['name'], ENT_QUOTES, 'UTF-8');

// Use prepared statements
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
```

#### 2. Output Encoding
```php
// Escape output
echo htmlspecialchars($user_input, ENT_QUOTES, 'UTF-8');

// For JSON
header('Content-Type: application/json');
echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP);
```

#### 3. CSRF Protection
```php
// Generate token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Validate token
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die('CSRF validation failed');
}
```

#### 4. File Upload Validation
```php
// Validate file upload
$allowed_types = ['application/pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$max_size = 10 * 1024 * 1024; // 10MB

if (!in_array($_FILES['file']['type'], $allowed_types)) {
    die('Invalid file type');
}

if ($_FILES['file']['size'] > $max_size) {
    die('File too large');
}

// Use random filename
$filename = bin2hex(random_bytes(16)) . '.pdf';
```

#### 5. API Key Security
```php
// Never hardcode API keys
$api_key = getenv('GROQ_API_KEY');

if (empty($api_key)) {
    error_log('API key not configured');
    return ['error' => 'Service unavailable'];
}

// Use in API calls securely
$headers = ['Authorization: Bearer ' . $api_key];
```

---

## Security Checklist

### Pre-Deployment Checklist

- [ ] Change all default passwords
- [ ] Set strong database credentials
- [ ] Configure proper file permissions
- [ ] Disable PHP error display
- [ ] Enable error logging
- [ ] Set up HTTPS/SSL
- [ ] Configure security headers
- [ ] Remove debug code
- [ ] Disable directory listing
- [ ] Set secure session configuration
- [ ] Configure CSRF protection
- [ ] Set up rate limiting
- [ ] Review API key security
- [ ] Test file upload restrictions
- [ ] Verify input validation
- [ ] Check output encoding
- [ ] Review authentication flows
- [ ] Test authorization controls
- [ ] Configure backup system
- [ ] Set up monitoring/alerts

### Regular Security Maintenance

- [ ] Update dependencies regularly
- [ ] Review access logs
- [ ] Monitor for suspicious activity
- [ ] Update PHP and MySQL versions
- [ ] Review and rotate API keys
- [ ] Audit user permissions
- [ ] Check for vulnerable dependencies
- [ ] Review and update security policies
- [ ] Test backup restoration
- [ ] Security code reviews

---

## Common Vulnerabilities & Mitigations

### 1. SQL Injection
**Risk:** Attackers can execute arbitrary SQL commands

**Mitigation:**
```php
// ❌ Bad - Vulnerable to SQL injection
$query = "SELECT * FROM users WHERE email = '{$_POST['email']}'";

// ✅ Good - Using prepared statements
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$_POST['email']]);
```

### 2. Cross-Site Scripting (XSS)
**Risk:** Attackers can inject malicious scripts

**Mitigation:**
```php
// ❌ Bad - Vulnerable to XSS
echo "<h1>Welcome " . $_GET['name'] . "</h1>";

// ✅ Good - Escaped output
echo "<h1>Welcome " . htmlspecialchars($_GET['name'], ENT_QUOTES, 'UTF-8') . "</h1>";
```

### 3. CSRF (Cross-Site Request Forgery)
**Risk:** Unauthorized actions on behalf of authenticated users

**Mitigation:**
```php
// Generate and validate CSRF tokens
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// In forms
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

// Validate
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die('CSRF validation failed');
}
```

### 4. File Upload Vulnerabilities
**Risk:** Malicious file execution

**Mitigation:**
```php
// Validate file type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES['file']['tmp_name']);

// Only allow specific types
$allowed = ['application/pdf', 'image/jpeg'];
if (!in_array($mime, $allowed)) {
    die('Invalid file type');
}

// Store outside web root or disable execution
```

### 5. Weak Password Storage
**Risk:** Password compromise

**Mitigation:**
```php
// ❌ Bad - Plain text or weak hashing
$password = md5($_POST['password']);

// ✅ Good - bcrypt
$password = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);

// Verify
if (password_verify($input_password, $stored_hash)) {
    // Login successful
}
```

### 6. Session Hijacking
**Risk:** Unauthorized access to user sessions

**Mitigation:**
```php
// Regenerate session ID on login
session_regenerate_id(true);

// Use secure session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
if (isset($_SERVER['HTTPS'])) {
    ini_set('session.cookie_secure', 1);
}
```

---

## Security Headers

### Recommended Headers

```apache
# .htaccess or httpd.conf
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
Header set Referrer-Policy "strict-origin-when-cross-origin"
Header set Permissions-Policy "geolocation=(), microphone=(), camera=()"

# If using HTTPS
Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"

# Content Security Policy (adjust as needed)
Header set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'"
```

---

## Incident Response Plan

### If a Security Breach Occurs

1. **Immediate Actions:**
   - Isolate affected systems
   - Preserve evidence and logs
   - Assess scope of breach
   - Contain the incident

2. **Assessment:**
   - Identify what data was compromised
   - Determine attack vector
   - Review access logs
   - Document findings

3. **Remediation:**
   - Patch vulnerabilities
   - Update passwords/keys
   - Review and improve security
   - Test fixes thoroughly

4. **Communication:**
   - Notify affected users
   - Provide clear guidance
   - Coordinate with authorities if needed
   - Document lessons learned

5. **Follow-up:**
   - Implement additional security measures
   - Update security policies
   - Conduct security audit
   - Train team on new procedures

---

## Resources

### Security Tools
- **OWASP ZAP:** Security testing
- **SQLMap:** SQL injection testing
- **Burp Suite:** Web application testing
- **Snyk:** Dependency vulnerability scanning

### Learning Resources
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PHP Security Guide](https://www.php.net/manual/en/security.php)
- [Web Security Academy](https://portswigger.net/web-security)

### Updates
- Subscribe to security mailing lists
- Follow CVE databases
- Monitor dependency advisories
- Stay updated with PHP security releases

---

## Contact

For security-related questions:
- **Email:** ratheneshsg@gmail.com
- **PGP Key:** (To be added)

---

**Last Updated:** December 16, 2025

**Note:** Security is an ongoing process. Regularly review and update security measures.
