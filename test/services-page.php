<?php
require_once "auth.php";
require_authenticated_user();
require_once "db.php";
$isLightUser = is_light_user($pdo);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f4ef">
  <title>Services | Messiah Lutheran Church</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Libre+Baskerville:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="common.css?v=20261110-header-width">
  <style>
    .page-shell { display: flex; min-height: 100vh; flex-direction: column; background: #eef3ef; }
    .topbar {
      display: flex;
      min-height: 88px;
      align-items: center;
      justify-content: space-between;
      gap: 24px;
      padding: 12px max(24px, calc((100vw - 1020px) / 2));
      border-bottom: 4px solid var(--coral);
      color: #fff;
      background: var(--green-deep);
    }
    .brand { display: flex; min-width: 0; align-items: center; gap: 13px; color: #fff; text-decoration: none; }
    .brand-mark { display: block; width: 48px; height: 48px; flex: 0 0 auto; border-radius: 50%; background: #fff; object-fit: contain; }
    .brand-title { margin: 0; font-size: 19px; font-weight: 700; line-height: 1.3; }
    .brand-subtitle { margin: 2px 0 0; color: rgb(255 255 255 / 76%); font-size: 13px; }
    .account { display: flex; align-items: center; gap: 15px; color: rgb(255 255 255 / 76%); font-size: 13px; white-space: nowrap; }
    .account-name { color: #fff; font-weight: 600; }
    .sign-out { padding: 8px 13px; border: 1px solid rgb(255 255 255 / 76%); border-radius: 4px; color: #fff; font-weight: 600; text-decoration: none; }
    .content { width: min(100%, 1060px); flex: 1; margin: 0 auto; padding: 0 24px 32px; }
    .section-nav { display: flex; justify-content: center; margin-bottom: 24px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; }
    .section-nav a { padding: 12px 22px; color: var(--ink); font-size: 14px; text-decoration: none; }
    .section-nav a[aria-current="page"] { color: var(--green-deep); font-weight: 700; }
    .section-nav a:hover { background: #eef3ef; }
    .services-panel { padding: 26px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .services-heading { margin: 0 0 20px; color: var(--green-deep); font-size: 24px; }
    .toolbar {
      display: grid;
      grid-template-columns: auto minmax(0, 1fr) minmax(190px, 240px);
      gap: 12px;
      margin-bottom: 20px;
    }
    .toolbar input, .toolbar select, .toolbar button {
      width: 100%;
      min-width: 0;
      min-height: 44px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }
    .toolbar button {
      width: auto;
      padding: 0 16px;
      border-color: var(--green-deep);
      color: #fff;
      background: var(--green-deep);
      font-weight: 600;
      cursor: pointer;
    }
    .toolbar button:hover { background: var(--green); }
    .toolbar button:focus-visible, .toolbar input:focus-visible, .toolbar select:focus-visible,
    .attendance-link:focus-visible, .altar-flower-button:focus-visible,
    .delete-service-button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .search-field { position: relative; }
    .attendance-link {
      display: inline-flex;
      min-height: 36px;
      align-items: center;
      justify-content: center;
      padding: 0 10px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      font-size: 13px;
      font-weight: 600;
      background: #fff;
      font-family: inherit;
      text-decoration: none;
      white-space: nowrap;
      cursor: pointer;
    }
    .attendance-link:hover { color: #fff; background: var(--green-deep); }
    .altar-flower-button {
      min-height: 36px;
      padding: 0 10px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      background: #fff;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }
    .altar-flower-button:hover { color: #fff; background: var(--green-deep); }
    .search-field input { padding-right: 42px; }
    .search-field svg {
      position: absolute;
      top: 11px;
      right: 12px;
      width: 22px;
      height: 22px;
      fill: none;
      stroke: var(--muted);
      stroke-linecap: round;
      stroke-width: 1.7;
      pointer-events: none;
    }
    .table-wrap { overflow-x: auto; }
    .service-list { width: 100%; border-collapse: collapse; text-align: left; }
    .service-list th, .service-list td { padding: 11px 14px; border: 1px solid #d7e0d8; font-size: 14px; }
    .service-list th { color: var(--green-deep); background: #eef3ef; font-weight: 700; }
    .service-list tbody tr:nth-child(even) { background: #fafbf9; }
    .service-list th:nth-child(2), .service-list td:nth-child(2) { width: 190px; }
    .service-list th:nth-child(3), .service-list td:nth-child(3) { width: 90px; }
    .service-list th:nth-child(4), .service-list td:nth-child(4) { width: 260px; }
    .service-list th:nth-child(5), .service-list td:nth-child(5) { width: 360px; }
    <?php if ($isLightUser): ?>
    .service-list th:nth-child(2), .service-list td:nth-child(2) { width: 125px; }
    .service-list th:nth-child(3), .service-list td:nth-child(3) { width: 75px; }
    <?php endif; ?>
    .service-actions { display: flex; align-items: center; gap: 8px; white-space: nowrap; }
    .service-details summary { color: var(--green-deep); cursor: pointer; font-weight: 600; }
    .service-details dl { display: grid; grid-template-columns: auto 1fr; gap: 5px 12px; margin: 10px 0 0; font-size: 13px; }
    .service-details dt { color: var(--muted); font-weight: 600; }
    .service-details dd { margin: 0; overflow-wrap: anywhere; }
    .delete-service-button { min-height: 36px; padding: 0 10px; border: 1px solid #a42b24; border-radius: 3px; color: #a42b24; background: #fff; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .delete-service-button:hover { color: #fff; background: #a42b24; }
    .service-pagination {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: flex-end;
      gap: 12px;
      margin-top: 16px;
    }
    .service-pagination button {
      min-height: 38px;
      padding: 0 14px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      background: #fff;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }
    .service-pagination button:disabled { cursor: not-allowed; opacity: 0.55; }
    .service-pagination span { color: var(--muted); font-size: 13px; }
    .service-pagination label { display: flex; align-items: center; gap: 7px; margin-right: auto; color: var(--muted); font-size: 13px; }
    .service-pagination select { min-height: 38px; padding: 0 8px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; }
    .service-pagination button:focus-visible, .service-pagination select:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .table-status { min-height: 20px; margin: 16px 0 0; color: var(--muted); font-size: 13px; }
    .service-dialog { width: min(calc(100% - 32px), 560px); max-height: min(90vh, 820px); padding: 28px 32px 30px; overflow-y: auto; border: 1px solid #d7e0d8; border-radius: 5px; color: var(--ink); background: #fff; box-shadow: 0 12px 36px rgb(32 43 38 / 20%); }
    .service-dialog::backdrop { background: rgb(15 31 26 / 55%); }
    .delete-service-dialog { width: min(calc(100% - 32px), 440px); padding: 24px; border: 1px solid #d7e0d8; border-radius: 5px; color: var(--ink); background: #fff; box-shadow: 0 12px 36px rgb(32 43 38 / 20%); }
    .delete-service-dialog::backdrop { background: rgb(15 31 26 / 55%); }
    .delete-service-dialog h2 { margin: 0; color: var(--green-deep); font-size: 22px; }
    .delete-service-copy { line-height: 1.5; }
    .delete-service-status { min-height: 20px; color: #a42b24; font-size: 13px; }
    .delete-service-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
    .delete-service-actions button { min-height: 40px; padding: 0 13px; border: 1px solid #a42b24; border-radius: 3px; color: #fff; background: #a42b24; font: inherit; font-weight: 600; cursor: pointer; }
    .delete-service-actions button[type="button"] { border-color: #cbd4cd; color: var(--ink); background: #fff; }
    .delete-service-actions button:disabled { cursor: wait; opacity: 0.7; }
    .dialog-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .dialog-heading h2 { margin: 0; color: var(--green-deep); font-size: 24px; }
    .dialog-copy { margin: 8px 0 20px; color: var(--muted); font-size: 14px; line-height: 1.5; }
    .dialog-close { display: grid; width: 38px; height: 38px; flex: 0 0 auto; place-items: center; border: 0; border-radius: 3px; color: var(--muted); background: transparent; font: inherit; font-size: 27px; cursor: pointer; }
    .dialog-close:hover { color: var(--green-deep); background: #eef3ef; }
    .service-field { margin-top: 16px; }
    .service-field label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; text-transform: capitalize; }
    .service-section {
      margin: 20px 0 0;
      padding: 16px;
      border: 1px solid #d7e0d8;
      border-radius: 4px;
    }
    .service-section legend { padding: 0 8px; color: var(--green-deep); font-size: 16px; font-weight: 700; }
    .service-section .service-field:first-of-type { margin-top: 0; }
    .service-field input, .service-field select, .service-field textarea {
      width: 100%;
      min-height: 44px;
      padding: 9px 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }
    .service-field textarea { min-height: 90px; resize: vertical; }
    .service-field input[type="number"] { appearance: textfield; }
    .service-field input[type="number"]::-webkit-inner-spin-button,
    .service-field input[type="number"]::-webkit-outer-spin-button { margin: 0; appearance: none; }
    .service-field input:focus-visible, .service-field select:focus-visible, .service-field textarea:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .member-search-control { position: relative; }
    .member-search-control > input[type="search"] { padding-right: 42px; }
    .member-search-icon {
      position: absolute;
      top: 11px;
      right: 12px;
      width: 22px;
      height: 22px;
      fill: none;
      stroke: var(--muted);
      stroke-linecap: round;
      stroke-width: 1.7;
      pointer-events: none;
    }
    .member-search-results {
      position: absolute;
      z-index: 2;
      top: calc(100% + 4px);
      right: 0;
      left: 0;
      max-height: 220px;
      overflow-y: auto;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      background: #fff;
      box-shadow: 0 8px 18px rgb(32 43 38 / 14%);
    }
    .member-search-results[hidden] { display: none; }
    .member-search-option {
      display: block;
      width: 100%;
      padding: 10px 12px;
      border: 0;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
      text-align: left;
      cursor: pointer;
    }
    .member-search-option:hover, .member-search-option[aria-selected="true"] { background: #eef3ef; }
    .member-search-empty { margin: 0; padding: 10px 12px; color: var(--muted); font-size: 13px; }
    .dialog-status { min-height: 20px; margin: 12px 0 0; color: #a42b24; font-size: 13px; }
    .dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
    .dialog-actions button { min-height: 42px; padding: 0 15px; border: 1px solid var(--green-deep); border-radius: 3px; color: #fff; background: var(--green-deep); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
    .dialog-actions button[type="button"] { color: var(--green-deep); background: #fff; }
    .dialog-actions button:disabled { cursor: wait; opacity: 0.7; }
    .attendance-dialog { width: min(calc(100% - 32px), 760px); }
    .attendance-service { margin: 8px 0 20px; color: var(--muted); font-size: 14px; }
    .attendance-count-field { margin-top: 16px; }
    .attendance-details-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; }
    .attendance-details-fields .service-field { min-width: 0; }
    .attendance-details-fields .service-field.is-wide { grid-column: 1 / -1; }
    .attendance-help { margin: 7px 0 0; color: var(--muted); font-size: 12px; line-height: 1.5; }
    .footer { width: min(100% - 48px, 1060px); margin: 0 auto; padding: 14px 12px 16px; border-top: 1px solid #dfe7df; color: #858f88; font-size: 11px; text-align: center; }
    .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); }
    @media (max-width: 760px) {
      .content { padding: 0 14px 22px; }
      .services-panel { padding: 19px 14px; }
      .toolbar { grid-template-columns: 1fr; }
      .service-list th, .service-list td { padding: 10px; }
      .service-dialog { padding: 23px 19px; }
      .footer { width: calc(100% - 28px); }
    }
    @media (max-width: 600px) {
      .attendance-details-fields { grid-template-columns: 1fr; }
      .attendance-details-fields .service-field.is-wide { grid-column: auto; }
    }
    @media (max-width: 600px) {
      .topbar { min-height: 76px; gap: 12px; padding: 10px 16px; }
      .brand { gap: 9px; }
      .brand-mark { width: 40px; height: 40px; }
      .brand-title { font-size: 14px; }
      .brand-subtitle { font-size: 11px; }
      .account { gap: 8px; font-size: 11px; }
      .account-label { display: none; }
      .sign-out { padding: 7px 9px; }
      .section-nav { overflow-x: auto; justify-content: flex-start; }
      .section-nav a { flex: 0 0 auto; padding: 10px 12px; font-size: 12px; }
    }
  </style>
</head>
<body>
  <main class="page-shell">
    <header class="topbar">
      <a class="brand" href="main-page.php" aria-label="Return to the main menu">
        <img class="brand-mark" src="church-seal.png" alt="">
        <div class="brand-copy">
          <h1 class="brand-title">Messiah Lutheran Church</h1>
          <p class="brand-subtitle">Membership &amp; Attendance</p>
        </div>
      </a>
      <div class="account">
        <span class="account-label">Signed in as</span>
        <span class="account-name" id="account-name"></span>
        <a class="sign-out" href="logout.php" id="sign-out">Sign out</a>
      </div>
    </header>

    <section class="content" aria-labelledby="page-title">
      <nav class="section-nav" aria-label="Platform sections">
        <?php if (!$isLightUser): ?><a href="users-page.php">Users</a><?php endif; ?>
        <a href="members-page.php">Members</a>
        <a href="services-page.php" aria-current="page">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <?php if (!$isLightUser): ?>
          <a href="settings-page.php">Settings</a>
        <?php endif; ?>
      </nav>

      <section class="services-panel">
        <h2 class="services-heading" id="page-title">Services</h2>
        <div class="toolbar">
          <button id="create-service" type="button" <?= $isLightUser ? "hidden" : "" ?>>Create New Service</button>
          <div class="search-field">
            <label class="sr-only" for="service-search">Search services</label>
            <input id="service-search" type="search" placeholder="Search service / observance names">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
          </div>
          <label class="sr-only" for="sort-services">Sort services</label>
          <select id="sort-services">
            <option value="date-desc">Date (newest first)</option>
            <option value="date-asc">Date (oldest first)</option>
            <option value="title-asc">Service / observance (A to Z)</option>
            <option value="title-desc">Service / observance (Z to A)</option>
          </select>
        </div>

        <div class="table-wrap">
          <table class="service-list">
            <thead>
              <tr>
                <th scope="col">Service / Observance</th>
                <th scope="col">Date</th>
                <th scope="col">Attendance</th>
                <th scope="col">Report details</th>
                <?php if (!$isLightUser): ?><th scope="col">Actions</th><?php endif; ?>
              </tr>
            </thead>
            <tbody id="services-list">
              <tr><td colspan="<?= $isLightUser ? "4" : "5" ?>">Loading services...</td></tr>
            </tbody>
          </table>
        </div>
        <nav class="service-pagination" aria-label="Service pages">
          <label for="service-page-size">
            Results per page
            <select id="service-page-size">
              <option value="15" selected>15</option>
              <option value="20">20</option>
              <option value="30">30</option>
              <option value="50">50</option>
            </select>
          </label>
          <button id="previous-service-page" type="button" disabled>Previous</button>
          <span id="service-page-status" aria-live="polite"></span>
          <button id="next-service-page" type="button" disabled>Next</button>
        </nav>
        <p class="table-status" id="table-status" role="status" aria-live="polite" tabindex="-1"></p>
      </section>
    </section>

    <dialog class="service-dialog" id="service-dialog" aria-labelledby="dialog-title">
      <form id="service-form">
        <div class="dialog-heading">
          <h2 id="dialog-title">Create New Service</h2>
          <button class="dialog-close" id="close-dialog" type="button" aria-label="Close dialog">&times;</button>
        </div>
        <p class="dialog-copy">Choose a service date. The service / observance name will be filled in automatically.</p>
        <div id="service-fields"></div>
        <p class="dialog-status" id="dialog-status" role="status" aria-live="polite"></p>
        <div class="dialog-actions">
          <button id="cancel-service" type="button">Cancel</button>
          <button id="save-service" type="submit">Create service</button>
        </div>
      </form>
    </dialog>

    <dialog class="service-dialog attendance-dialog" id="attendance-dialog" aria-labelledby="attendance-dialog-title">
      <form id="attendance-form">
        <div class="dialog-heading">
          <h2 id="attendance-dialog-title">Record attendance</h2>
          <button class="dialog-close" id="close-attendance-dialog" type="button" aria-label="Close dialog">&times;</button>
        </div>
        <p class="attendance-service" id="attendance-service"></p>
        <div class="service-field attendance-count-field">
          <label for="attendance-count">Attendance count</label>
          <input id="attendance-count" name="attendance" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="Enter the total headcount" required>
          <p class="attendance-help">Numbers only. Enter a whole number of zero or more.</p>
        </div>
        <fieldset class="service-section" id="attendance-details" hidden>
          <legend>Attendance details</legend>
          <div class="attendance-details-fields" id="attendance-details-fields"></div>
        </fieldset>
        <p class="dialog-status" id="attendance-dialog-status" role="status" aria-live="polite"></p>
        <div class="dialog-actions">
          <button id="cancel-attendance" type="button">Cancel</button>
          <button id="save-attendance" type="submit">Save attendance</button>
        </div>
      </form>
    </dialog>

    <dialog class="delete-service-dialog" id="delete-service-dialog" aria-labelledby="delete-service-title">
      <h2 id="delete-service-title">Delete Service</h2>
      <p class="delete-service-copy" id="delete-service-copy"></p>
      <p class="delete-service-status" id="delete-service-status" role="status" aria-live="polite"></p>
      <div class="delete-service-actions">
        <button id="cancel-delete-service" type="button">Cancel</button>
        <button id="confirm-delete-service" type="button">Delete Service</button>
      </div>
    </dialog>

    <dialog class="service-dialog" id="altar-flower-dialog" aria-labelledby="altar-flower-title">
      <form id="altar-flower-form">
        <div class="dialog-heading">
          <h2 id="altar-flower-title">Altar Flowers</h2>
          <button class="dialog-close" id="close-altar-flower-dialog" type="button" aria-label="Close dialog">&times;</button>
        </div>
        <p class="dialog-copy" id="altar-flower-service"></p>
        <div id="altar-flower-fields"></div>
        <p class="dialog-status" id="altar-flower-status" role="status" aria-live="polite"></p>
        <div class="dialog-actions">
          <button id="cancel-altar-flower" type="button">Cancel</button>
          <button id="save-altar-flower" type="submit">Save Altar Flowers Purchasing</button>
        </div>
      </form>
    </dialog>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script src="church-calendar.js?v=20261110-sunday-name"></script>
  <script>
    const isLightUser = <?= json_encode($isLightUser) ?>;
    const username = sessionStorage.getItem("churchUsername");
    const serviceList = document.querySelector("#services-list");
    const serviceSearch = document.querySelector("#service-search");
    const sortServices = document.querySelector("#sort-services");
    const servicePageSizeSelect = document.querySelector("#service-page-size");
    const previousServicePageButton = document.querySelector("#previous-service-page");
    const nextServicePageButton = document.querySelector("#next-service-page");
    const servicePageStatus = document.querySelector("#service-page-status");
    const tableStatus = document.querySelector("#table-status");
    const serviceDialog = document.querySelector("#service-dialog");
    const serviceForm = document.querySelector("#service-form");
    const serviceFields = document.querySelector("#service-fields");
    const dialogStatus = document.querySelector("#dialog-status");
    const saveServiceButton = document.querySelector("#save-service");
    const attendanceDialog = document.querySelector("#attendance-dialog");
    const attendanceForm = document.querySelector("#attendance-form");
    const attendanceDialogTitle = document.querySelector("#attendance-dialog-title");
    const attendanceService = document.querySelector("#attendance-service");
    const attendanceCount = document.querySelector("#attendance-count");
    const attendanceDetails = document.querySelector("#attendance-details");
    const attendanceDetailsFields = document.querySelector("#attendance-details-fields");
    const attendanceDialogStatus = document.querySelector("#attendance-dialog-status");
    const saveAttendanceButton = document.querySelector("#save-attendance");
    const deleteServiceDialog = document.querySelector("#delete-service-dialog");
    const deleteServiceCopy = document.querySelector("#delete-service-copy");
    const deleteServiceStatus = document.querySelector("#delete-service-status");
    const confirmDeleteServiceButton = document.querySelector("#confirm-delete-service");
    const altarFlowerDialog = document.querySelector("#altar-flower-dialog");
    const altarFlowerForm = document.querySelector("#altar-flower-form");
    const altarFlowerService = document.querySelector("#altar-flower-service");
    const altarFlowerFields = document.querySelector("#altar-flower-fields");
    const altarFlowerStatus = document.querySelector("#altar-flower-status");
    const saveAltarFlowerButton = document.querySelector("#save-altar-flower");
    let services = [];
    let servicePage = 1;
    let servicePageSize = Number(servicePageSizeSelect.value);
    let calendarTitles = {};
    let fields = [];
    let memberFieldName = null;
    let paymentStatusFieldName = null;
    let memberOptions = [];
    let servicesLoaded = false;
    let attendanceAvailable = false;
    let attendanceFieldDefinitions = [];
    let attendanceInputFieldNames = new Set();
    let currentUserName = username || "";
    let serviceDateFieldName = null;
    let serviceTitleFieldName = null;
    let serviceDateInput = null;
    let sundayNameInput = null;
    let serviceToDelete = null;
    let serviceToEditAttendance = null;
    let serviceToEditAltarFlowers = null;

    if (username) document.querySelector("#account-name").textContent = username;
    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    function displayDate(value) {
      if (!value) return "—";
      const datePart = String(value).slice(0, 10);
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(datePart);
      if (!match) return String(value);
      return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
        .toLocaleDateString(undefined, { year: "numeric", month: "short", day: "numeric" });
    }

    function canRecordAttendance(serviceDate) {
      const datePart = String(serviceDate ?? "").slice(0, 10);
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(datePart);
      if (!match) return false;
      const [, year, month, day] = match;
      const parsedDate = new Date(Number(year), Number(month) - 1, Number(day));
      if (
        parsedDate.getFullYear() !== Number(year) ||
        parsedDate.getMonth() !== Number(month) - 1 ||
        parsedDate.getDate() !== Number(day)
      ) return false;

      const today = new Date();
      const todayKey = [
        today.getFullYear(),
        String(today.getMonth() + 1).padStart(2, "0"),
        String(today.getDate()).padStart(2, "0")
      ].join("-");
      return datePart <= todayKey;
    }

    function formatServiceFieldLabel(value) {
      const label = String(value ?? "")
        .replace(/([a-z0-9])([A-Z])/g, "$1 $2")
        .replace(/[_-]+/g, " ")
        .replace(/\s+/g, " ")
        .trim()
        .toLocaleLowerCase();
      return label ? label[0].toLocaleUpperCase() + label.slice(1) : "";
    }

    function validateWholeNumber(field) {
      const validate = () => {
        field.setCustomValidity(
          field.value !== "" && !/^\d+$/.test(field.value)
            ? "Enter a non-negative whole number."
            : ""
        );
      };
      field.addEventListener("input", validate);
      field.addEventListener("change", validate);
      validate();
    }

    function updateAttendanceCountFromDetails(editedKey = null) {
      const values = new Map(
        [...attendanceDetailsFields.querySelectorAll("[data-attendance-detail]")]
          .map((field) => [field.dataset.attendanceDetail, field.value.trim()])
      );
      const keys = ["total_in_person", "in_person", "choir_musician", "zoom", "others"];
      const enteredValues = keys.filter((key) => values.get(key) !== undefined && values.get(key) !== "");
      if (enteredValues.some((key) => !/^\d+$/.test(values.get(key)))) return;
      attendanceCount.readOnly = enteredValues.length > 0;
      if (enteredValues.length === 0 && editedKey === null) return;

      const deriveTotalInPerson = ["in_person", "choir_musician"].some(
        (key) => values.get(key) !== undefined && values.get(key) !== ""
      ) || ["in_person", "choir_musician"].includes(editedKey);
      const totalInPersonField = attendanceDetailsFields.querySelector(
        '[data-attendance-detail="total_in_person"]'
      );
      const totalInPerson = values.get("total_in_person");
      const inPersonTotal = deriveTotalInPerson
        ? Number(values.get("in_person") || 0) + Number(values.get("choir_musician") || 0)
        : Number(totalInPerson || 0);
      if (deriveTotalInPerson && totalInPersonField) {
        totalInPersonField.value = String(inPersonTotal);
        totalInPersonField.readOnly = true;
      } else if (totalInPersonField) {
        totalInPersonField.readOnly = false;
      }
      attendanceCount.value = String(
        inPersonTotal + Number(values.get("zoom") || 0) + Number(values.get("others") || 0)
      );
    }

    attendanceDetailsFields.addEventListener("input", (event) => {
      const key = event.target.dataset.attendanceDetail;
      if (["total_in_person", "in_person", "choir_musician", "zoom", "others"].includes(key)) {
        updateAttendanceCountFromDetails(key);
      }
    });

    function openAttendanceDialog(service) {
      serviceToEditAttendance = String(service.id);
      const editingAttendance = service.attendance !== null && service.attendance !== "";
      const currentDetails = new Map(
        (service.attendance_details ?? []).map((detail) => [detail.key, detail.value])
      );
      attendanceDialogTitle.textContent = editingAttendance ? "Edit service attendance" : "Record attendance";
      attendanceService.textContent = `${formatSundayServiceName(service.title || `Service ${service.id}`)} - ${displayDate(service.date)}`;
      attendanceCount.value = editingAttendance ? String(service.attendance) : "";
      attendanceCount.disabled = !attendanceAvailable;
      attendanceDialogStatus.textContent = attendanceAvailable
        ? ""
        : "Attendance cannot be recorded until the service table includes an attendance count field.";
      attendanceDetailsFields.replaceChildren(...attendanceFieldDefinitions.map((definition) => {
        const wrapper = document.createElement("div");
        const label = document.createElement("label");
        const value = definition.key === "reporter"
          ? currentUserName
          : currentDetails.get(definition.key) ?? "";
        const field = definition.key === "notes"
          ? document.createElement("textarea")
          : document.createElement("input");
        wrapper.className = "service-field";
        if (definition.key === "notes") wrapper.classList.add("is-wide");
        label.htmlFor = `attendance-detail-${definition.key}`;
        label.textContent = definition.key === "reporter" ? "Recorder" : definition.label;
        field.id = label.htmlFor;
        field.dataset.attendanceDetail = definition.key;
        field.disabled = !attendanceAvailable;
        field.value = value;
        if (definition.numeric) {
          field.type = "text";
          field.inputMode = "numeric";
          field.pattern = "[0-9]*";
          field.placeholder = "Numbers only (whole number)";
          validateWholeNumber(field);
        } else if (definition.key === "reporter") {
          field.type = "text";
          field.readOnly = true;
          field.setAttribute("aria-label", `Recorder: ${currentUserName}`);
        } else {
          field.placeholder = "Enter notes";
        }
        wrapper.append(label, field);
        return wrapper;
      }));
      attendanceDetails.hidden = attendanceFieldDefinitions.length === 0;
      updateAttendanceCountFromDetails();
      saveAttendanceButton.disabled = !attendanceAvailable;
      attendanceDialog.showModal();
      if (attendanceAvailable) attendanceCount.focus();
    }

    function isReporterField(field) {
      return field.name.toLowerCase().replace(/[_\-\s]/g, "") === "reporter";
    }

    function renderServices() {
      const query = serviceSearch.value.trim().toLocaleLowerCase();
      const [sortField, direction] = sortServices.value.split("-");
      const visibleServices = services
        .filter((service) => String(service.title || "").toLocaleLowerCase().includes(query))
        .sort((left, right) => {
          const first = sortField === "title" ? String(left.title || "") : String(left.date || "");
          const second = sortField === "title" ? String(right.title || "") : String(right.date || "");
          const comparison = first.localeCompare(second, undefined, { numeric: true });
          return direction === "desc" ? -comparison : comparison;
        });

      const pageCount = Math.max(1, Math.ceil(visibleServices.length / servicePageSize));
      servicePage = Math.min(servicePage, pageCount);
      const firstService = visibleServices.length === 0 ? 0 : (servicePage - 1) * servicePageSize + 1;
      const lastService = Math.min(servicePage * servicePageSize, visibleServices.length);
      servicePageStatus.textContent = `Page ${servicePage} of ${pageCount}`;
      previousServicePageButton.disabled = servicePage <= 1;
      nextServicePageButton.disabled = servicePage >= pageCount;
      serviceList.replaceChildren();
      if (visibleServices.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = isLightUser ? 4 : 5;
        cell.textContent = servicesLoaded
          ? (services.length === 0 ? "No services have been added yet." : "No services match your search.")
          : "Unable to load services.";
        row.append(cell);
        serviceList.append(row);
        tableStatus.textContent = servicesLoaded
          ? (services.length === 0 ? "No services have been added yet." : "No services match your search.")
          : "Services are unavailable. Check that this page is hosted with PHP.";
        return;
      }

      const fragment = document.createDocumentFragment();
      for (const service of visibleServices.slice(firstService - 1, lastService)) {
        const row = document.createElement("tr");
        const titleCell = document.createElement("td");
        const dateCell = document.createElement("td");
        const attendanceCell = document.createElement("td");
        const detailsCell = document.createElement("td");
        titleCell.textContent = formatSundayServiceName(service.title || `Service ${service.id}`);
        dateCell.textContent = displayDate(service.date);
        attendanceCell.textContent = service.attendance === null || service.attendance === ""
          ? "—"
          : String(service.attendance);
        const details = Array.isArray(service.attendance_details) ? service.attendance_details : [];
        if (details.length > 0) {
          const disclosure = document.createElement("details");
          const summary = document.createElement("summary");
          const list = document.createElement("dl");
          disclosure.className = "service-details";
          summary.textContent = `View ${details.length} detail${details.length === 1 ? "" : "s"}`;
          details.forEach((detail) => {
            const label = document.createElement("dt");
            const value = document.createElement("dd");
            label.textContent = detail.label;
            value.textContent = detail.value;
            list.append(label, value);
          });
          disclosure.append(summary, list);
          detailsCell.append(disclosure);
        } else {
          detailsCell.textContent = "—";
        }
        if (!isLightUser) {
          const actionsCell = document.createElement("td");
          const actions = document.createElement("div");
          actions.className = "service-actions";
          if (memberFieldName && paymentStatusFieldName) {
            const altarFlowerButton = document.createElement("button");
            altarFlowerButton.className = "altar-flower-button";
            altarFlowerButton.type = "button";
            altarFlowerButton.dataset.serviceId = String(service.id);
            altarFlowerButton.textContent = "Altar Flowers";
            actions.append(altarFlowerButton);
          }
          if (canRecordAttendance(service.date)) {
            const recordAttendanceButton = document.createElement("button");
            recordAttendanceButton.className = "attendance-link";
            recordAttendanceButton.type = "button";
            recordAttendanceButton.dataset.serviceId = String(service.id);
            recordAttendanceButton.textContent =
              service.attendance === null || service.attendance === ""
                ? "Record attendance"
                : "Edit Attendance";
            actions.append(recordAttendanceButton);
          }
          const deleteButton = document.createElement("button");
          deleteButton.className = "delete-service-button";
          deleteButton.type = "button";
          deleteButton.dataset.serviceId = String(service.id);
          deleteButton.dataset.serviceTitle = formatSundayServiceName(service.title || `Service ${service.id}`);
          deleteButton.textContent = "Delete";
          actions.append(deleteButton);
          actionsCell.append(actions);
          row.append(titleCell, dateCell, attendanceCell, detailsCell, actionsCell);
        } else {
          row.append(titleCell, dateCell, attendanceCell, detailsCell);
        }
        fragment.append(row);
      }
      serviceList.append(fragment);
      tableStatus.textContent = `Showing ${firstService}–${lastService} of ${visibleServices.length} services.`;
    }

    function openAltarFlowerDialog(service) {
      const memberField = fields.find((field) => field.name === memberFieldName);
      if (!memberField || !paymentStatusFieldName) return;

      serviceToEditAltarFlowers = service.id;
      altarFlowerFields.replaceChildren();
      altarFlowerStatus.textContent = "";
      altarFlowerService.textContent =
        `${formatSundayServiceName(service.title || `Service ${service.id}`)} — ${displayDate(service.date)}`;

      const memberWrapper = document.createElement("div");
      const memberLabel = document.createElement("label");
      const memberControl = createMemberSearchField(memberField, { requireQuery: true });
      const memberSearch = memberControl.querySelector('input[type="search"]');
      const memberId = memberControl.querySelector('input[type="hidden"]');
      const selectedMember = memberOptions.find((option) => String(option.id) === String(service.member_id ?? ""));
      memberWrapper.className = "service-field";
      memberLabel.htmlFor = "altar-flower-member";
      memberLabel.textContent = "Member Name";
      memberSearch.id = memberLabel.htmlFor;
      if (selectedMember) {
        memberSearch.value = selectedMember.name;
        memberId.value = selectedMember.id;
      }
      memberWrapper.append(memberLabel, memberControl);

      const paymentWrapper = document.createElement("div");
      const paymentLabel = document.createElement("label");
      const paymentSelect = document.createElement("select");
      paymentWrapper.className = "service-field";
      paymentLabel.htmlFor = "altar-flower-payment-status";
      paymentLabel.textContent = "Payment Status";
      paymentSelect.id = paymentLabel.htmlFor;
      paymentSelect.name = paymentStatusFieldName;
      paymentSelect.required = true;
      paymentSelect.add(new Option("Paid", "1"));
      paymentSelect.add(new Option("Not Paid", "0"));
      paymentSelect.value = String(service.payment_status ?? "0") === "1" ? "1" : "0";
      paymentWrapper.append(paymentLabel, paymentSelect);

      altarFlowerFields.append(memberWrapper, paymentWrapper);
      altarFlowerDialog.showModal();
    }

    function createMemberSearchField(field, { requireQuery = false } = {}) {
      const wrapper = document.createElement("div");
      const searchInput = document.createElement("input");
      const memberIdInput = document.createElement("input");
      const searchIcon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      const searchLens = document.createElementNS("http://www.w3.org/2000/svg", "circle");
      const searchHandle = document.createElementNS("http://www.w3.org/2000/svg", "path");
      const results = document.createElement("div");
      let matchingMembers = [];
      let activeIndex = -1;

      wrapper.className = "member-search-control";
      searchInput.type = "search";
      searchInput.autocomplete = "off";
      searchInput.placeholder = memberOptions.length > 0 ? "Search members" : "No members available";
      searchInput.required = field.required;
      searchInput.setAttribute("role", "combobox");
      searchInput.setAttribute("aria-autocomplete", "list");
      searchInput.setAttribute("aria-controls", "member-search-results");
      searchInput.setAttribute("aria-expanded", "false");
      searchInput.setAttribute("aria-label", "Search members");
      searchIcon.classList.add("member-search-icon");
      searchIcon.setAttribute("viewBox", "0 0 24 24");
      searchIcon.setAttribute("aria-hidden", "true");
      searchLens.setAttribute("cx", "10.8");
      searchLens.setAttribute("cy", "10.8");
      searchLens.setAttribute("r", "6.8");
      searchHandle.setAttribute("d", "m16 16 5 5");
      searchIcon.append(searchLens, searchHandle);
      memberIdInput.type = "hidden";
      memberIdInput.name = field.name;
      results.className = "member-search-results";
      results.id = "member-search-results";
      results.setAttribute("role", "listbox");
      results.hidden = true;

      const closeResults = () => {
        results.hidden = true;
        searchInput.setAttribute("aria-expanded", "false");
        searchInput.removeAttribute("aria-activedescendant");
        activeIndex = -1;
      };

      const chooseMember = (member) => {
        searchInput.value = member.name;
        memberIdInput.value = member.id;
        searchInput.setCustomValidity("");
        closeResults();
      };

      const renderResults = () => {
        const query = searchInput.value.trim().toLocaleLowerCase();
        if (requireQuery && !query) {
          matchingMembers = [];
          results.replaceChildren();
          closeResults();
          return;
        }

        matchingMembers = memberOptions
          .filter((member) => member.name.toLocaleLowerCase().includes(query))
          .slice(0, 20);
        activeIndex = -1;
        results.replaceChildren();

        if (matchingMembers.length === 0) {
          const emptyMessage = document.createElement("p");
          emptyMessage.className = "member-search-empty";
          emptyMessage.textContent = query ? "No matching members." : "No members available.";
          results.append(emptyMessage);
        } else {
          matchingMembers.forEach((member, index) => {
            const option = document.createElement("button");
            option.type = "button";
            option.className = "member-search-option";
            option.id = `member-search-option-${index}`;
            option.setAttribute("role", "option");
            option.setAttribute("aria-selected", "false");
            option.textContent = member.name;
            option.addEventListener("click", () => chooseMember(member));
            results.append(option);
          });
        }

        results.hidden = false;
        searchInput.setAttribute("aria-expanded", "true");
      };

      const setActiveOption = (index) => {
        if (matchingMembers.length === 0) return;
        activeIndex = (index + matchingMembers.length) % matchingMembers.length;
        for (const [optionIndex, option] of [...results.querySelectorAll('[role="option"]')].entries()) {
          const isActive = optionIndex === activeIndex;
          option.setAttribute("aria-selected", String(isActive));
          if (isActive) {
            searchInput.setAttribute("aria-activedescendant", option.id);
            option.scrollIntoView({ block: "nearest" });
          }
        }
      };

      searchInput.addEventListener("input", () => {
        memberIdInput.value = "";
        searchInput.setCustomValidity(
          searchInput.value && !memberIdInput.value
            ? "Choose a member from the search results."
            : ""
        );
        renderResults();
      });
      searchInput.addEventListener("blur", closeResults);
      searchInput.addEventListener("keydown", (event) => {
        if (event.key === "ArrowDown" && !results.hidden) {
          event.preventDefault();
          setActiveOption(activeIndex + 1);
        } else if (event.key === "ArrowUp" && !results.hidden) {
          event.preventDefault();
          setActiveOption(activeIndex < 0 ? matchingMembers.length - 1 : activeIndex - 1);
        } else if (event.key === "Enter" && !results.hidden && activeIndex >= 0) {
          event.preventDefault();
          chooseMember(matchingMembers[activeIndex]);
        } else if (event.key === "Escape" && !results.hidden) {
          closeResults();
        }
      });
      results.addEventListener("mousedown", (event) => event.preventDefault());
      searchInput.addEventListener("invalid", () => {
        if (!searchInput.value || memberIdInput.value) return;
        searchInput.setCustomValidity("Choose a member from the search results.");
      });

      wrapper.append(searchInput, searchIcon, memberIdInput, results);
      return wrapper;
    }

    function createFieldInput(field) {
      if (field.name === serviceDateFieldName) {
        const input = document.createElement("input");
        input.name = field.name;
        input.type = "date";
        input.required = field.required;
        input.lang = "en-US";
        input.addEventListener("input", updateSundayName);
        input.addEventListener("change", updateSundayName);
        serviceDateInput = input;
        return input;
      }

      if (field.name === memberFieldName) {
        return createMemberSearchField(field);
      }

      if (field.name === serviceTitleFieldName && serviceDateFieldName) {
        const input = document.createElement("input");
        input.name = field.name;
        input.type = "text";
        input.required = true;
        input.readOnly = true;
        input.autocomplete = "off";
        sundayNameInput = input;
        return input;
      }

      if (field.name.toLowerCase().replace(/[_\-\s]/g, "") === "paymentstatus") {
        const select = document.createElement("select");
        select.name = field.name;
        select.required = true;
        select.add(new Option("Paid", "1"));
        select.add(new Option("Not Paid", "0"));
        select.value = "0";
        return select;
      }

      if (attendanceInputFieldNames.has(field.name)) {
        const input = document.createElement("input");
        input.name = field.name;
        input.required = field.required;
        input.type = "text";
        input.inputMode = "numeric";
        input.pattern = "[0-9]*";
        validateWholeNumber(input);
        return input;
      }

      if (field.enum_values.length > 0) {
        const select = document.createElement("select");
        select.name = field.name;
        select.required = field.required;
        if (!field.required) {
          const blankOption = document.createElement("option");
          blankOption.value = "";
          blankOption.textContent = "Select an option";
          select.append(blankOption);
        }
        for (const value of field.enum_values) {
          const option = document.createElement("option");
          option.value = value;
          option.textContent = formatServiceFieldLabel(value);
          select.append(option);
        }
        return select;
      }

      const type = field.type.toLowerCase();
      if (/\btext\b/.test(type)) {
        const textarea = document.createElement("textarea");
        textarea.name = field.name;
        textarea.required = field.required;
        return textarea;
      }

      const input = document.createElement("input");
      input.name = field.name;
      input.required = field.required;
      const length = /^(?:var)?char\((\d+)\)/i.exec(field.type);
      if (length) input.maxLength = Number(length[1]);
      if (/^(?:date)/.test(type) && !/^datetime|^timestamp/.test(type)) {
        input.type = "date";
      } else if (/^(?:datetime|timestamp)/.test(type)) {
        input.type = "datetime-local";
      } else if (/^(?:time)/.test(type)) {
        input.type = "time";
      } else if (/^(?:tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double)/.test(type)) {
        input.type = "number";
        if (/^(?:tinyint|smallint|mediumint|int|integer|bigint)/.test(type)) input.step = "1";
        else input.step = "any";
      } else {
        input.type = "text";
      }
      return input;
    }

    function renderServiceFields() {
      serviceFields.replaceChildren();
      serviceDateInput = null;
      sundayNameInput = null;
      const visibleFields = fields.filter((field) =>
        isReporterField(field) || !field.auto_fill || (
          serviceDateFieldName &&
          (field.name === serviceDateFieldName || field.name === serviceTitleFieldName)
        )
      );
      const altarFlowerFields = visibleFields.filter((field) =>
        field.name === memberFieldName ||
        field.name.toLowerCase().replace(/[_\-\s]/g, "") === "paymentstatus"
      );
      const regularFields = visibleFields.filter((field) => !altarFlowerFields.includes(field));

      const createFieldWrapper = (field) => {
        const wrapper = document.createElement("div");
        const label = document.createElement("label");
        const input = createFieldInput(field);
        wrapper.className = "service-field";
        const labelTarget = input.matches(".member-search-control")
          ? input.querySelector('input[type="search"]')
          : input;
        label.htmlFor = `service-field-${field.name}`;
        label.textContent = field.name === serviceDateFieldName
          ? "Service Date"
          : field.name === serviceTitleFieldName && serviceDateFieldName
            ? "Service / Observance"
            : field.name === memberFieldName
              ? "Member Name"
              : formatServiceFieldLabel(field.label || field.name);
        labelTarget.id = label.htmlFor;

        wrapper.append(label, input);
        return wrapper;
      };

      for (const field of regularFields) {
        serviceFields.append(createFieldWrapper(field));
      }

      if (altarFlowerFields.length > 0) {
        const section = document.createElement("fieldset");
        const legend = document.createElement("legend");
        section.className = "service-section";
        legend.textContent = "Altar Flowers for Service";
        section.append(legend);
        for (const field of altarFlowerFields) {
          section.append(createFieldWrapper(field));
        }
        serviceFields.append(section);
      }
    }

    function updateSundayName() {
      if (!serviceDateInput || !sundayNameInput) return;
      const selectedDate = serviceDateInput.value;
      const selectedYear = Number(selectedDate.slice(0, 4));
      const generatedSundayName = selectedDate && selectedYear >= 1900 && selectedYear <= 9999
        ? churchSundayCalendar(selectedYear).find((sunday) => sunday.date === selectedDate)?.name || ""
        : "";
      const selectedSundayName = calendarTitles[selectedDate] || generatedSundayName;
      sundayNameInput.value = selectedSundayName;
      sundayNameInput.readOnly = Boolean(selectedSundayName);
    }

    async function requestServices(method = "GET", body = null) {
      let response;
      try {
        response = await fetch("services.php", {
          method,
          headers: { Accept: "application/json", "Content-Type": "application/json" },
          ...(body ? { body: JSON.stringify(body) } : {})
        });
      } catch (error) {
        throw new Error("Unable to reach the service endpoint. Check that this page is hosted with PHP.");
      }

      let result;
      try {
        result = await response.json();
      } catch (error) {
        throw new Error("The service endpoint did not return JSON. Check that this page is hosted with PHP.");
      }
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Unable to manage services.");
      }
      return result;
    }

    async function loadServices() {
      tableStatus.textContent = "Loading services...";
      try {
        let result = await requestServices();
        if (result.date_field && result.title_field && !result.read_only) {
          await requestServices("POST", { action: "sync_calendar_titles" });
          result = await requestServices();
        }
        services = result.services;
        calendarTitles = result.calendar_titles;
        fields = result.fields;
        attendanceAvailable = result.attendance_available;
        attendanceFieldDefinitions = result.attendance_fields ?? [];
        attendanceInputFieldNames = new Set([
          ...(result.attendance_field_name ? [result.attendance_field_name] : []),
          ...attendanceFieldDefinitions
            .filter((definition) => definition.numeric)
            .map((definition) => definition.name)
        ]);
        currentUserName = result.current_user_name || username || "";
        serviceDateFieldName = result.date_field;
        serviceTitleFieldName = result.title_field;
        memberFieldName = result.member_field;
        paymentStatusFieldName = result.payment_status_field;
        memberOptions = result.member_options;
        servicesLoaded = true;
        renderServiceFields();
        renderServices();
        document.querySelector("#create-service").disabled = fields.length === 0;
      } catch (error) {
        servicesLoaded = false;
        services = [];
        renderServices();
        tableStatus.textContent = error.message;
        document.querySelector("#create-service").disabled = true;
      }
    }

    document.querySelector("#create-service").addEventListener("click", () => {
      dialogStatus.textContent = "";
      serviceForm.reset();
      const reporterField = fields.find(isReporterField);
      if (reporterField) {
        const reporterInput = [...serviceForm.elements].find(
          (element) => element.name === reporterField.name
        );
        if (reporterInput) reporterInput.value = currentUserName;
      }
      if (sundayNameInput) sundayNameInput.readOnly = true;
      serviceDialog.showModal();
      const firstField = serviceFields.querySelector("input, select, textarea");
      if (firstField) firstField.focus();
    });
    document.querySelector("#close-dialog").addEventListener("click", () => serviceDialog.close());
    document.querySelector("#cancel-service").addEventListener("click", () => serviceDialog.close());
    document.querySelector("#close-attendance-dialog").addEventListener("click", () => attendanceDialog.close());
    document.querySelector("#cancel-attendance").addEventListener("click", () => attendanceDialog.close());
    document.querySelector("#cancel-delete-service").addEventListener("click", () => {
      deleteServiceDialog.close();
      serviceToDelete = null;
    });
    document.querySelector("#close-altar-flower-dialog").addEventListener("click", () => altarFlowerDialog.close());
    document.querySelector("#cancel-altar-flower").addEventListener("click", () => altarFlowerDialog.close());
    serviceSearch.addEventListener("input", () => {
      servicePage = 1;
      renderServices();
    });
    sortServices.addEventListener("change", () => {
      servicePage = 1;
      renderServices();
    });
    servicePageSizeSelect.addEventListener("change", () => {
      servicePageSize = Number(servicePageSizeSelect.value);
      servicePage = 1;
      renderServices();
    });
    previousServicePageButton.addEventListener("click", () => {
      if (servicePage > 1) {
        servicePage -= 1;
        renderServices();
      }
    });
    nextServicePageButton.addEventListener("click", () => {
      servicePage += 1;
      renderServices();
    });

    serviceList.addEventListener("click", (event) => {
      const attendanceButton = event.target.closest(".attendance-link");
      if (attendanceButton) {
        const service = services.find((item) => String(item.id) === attendanceButton.dataset.serviceId);
        if (service) openAttendanceDialog(service);
        return;
      }

      const altarFlowerButton = event.target.closest(".altar-flower-button");
      if (altarFlowerButton) {
        const service = services.find((item) => String(item.id) === altarFlowerButton.dataset.serviceId);
        if (service) openAltarFlowerDialog(service);
        return;
      }

      const deleteButton = event.target.closest(".delete-service-button");
      if (!deleteButton) return;

      serviceToDelete = deleteButton.dataset.serviceId;
      deleteServiceCopy.textContent =
        `Delete "${deleteButton.dataset.serviceTitle}"? This will permanently remove the service and its recorded attendance.`;
      deleteServiceStatus.textContent = "";
      deleteServiceDialog.showModal();
      document.querySelector("#cancel-delete-service").focus();
    });

    confirmDeleteServiceButton.addEventListener("click", async () => {
      if (serviceToDelete === null) return;

      confirmDeleteServiceButton.disabled = true;
      deleteServiceStatus.textContent = "";
      try {
        await requestServices("DELETE", { service_id: serviceToDelete });
        deleteServiceDialog.close();
        serviceToDelete = null;
        await loadServices();
      } catch (error) {
        deleteServiceStatus.textContent = error.message;
      } finally {
        confirmDeleteServiceButton.disabled = false;
      }
    });

    altarFlowerForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      const memberId = altarFlowerForm.querySelector('input[type="hidden"]')?.value ?? "";
      if (serviceToEditAltarFlowers === null) {
        altarFlowerStatus.textContent = "The selected service could not be found. Close this dialog and try again.";
        return;
      }

      saveAltarFlowerButton.disabled = true;
      altarFlowerStatus.textContent = "";
      try {
        await requestServices("POST", {
          action: "update_altar_flowers",
          service_id: serviceToEditAltarFlowers,
          member_id: memberId,
          payment_status: altarFlowerForm.querySelector("select").value
        });
        altarFlowerDialog.close();
        serviceToEditAltarFlowers = null;
        await loadServices();
      } catch (error) {
        altarFlowerStatus.textContent = error.message;
      } finally {
        saveAltarFlowerButton.disabled = false;
      }
    });

    attendanceForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (serviceToEditAttendance === null) {
        attendanceDialogStatus.textContent = "The selected service could not be found. Close this dialog and try again.";
        return;
      }
      if (!attendanceForm.reportValidity()) return;

      saveAttendanceButton.disabled = true;
      attendanceDialogStatus.textContent = "";
      try {
        await requestServices("PUT", {
          service_id: serviceToEditAttendance,
          attendance: attendanceCount.value,
          details: Object.fromEntries([...attendanceDetailsFields.querySelectorAll("[data-attendance-detail]")]
            .map((field) => [field.dataset.attendanceDetail, field.value]))
        });
        attendanceDialog.close();
        serviceToEditAttendance = null;
        await loadServices();
        tableStatus.focus({ preventScroll: true });
      } catch (error) {
        attendanceDialogStatus.textContent = error.message;
      } finally {
        saveAttendanceButton.disabled = !attendanceAvailable;
      }
    });

    serviceForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      saveServiceButton.disabled = true;
      dialogStatus.textContent = "";
      const data = new FormData(serviceForm);
      const values = {};
      for (const [name, originalValue] of data.entries()) {
        const value = typeof originalValue === "string" ? originalValue.trim() : originalValue;
        values[name] = value.includes("T") && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(value)
          ? value.replace("T", " ")
          : value;
      }

      try {
        await requestServices("POST", { fields: values });
        serviceDialog.close();
        servicePage = 1;
        await loadServices();
      } catch (error) {
        dialogStatus.textContent = error.message;
      } finally {
        saveServiceButton.disabled = false;
      }
    });

    loadServices();
  </script>
</body>
</html>
