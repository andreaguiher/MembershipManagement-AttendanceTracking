<?php
require_once "auth.php";
require_authenticated_user();
require_once "db.php";
require_full_access_user($pdo);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f4ef">
  <title>Dashboard | Messiah Lutheran Church</title>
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
    .section-nav { display: flex; justify-content: center; margin-bottom: 28px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; }
    .section-nav a { padding: 12px 22px; color: var(--ink); font-size: 14px; text-decoration: none; }
    .section-nav a[aria-current="page"] { color: var(--green-deep); font-weight: 700; }
    .section-nav a:hover { background: #eef3ef; }
    .page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
    .page-heading h1 { margin: 0; color: var(--green-deep); font-family: var(--serif); font-size: clamp(28px, 4vw, 38px); }
    .page-heading p { margin: 8px 0 0; color: var(--muted); font-size: 15px; line-height: 1.5; }
    .report-button { min-height: 40px; flex: 0 0 auto; padding: 0 14px; border: 1px solid var(--green-deep); border-radius: 3px; color: var(--green-deep); background: #fff; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .report-button:hover { color: #fff; background: var(--green-deep); }
    .report-button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    .summary-card { padding: 20px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; }
    .summary-label { margin: 0; color: var(--muted); font-size: 13px; font-weight: 600; }
    .summary-value { margin: 9px 0 0; color: var(--green-deep); font-size: 32px; font-weight: 700; line-height: 1; }
    .summary-detail { margin: 8px 0 0; color: var(--muted); font-size: 12px; line-height: 1.45; }
    .dashboard-panel { padding: 24px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .panel-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
    .panel-heading h2 { margin: 0; color: var(--green-deep); font-size: 22px; }
    .panel-heading a { color: var(--green-deep); font-size: 13px; font-weight: 600; text-decoration: none; }
    .panel-heading a:hover { text-decoration: underline; }
    .table-wrap { overflow-x: auto; }
    .service-list { width: 100%; border-collapse: collapse; text-align: left; }
    .service-list th, .service-list td { padding: 11px 14px; border: 1px solid #d7e0d8; font-size: 14px; }
    .service-list th { color: var(--green-deep); background: #eef3ef; font-weight: 700; }
    .service-list tbody tr:nth-child(even) { background: #fafbf9; }
    .table-status { min-height: 20px; margin: 16px 0 0; color: var(--muted); font-size: 13px; }
    .table-status[data-error="true"] { color: #a42b24; }
    .insight-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) repeat(2, minmax(230px, 0.8fr)); gap: 14px; margin-bottom: 20px; }
    .insight-panel { min-width: 0; padding: 22px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .insight-panel h2 { margin: 0; color: var(--green-deep); font-size: 19px; }
    .insight-copy { margin: 6px 0 16px; color: var(--muted); font-size: 12px; line-height: 1.5; }
    .trend-tabs, .month-tabs { display: flex; gap: 5px; overflow-x: auto; }
    .trend-tabs { margin: 0 0 14px; border-bottom: 1px solid #d7e0d8; }
    .trend-tab, .month-tab {
      flex: 0 0 auto;
      padding: 8px 11px;
      border: 0;
      border-bottom: 3px solid transparent;
      color: var(--muted);
      background: transparent;
      font: inherit;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }
    .trend-tab[aria-selected="true"], .month-tab[aria-selected="true"] { border-bottom-color: var(--green); color: var(--green-deep); }
    .trend-tab:focus-visible, .month-tab:focus-visible { outline: 2px solid var(--green); outline-offset: -2px; }
    .month-tabs { margin: 0 0 14px; }
    .month-tab { padding: 7px 9px; border: 1px solid #d7e0d8; border-radius: 3px; }
    .month-tab[aria-selected="true"] { border-color: var(--green); background: #eef3ef; }
    .attendance-chart { display: grid; gap: 11px; }
    .attendance-bar-row { display: grid; grid-template-columns: minmax(90px, 0.8fr) minmax(70px, 1fr) 48px; align-items: center; gap: 10px; }
    .attendance-bar-label { color: var(--ink); font-size: 12px; line-height: 1.35; }
    .attendance-bar-count { display: block; margin-top: 2px; color: var(--muted); font-size: 11px; }
    .attendance-bar-track { height: 12px; overflow: hidden; border-radius: 2px; background: #eef3ef; }
    .attendance-bar { height: 100%; background: var(--green); }
    .attendance-bar-value { color: var(--green-deep); font-size: 12px; font-weight: 700; text-align: right; }
    .birthday-list { display: grid; gap: 9px; margin: 0; padding: 0; list-style: none; }
    .celebration-panel { min-width: 0; }
    .birthday-list li { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; padding-bottom: 8px; border-bottom: 1px solid #e8ece8; font-size: 13px; }
    .birthday-list li:last-child { padding-bottom: 0; border-bottom: 0; }
    .birthday-name { color: var(--ink); font-weight: 600; }
    .birthday-date { flex: 0 0 auto; color: var(--muted); font-size: 12px; }
    .empty-state { color: var(--muted); font-size: 13px; }
    .report-panel { margin-bottom: 20px; }
    .status-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    .status-item { padding: 12px; border: 1px solid #dfe7df; background: #fafbf9; }
    .status-item span { display: block; color: var(--muted); font-size: 12px; }
    .status-item strong { display: block; margin-top: 5px; color: var(--green-deep); font-size: 20px; }
    .content { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .footer { width: min(100% - 48px, 1060px); margin: 0 auto; padding: 14px 12px 16px; border-top: 1px solid #dfe7df; color: #858f88; font-size: 11px; text-align: center; }
    .section-nav a:focus-visible, .sign-out:focus-visible, .panel-heading a:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    @media (max-width: 760px) {
      .content { padding: 0 14px 22px; }
      .section-nav { overflow-x: auto; justify-content: flex-start; }
      .section-nav a { flex: 0 0 auto; padding: 10px 12px; font-size: 12px; }
      .dashboard-panel { padding: 19px 14px; }
      .insight-grid { grid-template-columns: 1fr; }
      .insight-panel { padding: 19px 14px; }
      .service-list th, .service-list td { padding: 10px; }
      .footer { width: calc(100% - 28px); }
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
      .summary-grid { grid-template-columns: 1fr; gap: 9px; }
      .summary-card { padding: 15px; }
      .summary-value { font-size: 27px; }
      .panel-heading { align-items: flex-start; flex-direction: column; gap: 5px; }
      .page-heading { align-items: flex-start; flex-direction: column; }
      .status-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .attendance-bar-row { grid-template-columns: minmax(80px, 1fr) minmax(50px, 1fr) 48px; gap: 7px; }
    }
    @media print {
      body, .page-shell { background: #fff; }
      .topbar { min-height: auto; padding: 12px 0; }
      .section-nav, .sign-out, .report-button, .panel-heading a { display: none !important; }
      .content { width: 100%; padding: 12px 0; }
      .summary-card, .insight-panel, .dashboard-panel { box-shadow: none; break-inside: avoid; }
      .footer { width: 100%; }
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
        <a href="users-page.php">Users</a>
        <a href="members-page.php">Members</a>
        <a href="families-page.php">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php" aria-current="page">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

      <div class="page-heading">
        <div>
          <h1 id="page-title">Dashboard</h1>
          <p>A snapshot of membership, households, upcoming celebrations, and worship attendance trends.</p>
        </div>
        <button class="report-button" id="print-report" type="button">Print report</button>
      </div>

      <div class="summary-grid" aria-label="Church overview">
        <article class="summary-card">
          <p class="summary-label">Members</p>
          <p class="summary-value" id="member-total">—</p>
          <p class="summary-detail" id="member-detail">Loading member records...</p>
        </article>
        <article class="summary-card">
          <p class="summary-label">Households</p>
          <p class="summary-value" id="household-total">—</p>
          <p class="summary-detail" id="household-detail">Based on assigned member records</p>
        </article>
        <article class="summary-card">
          <p class="summary-label">Worship</p>
          <p class="summary-value" id="service-total">—</p>
          <p class="summary-detail" id="service-detail">Loading worship records...</p>
        </article>
      </div>

      <div class="insight-grid">
        <section class="insight-panel" aria-labelledby="attendance-chart-title">
          <h2 id="attendance-chart-title">Attendance trends</h2>
          <p class="insight-copy">Average headcount per service for the last eight quarters or five calendar years.</p>
          <div class="trend-tabs" id="attendance-tabs" role="tablist" aria-label="Attendance trend range">
            <button class="trend-tab" id="attendance-quarterly-tab" type="button" role="tab" data-attendance-range="quarterly" aria-selected="true" aria-controls="attendance-chart">Quarterly</button>
            <button class="trend-tab" id="attendance-yearly-tab" type="button" role="tab" data-attendance-range="yearly" aria-selected="false" aria-controls="attendance-chart" tabindex="-1">Yearly</button>
          </div>
          <div class="attendance-chart" id="attendance-chart" role="tabpanel" tabindex="0" aria-labelledby="attendance-quarterly-tab" aria-label="Attendance chart loading">
            <p class="empty-state">Loading attendance history...</p>
          </div>
        </section>
        <section class="insight-panel" aria-labelledby="birthdays-title">
          <h2 id="birthdays-title">Upcoming birthdays</h2>
          <p class="insight-copy">Choose a month to view birthdays in the next three months.</p>
          <div class="month-tabs" id="birthday-tabs" role="tablist" aria-label="Birthday months"></div>
          <div class="celebration-panel" id="birthday-panel" role="tabpanel" tabindex="0" aria-label="Upcoming birthdays">
            <ul class="birthday-list" id="birthday-list" aria-live="polite">
              <li class="empty-state">Loading birthdays...</li>
            </ul>
          </div>
        </section>
        <section class="insight-panel" aria-labelledby="anniversaries-title">
          <h2 id="anniversaries-title">Upcoming anniversaries</h2>
          <p class="insight-copy">Choose a month to view anniversaries in the next three months.</p>
          <div class="month-tabs" id="anniversary-tabs" role="tablist" aria-label="Anniversary months"></div>
          <div class="celebration-panel" id="anniversary-panel" role="tabpanel" tabindex="0" aria-label="Upcoming anniversaries">
            <ul class="birthday-list" id="anniversary-list" aria-live="polite">
              <li class="empty-state">Loading anniversaries...</li>
            </ul>
          </div>
        </section>
      </div>

      <section class="dashboard-panel report-panel" aria-labelledby="membership-report-title">
        <div class="panel-heading">
          <h2 id="membership-report-title">Membership report</h2>
          <span class="summary-detail">Current member records by status</span>
        </div>
        <div class="status-summary" id="member-status-summary" aria-live="polite">
          <div class="status-item"><span>Active</span><strong>—</strong></div>
          <div class="status-item"><span>Inactive</span><strong>—</strong></div>
          <div class="status-item"><span>Archived</span><strong>—</strong></div>
          <div class="status-item"><span>Other / not set</span><strong>—</strong></div>
        </div>
      </section>

      <section class="dashboard-panel" aria-labelledby="recent-services-title">
        <div class="panel-heading">
          <h2 id="recent-services-title">Recent worship</h2>
          <a href="services-page.php">Manage services</a>
        </div>
        <div class="table-wrap">
          <table class="service-list">
            <thead>
              <tr>
                <th scope="col">Worship</th>
                <th scope="col">Date</th>
                <th scope="col">Attendance</th>
              </tr>
            </thead>
            <tbody id="recent-services-list">
              <tr><td colspan="3">Loading worship records...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="table-status" id="service-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script src="church-calendar.js?v=20261110-sunday-name"></script>
  <script>
    const username = sessionStorage.getItem("churchUsername");
    const memberTotal = document.querySelector("#member-total");
    const memberDetail = document.querySelector("#member-detail");
    const householdTotal = document.querySelector("#household-total");
    const householdDetail = document.querySelector("#household-detail");
    const serviceTotal = document.querySelector("#service-total");
    const serviceDetail = document.querySelector("#service-detail");
    const recentServicesList = document.querySelector("#recent-services-list");
    const serviceStatus = document.querySelector("#service-status");
    const attendanceChart = document.querySelector("#attendance-chart");
    const attendanceTabs = document.querySelector("#attendance-tabs");
    const birthdayList = document.querySelector("#birthday-list");
    const birthdayTabs = document.querySelector("#birthday-tabs");
    const birthdayPanel = document.querySelector("#birthday-panel");
    const anniversaryList = document.querySelector("#anniversary-list");
    const anniversaryTabs = document.querySelector("#anniversary-tabs");
    const anniversaryPanel = document.querySelector("#anniversary-panel");
    const memberStatusSummary = document.querySelector("#member-status-summary");
    let loadedServices = null;
    let attendanceRange = "quarterly";

    if (username) document.querySelector("#account-name").textContent = username;
    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    function selectAttendanceRange(range, focus = false) {
      attendanceRange = range;
      const tabs = [...attendanceTabs.querySelectorAll("[data-attendance-range]")];
      tabs.forEach((tab) => {
        const selected = tab.dataset.attendanceRange === range;
        tab.setAttribute("aria-selected", String(selected));
        tab.tabIndex = selected ? 0 : -1;
      });
      if (focus) {
        tabs.find((tab) => tab.dataset.attendanceRange === range)?.focus();
      }
      if (loadedServices !== null) renderAttendanceChart(loadedServices, range);
    }

    attendanceTabs.addEventListener("click", (event) => {
      const tab = event.target.closest("[data-attendance-range]");
      if (tab) selectAttendanceRange(tab.dataset.attendanceRange);
    });
    attendanceTabs.addEventListener("keydown", (event) => {
      const tabs = [...attendanceTabs.querySelectorAll("[data-attendance-range]")];
      const currentIndex = tabs.indexOf(event.target);
      if (currentIndex < 0) return;
      const nextIndex = event.key === "ArrowRight"
        ? (currentIndex + 1) % tabs.length
        : event.key === "ArrowLeft"
          ? (currentIndex + tabs.length - 1) % tabs.length
          : event.key === "Home"
            ? 0
            : event.key === "End"
              ? tabs.length - 1
              : -1;
      if (nextIndex < 0) return;
      event.preventDefault();
      selectAttendanceRange(tabs[nextIndex].dataset.attendanceRange, true);
    });

    function fieldValue(record, normalizedName) {
      const field = Object.keys(record).find((key) =>
        key.toLowerCase().replace(/[^a-z0-9]/g, "") === normalizedName
      );
      return field ? record[field] : null;
    }

    function firstFieldValue(record, normalizedNames) {
      for (const normalizedName of normalizedNames) {
        const value = fieldValue(record, normalizedName);
        if (value !== null && value !== undefined && String(value).trim() !== "") {
          return value;
        }
      }
      return null;
    }

    function getMemberCelebrationValue(member, kind) {
      const isBirthday = kind === "birthday";
      const aliases = isBirthday
        ? ["dateofbirth", "birthdate", "birthday", "dob"]
        : ["dateofmarriage", "datemarriage", "marriagedate", "dateofwedding", "weddingdate"];
      const fullDate = firstFieldValue(member, aliases);
      if (fullDate !== null && /^(?:\d{4}-\d{2}-\d{2}|\d{1,2}\/\d{1,2}\/\d{4})/.test(String(fullDate).trim())) {
        return fullDate;
      }

      const contextPattern = isBirthday ? /birth|born|dob/ : /marriage|married|wedding/;
      const parts = {};
      for (const [fieldName, value] of Object.entries(member)) {
        const normalizedName = fieldName.toLowerCase().replace(/[^a-z0-9]/g, "");
        if (!contextPattern.test(normalizedName)) continue;
        for (const part of ["day", "month", "year"]) {
          if (parts[part] === undefined && normalizedName.includes(part)) {
            parts[part] = String(value ?? "").trim();
          }
        }
      }

      if (!parts.day || !parts.month || !/^\d{1,2}$/.test(parts.day) || !/^\d{1,2}$/.test(parts.month)) {
        return null;
      }
      const year = /^\d{4}$/.test(parts.year ?? "") ? parts.year : "2000";
      return `${year}-${parts.month.padStart(2, "0")}-${parts.day.padStart(2, "0")}`;
    }

    function getCelebrationWindow() {
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      const months = Array.from(
        { length: 3 },
        (_, offset) => new Date(today.getFullYear(), today.getMonth() + offset, 1)
      );
      const end = new Date(today.getFullYear(), today.getMonth() + 3, 0);
      end.setHours(0, 0, 0, 0);
      return { today, end, months };
    }

    function nextCelebrationDate(value, today, end) {
      const dateValue = String(value ?? "").trim();
      const isoMatch = /^(\d{4})-(\d{2})-(\d{2})/.exec(dateValue);
      const slashMatch = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(dateValue);
      const month = isoMatch
        ? Number(isoMatch[2]) - 1
        : slashMatch
          ? Number(slashMatch[1]) - 1
          : NaN;
      const day = isoMatch ? Number(isoMatch[3]) : Number(slashMatch?.[2]);
      const sourceYear = isoMatch ? Number(isoMatch[1]) : Number(slashMatch?.[3]);
      if (!Number.isInteger(month) || !Number.isInteger(day) || !Number.isInteger(sourceYear)) {
        return null;
      }
      for (let year = today.getFullYear(); year <= end.getFullYear(); year++) {
        const date = new Date(year, month, day);
        if (date.getMonth() !== month || date.getDate() !== day) continue;
        date.setHours(0, 0, 0, 0);
        if (date >= today && date <= end) return date;
      }
      return null;
    }

    function getMemberDisplayName(member) {
      const firstName = String(fieldValue(member, "firstname") ?? "").trim();
      const lastName = String(fieldValue(member, "lastname") ?? "").trim();
      return [firstName, lastName].filter(Boolean).join(" ")
        || String(fieldValue(member, "name") ?? "").trim()
        || "Unnamed member";
    }

    function renderCelebrations(list, celebrations, emptyMessage) {
      list.replaceChildren();
      if (celebrations.length === 0) {
        const item = document.createElement("li");
        item.className = "empty-state";
        item.textContent = emptyMessage;
        list.append(item);
        return;
      }

      celebrations.forEach(({ name, date }) => {
        const item = document.createElement("li");
        const eventName = document.createElement("span");
        const eventDate = document.createElement("span");
        eventName.className = "birthday-name";
        eventName.textContent = name;
        eventDate.className = "birthday-date";
        const options = { month: "short", day: "numeric" };
        if (date.getFullYear() !== new Date().getFullYear()) options.year = "numeric";
        eventDate.textContent = date.toLocaleDateString(undefined, options);
        item.append(eventName, eventDate);
        list.append(item);
      });
    }

    function getCelebrationMonthKey(date) {
      return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`;
    }

    function renderCelebrationTabs(tabList, panel, list, months, celebrations, kind) {
      const celebrationsByMonth = new Map(
        months.map((month) => [getCelebrationMonthKey(month), []])
      );
      celebrations.forEach((celebration) => {
        celebrationsByMonth.get(getCelebrationMonthKey(celebration.date))?.push(celebration);
      });

      const tabs = months.map((month, index) => {
        const monthCelebrations = celebrationsByMonth.get(getCelebrationMonthKey(month));
        const monthName = month.toLocaleDateString(undefined, { month: "long", year: "numeric" });
        const tab = document.createElement("button");
        tab.className = "month-tab";
        tab.type = "button";
        tab.id = `${kind}-month-tab-${index}`;
        tab.setAttribute("role", "tab");
        tab.setAttribute("aria-controls", panel.id);
        tab.setAttribute(
          "aria-label",
          `${kind === "birthday" ? "Birthdays" : "Anniversaries"} in ${monthName}: ${monthCelebrations.length}`
        );
        tab.textContent = `${month.toLocaleDateString(undefined, { month: "short" })} ${month.getFullYear()} (${monthCelebrations.length})`;
        tab.tabIndex = index === 0 ? 0 : -1;
        tab.setAttribute("aria-selected", String(index === 0));
        tab.addEventListener("click", () => selectMonth(index));
        tab.addEventListener("keydown", (event) => {
          const nextIndex = event.key === "ArrowRight"
            ? (index + 1) % tabs.length
            : event.key === "ArrowLeft"
              ? (index + tabs.length - 1) % tabs.length
              : event.key === "Home"
                ? 0
                : event.key === "End"
                  ? tabs.length - 1
                  : -1;
          if (nextIndex < 0) return;
          event.preventDefault();
          selectMonth(nextIndex, true);
        });
        return tab;
      });

      function selectMonth(index, focus = false) {
        tabs.forEach((tab, tabIndex) => {
          const selected = tabIndex === index;
          tab.setAttribute("aria-selected", String(selected));
          tab.tabIndex = selected ? 0 : -1;
        });
        panel.setAttribute("aria-labelledby", tabs[index].id);
        renderCelebrations(
          list,
          celebrationsByMonth.get(getCelebrationMonthKey(months[index])),
          `No ${kind === "birthday" ? "birthdays" : "anniversaries"} this month.`
        );
        if (focus) tabs[index].focus();
      }

      tabList.replaceChildren(...tabs);
      selectMonth(0);
    }

    function renderBirthdays(members) {
      const { today, end, months } = getCelebrationWindow();
      const birthdays = members.flatMap((member) => {
        const status = String(fieldValue(member, "status") ?? "").trim().toLowerCase();
        if (fieldValue(member, "dateofdeath") || status === "deceased" || status === "archived") return [];
        const value = getMemberCelebrationValue(member, "birthday");
        const date = nextCelebrationDate(value, today, end);
        return date ? [{ name: getMemberDisplayName(member), date }] : [];
      }).sort((left, right) => left.date - right.date || left.name.localeCompare(right.name));
      renderCelebrationTabs(birthdayTabs, birthdayPanel, birthdayList, months, birthdays, "birthday");
    }

    function renderAnniversaries(members) {
      const { today, end, months } = getCelebrationWindow();
      const byHousehold = new Map();
      members.forEach((member) => {
        const status = String(fieldValue(member, "status") ?? "").trim().toLowerCase();
        if (fieldValue(member, "dateofdeath") || status === "deceased" || status === "archived") return;
        const date = nextCelebrationDate(
          getMemberCelebrationValue(member, "anniversary"),
          today,
          end
        );
        if (!date) return;
        const familyId = String(fieldValue(member, "familyid") ?? "").trim();
        const familyName = String(fieldValue(member, "familyname") ?? "").trim();
        const lastName = String(fieldValue(member, "lastname") ?? "").trim();
        const name = familyName || (lastName ? `${lastName} Household` : `${getMemberDisplayName(member)} family`);
        const key = familyId
          ? `${familyId}|${date.toISOString().slice(0, 10)}`
          : `${name.toLowerCase()}|${date.toISOString().slice(0, 10)}`;
        if (!byHousehold.has(key)) byHousehold.set(key, { name, date });
      });
      const anniversaries = [...byHousehold.values()]
        .sort((left, right) => left.date - right.date || left.name.localeCompare(right.name));
      renderCelebrationTabs(anniversaryTabs, anniversaryPanel, anniversaryList, months, anniversaries, "anniversary");
    }

    function renderMemberStatus(members) {
      const totals = new Map([["active", 0], ["inactive", 0], ["archived", 0], ["other", 0]]);
      members.forEach((member) => {
        const status = String(fieldValue(member, "status") ?? "").trim().toLowerCase();
        totals.set(totals.has(status) ? status : "other", totals.get(totals.has(status) ? status : "other") + 1);
      });
      const labels = [
        ["Active", "active"],
        ["Inactive", "inactive"],
        ["Archived", "archived"],
        ["Other / not set", "other"]
      ];
      memberStatusSummary.replaceChildren(...labels.map(([label, key]) => {
        const item = document.createElement("div");
        const name = document.createElement("span");
        const value = document.createElement("strong");
        item.className = "status-item";
        name.textContent = label;
        value.textContent = String(totals.get(key));
        item.append(name, value);
        return item;
      }));
    }

    function displayDate(value) {
      if (!value) return "—";
      const datePart = String(value).slice(0, 10);
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(datePart);
      if (!match) return String(value);
      return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
        .toLocaleDateString(undefined, { year: "numeric", month: "short", day: "numeric" });
    }

    async function loadMembers() {
      try {
        const response = await fetch("members.php", {
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success || !Array.isArray(result.members)) {
          throw new Error(result.message || "Unable to retrieve members.");
        }

        const householdIds = new Set();
        result.members.forEach((member) => {
          const familyId = fieldValue(member, "familyid");
          if (familyId !== null && String(familyId).trim() !== "") {
            householdIds.add(String(familyId).trim());
          }
        });

        memberTotal.textContent = String(result.members.length);
        householdTotal.textContent = String(householdIds.size);
        memberDetail.textContent = "Current member records";
        householdDetail.textContent = "Households with assigned members";
        renderBirthdays(result.members);
        renderAnniversaries(result.members);
        renderMemberStatus(result.members);
      } catch (error) {
        memberTotal.textContent = "—";
        householdTotal.textContent = "—";
        memberDetail.textContent = "Member data is unavailable.";
        householdDetail.textContent = "Unable to calculate household count.";
        birthdayList.replaceChildren();
        const birthdayError = document.createElement("li");
        birthdayError.className = "empty-state";
        birthdayError.textContent = "Birthday data is unavailable.";
        birthdayList.append(birthdayError);
        anniversaryList.replaceChildren();
        const anniversaryError = document.createElement("li");
        anniversaryError.className = "empty-state";
        anniversaryError.textContent = "Anniversary data is unavailable.";
        anniversaryList.append(anniversaryError);
        memberStatusSummary.replaceChildren();
        const item = document.createElement("div");
        item.className = "empty-state";
        item.textContent = "Membership status totals are unavailable.";
        memberStatusSummary.append(item);
        console.error("Could not load dashboard member summary:", error);
      }
    }

    function formatDateKey(date) {
      return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, "0"),
        String(date.getDate()).padStart(2, "0")
      ].join("-");
    }

    function getAttendancePeriods(range, today) {
      const periodCount = range === "yearly" ? 5 : 8;
      const currentQuarterMonth = Math.floor(today.getMonth() / 3) * 3;

      return Array.from({ length: periodCount }, (_, index) => {
        const offset = index - periodCount + 1;
        const start = range === "yearly"
          ? new Date(today.getFullYear() + offset, 0, 1)
          : new Date(today.getFullYear(), currentQuarterMonth + offset * 3, 1);
        const end = range === "yearly"
          ? new Date(start.getFullYear(), 11, 31)
          : new Date(start.getFullYear(), start.getMonth() + 3, 0);
        return {
          label: range === "yearly"
            ? String(start.getFullYear())
            : `Q${Math.floor(start.getMonth() / 3) + 1} ${start.getFullYear()}`,
          start: formatDateKey(start),
          end: formatDateKey(end)
        };
      });
    }

    function renderAttendanceChart(services, range = attendanceRange) {
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      const todayValue = formatDateKey(today);
      const periods = getAttendancePeriods(range, today);
      const recordedServices = services.flatMap((service) => {
        const date = String(service.date || "").slice(0, 10);
        const attendance = Number(service.attendance);
        if (
          service.attendance === null ||
          service.attendance === "" ||
          !Number.isFinite(attendance) ||
          attendance < 0 ||
          !/^\d{4}-\d{2}-\d{2}$/.test(date) ||
          date > todayValue
        ) {
          return [];
        }
        return [{ date, attendance }];
      });
      const attendanceByPeriod = periods.map((period) => {
        const matches = recordedServices.filter((service) =>
          service.date >= period.start && service.date <= period.end
        );
        const total = matches.reduce((sum, service) => sum + service.attendance, 0);
        return {
          ...period,
          serviceCount: matches.length,
          average: matches.length > 0 ? total / matches.length : null
        };
      });
      attendanceChart.replaceChildren();
      if (!attendanceByPeriod.some((period) => period.serviceCount > 0)) {
        const message = document.createElement("p");
        message.className = "empty-state";
        message.textContent = "No recorded attendance in the displayed periods.";
        attendanceChart.append(message);
        attendanceChart.setAttribute("aria-label", `No recorded attendance for the ${range} view`);
        return;
      }
      const maximum = Math.max(...attendanceByPeriod.map((period) => period.average ?? 0), 1);
      attendanceChart.setAttribute(
        "aria-label",
        `Average attendance per service, ${range} view`
      );
      attendanceByPeriod.forEach((period) => {
        const row = document.createElement("div");
        const label = document.createElement("span");
        const track = document.createElement("span");
        const bar = document.createElement("span");
        const value = document.createElement("span");
        const count = document.createElement("span");
        row.className = "attendance-bar-row";
        label.className = "attendance-bar-label";
        label.textContent = period.label;
        count.className = "attendance-bar-count";
        count.textContent = period.serviceCount === 1
          ? "1 service"
          : `${period.serviceCount} services`;
        label.append(count);
        track.className = "attendance-bar-track";
        bar.className = "attendance-bar";
        bar.style.width = period.average === null
          ? "0%"
          : `${Math.max(period.average / maximum * 100, 1)}%`;
        track.append(bar);
        value.className = "attendance-bar-value";
        value.textContent = period.average === null
          ? "—"
          : new Intl.NumberFormat(undefined, { maximumFractionDigits: 1 }).format(period.average);
        row.append(label, track, value);
        attendanceChart.append(row);
      });
    }

    function renderRecentServices(services) {
      const recentServices = services
        .slice()
        .sort((left, right) => String(right.date || "").localeCompare(String(left.date || "")))
        .slice(0, 5);

      recentServicesList.replaceChildren();
      if (recentServices.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 3;
        cell.textContent = "No services have been added yet.";
        row.append(cell);
        recentServicesList.append(row);
        return;
      }

      recentServices.forEach((service) => {
        const row = document.createElement("tr");
        const titleCell = document.createElement("td");
        const dateCell = document.createElement("td");
        const attendanceCell = document.createElement("td");
        titleCell.textContent = formatSundayServiceName(service.title || `Service ${service.id}`);
        dateCell.textContent = displayDate(service.date);
        attendanceCell.textContent = service.attendance === null || service.attendance === ""
          ? "—"
          : String(service.attendance);
        row.append(titleCell, dateCell, attendanceCell);
        recentServicesList.append(row);
      });
    }

    async function loadServices() {
      try {
        const response = await fetch("services.php", {
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success || !Array.isArray(result.services)) {
          throw new Error(result.message || "Unable to retrieve services.");
        }

        serviceTotal.textContent = String(result.services.length);
        serviceDetail.textContent = "Recorded worship gatherings";
        loadedServices = result.services;
        renderAttendanceChart(loadedServices, attendanceRange);
        renderRecentServices(result.services);
        serviceStatus.textContent = "";
      } catch (error) {
        loadedServices = null;
        serviceTotal.textContent = "—";
        serviceDetail.textContent = "Worship data is unavailable.";
        attendanceChart.replaceChildren();
        attendanceChart.setAttribute("aria-label", "Worship attendance data is unavailable");
        const chartError = document.createElement("p");
        chartError.className = "empty-state";
        chartError.textContent = "Attendance data is unavailable.";
        attendanceChart.append(chartError);
        recentServicesList.replaceChildren();
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 3;
        cell.textContent = "Unable to load recent worship records.";
        row.append(cell);
        recentServicesList.append(row);
        serviceStatus.dataset.error = "true";
        serviceStatus.textContent = "Worship data is unavailable. Check the database connection and try again.";
        console.error("Could not load dashboard service summary:", error);
      }
    }

    document.querySelector("#print-report").addEventListener("click", () => window.print());
    Promise.all([loadMembers(), loadServices()]);
  </script>
</body>
</html>
