// Dashboard interactions: modal handling and sample template click
document.addEventListener('DOMContentLoaded', ()=>{
  const createBtn = document.getElementById('create-resume-btn');
  const modal = document.getElementById('quick-create-modal');
  const backdrop = document.getElementById('modal-backdrop');
  const closeBtn = document.getElementById('modal-close');
  const templateCards = document.querySelectorAll('.template-card');

  function openModal(){ backdrop.classList.add('show'); }
  function closeModal(){ backdrop.classList.remove('show'); }

  if (createBtn) createBtn.addEventListener('click', openModal);
  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  backdrop.addEventListener('click', (e)=>{ if(e.target===backdrop) closeModal(); });

  // Allow clicking a card to follow its internal link if present (preserve anchor behavior)
  templateCards.forEach(card=>{
    card.addEventListener('click', (e)=>{
      // If clicking a real anchor, let it proceed
      const anchor = card.querySelector('a.template-link');
      if (anchor && anchor.href) {
        // follow the anchor
        window.location.href = anchor.href;
      }
    });
  });

  // Simple animation for stat numbers
  document.querySelectorAll('.stat .num').forEach(el=>{
    const target = +el.dataset.target || 0;
    let cur = 0; const step = Math.ceil(target/30);
    const iv = setInterval(()=>{ cur += step; if(cur>=target){ el.textContent=target; clearInterval(iv);} else el.textContent = cur; }, 25);
  });
});
