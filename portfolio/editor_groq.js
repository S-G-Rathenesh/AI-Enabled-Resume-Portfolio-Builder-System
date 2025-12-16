/**
 * Portfolio Editor - Groq-Powered Resume Extraction
 * Uses direct file upload with PDF/DOCX parsing
 */

document.addEventListener("DOMContentLoaded", () => {
  const fileInput = document.getElementById("resumeUpload");
  const statusEl = document.getElementById("uploadStatus");
  const loadingEl = document.getElementById("loading");
  const dropArea = document.getElementById("dropArea");

  if (!fileInput) {
    console.warn("resumeUpload input not found");
    return;
  }

  // File input change handler
  fileInput.addEventListener("change", function () {
    const file = this.files && this.files[0];
    if (file) uploadResume(file);
  });

  // Drag & Drop handlers
  if (dropArea) {
    dropArea.onclick = () => fileInput.click();
    
    dropArea.ondragover = (e) => {
      e.preventDefault();
      dropArea.style.borderColor = "#10b981";
      dropArea.style.backgroundColor = "#f0fdf4";
    };
    
    dropArea.ondragleave = () => {
      dropArea.style.borderColor = "#3E72FF";
      dropArea.style.backgroundColor = "#f8fbff";
    };
    
    dropArea.ondrop = (e) => {
      e.preventDefault();
      dropArea.style.borderColor = "#3E72FF";
      dropArea.style.backgroundColor = "#f8fbff";
      const file = e.dataTransfer.files && e.dataTransfer.files[0];
      if (file) uploadResume(file);
    };
  }

  function setStatus(message, type = "info") {
    if (statusEl) {
      const colors = {
        success: "#10b981",
        error: "#ef4444",
        info: "#3498db"
      };
      const icons = {
        success: "✅",
        error: "❌",
        info: "ℹ️"
      };
      statusEl.innerHTML = `<span style="color:${colors[type]}; font-weight:bold;">${icons[type]} ${message}</span>`;
    }
  }

  async function uploadResume(file) {
    console.log("📤 Uploading resume:", file.name);

    // Validate file
    if (file.size > 10 * 1024 * 1024) {
      setStatus("File too large (max 10MB)", "error");
      return;
    }

    const ext = file.name.split('.').pop().toLowerCase();
    if (!['pdf', 'docx', 'doc'].includes(ext)) {
      setStatus("Please upload a PDF or DOCX file", "error");
      return;
    }

    // Show loader
    if (loadingEl) {
      loadingEl.style.display = "block";
    }
    setStatus("⏳ Extracting using Gemini AI... Please wait", "info");

    try {
      const formData = new FormData();
      formData.append("resume", file);

      // First extract text from file
      const extractResponse = await fetch("upload_resume.php", {
        method: "POST",
        body: formData
      });

      const extractData = await extractResponse.json();
      console.log("Extract Response:", extractData);

      if (extractData.status === "success" && extractData.data) {
        const data = extractData.data;
        
        if (loadingEl) loadingEl.style.display = "none";
        setStatus("✅ Auto-fill completed successfully!", "success");
        
        fillResumeFields(data);
      } else {
        if (loadingEl) loadingEl.style.display = "none";
        setStatus("❌ Failed: " + (extractData.message || "Unknown error"), "error");
      }
    }
    catch(error){
      if (loadingEl) loadingEl.style.display = "none";
      setStatus("❌ Gemini AI Error", "error");
      console.error(error);
    }
  }

  // Autofill function
  function fillResumeFields(data){
    if(data.name || data.full_name) {
      const nameField = document.querySelector("#name") || 
                        document.querySelector("#full_name") ||
                        document.querySelector("input[name='fullname']") || 
                        document.querySelector("input[name='full_name']");
      if (nameField) nameField.value = data.name || data.full_name || "";
    }
    if(data.title || data.professional_title) {
      const titleField = document.querySelector("#title") || 
                         document.querySelector("#professional_title") ||
                         document.querySelector("input[name='professional_title']") || 
                         document.querySelector("#pro_title");
      if (titleField) titleField.value = data.title || data.professional_title || "";
    }
    if(data.summary) {
      const summaryField = document.querySelector("#summary") || 
                           document.querySelector("textarea[name='summary']");
      if (summaryField) summaryField.value = data.summary;
    }
    if(data.skills) {
      const skillsField = document.querySelector("#skills") || 
                          document.querySelector("textarea[name='skills']");
      if (skillsField) {
        skillsField.value = Array.isArray(data.skills) ? data.skills.join(", ") : data.skills;
      }
    }
    if(data.experience) {
      const experienceField = document.querySelector("#experience") || 
                              document.querySelector("textarea[name='experience']");
      if (experienceField) experienceField.value = data.experience;
    }

    // Trigger preview update if available
    if (typeof previewPortfolio === "function") {
      setTimeout(previewPortfolio, 500);
    }
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
});
