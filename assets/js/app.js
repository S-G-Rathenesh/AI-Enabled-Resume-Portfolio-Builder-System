// app.js: handles live preview and save/update via fetch
function safeJsonParse(txt){ try{return JSON.parse(txt);}catch(e){return null;} }

function buildPreviewFromForm(){
  const data = {
    full_name: document.getElementById('full_name')?.value || '',
    email: document.getElementById('email')?.value || '',
    phone: document.getElementById('phone')?.value || '',
    summary: document.getElementById('summary')?.value || '',
    education: readEducationEntries(),
    experience: readExperienceEntries(),
    skills: (document.getElementById('skills')?.value || '').split(',').map(s=>s.trim()).filter(Boolean),
    profile_image: window.currentProfileImage || ''
  };
  return data;
}

function renderPreview(data){
  const root = document.getElementById('preview-root');
  if(!root) return;
  root.innerHTML = '';
  if (data.profile_image) {
    const img = document.createElement('img'); img.src = data.profile_image; img.style.maxWidth='120px'; img.style.float='right'; img.style.marginLeft='8px'; root.appendChild(img);
  }
  const h = document.createElement('h2'); h.textContent = data.full_name || 'Full name'; root.appendChild(h);
  const meta = document.createElement('div'); meta.className='meta'; meta.textContent = (data.email||'') + ' | ' + (data.phone||''); root.appendChild(meta);
  const p = document.createElement('p'); p.textContent = data.summary || ''; root.appendChild(p);
  if(data.experience && data.experience.length){
    const exh = document.createElement('h4'); exh.textContent='Experience'; root.appendChild(exh);
    const ul = document.createElement('ul'); data.experience.forEach(e=>{ const li=document.createElement('li'); li.textContent=(e.role||'')+' @ '+(e.company||'')+' ('+(e.years||'')+')'; ul.appendChild(li); }); root.appendChild(ul);
  }
  if(data.education && data.education.length){
    const edh = document.createElement('h4'); edh.textContent='Education'; root.appendChild(edh);
    const ul = document.createElement('ul'); data.education.forEach(e=>{ const li=document.createElement('li'); li.textContent=(e.degree||'')+' - '+(e.school||'')+' ('+(e.year||'')+')'; ul.appendChild(li); }); root.appendChild(ul);
  }
  if(data.skills && data.skills.length){
    const sh = document.createElement('h4'); sh.textContent='Skills'; root.appendChild(sh);
    const p = document.createElement('p'); p.textContent = data.skills.join(', '); root.appendChild(p);
  }
}

function attachPreviewListeners(){
  ['full_name','email','phone','summary','education','experience','skills'].forEach(id=>{
    const el = document.getElementById(id);
    if(el) el.addEventListener('input', ()=> renderPreview(buildPreviewFromForm()));
  });
  // initial render
  renderPreview(buildPreviewFromForm());
}

function populateResumeForm(data){
  if(!data) return;
  document.getElementById('full_name').value = data.full_name || '';
  document.getElementById('email').value = data.email || '';
  document.getElementById('phone').value = data.phone || '';
  document.getElementById('summary').value = data.summary || '';
  document.getElementById('education').value = JSON.stringify(data.education || []);
  document.getElementById('experience').value = JSON.stringify(data.experience || []);
  document.getElementById('skills').value = (data.skills || []).join(',');
  renderPreview(data);
}

async function saveResume(ev){
  ev.preventDefault();
  const title = document.getElementById('title').value || 'Untitled';
  const payload = { title, data: buildPreviewFromForm() };
  const res = await fetch(SAVE_API, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  const j = await res.json();
  if (j.success) { location.href = (window.BASE_URL || '') + '/dashboard/dashboard.php'; }
  else alert(j.error||'Save failed');
  return false;
}

async function updateResume(ev, id){
  ev.preventDefault();
  const title = document.getElementById('title').value || 'Untitled';
  const payload = { id, title, data: buildPreviewFromForm() };
  const res = await fetch(UPDATE_API, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload) });
  const j = await res.json();
  if (j.success) { location.href = (window.BASE_URL || '') + '/dashboard/dashboard.php'; }
  else alert(j.error||'Update failed');
  return false;
}

document.addEventListener('DOMContentLoaded', attachPreviewListeners);

// Dynamic education/experience helpers
function createEducationNode(entry={school:'',degree:'',year:''}){
  const wrapper = document.createElement('div'); wrapper.className='edu-entry';
  wrapper.innerHTML = `
    <input class="edu-school" placeholder="School" value="${entry.school||''}" />
    <input class="edu-degree" placeholder="Degree" value="${entry.degree||''}" />
    <input class="edu-year" placeholder="Year" value="${entry.year||''}" />
    <button type="button" class="btn small" onclick="this.parentNode.remove()">Remove</button>
  `;
  return wrapper;
}

function addEducationEntry(entry){
  const list = document.getElementById('education-list');
  list.appendChild(createEducationNode(entry));
}

function readEducationEntries(){
  const out = [];
  document.querySelectorAll('#education-list .edu-entry').forEach(node=>{
    const school = node.querySelector('.edu-school').value;
    const degree = node.querySelector('.edu-degree').value;
    const year = node.querySelector('.edu-year').value;
    if (school || degree || year) out.push({school,degree,year});
  });
  return out;
}

function createExperienceNode(entry={company:'',role:'',years:'',details:''}){
  const wrapper = document.createElement('div'); wrapper.className='exp-entry';
  wrapper.innerHTML = `
    <input class="exp-company" placeholder="Company" value="${entry.company||''}" />
    <input class="exp-role" placeholder="Role" value="${entry.role||''}" />
    <input class="exp-years" placeholder="Years" value="${entry.years||''}" />
    <textarea class="exp-details" placeholder="Details">${entry.details||''}</textarea>
    <button type="button" class="btn small" onclick="this.parentNode.remove()">Remove</button>
  `;
  return wrapper;
}

function addExperienceEntry(entry){
  const list = document.getElementById('experience-list');
  list.appendChild(createExperienceNode(entry));
}

function readExperienceEntries(){
  const out = [];
  document.querySelectorAll('#experience-list .exp-entry').forEach(node=>{
    const company = node.querySelector('.exp-company').value;
    const role = node.querySelector('.exp-role').value;
    const years = node.querySelector('.exp-years').value;
    const details = node.querySelector('.exp-details').value;
    if (company || role || years || details) out.push({company,role,years,details});
  });
  return out;
}

// Populate dynamic lists for edit page
window.populateResumeForm = function(data){
  if(!data) return;
  document.getElementById('full_name').value = data.full_name || '';
  document.getElementById('email').value = data.email || '';
  document.getElementById('phone').value = data.phone || '';
  document.getElementById('summary').value = data.summary || '';
  document.getElementById('skills').value = (data.skills || []).join(',');
  window.currentProfileImage = data.profile_image || '';
  const ed = data.education || [];
  const ex = data.experience || [];
  const el = document.getElementById('education-list'); el.innerHTML=''; ed.forEach(e=>addEducationEntry(e));
  const xl = document.getElementById('experience-list'); xl.innerHTML=''; ex.forEach(e=>addExperienceEntry(e));
  renderPreview(buildPreviewFromForm());
}

// Profile upload helper
async function uploadProfileImageIfNeeded(){
  const input = document.getElementById('profile_image');
  if (!input || !input.files || !input.files.length) return window.currentProfileImage || '';
  const f = input.files[0];
  const fd = new FormData(); fd.append('profile_image', f);
  const res = await fetch((window.BASE_URL || '') + '/api/upload_profile.php', { method:'POST', body: fd });
  const j = await res.json();
  if (j.success) { window.currentProfileImage = j.url; return j.url; }
  alert('Image upload failed: ' + (j.error||'unknown'));
  return '';
}

// override save/update to upload image first
const _saveResume = saveResume;
saveResume = async function(ev){
  ev.preventDefault();
  await uploadProfileImageIfNeeded();
  return _saveResume(ev);
}

const _updateResume = updateResume;
updateResume = async function(ev, id){
  ev.preventDefault();
  await uploadProfileImageIfNeeded();
  return _updateResume(ev, id);
}
