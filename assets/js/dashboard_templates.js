document.addEventListener('DOMContentLoaded', ()=>{
  // Preview modal: simple image zoom-in
  document.querySelectorAll('.preview-btn').forEach(btn=>{
    btn.addEventListener('click', (e)=>{
      const article = e.target.closest('article');
      const img = article.querySelector('img');
      if (!img) return;
      const src = img.getAttribute('src');
      const modal = document.createElement('div');
      modal.style.position='fixed';modal.style.inset=0;modal.style.background='rgba(2,6,23,0.6)';modal.style.display='flex';modal.style.alignItems='center';modal.style.justifyContent='center';modal.style.zIndex=9999;
      const im = document.createElement('img'); im.src = src; im.style.maxWidth='90%'; im.style.maxHeight='90%'; im.style.borderRadius='12px'; im.style.boxShadow='0 30px 60px rgba(2,6,23,0.6)';
      modal.appendChild(im);
      modal.addEventListener('click', ()=>document.body.removeChild(modal));
      document.body.appendChild(modal);
    });
  });

  // simple count animation for resumes
  const el = document.getElementById('resumesCount');
  if (el) {
    const target = parseInt(el.innerText||0,10)||0;
    let v=0; const id = setInterval(()=>{ if (v>=target) clearInterval(id); el.innerText = ++v; }, 40);
  }
});
