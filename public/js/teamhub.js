/* TEAMHUB Interactive UI Controller */
document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) {
    window.lucide.createIcons();
  }

  // Desktop Sidebar Collapse (persisted in localStorage)
  const shell = document.getElementById('th-shell');
  const collapseBtn = document.getElementById('th-sidebar-collapse');
  if (shell && localStorage.getItem('th_sidebar_collapsed') === '1' && window.innerWidth > 1024) {
    shell.classList.add('sidebar-collapsed');
  }
  if (collapseBtn && shell) {
    collapseBtn.addEventListener('click', () => {
      shell.classList.toggle('sidebar-collapsed');
      localStorage.setItem('th_sidebar_collapsed', shell.classList.contains('sidebar-collapsed') ? '1' : '0');
    });
  }

  // Mobile Navigation Drawer
  const mobileBtn = document.getElementById('th-mobile-menu-btn');
  const sidebar = document.getElementById('th-sidebar');
  const overlay = document.getElementById('th-mobile-overlay');
  const closeDrawer = () => {
    sidebar?.classList.remove('mobile-open');
    overlay?.classList.remove('open');
  };
  mobileBtn?.addEventListener('click', () => {
    sidebar?.classList.toggle('mobile-open');
    overlay?.classList.toggle('open');
  });
  overlay?.addEventListener('click', closeDrawer);

  // Dropdown Toggles
  document.querySelectorAll('[data-dropdown-toggle]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const targetId = btn.getAttribute('data-dropdown-toggle');
      const menu = document.getElementById(targetId);
      document.querySelectorAll('.th-dropdown-menu.open').forEach((m) => {
        if (m !== menu) m.classList.remove('open');
      });
      menu?.classList.toggle('open');
    });
  });

  document.addEventListener('click', () => {
    document.querySelectorAll('.th-dropdown-menu.open').forEach((m) => m.classList.remove('open'));
    document.getElementById('th-search-results')?.classList.remove('open');
  });

  // Modal Open / Close
  document.querySelectorAll('[data-modal-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-modal-open');
      document.getElementById(id)?.classList.add('open');
    });
  });
  document.querySelectorAll('[data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      btn.closest('.th-modal-backdrop')?.classList.remove('open');
    });
  });
  document.querySelectorAll('.th-modal-backdrop').forEach((bg) => {
    bg.addEventListener('click', (e) => {
      if (e.target === bg) bg.classList.remove('open');
    });
  });

  // Global Live Search
  const searchInput = document.getElementById('th-global-search');
  const searchResults = document.getElementById('th-search-results');
  let searchTimer = null;
  if (searchInput && searchResults) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      const q = searchInput.value.trim();
      if (q.length < 2) {
        searchResults.classList.remove('open');
        searchResults.innerHTML = '';
        return;
      }
      searchTimer = setTimeout(async () => {
        try {
          const url = searchInput.getAttribute('data-search-url') + '?q=' + encodeURIComponent(q);
          const res = await fetch(url, { headers: { Accept: 'application/json' } });
          const data = await res.json();
          if (!data.results || data.results.length === 0) {
            searchResults.innerHTML = '<div class="th-search-item th-text-muted">No matching records found.</div>';
          } else {
            searchResults.innerHTML = data.results.map((r) => `
              <a class="th-search-item" href="${r.url}">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                  <strong style="font-size:13px;">${escapeHtml(r.title)}</strong>
                  <span class="th-badge th-badge-neutral" style="font-size:10px;">${escapeHtml(r.type)}</span>
                </div>
                <div class="th-text-muted" style="font-size:11.5px;margin-top:2px;">${escapeHtml(r.subtitle || '')}</div>
              </a>
            `).join('');
          }
          searchResults.classList.add('open');
        } catch (err) {
          console.error(err);
        }
      }, 220);
    });
  }

  // Register safe PWA Service Worker (static assets only)
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
  }
});

function escapeHtml(str) {
  return String(str).replace(/[&<>"']/g, (m) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[m]));
}
