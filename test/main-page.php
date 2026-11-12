<?php
require_once "auth.php";
require_authenticated_user();
require_once "db.php";
require_once "home-screen-options.php";
$currentRoleName = get_current_church_role_name($pdo);
$isLightUser = strcasecmp((string) $currentRoleName, "Light User") === 0;
$isAdminUser = strcasecmp((string) $currentRoleName, "Admin User") === 0;
$homeScreenAudience = $isLightUser ? "light_user" : "power_user";
$homeScreenOptionsWarning = false;
try {
    $homeScreenOptions = get_home_screen_options($pdo)[$homeScreenAudience];
} catch (PDOException $exception) {
    error_log("Unable to load home screen options: " . $exception->getMessage());
    $homeScreenOptions = get_default_home_screen_options()[$homeScreenAudience];
    $homeScreenOptionsWarning = true;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f4ef">
  <title>Main Screen | Messiah Lutheran Church</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Libre+Baskerville:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="common.css?v=20261110-header-width">
  <style>
    .shell {
      min-height: 100vh;
      background: #eef3ef;
      animation: appear 500ms ease both;
    }

    .topbar {
      display: flex;
      min-height: 106px;
      align-items: center;
      justify-content: space-between;
      gap: 28px;
      padding: 16px max(32px, calc((100vw - 1020px) / 2));
      border-bottom: 5px solid var(--coral);
      color: #fff;
      background: var(--green-deep);
    }

    .brand {
      display: flex;
      min-width: 0;
      align-items: center;
      gap: 20px;
    }

    .brand-mark {
      display: block;
      width: 66px;
      height: 66px;
      flex: 0 0 auto;
      border-radius: 50%;
      background: #fff;
      object-fit: contain;
    }

    .brand-copy { min-width: 0; }

    .brand-title {
      margin: 0;
      font-size: 26px;
      font-weight: 700;
      line-height: 1.2;
    }

    .brand-subtitle {
      margin: 3px 0 0;
      color: rgb(255 255 255 / 78%);
      font-size: 16px;
      line-height: 1.4;
    }

    .account {
      display: flex;
      align-items: center;
      gap: 16px;
      color: rgb(255 255 255 / 76%);
      font-size: 14px;
      white-space: nowrap;
    }

    .account-name { color: #fff; font-weight: 600; }

    .sign-out {
      padding: 10px 18px;
      border: 1px solid rgb(255 255 255 / 76%);
      border-radius: 6px;
      color: #fff;
      font-weight: 600;
      text-decoration: none;
      transition: background 160ms ease, color 160ms ease;
    }

    .sign-out:hover { color: var(--green-deep); background: #fff; }
    .sign-out:focus-visible { outline: 2px solid var(--coral); outline-offset: 3px; }

    .content {
      width: min(100%, 1060px);
      min-height: calc(100vh - 150px);
      margin: 0 auto;
      padding: 40px 24px 24px;
    }

    .welcome { margin-bottom: 24px; }

    .welcome-title {
      margin: 0;
      color: #132f29;
      font-size: 42px;
      font-weight: 700;
      line-height: 1.2;
    }

    .welcome-copy {
      margin: 8px 0 0;
      color: var(--muted);
      font-size: 21px;
      line-height: 1.45;
    }

    .card-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }

    .menu-card {
      position: relative;
      display: flex;
      min-width: 0;
      min-height: 214px;
      flex-direction: column;
      align-items: flex-start;
      padding: 22px 25px;
      border: 1px solid #d7e0d8;
      border-radius: 6px;
      color: inherit;
      background: #fff;
      box-shadow: 0 2px 7px rgb(32 43 38 / 3%);
      animation: rise-in 450ms ease both;
      text-decoration: none;
    }

    .menu-card:nth-child(2) { animation-delay: 45ms; }
    .menu-card:nth-child(3) { animation-delay: 90ms; }
    .menu-card:nth-child(4) { animation-delay: 135ms; }
    .menu-card:nth-child(5) { animation-delay: 180ms; }
    .menu-card:nth-child(6) { animation-delay: 225ms; }

    .card-icon {
      display: grid;
      width: 76px;
      height: 70px;
      flex: 0 0 auto;
      place-items: center;
      margin-bottom: 13px;
      border-radius: 10px;
      color: var(--green-deep);
      background: #e8eee5;
    }

    .card-icon svg {
      width: 42px;
      height: 42px;
      fill: none;
      stroke: currentColor;
      stroke-linecap: round;
      stroke-linejoin: round;
      stroke-width: 1.8;
    }

    .card-title {
      margin: 0;
      color: #172f29;
      font-size: 21px;
      font-weight: 700;
      line-height: 1.3;
    }

    .card-description {
      max-width: 230px;
      margin: 4px 28px 0 0;
      color: var(--muted);
      font-size: 16px;
      line-height: 1.45;
    }

    .card-arrow {
      position: absolute;
      right: 24px;
      bottom: 23px;
      width: 22px;
      height: 22px;
      color: var(--green-deep);
    }

    .card-arrow svg {
      width: 100%;
      height: 100%;
      fill: none;
      stroke: currentColor;
      stroke-linecap: round;
      stroke-linejoin: round;
      stroke-width: 1.8;
    }

    .footer {
      width: min(100% - 48px, 1060px);
      margin: 0 auto;
      padding: 14px 12px 16px;
      border-top: 1px solid #dfe7df;
      color: #858f88;
      font-size: 11px;
      text-align: center;
    }

    @keyframes appear {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes rise-in {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 800px) {
      .topbar { padding-right: 24px; padding-left: 24px; }
      .brand-title { font-size: 22px; }
      .brand-subtitle { font-size: 14px; }
      .content { padding-top: 34px; }
      .card-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 560px) {
      .topbar { min-height: 88px; gap: 12px; padding: 12px 16px; }
      .brand { gap: 11px; }
      .brand-mark { width: 48px; height: 48px; }
      .brand-title { font-size: 16px; }
      .brand-subtitle { font-size: 12px; }
      .account { gap: 9px; font-size: 12px; }
      .account-label { display: none; }
      .sign-out { padding: 8px 10px; }
      .content { min-height: calc(100svh - 130px); padding: 30px 18px 22px; }
      .welcome { margin-bottom: 20px; }
      .welcome-title { font-size: 31px; }
      .welcome-copy { font-size: 17px; }
      .card-grid { grid-template-columns: 1fr; gap: 12px; }
      .menu-card { min-height: 190px; padding: 19px 20px; }
      .card-icon { width: 64px; height: 60px; margin-bottom: 10px; }
      .card-icon svg { width: 36px; height: 36px; }
      .card-title { font-size: 19px; }
      .card-description { font-size: 14px; }
      .card-arrow { right: 20px; bottom: 20px; }
      .footer { width: calc(100% - 36px); }
    }

  </style>
</head>
<body>
  <main class="shell">
    <header class="topbar">
      <div class="brand">
        <img class="brand-mark" src="church-seal.png" alt="">
        <div class="brand-copy">
          <h1 class="brand-title">Messiah Lutheran Church</h1>
          <p class="brand-subtitle">Membership &amp; Attendance</p>
        </div>
      </div>
      <div class="account">
        <span class="account-label">Signed in as</span>
        <span class="account-name" id="account-name"></span>
        <a class="sign-out" href="logout.php" id="sign-out">Sign out</a>
      </div>
    </header>

    <section class="content" aria-labelledby="welcome-title">
      <div class="welcome">
        <h2 class="welcome-title" id="welcome-title">Welcome</h2>
        <p class="welcome-copy">What would you like to manage today?</p>
      </div>
      <?php if ($homeScreenOptionsWarning): ?>
        <p role="status">Showing the default home screen because customized options are temporarily unavailable.</p>
      <?php endif; ?>

      <div class="card-grid" role="list" aria-label="Platform sections">
        <?php if ($homeScreenOptions["members"]): ?>
        <a class="menu-card" role="listitem" href="members-page.php">
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32"><circle cx="16" cy="9" r="3.2"/><circle cx="6.5" cy="12" r="2.5"/><circle cx="25.5" cy="12" r="2.5"/><path d="M9.5 25v-2.2a6.5 6.5 0 0 1 13 0V25M2.5 24v-1.5a4 4 0 0 1 6-3.5M29.5 24v-1.5a4 4 0 0 0-6-3.5"/></svg>
          </span>
          <h3 class="card-title">Members</h3>
          <p class="card-description"><?= $isLightUser ? "View member information" : "View and update member information" ?></p>
          <span class="card-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <?php endif; ?>

        <?php if ($homeScreenOptions["families"]): ?>
        <a class="menu-card" role="listitem" href="families-page.php">
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32"><path d="m3 14 13-11 13 11M6.5 12v17h19V12M13 29v-9h6v9"/></svg>
          </span>
          <h3 class="card-title">Families</h3>
          <p class="card-description">Manage households and family connections</p>
          <span class="card-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <?php endif; ?>

        <?php if ($homeScreenOptions["dashboard"]): ?>
        <a class="menu-card" role="listitem" href="dashboard-page.php">
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32"><path d="M4 28V17h6v11M13 28V9h6v19M22 28V4h6v24M2 28h28"/></svg>
          </span>
          <h3 class="card-title">Dashboard</h3>
          <p class="card-description">View membership and attendance summaries</p>
          <span class="card-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <?php endif; ?>

        <?php if ($homeScreenOptions["services"]): ?>
        <a class="menu-card" role="listitem" href="services-page.php">
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32"><path d="M16 3v5m-3 0h6m-3 0L4 18v11h9v-8h6v8h9V18L16 8Z"/></svg>
          </span>
          <h3 class="card-title">Services</h3>
          <p class="card-description"><?= $isLightUser ? "View services and attendance" : "Manage services and record attendance" ?></p>
          <span class="card-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <?php endif; ?>

        <?php if ($homeScreenOptions["users"]): ?>
        <a class="menu-card" role="listitem" href="users-page.php">
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32"><circle cx="13" cy="9" r="5"/><path d="M3.5 28v-2a9.5 9.5 0 0 1 19 0v2ZM26 12v8m-4-4h8"/></svg>
          </span>
          <h3 class="card-title">Users</h3>
          <p class="card-description">View and manage user accounts</p>
          <span class="card-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <?php endif; ?>

        <?php if ($homeScreenOptions["settings"]): ?>
        <a class="menu-card" role="listitem" href="settings-page.php">
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 32 32"><circle cx="16" cy="16" r="4"/><path d="m13 3 1 3.2a10 10 0 0 1 4 0L19 3l4 2-1.2 3a10 10 0 0 1 2.8 2.8l3-1.2 2 4-3.2 1a10 10 0 0 1 0 4l3.2 1-2 4-3-1.2a10 10 0 0 1-2.8 2.8l1.2 3-4 2-1-3.2a10 10 0 0 1-4 0L13 31l-4-2 1.2-3a10 10 0 0 1-2.8-2.8l-3 1.2-2-4 3.2-1a10 10 0 0 1 0-4l-3.2-1 2-4 3 1.2a10 10 0 0 1 2.8-2.8L9 5Z"/></svg>
          </span>
          <h3 class="card-title">Settings</h3>
          <p class="card-description">Manage family roles and their descriptions</p>
          <span class="card-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <?php endif; ?>
      </div>
      <?php if ($isAdminUser): ?>
        <p><a href="settings-page.php">Manage home screen options</a></p>
      <?php endif; ?>
    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script>
    const accountName = document.querySelector("#account-name");
    const username = sessionStorage.getItem("churchUsername");

    if (username) {
      accountName.textContent = username;
      document.querySelector("#welcome-title").textContent = `Welcome, ${username}`;
    }

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });
  </script>
</body>
</html>
