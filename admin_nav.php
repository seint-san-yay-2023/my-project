<?php
// admin_nav.php — defines admin_nav() but does NOT echo automatically.
// Safe to include before any header() redirects.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

/**
 * Admin top navigation
 * Usage: <?php admin_nav('Dashboard'); ?>
 */
function admin_nav(string $pageTitle = ''): void {
  // Compute base path dynamically from current script directory
  // Example:
  //   http://localhost/kkamt/admindashboard.php   => base "/kkamt/"
  //   http://localhost/admindashboard.php         => base "/"
  $dir = str_replace('\\','/', dirname($_SERVER['PHP_SELF'] ?? ''));
  $base = rtrim($dir, '/');
  $BASE = ($base === '' || $base === '/') ? '/' : ($base . '/');

  // Display name on the right chip
  $displayName = $_SESSION['name']
    ?? (isset($_SESSION['email']) ? preg_replace('/@.*/', '', (string)$_SESSION['email']) : 'Admin');

  // Active link helper
  $current = basename($_SERVER['PHP_SELF'] ?? '');
  $isActive = function(string $file) use ($current): string {
    return $current === $file ? 'ad-active' : '';
  };

  // Small helper to safely build hrefs
  $H = fn(string $file) => htmlspecialchars($BASE . $file, ENT_QUOTES, 'UTF-8');
  ?>
  <style>
    /* =========================
       Admin Top Navigation (ad-*)
       ========================= */
    :root {
      --ad-grad-a:#667eea;  /* indigo-400 */
      --ad-grad-b:#764ba2;  /* purple-500 */
      --ad-text:#ffffff;
      --ad-text-dim: rgba(255,255,255,.9);
      --ad-chip:#ffffff;
      --ad-chip-text:#4f46e5; /* indigo-600 */
      --ad-hover: rgba(255,255,255,.16);
      --ad-active: rgba(255,255,255,.22);
      --ad-shadow: 0 6px 20px rgba(15, 23, 42, .18);
      --ad-border: rgba(255,255,255,.18);
    }

    .ad-topbar {
      position: sticky; top: 0; z-index: 1000;
      display: flex; align-items: center; justify-content: space-between;
      padding: 12px 20px;
      color: var(--ad-text);
      background: linear-gradient(135deg, var(--ad-grad-a) 0%, var(--ad-grad-b) 100%);
      box-shadow: var(--ad-shadow);
      backdrop-filter: saturate(120%) blur(2px);
    }

    /* Left: logo + brand */
    .ad-left { display:flex; align-items:center; gap:14px; min-width: 0; }
    .ad-logo {
      width: 44px; height: 44px; border-radius: 50%;
      background: var(--ad-hover);
      display:flex; align-items:center; justify-content:center;
      border: 1px solid var(--ad-border);
      transition: transform .15s ease;
    }
    .ad-logo:hover { transform: translateY(-1px) scale(1.02); }
    .ad-logo img { width: 26px; height: 26px; }

    .ad-brandwrap { display:flex; flex-direction:column; line-height:1.1; }
    .ad-brand { font-weight: 800; letter-spacing:.2px; white-space:nowrap; }
    .ad-subtitle { font-size: 12px; opacity:.9; white-space:nowrap; }

    @media (max-width: 480px){
      .ad-subtitle { display:none; }
    }

    /* Center nav (primary) */
    .ad-center { flex: 1 1 auto; display:flex; justify-content:center; }
    .ad-nav {
      display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
      border: 1px solid var(--ad-border);
      background: rgba(255,255,255,.06);
      padding: 6px; border-radius: 12px;
    }
    .ad-nav a {
      color: var(--ad-text-dim);
      text-decoration: none;
      padding: 8px 12px;
      border-radius: 10px;
      font-weight: 700;
      display:flex; align-items:center; gap:8px;
      transition: background .18s ease, transform .18s ease, color .18s ease;
    }
    .ad-nav a:hover { background: var(--ad-hover); color: var(--ad-text); transform: translateY(-1px); }
    .ad-active { background: var(--ad-active) !important; color: var(--ad-text) !important; }

    /* Right: user chip + menu */
    .ad-right { display:flex; align-items:center; gap:10px; }
    .ad-user {
      display:flex; align-items:center; gap:10px; position:relative;
      background: rgba(255,255,255,.14); padding: 6px 10px; border-radius: 999px;
      border: 1px solid var(--ad-border);
      cursor: pointer; user-select: none;
      transition: background .18s ease, transform .18s ease;
    }
    .ad-user:hover { background: rgba(255,255,255,.18); transform: translateY(-1px); }
    .ad-badge {
      width:28px; height:28px; border-radius:50%;
      background: var(--ad-chip);
      color: var(--ad-chip-text);
      display:flex; align-items:center; justify-content:center; font-weight: 800;
      box-shadow: 0 2px 8px rgba(0,0,0,.12);
    }
    .ad-caret { font-size: 12px; opacity:.9; }

    .ad-menu {
      position:absolute; right:0; top:46px; min-width: 200px;
      background: #ffffff; color: #0f172a;
      border-radius: 12px; padding: 8px;
      box-shadow: 0 12px 36px rgba(15, 23, 42, .18);
      border: 1px solid #e5e7eb;
      display:none;
    }
    .ad-menu a {
      display:flex; align-items:center; gap:10px; padding: 10px 12px;
      color: #0f172a; text-decoration: none; border-radius: 10px; font-weight: 700;
      transition: background .18s ease, transform .18s ease;
    }
    .ad-menu a:hover { background: #f3f4f6; transform: translateX(1px); }
    .ad-user.open .ad-menu { display:block; }

    /* Mobile collapse */
    .ad-burger {
      display:none; background:transparent; color:var(--ad-text);
      border:0; font-size: 22px; margin-left: 8px;
    }
    @media (max-width: 1080px){
      .ad-center { display:none; }
      .ad-burger { display:block; }
      .ad-nav-mobile {
        position: fixed; top: 64px; left: 0; right: 0;
        background: linear-gradient(135deg, var(--ad-grad-a), var(--ad-grad-b));
        border-top: 1px solid var(--ad-border);
        box-shadow: var(--ad-shadow);
        display:none; flex-direction:column; gap: 6px; padding: 10px;
        z-index: 999;
      }
      .ad-nav-mobile a {
        color: var(--ad-text); text-decoration:none; padding: 10px 12px; border-radius: 10px; font-weight: 700;
      }
      .ad-nav-mobile a:hover { background: var(--ad-hover); }
      .ad-nav-mobile.ad-open { display:flex; }
    }

    /* Tiny details */
    .ad-sep { width:1px; height:22px; background: var(--ad-border); margin: 0 6px; }
    .ad-emoji { filter: drop-shadow(0 1px 0 rgba(0,0,0,.15)); }
    .ad-logo {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #fff; /* make the background white for contrast */
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid rgba(255,255,255,.4);
  overflow: hidden; /* ensures the image stays inside the circle */
  transition: transform .15s ease, box-shadow .15s ease;
  box-shadow: 0 2px 6px rgba(0,0,0,.15);
}

.ad-logo:hover {
  transform: scale(1.05);
  box-shadow: 0 4px 10px rgba(0,0,0,.25);
}

.ad-logo img {
  width: 100%;
  height: 100%;
  object-fit: cover; /* makes the logo fill the circle neatly */
  border-radius: 50%; /* ensures the image itself is circular */
}

  </style>

  <header class="ad-topbar" role="banner">
    <div class="ad-left">
      <a class="ad-logo" href="<?= $H('admindashboard.php') ?>" title="Admin Home">
        <img src="logo.jpg" alt="logo" class="ad-emoji">
      </a>
      <div class="ad-brandwrap">
        <div class="ad-brand">Admin Dashboard</div>
        <?php if ($pageTitle): ?>
          <div class="ad-subtitle"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Desktop Nav -->
    <div class="ad-center" aria-label="Primary">
      <nav class="ad-nav">
        <a class="<?= $isActive('admindashboard.php') ?>" href="<?= $H('admindashboard.php') ?>">🏠 Dashboard</a>
        <a class="<?= $isActive('manage_doctor.php') ?>" href="<?= $H('manage_doctor.php') ?>">🩺 Doctors</a>
        <a class="<?= $isActive('manage_patient.php') ?>" href="<?= $H('manage_patient.php') ?>">🧑‍⚕️ Patients</a>
      </nav>
    </div>

    <!-- Right user chip -->
    <div class="ad-right">
      <div class="ad-user" id="ad-user" aria-haspopup="menu" aria-expanded="false">
        <div class="ad-badge"><?= strtoupper(substr((string)$displayName,0,1)) ?></div>
        <span><?= htmlspecialchars((string)$displayName, ENT_QUOTES, 'UTF-8') ?></span>
        <span class="ad-caret">▾</span>
        <div class="ad-menu" role="menu" aria-label="User menu">
          <a href="<?= $H('logout.php') ?>">🚪 Logout</a>
        </div>
      </div>

      <!-- Mobile burger -->
      <button class="ad-burger" id="ad-burger" aria-label="Open menu">☰</button>
    </div>
  </header>

  <!-- Mobile Nav -->

  <script>
    (function(){
      const burger = document.getElementById('ad-burger');
      const navMobile = document.getElementById('ad-nav-mobile');
      const user = document.getElementById('ad-user');

      if (burger && navMobile) {
        burger.addEventListener('click', function(e){
          e.stopPropagation();
          navMobile.classList.toggle('ad-open');
        });
      }
      if (user) {
        user.addEventListener('click', function(e){
          e.stopPropagation();
          const open = user.classList.toggle('open');
          user.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
      }
      document.addEventListener('click', function(){
        if (user) user.classList.remove('open');
        if (navMobile) navMobile.classList.remove('ad-open');
      });
      document.addEventListener('keydown', function(e){
        if (e.key === 'Escape') {
          if (user) user.classList.remove('open');
          if (navMobile) navMobile.classList.remove('ad-open');
        }
      });
    })();
  </script>
  <?php
}
