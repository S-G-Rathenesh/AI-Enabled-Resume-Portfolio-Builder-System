// Shared Gemini AI helper. Uses server proxy to avoid exposing API key.
const GEMINI_PROXY_URL = "/resume_builder/api/handler.php";

async function callAI(promptText) {
  try {
    const response = await fetch(GEMINI_PROXY_URL, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ prompt: promptText })
    });

    if (response.status === 404) {
      throw new Error("AI server unreachable");
    }
    if (!response.ok) {
      const msg = await response.text().catch(() => "");
      throw new Error(msg || "AI request failed");
    }

    const data = await response.json();
    // Gemini JSON structure
    const output = data?.candidates?.[0]?.content?.parts?.[0]?.text || data?.response || data?.output;
    if (output) return output;
    throw new Error(data && data.error ? data.error : "No AI content");
  } catch (error) {
    console.error("AI ERROR:", error);
    alert("\uD83D\uDD34 AI Error: " + error.message);
    return "";
  }
}

// Auto-wire buttons with class .ai-btn and data-field attribute
(function(){
  const buttons = document.querySelectorAll('.ai-btn');
  if (!buttons.length) return;
  buttons.forEach(btn => {
    btn.addEventListener('click', async (e) => {
      const fieldId = e.currentTarget.dataset.field;
      if (!fieldId) return;
      const el = document.getElementById(fieldId);
      if (!el) { alert('Field not found: ' + fieldId); return; }
      const newText = await callAI(el.value || '');
      if (newText && newText.trim() !== '') {
        el.value = newText;
        // trigger input event so previews update if listeners exist
        el.dispatchEvent(new Event('input'));
      }
    });
  });
})();
