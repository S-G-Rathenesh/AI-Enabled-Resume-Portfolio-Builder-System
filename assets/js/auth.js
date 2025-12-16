// Subtle interactive effects for auth pages
document.addEventListener('DOMContentLoaded', ()=>{
  const card = document.querySelector('.auth-card');
  if(!card) return;

  // Parallax tilt on mouse move
  card.addEventListener('mousemove', e=>{
    const rect = card.getBoundingClientRect();
    const x = (e.clientX - rect.left) / rect.width - 0.5;
    const y = (e.clientY - rect.top) / rect.height - 0.5;
    card.style.transform = `perspective(900px) rotateX(${ -y * 6 }deg) rotateY(${ x * 8 }deg)`;
  });
  card.addEventListener('mouseleave', ()=>{ card.style.transform = 'none'; });

  // Simple form floating label support for older browsers
  document.querySelectorAll('.field input').forEach(inp=>{
    inp.addEventListener('focus', ()=> inp.classList.add('focused'));
    inp.addEventListener('blur', ()=>{ if(!inp.value) inp.classList.remove('focused'); });
  });
});
