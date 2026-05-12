// ============================================================
//  js/app.js — SMART EXAM ANALYZER Core JS
// ============================================================

// FIXED API PATH FOR PROJECT FOLDER WITH SPACE
const API = "http://localhost/smart_exam_analyzer/backend/api";

// ============================================================
//  API HELPERS
// ============================================================

async function apiFetch(endpoint, options = {}) {
  try {
    const res = await fetch(API + endpoint, {
      credentials: "include",
      headers: {
        "Content-Type": "application/json",
        ...(options.headers || {}),
      },
      ...options,
    });

    const text = await res.text();

    try {
      return JSON.parse(text);
    } catch {
      return {
        success: false,
        message: "Server returned non-JSON response. Check PHP error/API path.",
        data: text,
      };
    }
  } catch (err) {
    return {
      success: false,
      message: "Network error: " + err.message,
      data: [],
    };
  }
}

async function apiPost(endpoint, body) {
  return apiFetch(endpoint, {
    method: "POST",
    body: JSON.stringify(body),
  });
}

async function apiUpload(endpoint, formData) {
  try {
    const res = await fetch(API + endpoint, {
      method: "POST",
      credentials: "include",
      body: formData,
    });

    const text = await res.text();

    try {
      return JSON.parse(text);
    } catch {
      return {
        success: false,
        message: "Upload failed: server returned non-JSON response.",
        data: text,
      };
    }
  } catch (err) {
    return {
      success: false,
      message: "Upload failed: " + err.message,
    };
  }
}

async function apiDelete(endpoint, body) {
  return apiFetch(endpoint, {
    method: "DELETE",
    body: JSON.stringify(body),
  });
}

// ============================================================
//  AUTH
// ============================================================

async function loginUser(email, password) {
  return apiPost("/auth.php?action=login", { email, password });
}

async function registerUser(formData) {
  return apiUpload("/auth.php?action=register", formData);
}

async function logoutUser() {
  await apiPost("/auth.php?action=logout", {});
  sessionStorage.removeItem("ss_user");
  window.location.href = getBasePath() + "index.html";
}

function getBasePath() {
  const p = window.location.pathname;
  return p.includes("/pages/") ? "../" : "";
}

function saveUser(user) {
  sessionStorage.setItem("ss_user", JSON.stringify(user));
}

function getUser() {
  const u = sessionStorage.getItem("ss_user");
  if (!u) return null;

  try {
    return JSON.parse(u);
  } catch {
    sessionStorage.removeItem("ss_user");
    return null;
  }
}

function requireAuth(role) {
  const u = getUser();

  if (!u) {
    window.location.href = getBasePath() + "index.html";
    return null;
  }

  if (role && u.role !== role && u.role !== "admin") {
    window.location.href = getBasePath() + "index.html";
    return null;
  }

  return u;
}

function logout() {
  logoutUser();
}

// ============================================================
//  MATERIALS
// ============================================================

async function fetchMaterials(filters = {}) {
  const q = new URLSearchParams(filters).toString();
  const r = await apiFetch("/materials.php?" + q);
  return r.success ? r.data : [];
}

async function uploadMaterial(formData) {
  return apiUpload("/materials.php", formData);
}

async function deleteMaterial(id) {
  return apiDelete("/materials.php", { id });
}

// ============================================================
//  TESTS
// ============================================================

async function fetchTests(filters = {}) {
  const q = new URLSearchParams(filters).toString();
  const r = await apiFetch("/tests.php?" + q);
  return r.success ? r.data : [];
}

async function fetchTestById(id) {
  const r = await apiFetch("/tests.php?id=" + id);
  return r.success ? r.data : null;
}

async function createTest(data) {
  return apiPost("/tests.php", data);
}

async function deleteTest(id) {
  return apiDelete("/tests.php", { id });
}

async function addQuestion(data) {
  return apiPost("/tests.php?add_question=1", data);
}

async function submitTest(testId, answers, timeTaken) {
  return apiPost("/submit_test.php", {
    test_id: testId,
    answers,
    time_taken: timeTaken,
  });
}

// ============================================================
//  MESSAGES
// ============================================================

async function fetchContacts() {
  const r = await apiFetch("/messages.php");
  return r.success ? r.data : [];
}

async function fetchConversation(withId) {
  const r = await apiFetch("/messages.php?with=" + withId);
  return r.success ? r.data : [];
}

async function sendMessage(receiverId, message) {
  return apiPost("/messages.php", {
    receiver_id: receiverId,
    message,
  });
}

// ============================================================
//  ANALYTICS
// ============================================================

async function fetchMyAnalytics() {
  const r = await apiFetch("/analytics.php?type=student");
  return r.success ? r.data : null;
}

async function fetchClassAnalytics(dept = "", sem = "") {
  const r = await apiFetch(
    `/analytics.php?type=class&department=${encodeURIComponent(dept)}&semester=${encodeURIComponent(sem)}`,
  );

  return r.success ? r.data : null;
}

// ============================================================
//  STUDENTS
// ============================================================

async function fetchStudents(filters = {}) {
  const q = new URLSearchParams(filters).toString();
  const r = await apiFetch("/students.php?" + q);
  return r.success ? r.data : [];
}

async function fetchStudentById(id) {
  const r = await apiFetch("/students.php?id=" + id);
  return r.success ? r.data : null;
}

// ============================================================
//  ADMIN
// ============================================================

async function fetchAdminStats() {
  const r = await apiFetch("/admin.php?action=stats");
  return r.success ? r.data : {};
}

async function fetchAdminUsers(role = "") {
  const r = await apiFetch(
    "/admin.php?action=users&role=" + encodeURIComponent(role),
  );
  return r.success ? r.data : [];
}

async function adminAddUser(data) {
  return apiPost("/admin.php?action=add_user", data);
}

async function adminDeleteUser(id) {
  return apiDelete("/admin.php?action=delete_user", { id });
}

// ============================================================
//  PROFILE
// ============================================================

async function updateProfile(formData) {
  return apiUpload("/auth.php?action=profile", formData);
}

// ============================================================
//  UI HELPERS
// ============================================================

function renderSidebarUser(user) {
  const el = document.getElementById("sidebar-user");
  if (!el || !user) return;

  const backendRoot = API.replace("/api", "");

  const photo = user.photo
    ? `<img src="${backendRoot}/${user.photo}" style="width:100%;height:100%;border-radius:50%;object-fit:cover"/>`
    : `<span>${user.name.charAt(0).toUpperCase()}</span>`;

  el.innerHTML = `
    <div class="u-avatar">${photo}</div>
    <div>
      <div class="u-name">${user.name}</div>
      <div class="u-role">${
        user.role === "student"
          ? (user.department || "") + " · " + (user.semester || "")
          : user.role === "teacher"
            ? "Teacher · " + (user.department || "")
            : "Administrator"
      }</div>
    </div>`;
}

function showPage(id) {
  document.querySelectorAll(".page-section").forEach((p) => {
    p.classList.add("d-none");
  });

  const el = document.getElementById("page-" + id);

  if (el) {
    el.classList.remove("d-none");
    el.classList.add("fade-in");
  }

  document.querySelectorAll(".nav-item").forEach((n) => {
    n.classList.toggle("active", n.dataset.page === id);
  });
}

function toast(msg, type = "success") {
  const colors = {
    success:
      "background:rgba(0,212,170,.2);border:1px solid rgba(0,212,170,.4);color:#00D4AA",
    error:
      "background:rgba(255,107,107,.2);border:1px solid rgba(255,107,107,.4);color:#FF6B6B",
    info: "background:rgba(74,144,226,.2);border:1px solid rgba(74,144,226,.4);color:#4A90E2",
    warn: "background:rgba(255,201,71,.2);border:1px solid rgba(255,201,71,.4);color:#FFC947",
  };

  const t = document.createElement("div");

  t.style.cssText = `position:fixed;bottom:24px;right:24px;z-index:9999;padding:13px 20px;
    border-radius:12px;font-size:13px;font-weight:700;animation:fadeIn .3s ease;
    max-width:340px;font-family:'Nunito',sans-serif;${colors[type] || colors.info}`;

  t.textContent = msg;
  document.body.appendChild(t);

  setTimeout(() => t.remove(), 3500);
}

function showLoader(btn, text = "Loading...") {
  if (!btn) return;

  btn._orig = btn.textContent;
  btn.textContent = text;
  btn.disabled = true;
}

function hideLoader(btn) {
  if (!btn || !btn._orig) return;

  btn.textContent = btn._orig;
  btn.disabled = false;
}

function openModal(id) {
  const el = document.getElementById(id);
  if (!el) return;

  el.classList.remove("d-none");
  el.style.display = "flex";
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (!el) return;

  el.style.display = "none";
  el.classList.add("d-none");
}

function chartDefaults() {
  return {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        display: false,
      },
    },
    scales: {
      x: {
        grid: {
          color: "rgba(255,255,255,.05)",
        },
        ticks: {
          color: "#9BA3C4",
          font: {
            size: 11,
          },
        },
      },
      y: {
        grid: {
          color: "rgba(255,255,255,.05)",
        },
        ticks: {
          color: "#9BA3C4",
          font: {
            size: 11,
          },
        },
      },
    },
  };
}

function setPhotoPreview(inputId, previewId) {
  const inp = document.getElementById(inputId);
  if (!inp) return;

  inp.addEventListener("change", (e) => {
    const f = e.target.files[0];
    if (!f) return;

    const rd = new FileReader();

    rd.onload = (ev) => {
      const prev = document.getElementById(previewId);
      if (prev) prev.src = ev.target.result;
    };

    rd.readAsDataURL(f);
  });
}

function gradeLabel(pct) {
  pct = Number(pct) || 0;

  if (pct >= 90) return "A+";
  if (pct >= 80) return "A";
  if (pct >= 70) return "B+";
  if (pct >= 60) return "B";
  if (pct >= 50) return "C";
  if (pct >= 40) return "D";

  return "F";
}

function timeAgo(dateStr) {
  const d = new Date(dateStr);
  const now = new Date();

  if (isNaN(d.getTime())) return "";

  const diff = Math.floor((now - d) / 1000);

  if (diff < 60) return "Just now";
  if (diff < 3600) return Math.floor(diff / 60) + "m ago";
  if (diff < 86400) return Math.floor(diff / 3600) + "h ago";

  return d.toLocaleDateString("en-IN", {
    day: "numeric",
    month: "short",
  });
}

// ============================================================
//  ATTENDANCE
// ============================================================

async function fetchAttendance(studentId = "") {
  const q = studentId ? "?student_id=" + encodeURIComponent(studentId) : "";
  const r = await apiFetch("/attendance.php" + q);

  return r.success ? r.data : [];
}

async function markAttendance(studentId, subject, date, status) {
  return apiPost("/attendance.php", {
    student_id: studentId,
    subject,
    date,
    status,
  });
}
