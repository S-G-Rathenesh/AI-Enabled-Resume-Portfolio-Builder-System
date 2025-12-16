This folder contains generated resume templates for the builder.

Each template is in `resume/resume_templates/templateNN/` and should include:
- `index.html` : editable HTML template used by the editor.
- `template.docx` : optional Word source (place a base DOCX here if you have one).
- `preview.png` : optional preview image shown in the dashboard.

The project will save edits under `users/{user_id}/resumes/{resume_id}/` as:
- `resume.html` (the edited HTML)
- `resume.json` (meta)
- `resume.docx` and `resume.pdf` when exported

To regenerate or customize templates, edit the `index.html` files in each template folder.
