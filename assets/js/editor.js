document.addEventListener('DOMContentLoaded', ()=>{
  const fields = {
    name: document.getElementById('field-name'),
    summary: document.getElementById('field-summary'),
    experience: document.getElementById('field-experience'),
    skills: document.getElementById('field-skills'),
    education: document.getElementById('field-education'),
  };
  const preview = document.getElementById('live-preview');

  function render() {
    const html = `
      <div style="font-family:Inter,Arial;max-width:760px;margin:0 auto;padding:24px">
        <h1 style="margin:0 0 6px">${escapeHtml(fields.name.value)}</h1>
        <p style="color:#6b7280;margin-top:6px">${escapeHtml(fields.summary.value)}</p>
        <h3 style="margin-top:18px">Experience</h3>
        <p>${escapeHtml(fields.experience.value)}</p>
        <h3 style="margin-top:12px">Skills</h3>
        <p>${escapeHtml(fields.skills.value)}</p>
        <h3 style="margin-top:12px">Education</h3>
        <p>${escapeHtml(fields.education.value)}</p>
      </div>
    `;
    preview.innerHTML = html;
  }

  function escapeHtml(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

  Object.values(fields).forEach(f=>f && f.addEventListener('input', render));
  render();

  // export handlers
  const exportPdf = document.getElementById('export-pdf');
  const exportDocx = document.getElementById('export-docx');
  async function ensureSavedAndExport(endpoint){
    // save current content as resume via API then open export endpoint
    const payload = { title: fields.name.value || 'Untitled', data: { resume_html: document.getElementById('live-preview').innerHTML } };
    try{
      const base = (window.BASE_URL || '');
      const res = await fetch(base + '/api/save_resume.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
      const j = await res.json();
      if (!j.success) return alert('Save failed: '+(j.error||'unknown'));
      const id = j.id || j.resume_id || j.created_id || j.insert_id || j.insertId || j.resumeId || j.new_id;
      // fallback: open export with no id
      const base = (window.BASE_URL || '');
      const url = id ? (base + `/api/${endpoint}?id=${encodeURIComponent(id)}`) : (base + `/api/${endpoint}`);
      window.open(url, '_blank');
    }catch(e){ alert('Export failed: '+e.message); }
  }
  if (exportPdf) exportPdf.addEventListener('click', ()=> ensureSavedAndExport('export_pdf.php'));
  if (exportDocx) exportDocx.addEventListener('click', ()=> ensureSavedAndExport('export_docx.php'));
});
