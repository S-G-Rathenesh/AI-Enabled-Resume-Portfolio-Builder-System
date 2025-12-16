# 📚 API Documentation - Build-it Resume & Portfolio Builder

This document describes the internal API endpoints available in the application.

## Table of Contents
- [Authentication APIs](#authentication-apis)
- [Resume APIs](#resume-apis)
- [Portfolio APIs](#portfolio-apis)
- [AI-Powered APIs](#ai-powered-apis)
- [Export APIs](#export-apis)
- [Upload APIs](#upload-apis)
- [User APIs](#user-apis)

---

## Base Configuration

### Base URL
```
http://localhost/resume_builder/api/
```

### Authentication
Most endpoints require a valid PHP session. Users must be logged in.

### Response Format
All endpoints return JSON responses:

**Success Response:**
```json
{
  "success": true,
  "data": {...},
  "message": "Operation successful"
}
```

**Error Response:**
```json
{
  "success": false,
  "error": "Error message",
  "code": "ERROR_CODE"
}
```

---

## Authentication APIs

### POST `/auth/register.php`
Register a new user account.

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "securePassword123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Registration successful",
  "user_id": 1
}
```

**Errors:**
- `EMAIL_EXISTS` - Email already registered
- `INVALID_EMAIL` - Invalid email format
- `WEAK_PASSWORD` - Password too weak

---

### POST `/auth/login.php`
Login to existing account.

**Request Body:**
```json
{
  "email": "john@example.com",
  "password": "securePassword123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "user_id": 1,
    "name": "John Doe",
    "email": "john@example.com"
  }
}
```

**Errors:**
- `INVALID_CREDENTIALS` - Wrong email or password
- `ACCOUNT_DISABLED` - Account is disabled

---

### POST `/auth/logout.php`
Logout current user.

**Response:**
```json
{
  "success": true,
  "message": "Logged out successfully"
}
```

---

## Resume APIs

### POST `/api/save_resume.php`
Save a new resume.

**Request Body:**
```json
{
  "template_id": 1,
  "resume_data": {
    "personal": {
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "+1234567890"
    },
    "education": [...],
    "experience": [...],
    "skills": [...]
  }
}
```

**Response:**
```json
{
  "success": true,
  "resume_id": 123,
  "message": "Resume saved successfully"
}
```

---

### POST `/api/update_resume.php`
Update existing resume.

**Request Body:**
```json
{
  "resume_id": 123,
  "resume_data": {...}
}
```

**Response:**
```json
{
  "success": true,
  "message": "Resume updated successfully"
}
```

---

### GET `/api/fetch_resume.php`
Fetch resume by ID.

**Query Parameters:**
- `resume_id` (required) - Resume ID

**Response:**
```json
{
  "success": true,
  "data": {
    "resume_id": 123,
    "template_id": 1,
    "resume_data": {...},
    "created_at": "2025-12-16 10:30:00"
  }
}
```

---

### DELETE `/api/delete_resume.php`
Delete a resume.

**Request Body:**
```json
{
  "resume_id": 123
}
```

**Response:**
```json
{
  "success": true,
  "message": "Resume deleted successfully"
}
```

---

## Portfolio APIs

### POST `/api/portfolio_generate.php`
Generate portfolio from resume data.

**Request Body:**
```json
{
  "theme_id": 2,
  "portfolio_data": {
    "name": "John Doe",
    "title": "Full Stack Developer",
    "about": "Experienced developer...",
    "projects": [...],
    "skills": [...]
  }
}
```

**Response:**
```json
{
  "success": true,
  "portfolio_id": 456,
  "preview_url": "/generated_portfolios/portfolio_456.html",
  "message": "Portfolio generated successfully"
}
```

---

### POST `/api/save_portfolio.php`
Save portfolio data.

**Request Body:**
```json
{
  "theme_id": 2,
  "portfolio_data": {...}
}
```

**Response:**
```json
{
  "success": true,
  "portfolio_id": 456,
  "message": "Portfolio saved successfully"
}
```

---

### GET `/api/view_portfolio.php`
View portfolio details.

**Query Parameters:**
- `portfolio_id` (required) - Portfolio ID

**Response:**
```json
{
  "success": true,
  "data": {
    "portfolio_id": 456,
    "theme_id": 2,
    "portfolio_data": {...},
    "created_at": "2025-12-16 11:00:00"
  }
}
```

---

### POST `/api/portfolio_download.php`
Download portfolio HTML file.

**Request Body:**
```json
{
  "portfolio_id": 456
}
```

**Response:**
File download (HTML)

---

## AI-Powered APIs

### POST `/api/ai_improve.php`
Get AI suggestions to improve content.

**Request Body:**
```json
{
  "content": "Original text to improve",
  "type": "experience" // or "summary", "skills", etc.
}
```

**Response:**
```json
{
  "success": true,
  "improved_content": "AI-improved version of the text",
  "suggestions": [
    "Use action verbs",
    "Quantify achievements",
    "Be more specific"
  ]
}
```

**Errors:**
- `API_KEY_MISSING` - Groq API key not configured
- `AI_ERROR` - AI service error

---

### POST `/api/ai_rewrite.php`
Rewrite content with AI.

**Request Body:**
```json
{
  "content": "Text to rewrite",
  "style": "professional" // or "casual", "technical"
}
```

**Response:**
```json
{
  "success": true,
  "rewritten_content": "Rewritten version"
}
```

---

### POST `/api/ai_suggest.php`
Get AI suggestions for resume sections.

**Request Body:**
```json
{
  "job_title": "Software Engineer",
  "section": "skills" // or "experience", "summary"
}
```

**Response:**
```json
{
  "success": true,
  "suggestions": [
    "JavaScript, Python, Java",
    "React, Node.js, Express",
    "Git, Docker, AWS"
  ]
}
```

---

### POST `/api/parse_resume.php`
Parse uploaded resume file with AI.

**Request Body:**
Form-data with file upload:
```
file: resume.pdf
```

**Response:**
```json
{
  "success": true,
  "parsed_data": {
    "personal": {
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "+1234567890"
    },
    "education": [...],
    "experience": [...],
    "skills": [...]
  }
}
```

---

### POST `/api/grok_ai.php`
Generic Grok AI endpoint for custom prompts.

**Request Body:**
```json
{
  "prompt": "Your AI prompt here",
  "temperature": 0.3,
  "max_tokens": 1000
}
```

**Response:**
```json
{
  "success": true,
  "response": "AI generated response"
}
```

---

## Export APIs

### POST `/api/export_pdf.php`
Export resume as PDF.

**Request Body:**
```json
{
  "resume_id": 123
}
```

**Response:**
File download (PDF)

**Errors:**
- `RESUME_NOT_FOUND` - Resume doesn't exist
- `EXPORT_FAILED` - PDF generation failed

---

### POST `/api/export_docx.php`
Export resume as DOCX.

**Request Body:**
```json
{
  "resume_id": 123
}
```

**Response:**
File download (DOCX)

---

### POST `/api/export_resume_pdf.php`
Alternative PDF export endpoint.

**Request Body:**
```json
{
  "resume_html": "<html>...</html>",
  "filename": "john_doe_resume"
}
```

**Response:**
File download (PDF)

---

### POST `/api/portfolio_export_pdf.php`
Export portfolio as PDF.

**Request Body:**
```json
{
  "portfolio_id": 456
}
```

**Response:**
File download (PDF)

---

## Upload APIs

### POST `/api/upload_profile.php`
Upload profile picture.

**Request Body:**
Form-data:
```
profile_image: file.jpg
```

**Response:**
```json
{
  "success": true,
  "file_path": "/uploads/profiles/user_123.jpg",
  "message": "Profile picture uploaded"
}
```

**Constraints:**
- Max size: 5MB
- Allowed types: jpg, jpeg, png, gif

---

### POST `/api/upload_and_parse_resume.php`
Upload and parse resume in one request.

**Request Body:**
Form-data:
```
resume_file: resume.pdf
```

**Response:**
```json
{
  "success": true,
  "upload_id": 789,
  "parsed_data": {...},
  "message": "Resume uploaded and parsed"
}
```

**Constraints:**
- Max size: 10MB
- Allowed types: pdf, docx, doc

---

## User APIs

### GET `/api/user_profile.php`
Get current user profile.

**Response:**
```json
{
  "success": true,
  "user": {
    "user_id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2025-01-01 00:00:00",
    "profile_picture": "/uploads/profiles/user_1.jpg"
  }
}
```

---

### POST `/api/update_profile.php`
Update user profile.

**Request Body:**
```json
{
  "name": "John Doe Updated",
  "email": "newemail@example.com"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Profile updated successfully"
}
```

---

## Error Codes

| Code | Description |
|------|-------------|
| `AUTH_REQUIRED` | Authentication required |
| `INVALID_REQUEST` | Invalid request format |
| `MISSING_PARAMETERS` | Required parameters missing |
| `INVALID_PARAMETERS` | Invalid parameter values |
| `PERMISSION_DENIED` | User doesn't have permission |
| `RESOURCE_NOT_FOUND` | Requested resource not found |
| `DATABASE_ERROR` | Database operation failed |
| `FILE_UPLOAD_ERROR` | File upload failed |
| `INVALID_FILE_TYPE` | Unsupported file type |
| `FILE_TOO_LARGE` | File exceeds size limit |
| `API_KEY_MISSING` | AI API key not configured |
| `AI_ERROR` | AI service error |
| `EXPORT_FAILED` | Export operation failed |

---

## Rate Limiting

Currently no rate limiting is implemented. Consider implementing for production:
- User: 100 requests/hour
- AI endpoints: 20 requests/hour
- Export endpoints: 30 requests/hour

---

## Testing Endpoints

### Using cURL

**Test Login:**
```bash
curl -X POST http://localhost/resume_builder/auth/login.php \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"test123"}'
```

**Test Create Resume:**
```bash
curl -X POST http://localhost/resume_builder/api/save_resume.php \
  -H "Content-Type: application/json" \
  -b cookies.txt \
  -d '{"template_id":1,"resume_data":{...}}'
```

### Using JavaScript

```javascript
// Login
const login = async () => {
  const response = await fetch('/auth/login.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      email: 'test@example.com',
      password: 'test123'
    })
  });
  return await response.json();
};

// Save Resume
const saveResume = async (resumeData) => {
  const response = await fetch('/api/save_resume.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      template_id: 1,
      resume_data: resumeData
    })
  });
  return await response.json();
};
```

---

## Changelog

### Version 1.0.0
- Initial API documentation
- All core endpoints documented

---

## Support

For API issues or questions:
- GitHub Issues: https://github.com/yourusername/resume_builder/issues
- Email: ratheneshsg@gmail.com

---

**Last Updated:** December 16, 2025
