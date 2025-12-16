document.addEventListener("DOMContentLoaded", () => {
  const fileInput = document.getElementById("resumeUpload");
  const statusEl = document.getElementById("uploadStatus");

  // Portfolio editor uses these IDs
  const nameField = document.getElementById("name");
  const titleField = document.getElementById("title");
  const summaryField = document.getElementById("summary");
  const skillsField = document.getElementById("skills");
  
  // Additional fields if available
  const emailField = document.querySelector("#email") || 
                     document.querySelector("[name='email']");
                     
  const phoneField = document.querySelector("#phone") || 
                     document.querySelector("[name='phone']");
                     
  const educationField = document.querySelector("#education") || 
                         document.querySelector("[name='education']");
                         
  const experienceField = document.querySelector("#experience") || 
                          document.querySelector("[name='experience']");

  if (!fileInput) {
    console.warn("resumeUpload input not found");
    return;
  }

  // Debug: Log found fields
  console.log("Portfolio Editor fields detected:", {
    nameField: !!nameField ? nameField.id || nameField.name : 'NOT FOUND',
    titleField: !!titleField ? titleField.id || titleField.name : 'NOT FOUND',
    summaryField: !!summaryField ? summaryField.id || summaryField.name : 'NOT FOUND',
    skillsField: !!skillsField ? skillsField.id || skillsField.name : 'NOT FOUND',
    emailField: !!emailField ? emailField.id || emailField.name : 'NOT FOUND',
    phoneField: !!phoneField ? phoneField.id || phoneField.name : 'NOT FOUND',
    educationField: !!educationField ? educationField.id || educationField.name : 'NOT FOUND',
    experienceField: !!experienceField ? experienceField.id || experienceField.name : 'NOT FOUND'
  });

    fileInput.addEventListener("change", function(){
    const file = this.files[0];
    if (file) uploadResume(file);
    });

  function extract(text, field) {
    if (!text) return "";
    
    console.log(`Extracting "${field}" from text...`);
    
    // Normalize the field name for matching
    const fieldNormalized = field.toLowerCase().trim();
    
    // Try multiple regex patterns
    const patterns = [
      // Pattern 1: "Field Name: value" (most common)
      new RegExp(`^\\s*${field}\\s*:\\s*(.+?)(?=^\\s*\\w+\\s*:|$)`, "im"),
      // Pattern 2: "FIELD_NAME: value"
      new RegExp(`^\\s*${field.toUpperCase()}\\s*:\\s*(.+?)(?=^\\s*\\w+\\s*:|$)`, "im"),
      // Pattern 3: Case insensitive with flexible spacing
      new RegExp(`${field}\\s*[:\\-]\\s*([^\\n]+)`, "i"),
      // Pattern 4: Field on one line, value on next
      new RegExp(`^\\s*${field}\\s*$\\s*^\\s*(.+)`, "im")
    ];
    
    for (let pattern of patterns) {
      const match = text.match(pattern);
      if (match && match[1]) {
        let value = match[1]
          .trim()
          .replace(/[\n\r]+/g, " ")  // Replace newlines with space
          .replace(/^[-:*\s]+/, "")  // Remove leading punctuation
          .replace(/[-:*\s]+$/, "")  // Remove trailing punctuation
          .replace(/\s+/g, " ")      // Normalize spaces
          .trim();
        
        if (value && value.length > 0) {
          console.log(`Found "${field}":`, value.substring(0, 100));
          return value;
        }
      }
    }
    
    console.log(`Could not extract "${field}"`);
    return "";
  }

  function setStatus(message, type = "info") {
    if (statusEl) {
      const color = type === "success" ? "#10b981" : type === "error" ? "#ef4444" : "#f59e0b";
      const icon = type === "success" ? "✅" : type === "error" ? "❌" : "⏳";
      statusEl.innerHTML = `<span style="color:${color}; font-weight:bold; display:flex; align-items:center; gap:8px;"><span>${icon}</span>${message}</span>`;
    }
  }

  function fillExperience(list) {
    const container = document.getElementById("experienceContainer");
    if (!container) return;
    container.innerHTML = "";
    list.forEach((item) => {
      const box = document.createElement("div");
      box.className = "item-box";
      box.innerHTML = `
        <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Company Name" value="${(item.company || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Position" value="${(item.role || item.position || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Duration" value="${(item.years || item.duration || "").replace(/"/g, "&quot;")}">
        </div>
        <textarea class="form-textarea" placeholder="Description" style="min-height: 60px;">${(item.description || "").replace(/</g, "&lt;").replace(/>/g, "&gt;")}</textarea>
      `;
      container.appendChild(box);
    });
  }

  function fillProjects(list) {
    const container = document.getElementById("projectsContainer");
    if (!container) return;
    container.innerHTML = "";
    list.forEach((item) => {
      const box = document.createElement("div");
      box.className = "item-box";
      box.innerHTML = `
        <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Project Title" value="${(item.title || item.name || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Project Link" value="${(item.link || item.url || "").replace(/"/g, "&quot;")}">
        </div>
        <textarea class="form-textarea" placeholder="Description" style="min-height: 60px;">${(item.description || "").replace(/</g, "&lt;").replace(/>/g, "&gt;")}</textarea>
      `;
      container.appendChild(box);
    });
  }

  function fillEducation(list) {
    const container = document.getElementById("educationContainer");
    if (!container) return;
    container.innerHTML = "";
    list.forEach((item) => {
      const box = document.createElement("div");
      box.className = "item-box";
      box.innerHTML = `
        <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="School/University" value="${(item.school || item.institution || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Degree/Certification" value="${(item.degree || item.title || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Year" value="${(item.year || item.date || "").replace(/"/g, "&quot;")}">
        </div>
      `;
      container.appendChild(box);
    });
  }

  function fillCertifications(list) {
    const container = document.getElementById("certificationsContainer");
    if (!container) return;
    container.innerHTML = "";
    list.forEach((item) => {
      const box = document.createElement("div");
      box.className = "item-box";
      box.innerHTML = `
        <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Certification Name" value="${(item.name || item.title || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Issuing Organization" value="${(item.issuer || item.organization || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Date" value="${(item.date || item.year || "").replace(/"/g, "&quot;")}">
        </div>
      `;
      container.appendChild(box);
    });
  }

  function fillLanguages(list) {
    const container = document.getElementById("languagesContainer");
    if (!container) return;
    container.innerHTML = "";
    list.forEach((item) => {
      const box = document.createElement("div");
      box.className = "item-box";
      box.innerHTML = `
        <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Language" value="${(item.name || item.language || "").replace(/"/g, "&quot;")}">
        </div>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Proficiency Level" value="${(item.level || item.proficiency || "").replace(/"/g, "&quot;")}">
        </div>
      `;
      container.appendChild(box);
    });
  }

  function fillAchievements(list) {
    const container = document.getElementById("achievementsContainer");
    if (!container) return;
    container.innerHTML = "";
    list.forEach((item) => {
      const box = document.createElement("div");
      box.className = "item-box";
      box.innerHTML = `
        <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Achievement Title" value="${(item.title || "").replace(/"/g, "&quot;")}">
        </div>
        <textarea class="form-textarea" placeholder="Description" style="min-height: 60px;">${(item.description || "").replace(/</g, "&lt;").replace(/>/g, "&gt;")}</textarea>
      `;
      container.appendChild(box);
    });
  }

  function fillInterests(list) {
    const container = document.getElementById("interestsContainer");
    if (!container) return;
    container.innerHTML = "";
    list.forEach((item) => {
      const box = document.createElement("div");
      box.className = "item-box";
      box.innerHTML = `
        <button class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
        <div class="form-group" style="margin-bottom: 10px;">
          <input type="text" class="form-input" placeholder="Interest" value="${(item.name || item || "").replace(/"/g, "&quot;")}">
        </div>
      `;
      container.appendChild(box);
    });
  }

  // Drag & Drop
  const dropArea = document.getElementById("dropArea");
  if (dropArea) {
    dropArea.onclick = () => fileInput.click();
    
    dropArea.ondragover = (e) => {
      e.preventDefault();
      dropArea.style.borderColor = "green";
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

      function uploadResume(file) {
      let formData = new FormData();
      formData.append("resume", file);

      setStatus("Extracting resume using Gemini AI... ⏳", "info");

      fetch("../process_resume.php", {
        method: "POST",
        body: formData
      })
      .then(res => res.json())
      .then(data => {
        console.log("Response from process_resume.php:", data);
        
        if (data.error) {
          setStatus("❌ AI Error: " + data.error, "error");
          console.error("Error:", data.error);
          return;
        }

        if (data.status !== "success" || !data.ai) {
          setStatus("❌ Invalid AI response format", "error");
          console.error("Invalid response:", data);
          return;
        }

        const text = data.ai;
        console.log("Raw AI Response:", text);
        console.log("Response length:", text.length);
        console.log("Response preview:", text.substring(0, 500));

        let filledCount = 0;
        
        if (nameField) {
          const name = extract(text, "Full Name");
          if (name && name.length > 0) {
            nameField.value = name;
            nameField.dispatchEvent(new Event("change", { bubbles: true }));
            nameField.dispatchEvent(new Event("input", { bubbles: true }));
            filledCount++;
            console.log("✓ Set Full Name:", name);
          } else {
            console.log("✗ No Full Name extracted");
          }
        }
        if (titleField) {
          const title = extract(text, "Professional Title");
          if (title && title.length > 0) {
            titleField.value = title;
            titleField.dispatchEvent(new Event("change", { bubbles: true }));
            titleField.dispatchEvent(new Event("input", { bubbles: true }));
            filledCount++;
            console.log("✓ Set Professional Title:", title);
          } else {
            console.log("✗ No Professional Title extracted");
          }
        }
        if (summaryField) {
          const summary = extract(text, "Professional Summary");
          if (summary && summary.length > 0) {
            summaryField.value = summary;
            summaryField.dispatchEvent(new Event("change", { bubbles: true }));
            summaryField.dispatchEvent(new Event("input", { bubbles: true }));
            filledCount++;
            console.log("✓ Set Professional Summary:", summary);
          } else {
            console.log("✗ No Professional Summary extracted");
          }
        }
        if (skillsField) {
          const skills = extract(text, "Skills");
          if (skills && skills.length > 0) {
            skillsField.value = skills;
            skillsField.dispatchEvent(new Event("change", { bubbles: true }));
            skillsField.dispatchEvent(new Event("input", { bubbles: true }));
            filledCount++;
            console.log("✓ Set Skills:", skills);
          } else {
            console.log("✗ No Skills extracted");
          }
        }
        
        // Extract and populate dynamic sections
        // Experience
        try {
          const experienceMatch = text.match(/Experience[\s\S]{0,20}?\[([\s\S]*?)\]/i);
          if (experienceMatch && experienceMatch[1]) {
            const experienceData = JSON.parse("[" + experienceMatch[1] + "]");
            if (Array.isArray(experienceData) && experienceData.length > 0) {
              fillExperience(experienceData);
              filledCount++;
              console.log("✓ Populated Experience:", experienceData.length, "items");
            }
          }
        } catch (e) {
          console.log("Could not parse Experience data");
        }

        // Projects
        try {
          const projectsMatch = text.match(/Projects?[\s\S]{0,20}?\[([\s\S]*?)\]/i);
          if (projectsMatch && projectsMatch[1]) {
            const projectsData = JSON.parse("[" + projectsMatch[1] + "]");
            if (Array.isArray(projectsData) && projectsData.length > 0) {
              fillProjects(projectsData);
              filledCount++;
              console.log("✓ Populated Projects:", projectsData.length, "items");
            }
          }
        } catch (e) {
          console.log("Could not parse Projects data");
        }

        // Education
        try {
          const educationMatch = text.match(/Education[\s\S]{0,20}?\[([\s\S]*?)\]/i);
          if (educationMatch && educationMatch[1]) {
            const educationData = JSON.parse("[" + educationMatch[1] + "]");
            if (Array.isArray(educationData) && educationData.length > 0) {
              fillEducation(educationData);
              filledCount++;
              console.log("✓ Populated Education:", educationData.length, "items");
            }
          }
        } catch (e) {
          console.log("Could not parse Education data");
        }

        // Certifications
        try {
          const certificationsMatch = text.match(/Certifications?[\s\S]{0,20}?\[([\s\S]*?)\]/i);
          if (certificationsMatch && certificationsMatch[1]) {
            const certificationsData = JSON.parse("[" + certificationsMatch[1] + "]");
            if (Array.isArray(certificationsData) && certificationsData.length > 0) {
              fillCertifications(certificationsData);
              filledCount++;
              console.log("✓ Populated Certifications:", certificationsData.length, "items");
            }
          }
        } catch (e) {
          console.log("Could not parse Certifications data");
        }

        // Languages
        try {
          const languagesMatch = text.match(/Languages?[\s\S]{0,20}?\[([\s\S]*?)\]/i);
          if (languagesMatch && languagesMatch[1]) {
            const languagesData = JSON.parse("[" + languagesMatch[1] + "]");
            if (Array.isArray(languagesData) && languagesData.length > 0) {
              fillLanguages(languagesData);
              filledCount++;
              console.log("✓ Populated Languages:", languagesData.length, "items");
            }
          }
        } catch (e) {
          console.log("Could not parse Languages data");
        }

        // Achievements
        try {
          const achievementsMatch = text.match(/Achievements?[\s\S]{0,20}?\[([\s\S]*?)\]/i);
          if (achievementsMatch && achievementsMatch[1]) {
            const achievementsData = JSON.parse("[" + achievementsMatch[1] + "]");
            if (Array.isArray(achievementsData) && achievementsData.length > 0) {
              fillAchievements(achievementsData);
              filledCount++;
              console.log("✓ Populated Achievements:", achievementsData.length, "items");
            }
          }
        } catch (e) {
          console.log("Could not parse Achievements data");
        }

        // Interests
        try {
          const interestsMatch = text.match(/Interests?[\s\S]{0,20}?\[([\s\S]*?)\]/i);
          if (interestsMatch && interestsMatch[1]) {
            const interestsData = JSON.parse("[" + interestsMatch[1] + "]");
            if (Array.isArray(interestsData) && interestsData.length > 0) {
              fillInterests(interestsData);
              filledCount++;
              console.log("✓ Populated Interests:", interestsData.length, "items");
            }
          }
        } catch (e) {
          console.log("Could not parse Interests data");
        }
        
        console.log("Total fields/sections filled:", filledCount);
        
        // Trigger preview refresh if function exists
        if (typeof previewPortfolio === "function") {
          console.log("Triggering preview refresh...");
          previewPortfolio();
        }
        
        if (filledCount > 0) {
          setStatus("Resume Auto-Filled Successfully! ✅ (" + filledCount + " sections/fields)", "success");
        } else {
          setStatus("⚠️ Resume parsed but no fields matched. Check console for details.", "info");
        }
      })
      .catch(err => {
        console.error("Upload error:", err);
        setStatus("❌ AI error: " + err.message, "error");
      });
      }
});
