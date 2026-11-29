document.addEventListener("DOMContentLoaded", () => {
  const root = document.documentElement;

  // ----- Light / dark theme toggle (remembered in the browser) -----
  const toggle = document.getElementById("themeToggle");
  const icon = document.getElementById("themeIcon");
  const label = document.getElementById("themeLabel");

  function paintToggle() {
    if (!toggle) return;
    const dark = root.getAttribute("data-bs-theme") === "dark";
    icon.className = "bi " + (dark ? "bi-sun" : "bi-moon-stars");
    label.textContent = dark ? "Light mode" : "Dark mode";
  }
  paintToggle();

  if (toggle) {
    toggle.addEventListener("click", () => {
      const next = root.getAttribute("data-bs-theme") === "dark" ? "light" : "dark";
      root.setAttribute("data-bs-theme", next);
      try { localStorage.setItem("theme", next); } catch (e) {}
      paintToggle();
    });
  }

  // ----- Mobile sidebar -----
  const sidebar = document.getElementById("sidebar");
  const backdrop = document.getElementById("sbBackdrop");
  const openBtn = document.getElementById("sbOpen");

  function setSidebar(open) {
    if (!sidebar) return;
    sidebar.classList.toggle("open", open);
    backdrop.classList.toggle("show", open);
  }
  if (openBtn) openBtn.addEventListener("click", () => setSidebar(true));
  if (backdrop) backdrop.addEventListener("click", () => setSidebar(false));
  document.querySelectorAll(".sidebar a").forEach((a) => a.addEventListener("click", () => setSidebar(false)));
  document.addEventListener("keydown", (ev) => { if (ev.key === "Escape") setSidebar(false); });

  // ----- Confirm before delete -----
  document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (ev) => {
      if (!confirm(form.dataset.confirm)) ev.preventDefault();
    });
  });

  // ----- Fade out success messages -----
  document.querySelectorAll(".alert-soft.ok").forEach((box) => {
    setTimeout(() => {
      box.style.transition = "opacity .5s";
      box.style.opacity = "0";
      setTimeout(() => box.remove(), 500);
    }, 3500);
  });

  // ----- Live table search: <input data-search="tableId"> -----
  document.querySelectorAll("input[data-search]").forEach((input) => {
    const table = document.getElementById(input.dataset.search);
    if (!table) return;
    input.addEventListener("input", () => {
      const q = input.value.toLowerCase();
      table.querySelectorAll("tbody tr").forEach((tr) => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? "" : "none";
      });
    });
  });

  // ----- Modals that open themselves (edit mode) -----
  document.querySelectorAll(".modal[data-autoshow]").forEach((el) => {
    const modal = new bootstrap.Modal(el);
    modal.show();
    el.addEventListener("hidden.bs.modal", () => {
      window.location.href = el.dataset.return;
    });
  });
});
