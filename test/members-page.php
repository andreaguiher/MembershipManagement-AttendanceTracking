<?php
require_once "auth.php";
require_authenticated_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f4ef">
  <title>Members | Messiah Lutheran Church</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Libre+Baskerville:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="common.css">
  <style>
    .page-shell {
      display: flex;
      min-height: 100vh;
      flex-direction: column;
      background: #eef3ef;
    }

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

    .section-nav {
      display: flex;
      justify-content: center;
      margin-bottom: 24px;
      border: 1px solid #d7e0d8;
      border-radius: 4px;
      background: #fff;
    }

    .section-nav a {
      padding: 12px 22px;
      color: var(--ink);
      font-size: 14px;
      text-decoration: none;
    }

    .section-nav a[aria-current="page"] { color: var(--green-deep); font-weight: 700; }
    .section-nav a:hover { background: #eef3ef; }

    .content {
      width: min(100%, 1060px);
      flex: 1;
      margin: 0 auto;
      padding: 0 24px 32px;
    }

    .members-panel {
      padding: 26px;
      border: 1px solid #d7e0d8;
      border-radius: 4px;
      background: #fff;
      box-shadow: 0 8px 25px rgb(32 43 38 / 5%);
    }

    .toolbar {
      display: grid;
      grid-template-columns: auto auto minmax(0, 1fr) minmax(190px, 240px);
      gap: 12px;
      margin-bottom: 20px;
    }

    .toolbar input,
    .toolbar select {
      width: 100%;
      min-width: 0;
      height: 44px;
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
      min-height: 44px;
      padding: 0 16px;
      border: 0;
      border-radius: 3px;
      color: #fff;
      background: var(--green-deep);
      font: inherit;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
    }

    .toolbar button:hover { background: var(--green); }

    .toolbar input:focus-visible,
    .toolbar select:focus-visible,
    .toolbar button:focus-visible {
      outline: 2px solid var(--green);
      outline-offset: 2px;
    }

    .search-field { position: relative; }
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

    .member-list {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
    }

    .member-list th,
    .member-list td {
      padding: 12px 14px;
      border: 1px solid #d7e0d8;
      font-size: 14px;
    }

    .member-list th { color: var(--green-deep); background: #eef3ef; font-weight: 700; }
    .member-list tbody tr:nth-child(even) { background: #fafbf9; }

    .member-list tr[hidden] { display: none; }

    .member-name-button {
      padding: 0;
      border: 0;
      color: var(--green-deep);
      background: transparent;
      font: inherit;
      text-align: left;
      text-decoration: underline;
      text-decoration-color: transparent;
      text-underline-offset: 3px;
      cursor: pointer;
    }

    .member-name-button:hover { text-decoration-color: currentColor; }
    .member-name-button:focus-visible { outline: 2px solid var(--green); outline-offset: 3px; }

    .edit-member-name-button {
      display: inline-grid;
      width: 30px;
      height: 30px;
      flex: 0 0 auto;
      place-items: center;
      padding: 5px;
      border: 1px solid #cbd4cd;
      border-radius: 4px;
      color: var(--green-deep);
      background: #fff;
      cursor: pointer;
    }

    .edit-member-name-button:hover { background: #eef3ef; }
    .edit-member-name-button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .edit-member-name-button svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }

    .member-details-title-row { display: flex; align-items: center; gap: 10px; }

    .view-account-button {
      display: inline-flex;
      min-height: 36px;
      align-items: center;
      justify-content: center;
      padding: 0 12px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      background: #fff;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      white-space: nowrap;
      cursor: pointer;
    }

    .view-account-button:hover { color: #fff; background: var(--green-deep); }
    .view-account-button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .table-status {
      min-height: 20px;
      margin: 16px 0 0;
      color: var(--muted);
      font-size: 13px;
    }

    .member-dialog {
      width: min(calc(100% - 32px), 900px);
      max-height: min(90vh, 850px);
      padding: 28px 32px 30px;
      overflow-y: auto;
      border: 1px solid #d7e0d8;
      border-radius: 5px;
      color: var(--ink);
      background: #fff;
      box-shadow: 0 12px 36px rgb(32 43 38 / 20%);
    }

    .member-dialog::backdrop { background: rgb(15 31 26 / 55%); }

    .member-dialog-heading {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }

    .member-dialog h2 { margin: 0; color: var(--green-deep); font-size: 24px; }
    .member-dialog-copy { margin: 8px 0 20px; color: var(--muted); font-size: 14px; }

    .dialog-close {
      display: grid;
      width: 38px;
      height: 38px;
      flex: 0 0 auto;
      place-items: center;
      border: 0;
      border-radius: 3px;
      color: var(--muted);
      background: transparent;
      font: inherit;
      font-size: 27px;
      cursor: pointer;
    }

    .dialog-close:hover { color: var(--green-deep); background: #eef3ef; }
    .dialog-close:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .member-form-field { margin-top: 16px; }
    .member-form-field label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; }

    .member-photo-upload {
      display: grid;
      gap: 8px;
      margin-top: 16px;
    }

    .member-photo-upload label {
      display: block;
      font-size: 14px;
      font-weight: 600;
    }

    .member-photo-upload input {
      width: 100%;
      min-height: 46px;
      padding: 9px 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }

    .member-form-field input {
      width: 100%;
      min-height: 46px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }

    .member-form-field input[type="checkbox"],
    .detail-field input[type="checkbox"] {
      width: auto;
      min-height: auto;
      padding: 0;
      accent-color: var(--green-deep);
    }

    .member-form-field select,
    .member-form-field textarea {
      width: 100%;
      min-height: 46px;
      padding: 9px 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }

    .member-form-field textarea { min-height: 90px; resize: vertical; }

    .member-form-field input:focus-visible,
    .member-form-field select:focus-visible,
    .member-form-field textarea:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .phone-input-wrap { position: relative; }

    .phone-input-wrap input[type="tel"] { padding-right: 48px; }

    .phone-private-flag {
      position: absolute;
      top: 50%;
      right: 8px;
      display: grid;
      width: 30px;
      height: 30px;
      place-items: center;
      padding: 4px;
      border: 0;
      border-radius: 4px;
      color: #68756e;
      background: transparent;
      cursor: pointer;
      transform: translateY(-50%);
    }

    .phone-private-flag:hover { background: #eef3ef; }
    .phone-private-flag.is-private { color: #c62828; }
    .phone-private-flag:focus-visible { outline: 2px solid var(--green); outline-offset: 1px; }
    .phone-private-flag svg { width: 20px; height: 20px; fill: currentColor; }

    .phone-private-value {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      clip-path: inset(50%);
    }

    .required-marker { color: #a42b24; }

    .member-dialog-status {
      min-height: 20px;
      margin: 12px 0 0;
      color: #a42b24;
      font-size: 13px;
    }

    .member-dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }

    .member-dialog-actions button {
      min-height: 42px;
      padding: 0 15px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: #fff;
      background: var(--green-deep);
      font: inherit;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
    }

    .member-dialog-actions button[type="button"] { color: var(--green-deep); background: #fff; }
    .member-dialog-actions button:hover { background: var(--green); }
    .member-dialog-actions button[type="button"]:hover { background: #eef3ef; }
    .member-dialog-actions button:disabled { cursor: wait; opacity: 0.7; }
    .member-dialog-actions .confirm-delete-member-button {
      border-color: #a42b24;
      background: #a42b24;
    }

    .member-dialog-actions .confirm-delete-member-button:hover { background: #81211c; }

    .member-details-dialog {
      width: min(calc(100% - 32px), 980px);
      max-height: min(90vh, 900px);
      padding: 0;
      overflow-x: hidden;
      overflow-y: auto;
      -webkit-overflow-scrolling: touch;
      border: 2px solid #d7ddd9;
      border-radius: 16px;
      color: var(--ink);
      background: #f5f4ef;
      box-shadow: 0 18px 48px rgb(32 43 38 / 20%);
    }

    .member-details-dialog::backdrop { background: rgb(15 31 26 / 58%); }

    .details-heading {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      padding: 18px 22px 14px;
      border-bottom: 2px solid #dfe6df;
      background: rgba(255, 255, 255, 0.42);
    }

    .details-heading h2 { margin: 0; color: var(--green-deep); font-size: clamp(20px, 2.1vw, 32px); line-height: 1.2; }
    .details-heading p { margin: 6px 0 0; color: var(--muted); font-size: 14px; }

    .member-details-content {
      display: grid;
      grid-template-columns: 270px minmax(0, 1fr);
      gap: 26px;
      padding: 22px 22px 18px;
    }

    .member-photo {
      position: relative;
      display: grid;
      place-items: center;
      width: 100%;
      aspect-ratio: 1 / 1;
      margin-top: 4px;
      border: 2px solid var(--ink);
      border-radius: 8px;
      background: rgba(255, 255, 255, 0.2);
      overflow: hidden;
    }

    .member-photo::before,
    .member-photo::after {
      content: "";
      position: absolute;
      width: 76%;
      height: 4px;
      background: var(--ink);
      border-radius: 3px;
      transform-origin: center;
    }

    .member-photo.has-photo::before,
    .member-photo.has-photo::after { display: none; }

    .member-photo::before { transform: rotate(45deg); }
    .member-photo::after { transform: rotate(-45deg); }

    .member-photo img {
      position: absolute;
      inset: 0;
      display: none;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .member-photo.has-photo img { display: block; }

    .member-photo-label {
      position: absolute;
      inset: auto 12px 12px 12px;
      z-index: 1;
      color: var(--muted);
      font-size: 12px;
      text-align: center;
      letter-spacing: 0.02em;
      text-transform: uppercase;
    }

    .member-photo.has-photo .member-photo-label { display: none; }

    .member-photo-column { min-width: 0; }

    .member-details-form {
      min-width: 0;
    }

    .details-fields {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 18px 16px;
    }

    .detail-field { min-width: 0; }
    .detail-field.is-wide { grid-column: 1 / -1; }
    .detail-field label { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 8px; margin-bottom: 7px; color: var(--ink); font-size: 13px; font-weight: 700; }
    .field-modification-date { color: var(--muted); font-size: 11px; font-weight: 400; }

    .detail-field input,
    .detail-field textarea,
    .detail-value {
      display: block;
      width: 100%;
      min-height: 46px;
      padding: 9px 12px;
      border: 1px solid #c9d1cb;
      border-radius: 4px;
      color: var(--ink);
      background: rgba(255, 255, 255, 0.6);
      font: inherit;
      font-size: 14px;
      box-shadow: inset 0 1px 0 rgb(255 255 255 / 55%);
    }

    .detail-value { overflow-wrap: anywhere; color: var(--muted); background: #f0f2f1; }

    .detail-field textarea { min-height: 100px; resize: vertical; }
    .detail-field input:focus-visible,
    .detail-field textarea:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .detail-field input[readonly] { color: var(--muted); background: #f0f2f1; }

    .member-details-status {
      min-height: 20px;
      margin: 14px 0 0;
      color: #a42b24;
      font-size: 13px;
    }

    .member-details-status[data-success="true"] { color: var(--green-deep); }

    .member-details-actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 16px;
    }

    .member-details-actions button {
      min-height: 42px;
      padding: 0 18px;
      border: 1px solid var(--green-deep);
      border-radius: 4px;
      color: #fff;
      background: var(--green-deep);
      font: inherit;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      transition: background 0.15s ease, transform 0.15s ease;
    }

    .member-details-actions button[type="button"] { color: var(--green-deep); background: #fff; }
    .member-details-actions button:hover { background: var(--green); }
    .member-details-actions button[type="button"]:hover { background: #eef3ef; }
    .member-details-actions button:disabled { cursor: wait; opacity: 0.7; }
    .member-details-actions .delete-member-button {
      margin-right: auto;
      border-color: #a42b24;
      color: #a42b24;
      background: #fff;
    }

    .member-details-actions .delete-member-button:hover { color: #fff; background: #a42b24; }

    .footer {
      width: min(100% - 48px, 1060px);
      margin: 0 auto;
      padding: 14px 12px 16px;
      border-top: 1px solid #dfe7df;
      color: #858f88;
      font-size: 11px;
      text-align: center;
    }

    .sr-only {
      position: absolute;
      width: 1px;
      height: 1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      clip-path: inset(50%);
    }

    @media (max-width: 760px) {
      .toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .search-field { grid-column: span 2; }
      .content { padding: 0 14px 22px; }
      .members-panel { padding: 19px 14px; }
      .toolbar {
        grid-template-columns: 1fr;
      }
      .search-field { grid-column: auto; }
      .member-list th,
      .member-list td { padding: 10px; }
      .member-dialog { padding: 23px 19px; }
      .member-details-dialog { padding: 0; }
      .member-details-content { grid-template-columns: 1fr; }
      .details-fields { grid-template-columns: 1fr; }
      .detail-field.is-wide { grid-column: auto; }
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
      .section-nav a { padding: 10px 8px; font-size: 12px; }
    }
  </style>
</head>
<body>
  <main class="page-shell">
    <header class="topbar">
      <a class="brand" href="main-page.php" aria-label="Return to the main menu">
        <img class="brand-mark" src="church-seal.png" alt="">
        <span>
          <span class="brand-title">Messiah Lutheran Church</span>
          <span class="brand-subtitle">Membership &amp; Attendance</span>
        </span>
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
        <a href="members-page.php" aria-current="page">Members</a>
        <a href="families-page.php">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

      <section class="members-panel" aria-label="Member directory">
        <div class="panel-heading">
          <h2 id="page-title">Members</h2>
        </div>

        <div class="toolbar">
          <button id="create-member" type="button">Create New Member</button>
          <label class="search-field">
            <span class="sr-only">Member Search</span>
            <input id="member-search" type="search" placeholder="Member Search" autocomplete="off">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
          </label>
          <label>
            <span class="sr-only">Sort By</span>
            <select id="sort-members">
              <option value="">Sort By</option>
              <option value="name-asc">Full Name (A to Z)</option>
              <option value="name-desc">Full Name (Z to A)</option>
              <option value="date-asc">Membership Date (oldest first)</option>
              <option value="date-desc">Membership Date (newest first)</option>
            </select>
          </label>
        </div>

        <div class="table-wrap">
          <table class="member-list">
            <caption class="sr-only">Members, contact details, membership dates, and account actions</caption>
            <colgroup>
              <col style="width: 28%">
              <col style="width: 24%">
              <col style="width: 24%">
              <col style="width: 14%">
              <col style="width: 10%">
            </colgroup>
            <thead>
              <tr>
                <th scope="col">Full Name</th>
                <th scope="col">Phone Number</th>
                <th scope="col">Email</th>
                <th scope="col">Membership Date</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody id="members-list"></tbody>
          </table>
        </div>
        <p class="table-status" id="table-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <footer class="footer">Messiah Lutheran Church</footer>
  </main>

  <dialog class="member-dialog" id="member-dialog" aria-labelledby="member-dialog-title">
    <form id="member-form">
      <div class="member-dialog-heading">
        <h2 id="member-dialog-title">Create New Member</h2>
        <button class="dialog-close" id="close-member-dialog" type="button" aria-label="Close dialog">&times;</button>
      </div>
      <p class="member-dialog-copy">Complete the fields required by the member database. Fields marked with * are required.</p>
      <div class="details-fields" id="new-member-fields"></div>

      <p class="member-dialog-status" id="member-dialog-status" role="status" aria-live="polite"></p>
      <div class="member-dialog-actions">
        <button id="cancel-member" type="button">Cancel</button>
        <button id="save-member" type="submit">Create Member</button>
      </div>
    </form>
  </dialog>

  <dialog class="member-dialog" id="member-name-dialog" aria-labelledby="member-name-dialog-title">
    <form id="member-name-form">
      <div class="member-dialog-heading">
        <h2 id="member-name-dialog-title">Edit Member Name</h2>
        <button class="dialog-close" id="close-member-name-dialog" type="button" aria-label="Close dialog">&times;</button>
      </div>
      <p class="member-dialog-copy">Update the member's name below.</p>
      <div class="details-fields" id="member-name-fields"></div>
      <p class="member-dialog-status" id="member-name-dialog-status" role="status" aria-live="polite"></p>
      <div class="member-dialog-actions">
        <button id="cancel-member-name" type="button">Cancel</button>
        <button id="save-member-name" type="submit">Save Name</button>
      </div>
    </form>
  </dialog>

  <dialog class="member-details-dialog" id="member-details-dialog" aria-labelledby="member-details-title">
    <form id="member-details-form">
      <div class="details-heading">
        <div>
          <div class="member-details-title-row">
            <h2 id="member-details-title">Member Details</h2>
            <button class="edit-member-name-button" id="edit-member-name-from-details" type="button" aria-label="Edit member name" title="Edit member name">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19 8.3a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg>
            </button>
          </div>
          <p>View and update this member's information.</p>
        </div>
        <button class="dialog-close" id="close-member-details" type="button" aria-label="Close member details">&times;</button>
      </div>

      <div class="member-details-content">
        <div class="member-photo-column">
          <div class="member-photo" id="member-photo-display">
            <img id="member-photo-image" alt="Member photo">
            <span class="member-photo-label">No photo</span>
          </div>
          <div id="member-photo-upload"></div>
        </div>
        <div class="member-details-form">
          <div class="details-fields" id="member-details-fields"></div>
          <p class="member-details-status" id="member-details-status" role="status" aria-live="polite"></p>
          <div class="member-details-actions">
            <button class="delete-member-button" id="delete-member" type="button">Delete Member</button>
            <button id="cancel-member-details" type="button">Close</button>
            <button id="save-member-details" type="submit">Save</button>
          </div>
        </div>
      </div>
    </form>
  </dialog>

  <dialog class="member-dialog" id="delete-member-dialog" aria-labelledby="delete-member-dialog-title">
    <form id="delete-member-form">
      <div class="member-dialog-heading">
        <h2 id="delete-member-dialog-title">Delete Member</h2>
        <button class="dialog-close" id="close-delete-member-dialog" type="button" aria-label="Close dialog">&times;</button>
      </div>
      <p class="member-dialog-copy" id="delete-member-copy"></p>
      <p class="member-dialog-status" id="delete-member-status" role="status" aria-live="polite"></p>
      <div class="member-dialog-actions">
        <button id="cancel-delete-member" type="button">Cancel</button>
        <button class="confirm-delete-member-button" id="confirm-delete-member" type="submit">Delete Member</button>
      </div>
    </form>
  </dialog>

  <script>
    const accountName = document.querySelector("#account-name");
    const membersList = document.querySelector("#members-list");
    const memberSearch = document.querySelector("#member-search");
    const sortMembers = document.querySelector("#sort-members");
    const tableStatus = document.querySelector("#table-status");
    const memberDialog = document.querySelector("#member-dialog");
    const memberForm = document.querySelector("#member-form");
    const newMemberFields = document.querySelector("#new-member-fields");
    const memberDialogStatus = document.querySelector("#member-dialog-status");
    const saveMemberButton = document.querySelector("#save-member");
    const memberNameDialog = document.querySelector("#member-name-dialog");
    const memberNameForm = document.querySelector("#member-name-form");
    const memberNameFields = document.querySelector("#member-name-fields");
    const memberNameDialogTitle = document.querySelector("#member-name-dialog-title");
    const memberNameDialogStatus = document.querySelector("#member-name-dialog-status");
    const saveMemberNameButton = document.querySelector("#save-member-name");
    const memberDetailsDialog = document.querySelector("#member-details-dialog");
    const memberDetailsForm = document.querySelector("#member-details-form");
    const memberDetailsFields = document.querySelector("#member-details-fields");
    const memberDetailsTitle = document.querySelector("#member-details-title");
    const editMemberNameFromDetailsButton = document.querySelector("#edit-member-name-from-details");
    const memberDetailsStatus = document.querySelector("#member-details-status");
    const saveMemberDetailsButton = document.querySelector("#save-member-details");
    const deleteMemberButton = document.querySelector("#delete-member");
    const memberPhotoDisplay = document.querySelector("#member-photo-display");
    const memberPhotoImage = document.querySelector("#member-photo-image");
    const memberPhotoUpload = document.querySelector("#member-photo-upload");
    const deleteMemberDialog = document.querySelector("#delete-member-dialog");
    const deleteMemberForm = document.querySelector("#delete-member-form");
    const deleteMemberCopy = document.querySelector("#delete-member-copy");
    const deleteMemberStatus = document.querySelector("#delete-member-status");
    const confirmDeleteMemberButton = document.querySelector("#confirm-delete-member");
    const username = sessionStorage.getItem("churchUsername");
    let members = [];
    let memberColumns = [];
    let memberPrimaryKey = null;
    let selectedMember = null;
    let memberSchemaLoaded = false;

    if (username) {
      accountName.textContent = username;
    }

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    function formatMembershipDate(date) {
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date);
      return match ? `${match[2]}-${match[3]}-${match[1]}` : date;
    }

    function getMemberContactValue(member, type) {
      const column = memberColumns.find(({ name }) => {
        const normalizedName = name.toLowerCase().replace(/[_\-\s]/g, "");
        return type === "phone"
          ? normalizedName.includes("phone") && !normalizedName.includes("private")
          : normalizedName.includes("email");
      });
      return column ? String(member[column.name] ?? "") : "";
    }

    function renderMembers() {
      const searchTerm = memberSearch.value.trim().toLowerCase();
      const visibleMembers = members
        .filter((member) =>
          `${member.name} ${getMemberContactValue(member, "phone")} ${getMemberContactValue(member, "email")} ${member.membershipDate}`
            .toLowerCase()
            .includes(searchTerm)
        )
        .slice();
      const [sortKey, sortDirection] = sortMembers.value.split("-");

      if (sortKey) {
        const sortField = sortKey === "name" ? "name" : "membershipDate";
        const direction = sortDirection === "desc" ? -1 : 1;
        visibleMembers.sort((first, second) =>
          first[sortField].localeCompare(second[sortField], undefined, {
            numeric: sortField === "membershipDate"
          }) * direction
        );
      }

      membersList.replaceChildren(...visibleMembers.map((member) => {
        const row = document.createElement("tr");
        const nameCell = document.createElement("td");
        const phoneCell = document.createElement("td");
        const emailCell = document.createElement("td");
        const dateCell = document.createElement("td");
        const actionsCell = document.createElement("td");
        const nameButton = document.createElement("button");
        const viewAccountButton = document.createElement("button");
        nameButton.className = "member-name-button";
        nameButton.type = "button";
        nameButton.textContent = member.name || "Unnamed member";
        nameButton.addEventListener("click", () => openMemberDetails(member));
        viewAccountButton.className = "view-account-button";
        viewAccountButton.type = "button";
        viewAccountButton.textContent = "View/Edit Account";
        viewAccountButton.addEventListener("click", () => openMemberDetails(member));
        nameCell.append(nameButton);
        phoneCell.textContent = getMemberContactValue(member, "phone");
        emailCell.textContent = getMemberContactValue(member, "email");
        dateCell.textContent = formatMembershipDate(member.membershipDate);
        actionsCell.append(viewAccountButton);
        row.append(nameCell, phoneCell, emailCell, dateCell, actionsCell);
        return row;
      }));

      tableStatus.textContent = members.length === 0
        ? "No members found."
        : searchTerm && visibleMembers.length === 0
          ? "No members match your search."
          : "";
    }

    memberSearch.addEventListener("input", renderMembers);
    sortMembers.addEventListener("change", renderMembers);
    document.querySelector("#create-member").addEventListener("click", async () => {
      if (!memberSchemaLoaded) {
        tableStatus.textContent = "Loading member fields...";
        if (!(await loadMembers())) {
          tableStatus.textContent = "Unable to open the creation form because member fields could not be loaded. Check the database connection and try again.";
          return;
        }
      }

      renderCreateMemberFields();
      memberDialogStatus.textContent = "";
      delete memberDialogStatus.dataset.error;
      memberDialog.showModal();
      newMemberFields.querySelector("input, select, textarea")?.focus();
    });
    document.querySelector("#close-member-dialog").addEventListener("click", () => memberDialog.close());
    document.querySelector("#cancel-member").addEventListener("click", () => memberDialog.close());
    document.querySelector("#close-member-details").addEventListener("click", () => memberDetailsDialog.close());
    document.querySelector("#cancel-member-details").addEventListener("click", () => memberDetailsDialog.close());
    document.querySelector("#delete-member").addEventListener("click", () => {
      if (!selectedMember || !memberPrimaryKey) return;
      deleteMemberCopy.textContent = `Are you sure you want to permanently delete "${selectedMember.name || "this member"}"? The member record will be removed; any linked user account will remain and be unlinked.`;
      deleteMemberStatus.textContent = "";
      deleteMemberDialog.showModal();
      document.querySelector("#cancel-delete-member").focus();
    });
    document.querySelector("#close-delete-member-dialog").addEventListener("click", () => deleteMemberDialog.close());
    document.querySelector("#cancel-delete-member").addEventListener("click", () => deleteMemberDialog.close());

    function formatFieldLabel(fieldName) {
      return fieldName
        .replace(/([a-z0-9])([A-Z])/g, "$1 $2")
        .replace(/[_-]+/g, " ")
        .replace(/\s+/g, " ")
        .trim()
        .toLowerCase()
        .replace(/\b\w/g, (character) => character.toUpperCase());
    }

    function normalizeMemberFieldName(fieldName) {
      return fieldName.toLowerCase().replace(/[_\-\s]/g, "");
    }

    function getMemberFieldPriority(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      if (/^(prefix|firstname|middlename|middleinitial|maidenname|lastname|suffix)$/.test(normalizedName)) {
        return 0;
      }
      if (/^(day|month|year)of(birth|anniversary|marriage)$/.test(normalizedName) ||
          /^(birth|anniversary|marriage)(day|month|year)$/.test(normalizedName)) {
        return 1;
      }
      if (/address|street|apartment|unit|city|state|zip|postal|country|province|county/.test(normalizedName)) {
        return 2;
      }
      return 3;
    }

    function getMemberNameColumns() {
      const nameFieldOrder = new Map(
        ["prefix", "firstname", "middlename", "middleinitial", "maidenname", "lastname", "suffix"]
          .map((name, index) => [name, index])
      );
      return memberColumns
        .map((column, index) => ({
          column,
          index,
          order: nameFieldOrder.get(normalizeMemberFieldName(column.name))
        }))
        .filter(({ order }) => order !== undefined)
        .sort((first, second) => first.order - second.order || first.index - second.index)
        .map(({ column }) => column);
    }

    function getMemberFullName(member) {
      const getNamePart = (...fieldNames) => {
        const column = memberColumns.find((candidate) =>
          fieldNames.includes(normalizeMemberFieldName(candidate.name))
        );
        return column ? String(member[column.name] ?? "").trim() : "";
      };
      const firstMiddleLast = [
        getNamePart("firstname"),
        getNamePart("middlename", "middleinitial"),
        getNamePart("lastname")
      ].filter(Boolean).join(" ");
      const maidenName = getNamePart("maidenname");

      return `${firstMiddleLast}${maidenName ? `${firstMiddleLast ? " " : ""}(${maidenName})` : ""}`;
    }

    function isPhonePrivateField(fieldName) {
      return /phone.*private|private.*phone/.test(fieldName.toLowerCase().replace(/[_\-\s]/g, ""));
    }

    function isPhoneNumberField(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return normalizedName.includes("phone") && !normalizedName.includes("private");
    }

    function getContactModificationType(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      if (normalizedName.includes("phone")) return "phone";
      if (normalizedName.includes("email")) return "email";
      if (/address|street|city|state|zip|postal|country|apartment|unit|province|county/.test(normalizedName)) {
        return "address";
      }
      return null;
    }

    function formatModificationDate(value, databaseType) {
      if (value === null || value === undefined || String(value).trim() === "") {
        return "Not recorded";
      }

      const date = new Date(String(value).replace(" ", "T"));
      if (Number.isNaN(date.getTime())) return String(value);

      const options = { dateStyle: "medium" };
      if (!databaseType.toLowerCase().startsWith("date") || databaseType.toLowerCase().startsWith("datetime")) {
        options.timeStyle = "short";
      }
      return new Intl.DateTimeFormat(undefined, options).format(date);
    }

    function formatPhoneNumber(value) {
      const digits = value.replace(/\D/g, "");
      const hasCountryCode = digits.length === 11 && digits.startsWith("1");
      const nationalNumber = hasCountryCode ? digits.slice(1) : digits;

      if (nationalNumber.length > 10) return value;
      if (nationalNumber.length <= 3) return nationalNumber;

      const areaCode = nationalNumber.slice(0, 3);
      const subscriberNumber = nationalNumber.slice(3);
      const prefix = hasCountryCode ? "+1 " : "";
      if (subscriberNumber.length <= 3) {
        return `${prefix}(${areaCode}) ${subscriberNumber}`;
      }
      return `${prefix}(${areaCode}) ${subscriberNumber.slice(0, 3)}-${subscriberNumber.slice(3)}`;
    }

    function attachPhoneNumberFormatting(field) {
      field.inputMode = "tel";
      field.addEventListener("input", () => {
        const selectionStart = field.selectionStart ?? field.value.length;
        const digitsBeforeCursor = field.value.slice(0, selectionStart).replace(/\D/g, "").length;
        field.value = formatPhoneNumber(field.value);

        let cursorPosition = 0;
        let digitsSeen = 0;
        while (cursorPosition < field.value.length && digitsSeen < digitsBeforeCursor) {
          if (/\d/.test(field.value[cursorPosition])) digitsSeen += 1;
          cursorPosition += 1;
        }
        if (digitsSeen === digitsBeforeCursor) {
          while (cursorPosition < field.value.length && !/\d/.test(field.value[cursorPosition])) {
            cursorPosition += 1;
          }
        }
        field.setSelectionRange(cursorPosition, cursorPosition);
      });
    }

    function isCheckedValue(value) {
      return ["1", "true", "yes", "y", "on"].includes(String(value).toLowerCase());
    }

    function placePhonePrivateFlagAfterPhone(columns) {
      const orderedColumns = columns.slice();
      const privateFlagIndex = orderedColumns.findIndex((column) => isPhonePrivateField(column.name));
      const phoneIndex = orderedColumns.findIndex((column) =>
        column.name.toLowerCase().includes("phone") && !isPhonePrivateField(column.name)
      );

      if (privateFlagIndex < 0 || phoneIndex < 0 || privateFlagIndex === phoneIndex + 1) {
        return orderedColumns;
      }

      const [privateFlag] = orderedColumns.splice(privateFlagIndex, 1);
      const adjustedPhoneIndex = orderedColumns.findIndex((column) =>
        column.name.toLowerCase().includes("phone") && !isPhonePrivateField(column.name)
      );
      orderedColumns.splice(adjustedPhoneIndex + 1, 0, privateFlag);
      return orderedColumns;
    }

    function addPhonePrivacyFlag(wrapper, privateColumn, privateValue, idPrefix, isDetails = false) {
      const phoneInput = wrapper.querySelector('input[type="tel"]');
      if (!phoneInput || !privateColumn) return;

      const inputWrap = document.createElement("div");
      const privateInput = document.createElement("input");
      const flagButton = document.createElement("button");
      const flagIcon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      const flagPole = document.createElementNS("http://www.w3.org/2000/svg", "path");
      const flagShape = document.createElementNS("http://www.w3.org/2000/svg", "path");
      const isPrivate = isCheckedValue(privateValue);
      const inputId = `${idPrefix}-${privateColumn.name}`;

      inputWrap.className = "phone-input-wrap";
      privateInput.type = "checkbox";
      privateInput.id = inputId;
      privateInput.name = privateColumn.name;
      privateInput.checked = isPrivate;
      privateInput.dataset.nullable = String(privateColumn.nullable);
      privateInput.className = "phone-private-value";
      privateInput.setAttribute("aria-label", "Phone number is private");
      privateInput.disabled = isDetails && privateColumn.editable === false;

      flagButton.type = "button";
      flagButton.className = `phone-private-flag${isPrivate ? " is-private" : ""}`;
      flagButton.setAttribute("aria-label", isPrivate ? "Make phone number public" : "Make phone number private");
      flagButton.setAttribute("aria-pressed", String(isPrivate));
      flagButton.title = isPrivate ? "Phone number is private" : "Phone number is public";
      flagIcon.setAttribute("viewBox", "0 0 24 24");
      flagIcon.setAttribute("aria-hidden", "true");
      flagPole.setAttribute("d", "M5 3v18h2v-7h11l-2.2-4L18 6H7V3z");
      flagShape.setAttribute("d", "M7 5h8.7l-1.6 5 1.6 2H7z");
      flagIcon.append(flagPole, flagShape);
      flagButton.append(flagIcon);
      flagButton.addEventListener("click", () => {
        privateInput.checked = !privateInput.checked;
        const nowPrivate = privateInput.checked;
        flagButton.classList.toggle("is-private", nowPrivate);
        flagButton.setAttribute("aria-pressed", String(nowPrivate));
        flagButton.setAttribute("aria-label", nowPrivate ? "Make phone number public" : "Make phone number private");
        flagButton.title = nowPrivate ? "Phone number is private" : "Phone number is public";
        privateInput.dispatchEvent(new Event("change", { bubbles: true }));
      });

      phoneInput.parentNode.replaceChild(inputWrap, phoneInput);
      inputWrap.append(phoneInput, flagButton, privateInput);
      if (isDetails && privateColumn.editable === false) {
        flagButton.disabled = true;
      }
    }

    function getDatePart(columnName) {
      const normalizedName = normalizeMemberFieldName(columnName);
      const patterns = [
        /^(day|month|year)of(birth|anniversary|marriage)$/,
        /^(birth|anniversary|marriage)(day|month|year)$/
      ];

      for (const pattern of patterns) {
        const match = pattern.exec(normalizedName);
        if (match) {
          const firstOrder = ["day", "month", "year"].includes(match[1]);
          return {
            group: firstOrder ? match[2] : match[1],
            part: firstOrder ? match[1] : match[2]
          };
        }
      }

      return null;
    }

    function getDatePartGroups(columns) {
      const groups = new Map();
      for (const column of columns) {
        const datePart = getDatePart(column.name);
        if (!datePart) continue;
        if (!groups.has(datePart.group)) groups.set(datePart.group, {});
        groups.get(datePart.group)[datePart.part] = column;
      }
      return new Map(
        [...groups].filter(([, parts]) => parts.month && parts.day && parts.year)
      );
    }

    function formatSlashDate(parts, values) {
      const day = values[parts.day?.name];
      const month = values[parts.month?.name];
      const year = values[parts.year?.name];
      if (day == null && month == null && year == null) return "";
      return [month, day, year].map((value) => String(value ?? "").trim()).join("/");
    }

    function readSlashDate(input, parts) {
      const value = input.value.trim();
      const dateParts = Object.entries(parts);
      if (value === "") {
        if (dateParts.some(([, column]) => !column.nullable)) {
          throw new Error(`${input.dataset.dateLabel} is required. Enter it as MM/DD/YYYY.`);
        }
        return Object.fromEntries(dateParts.map(([, column]) => [column.name, null]));
      }

      const match = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(value);
      if (!match) {
        throw new Error(`Enter ${input.dataset.dateLabel.toLowerCase()} as MM/DD/YYYY.`);
      }

      const month = Number(match[1]);
      const day = Number(match[2]);
      const year = Number(match[3]);
      const date = new Date(0);
      date.setFullYear(year, month - 1, day);
      if (
        month < 1 ||
        month > 12 ||
        date.getFullYear() !== year ||
        date.getMonth() !== month - 1 ||
        date.getDate() !== day
      ) {
        throw new Error(`Enter a valid ${input.dataset.dateLabel.toLowerCase()} as MM/DD/YYYY.`);
      }

      const values = {};
      if (parts.month) values[parts.month.name] = String(month);
      if (parts.day) values[parts.day.name] = String(day);
      if (parts.year) values[parts.year.name] = String(year);
      return values;
    }

    function createDatePartsField(group, parts, values, idPrefix, isDetails = false) {
      if (!parts.month || !parts.day || !parts.year) return null;

      const groupLabel = group === "birth"
        ? "Birthday"
        : group === "marriage"
          ? "Marriage Date"
          : "Anniversary";
      const wrapper = document.createElement("div");
      const label = document.createElement("label");
      const input = document.createElement("input");
      const fieldId = `${idPrefix}-${group}-date`;
      const dateValue = formatSlashDate(parts, values);
      const required = Object.values(parts).some((column) => column.required);
      const editable = Object.values(parts).every((column) => column.editable !== false);

      wrapper.className = isDetails ? "detail-field" : "member-form-field";
      wrapper.dataset.fieldPriority = "1";
      label.htmlFor = fieldId;
      label.textContent = groupLabel;
      if (required) {
        label.append(" ");
        const marker = document.createElement("span");
        marker.className = "required-marker";
        marker.textContent = "*";
        label.append(marker);
      }
      input.id = fieldId;
      input.type = "text";
      input.inputMode = "numeric";
      input.placeholder = "MM/DD/YYYY";
      input.autocomplete = "off";
      input.value = dateValue;
      input.dataset.dateGroup = group;
      input.dataset.dateLabel = groupLabel;
      if (required) input.required = true;
      if (isDetails && !editable) {
        input.readOnly = true;
        input.setAttribute("aria-label", `${groupLabel} (read only)`);
      }
      wrapper.append(label, input);
      return wrapper;
    }

    function createDetailField(column, value, contactDates = []) {
      if (column.name === memberPrimaryKey) {
        return null;
      }

      const wrapper = document.createElement("div");
      const label = document.createElement("label");
      const fieldName = column.name;
      const lowerName = fieldName.toLowerCase();
      const databaseType = column.type.toLowerCase();

      const inputType = lowerName.includes("email")
        ? "email"
        : lowerName.includes("phone")
          ? "tel"
          : databaseType.includes("datetime") || databaseType.includes("timestamp")
            ? "datetime-local"
            : databaseType.startsWith("date")
            ? "date"
            : databaseType.startsWith("time")
              ? "time"
              : /int|decimal|numeric|float|double/i.test(databaseType)
                ? "number"
                : "text";
      const isStatusField = lowerName === "status";
      const isEnum = column.enum_values.length > 0 || isStatusField;
      const isLongText = /note|address|comment|description/i.test(fieldName);
      const isPhonePrivate = isPhonePrivateField(fieldName);
      const field = isPhonePrivate
        ? document.createElement("input")
        : isEnum
          ? document.createElement("select")
          : isLongText
            ? document.createElement("textarea")
            : document.createElement("input");
      const fieldId = `member-detail-${fieldName}`;

      wrapper.className = "detail-field";
      wrapper.dataset.fieldPriority = String(getMemberFieldPriority(fieldName));
      if (isLongText || databaseType.includes("text")) wrapper.classList.add("is-wide");
      label.htmlFor = fieldId;
      label.textContent = formatFieldLabel(fieldName);
      for (const contactDate of contactDates) {
        const contactDateLabel = document.createElement("span");
        contactDateLabel.className = "field-modification-date";
        contactDateLabel.textContent = `${contactDate.label}: ${formatModificationDate(
          contactDate.value,
          contactDate.type
        )}`;
        label.append(contactDateLabel);
      }
      field.id = fieldId;
      field.name = fieldName;

      if (isPhonePrivate) {
        field.type = "checkbox";
      } else if (isEnum) {
        const placeholder = document.createElement("option");
        placeholder.value = "";
        placeholder.textContent = "Select an option";
        field.append(placeholder);
        const options = isStatusField && column.enum_values.length === 0
          ? ["Active", "Inactive"]
          : column.enum_values;
        for (const optionValue of options) {
          const option = document.createElement("option");
          option.value = optionValue;
          option.textContent = optionValue;
          field.append(option);
        }
      } else if (field instanceof HTMLInputElement) {
        field.type = isPhonePrivate ? "checkbox" : inputType;
      }

      if (value !== null && value !== undefined) {
        const stringValue = String(value);
        if (isPhonePrivate) {
          field.checked = isCheckedValue(value);
        } else if (inputType === "tel") {
          field.value = formatPhoneNumber(stringValue);
        } else {
          field.value = isEnum
            ? stringValue
            : inputType === "datetime-local"
            ? stringValue.replace(" ", "T").slice(0, 16)
            : inputType === "date"
              ? stringValue.slice(0, 10)
              : stringValue;
        }
      }
      if (!column.editable) {
        if (field instanceof HTMLInputElement && field.type === "checkbox") {
          field.disabled = true;
        } else {
          field.readOnly = true;
        }
        field.setAttribute("aria-label", `${formatFieldLabel(fieldName)} (read only)`);
      }
      if (inputType === "tel" && field instanceof HTMLInputElement && !field.readOnly) {
        attachPhoneNumberFormatting(field);
      }
      if (column.nullable) {
        field.dataset.nullable = "true";
      }

      wrapper.append(label, field);
      return wrapper;
    }

    function createMemberField(column) {
      const wrapper = document.createElement("div");
      const label = document.createElement("label");
      const fieldName = column.name;
      const lowerName = fieldName.toLowerCase();
      const databaseType = column.type.toLowerCase();
      const fieldId = `new-member-${fieldName}`;
      let field;

      const isStatusField = lowerName === "status";
      const isPhonePrivate = isPhonePrivateField(fieldName);

      if (isPhonePrivate) {
        field = document.createElement("input");
        field.type = "checkbox";
      } else if (column.enum_values.length > 0 || isStatusField) {
        field = document.createElement("select");
        const options = isStatusField && column.enum_values.length === 0
          ? ["Active", "Inactive"]
          : column.enum_values;
        for (const value of options) {
          const option = document.createElement("option");
          option.value = value;
          option.textContent = value;
          field.append(option);
        }
        if (isStatusField) {
          const activeValue = options.find((value) => value.toLowerCase() === "active");
          if (activeValue !== undefined) {
            field.value = activeValue;
          }
        }
      } else if (/note|address|comment|description/i.test(fieldName) || databaseType.includes("text")) {
        field = document.createElement("textarea");
      } else {
        field = document.createElement("input");
        field.type = lowerName.includes("email")
          ? "email"
          : lowerName.includes("phone")
            ? "tel"
            : databaseType.includes("datetime") || databaseType.includes("timestamp")
              ? "datetime-local"
              : databaseType.startsWith("date")
                ? "date"
                : databaseType.startsWith("time")
                  ? "time"
                  : /int|decimal|numeric|float|double/i.test(databaseType)
                    ? "number"
                    : "text";
        if (/int|decimal|numeric|float|double/i.test(databaseType)) {
          field.step = /int/i.test(databaseType) ? "1" : "any";
        }
        if (databaseType.includes("char")) {
          const maxLength = databaseType.match(/\((\d+)\)/);
          if (maxLength) field.maxLength = Number(maxLength[1]);
        }
      }

      label.htmlFor = fieldId;
      label.textContent = isStatusField ? "Member Status" : formatFieldLabel(fieldName);
      if (column.required) {
        label.append(" ");
        const marker = document.createElement("span");
        marker.className = "required-marker";
        marker.textContent = "*";
        label.append(marker);
        field.required = !isStatusField;
      }

      field.id = fieldId;
      field.name = fieldName;
      field.dataset.nullable = String(column.nullable);
      if (!isStatusField && column.default !== null && !/^(current_timestamp|current_date|current_time)/i.test(String(column.default))) {
        if (isPhonePrivate) {
          field.checked = isCheckedValue(column.default);
        } else {
          field.value = String(column.default);
        }
      }
      if (!isStatusField && column.default !== null && /^(current_timestamp|current_date|current_time)/i.test(String(column.default))) {
        field.placeholder = "Database default";
      }
      if (lowerName.includes("phone") && !isPhonePrivate && field instanceof HTMLInputElement) {
        field.value = formatPhoneNumber(field.value);
        attachPhoneNumberFormatting(field);
      }
      wrapper.className = "member-form-field";
      wrapper.dataset.fieldPriority = String(getMemberFieldPriority(fieldName));
      wrapper.append(label, field);
      return wrapper;
    }

    function createPhotoUploadField(fieldName, idPrefix, labelText) {
      const wrapper = document.createElement("div");
      const label = document.createElement("label");
      const input = document.createElement("input");

      wrapper.className = "member-photo-upload";
      label.htmlFor = `${idPrefix}-${fieldName}`;
      label.textContent = labelText;
      input.id = `${idPrefix}-${fieldName}`;
      input.name = fieldName;
      input.type = "file";
      input.accept = "image/jpeg,image/png,image/gif,image/webp";
      input.dataset.photoUpload = "true";

      wrapper.append(label, input);
      return wrapper;
    }

    function renderCreateMemberFields() {
      const insertableColumns = memberColumns.filter((column) => {
        const normalizedName = column.name.toLowerCase().replace(/[_\-\s]/g, "");
        return column.insertable &&
          !column.auto_fill &&
          !normalizedName.includes("email") &&
          !normalizedName.includes("phone") &&
          !/address|street|apartment|unit|city|state|zip|postal|country|province|county/.test(normalizedName) &&
          column.name.toLowerCase() !== "photo" &&
          !["spousename", "committeemembership"].includes(normalizedName);
      });
      const nameFieldOrder = new Map(
        ["prefix", "firstname", "maidenname", "lastname", "suffix"]
          .map((name, index) => [name, index])
      );
      const orderedColumns = placePhonePrivateFlagAfterPhone(insertableColumns
        .map((column, index) => ({
          column,
          index,
          order: nameFieldOrder.get(column.name.replace(/[_\-\s]/g, "").toLowerCase())
        }))
        .sort((left, right) =>
          (left.order ?? Number.MAX_SAFE_INTEGER) - (right.order ?? Number.MAX_SAFE_INTEGER)
          || left.index - right.index
        )
        .map(({ column }) => column));
      const privatePhoneColumn = orderedColumns.find((column) => isPhonePrivateField(column.name));
      const phoneColumn = orderedColumns.find((column) => isPhoneNumberField(column.name));
      const datePartGroups = getDatePartGroups(orderedColumns);
      const datePartColumnNames = new Set(
        [...datePartGroups.values()].flatMap((parts) =>
          Object.values(parts).map((column) => column.name)
        )
      );
      const createFields = [
        ...orderedColumns
          .filter((column) =>
            !datePartColumnNames.has(column.name) &&
            (!(privatePhoneColumn && phoneColumn) || column.name !== privatePhoneColumn.name)
          )
          .map((column) => {
            const field = createMemberField(column);
            if (column === phoneColumn && privatePhoneColumn) {
              addPhonePrivacyFlag(field, privatePhoneColumn, privatePhoneColumn.default, "new-member");
            }
            return field;
          }),
        ...[...datePartGroups].map(([group, parts]) =>
          createDatePartsField(group, parts, {}, "new-member")
        ).filter(Boolean),
        ...(memberColumns.some((column) => column.name.toLowerCase() === "photo")
          ? [createPhotoUploadField("photo", "new-member", "Member Photo")]
          : [])
      ];
      createFields.sort((first, second) =>
        Number(first.dataset.fieldPriority ?? "3") - Number(second.dataset.fieldPriority ?? "3")
      );
      newMemberFields.replaceChildren(...createFields);
    }

    function displayMemberPhoto(photoPath) {
      memberPhotoDisplay.classList.remove("has-photo");
      memberPhotoImage.onload = null;
      memberPhotoImage.onerror = null;
      memberPhotoImage.removeAttribute("src");

      if (typeof photoPath !== "string" || photoPath.trim() === "") return;

      let photoUrl;
      try {
        photoUrl = new URL(photoPath, window.location.href);
      } catch {
        return;
      }
      if (photoUrl.origin !== window.location.origin) return;

      memberPhotoImage.onload = () => memberPhotoDisplay.classList.add("has-photo");
      memberPhotoImage.onerror = () => memberPhotoDisplay.classList.remove("has-photo");
      memberPhotoImage.src = photoUrl.href;
    }

    function openMemberNameEditor(member) {
      selectedMember = member;
      memberNameDialogTitle.textContent = `Edit Name: ${member.name || "Unnamed Member"}`;
      memberNameDialogStatus.textContent = "";
      memberNameFields.replaceChildren(
        ...getMemberNameColumns().map((column) =>
          createDetailField(column, member[column.name])
        ).filter((field) => field !== null)
      );
      const canSave = Boolean(memberPrimaryKey && memberPrimaryKey in member);
      saveMemberNameButton.disabled = !canSave;
      if (!canSave) {
        memberNameDialogStatus.textContent = "Member names cannot be updated because the MEMBER table has no primary key.";
      } else if (memberNameFields.childElementCount === 0) {
        memberNameDialogStatus.textContent = "No member name fields were found in the MEMBER table.";
        saveMemberNameButton.disabled = true;
      }
      memberNameDialog.showModal();
      memberNameFields.querySelector("input, select, textarea")?.focus();
    }

    function openMemberDetails(member) {
      selectedMember = member;
      memberDetailsStatus.textContent = "";
      delete memberDetailsStatus.dataset.success;
      editMemberNameFromDetailsButton.setAttribute("aria-label", `Edit name for ${member.name || "unnamed member"}`);
      memberDetailsTitle.textContent = getMemberFullName(member) || "Member Details";
      displayMemberPhoto(member.PHOTO);
      memberPhotoUpload.replaceChildren(
        ...(memberColumns.some((column) => column.name.toLowerCase() === "photo")
          ? [createPhotoUploadField("photo", "member-details", "Update Member Photo")]
          : [])
      );
      const allDetailColumns = placePhonePrivateFlagAfterPhone(
        memberColumns.filter((column) =>
          column.name.toLowerCase() !== "photo" &&
          !column.contact_date &&
          !getMemberNameColumns().includes(column)
        )
      );
      const contactDates = new Map();
      for (const column of memberColumns.filter((candidate) => candidate.contact_date)) {
        const type = getContactModificationType(column.name);
        if (type) {
          const normalizedName = normalizeMemberFieldName(column.name);
          const isCreationDate = /(create|created|creation)/.test(normalizedName);
          const dates = contactDates.get(type) ?? [];
          dates.push({
            value: member[column.name],
            type: column.type,
            label: isCreationDate ? "Created" : "Last modified"
          });
          contactDates.set(type, dates);
        }
      }
      const preferredAddressColumn = allDetailColumns.find((column) =>
        /^(addressline1|address1|street1)$/.test(normalizeMemberFieldName(column.name))
      );
      const fieldsWithContactDate = new Set();
      const fieldContactDates = (column) => {
        const type = getContactModificationType(column.name);
        if (type === "address" && preferredAddressColumn && column !== preferredAddressColumn) {
          return [];
        }
        if (!type || fieldsWithContactDate.has(type)) return [];
        const dates = contactDates.get(type) ?? [];
        if (dates.length > 0) fieldsWithContactDate.add(type);
        return dates;
      };
      const datePartGroups = getDatePartGroups(allDetailColumns);
      const privatePhoneColumn = allDetailColumns.find((column) => isPhonePrivateField(column.name));
      const phoneColumn = allDetailColumns.find((column) => isPhoneNumberField(column.name));
      const datePartColumnNames = new Set(
        [...datePartGroups.values()].flatMap((parts) =>
          Object.values(parts).map((column) => column.name)
        )
      );
      const detailColumns = allDetailColumns.filter((column) =>
        !datePartColumnNames.has(column.name) &&
        (!(privatePhoneColumn && phoneColumn) || column.name !== privatePhoneColumn.name)
      );
      const detailFields = detailColumns.map((column) =>
        createDetailField(column, member[column.name], fieldContactDates(column))
      ).filter((field) => field !== null);
      if (privatePhoneColumn && phoneColumn) {
        const phoneField = detailFields.find((wrapper) => {
          const input = wrapper.querySelector('input[type="tel"]');
          return input?.name === phoneColumn.name;
        });
        if (phoneField) {
          addPhonePrivacyFlag(
            phoneField,
            privatePhoneColumn,
            member[privatePhoneColumn.name],
            "member-detail",
            true
          );
        }
      }
      for (const [group, parts] of datePartGroups) {
        const dateField = createDatePartsField(
          group,
          parts,
          member,
          "member-detail",
          true
        );
        if (dateField) detailFields.push(dateField);
      }
      detailFields.sort((first, second) =>
        Number(first.dataset.fieldPriority ?? "3") - Number(second.dataset.fieldPriority ?? "3")
      );

      memberDetailsFields.replaceChildren(...detailFields);

      const canSave = Boolean(memberPrimaryKey && memberPrimaryKey in member);
      saveMemberDetailsButton.disabled = !canSave;
      deleteMemberButton.disabled = !canSave;
      if (!canSave) {
        memberDetailsStatus.textContent = "Member updates are unavailable because the MEMBER table has no primary key.";
      }
      memberDetailsDialog.showModal();
    }

    editMemberNameFromDetailsButton.addEventListener("click", () => {
      if (selectedMember) openMemberNameEditor(selectedMember);
    });

    document.querySelector("#close-member-name-dialog").addEventListener("click", () => memberNameDialog.close());
    document.querySelector("#cancel-member-name").addEventListener("click", () => memberNameDialog.close());

    memberNameForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!selectedMember || !memberPrimaryKey) return;

      memberNameDialogStatus.textContent = "";
      saveMemberNameButton.disabled = true;
      const updates = {};
      for (const field of memberNameFields.querySelectorAll("input:not([readonly]), select, textarea:not([readonly])")) {
        const previousValue = selectedMember[field.name] == null ? "" : String(selectedMember[field.name]);
        if (field.value !== previousValue) {
          updates[field.name] = field.value === "" && field.dataset.nullable === "true"
            ? null
            : field.value;
        }
      }

      if (Object.keys(updates).length === 0) {
        memberNameDialogStatus.textContent = "There are no name changes to save.";
        saveMemberNameButton.disabled = false;
        return;
      }

      try {
        const response = await fetch("update-member.php", {
          method: "POST",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json"
          },
          body: JSON.stringify({
            primary_key: memberPrimaryKey,
            primary_value: selectedMember[memberPrimaryKey],
            fields: updates
          })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          memberNameDialogStatus.textContent = result.message || "Unable to save the member name.";
          return;
        }

        Object.assign(selectedMember, updates);
        selectedMember.name = getMemberFullName(selectedMember);
        memberNameDialogTitle.textContent = `Edit Name: ${selectedMember.name || "Unnamed Member"}`;
        renderMembers();
        memberDetailsTitle.textContent = getMemberFullName(selectedMember) || "Member Details";
        memberNameDialogStatus.textContent = result.message || "Member name saved successfully.";
        memberNameDialog.close();
      } catch (error) {
        memberNameDialogStatus.textContent = "Unable to reach the member service. Check that this page is hosted with PHP.";
        console.error("Could not save member name:", error);
      } finally {
        saveMemberNameButton.disabled = !memberPrimaryKey;
      }
    });

    memberDetailsForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!selectedMember || !memberPrimaryKey) return;

      memberDetailsStatus.textContent = "";
      delete memberDetailsStatus.dataset.success;
      saveMemberDetailsButton.disabled = true;

      const updates = {};
      for (const field of memberDetailsFields.querySelectorAll("input:not([readonly]):not([type='file']):not(:disabled), select:not(:disabled), textarea:not([readonly]):not(:disabled)")) {
        if (field.dataset.dateGroup) continue;
        const currentValue = field instanceof HTMLInputElement && field.type === "checkbox"
          ? (field.checked ? "1" : "0")
          : field.value;
        const previousValue = selectedMember[field.name] == null ? "" : String(selectedMember[field.name]);
        const hasChanged = field instanceof HTMLInputElement && field.type === "checkbox"
          ? isCheckedValue(previousValue) !== field.checked
          : currentValue !== previousValue;
        if (hasChanged) {
          updates[field.name] = field.value === "" && field.dataset.nullable === "true"
            ? null
            : currentValue;
        }
      }
      try {
        const datePartGroups = getDatePartGroups(memberColumns);
        for (const input of memberDetailsFields.querySelectorAll("[data-date-group]")) {
            const parts = datePartGroups.get(input.dataset.dateGroup);
            if (!parts) continue;
            const parsedValues = readSlashDate(input, parts);
            for (const [fieldName, value] of Object.entries(parsedValues)) {
              const previousValue = selectedMember[fieldName] == null
                ? null
                : String(selectedMember[fieldName]);
              if (value !== previousValue) updates[fieldName] = value;
            }
        }
      } catch (error) {
        memberDetailsStatus.textContent = error.message;
        saveMemberDetailsButton.disabled = false;
        return;
      }

      if (Object.keys(updates).length === 0) {
        const photoInput = memberPhotoUpload.querySelector("input[type='file']");
        if (!photoInput || !photoInput.files || photoInput.files.length === 0) {
          memberDetailsStatus.textContent = "There are no changes to save.";
          saveMemberDetailsButton.disabled = false;
          return;
        }
      }

      try {
        const formData = new FormData();
        const photoInput = memberPhotoUpload.querySelector("input[type='file']");
        if (photoInput?.files?.[0] && photoInput.files[0].size > 5 * 1024 * 1024) {
          memberDetailsStatus.textContent = "Photos must be 5 MB or smaller.";
          saveMemberDetailsButton.disabled = false;
          return;
        }
        if (photoInput && photoInput.files && photoInput.files.length > 0) {
          formData.append("photo", photoInput.files[0]);
        }
        formData.append("primary_key", memberPrimaryKey);
        formData.append("primary_value", String(selectedMember[memberPrimaryKey]));
        formData.append("fields", JSON.stringify(updates));

        const response = await fetch("update-member.php", {
          method: "POST",
          headers: {
            Accept: "application/json"
          },
          body: formData
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          memberDetailsStatus.textContent = result.message || "Unable to save member details.";
          return;
        }

        Object.assign(selectedMember, updates);
        if (typeof result.photo === "string") {
          selectedMember.PHOTO = result.photo;
          displayMemberPhoto(result.photo);
        }
        selectedMember.name = getMemberFullName(selectedMember);
        selectedMember.membershipDate = String(selectedMember.MEMBERSHIP_START_DATE ?? "");
        memberDetailsTitle.textContent = selectedMember.name || "Member Details";
        memberDetailsStatus.textContent = result.message || "Member details saved successfully.";
        memberDetailsStatus.dataset.success = "true";
        renderMembers();
      } catch (error) {
        memberDetailsStatus.textContent = "Unable to reach the member service. Check that this page is hosted with PHP.";
        console.error("Could not save member details:", error);
      } finally {
        saveMemberDetailsButton.disabled = !memberPrimaryKey;
      }
    });

    deleteMemberForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!selectedMember || !memberPrimaryKey) return;

      confirmDeleteMemberButton.disabled = true;
      deleteMemberStatus.textContent = "";
      try {
        const response = await fetch("delete-member.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify({
            primary_key: memberPrimaryKey,
            primary_value: selectedMember[memberPrimaryKey]
          })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          deleteMemberStatus.textContent = result.message || "Unable to delete this member.";
          return;
        }

        members = members.filter(
          (member) => String(member[memberPrimaryKey]) !== String(selectedMember[memberPrimaryKey])
        );
        deleteMemberDialog.close();
        memberDetailsDialog.close();
        selectedMember = null;
        renderMembers();
        tableStatus.textContent = result.message || "Member deleted successfully.";
      } catch (error) {
        deleteMemberStatus.textContent = "Unable to reach the member service. Check that this page is hosted with PHP.";
        console.error("Could not delete member:", error);
      } finally {
        confirmDeleteMemberButton.disabled = false;
      }
    });

    memberForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      memberDialogStatus.textContent = "";
      saveMemberButton.disabled = true;

      try {
        const fields = {};
        for (const field of newMemberFields.querySelectorAll("input:not([type='file']), select, textarea")) {
          if (field.dataset.dateGroup) continue;
          const column = memberColumns.find((candidate) => candidate.name === field.name);
          if (field instanceof HTMLInputElement && field.type === "checkbox") {
            fields[field.name] = field.checked ? "1" : "0";
            continue;
          }
          if (field.value === "" && column && column.default !== null) continue;
          fields[field.name] = field.value === "" && field.dataset.nullable === "true"
            ? null
            : field.value;
        }
        try {
          const datePartGroups = getDatePartGroups(memberColumns);
          for (const input of newMemberFields.querySelectorAll("[data-date-group]")) {
            const parts = datePartGroups.get(input.dataset.dateGroup);
            if (parts) Object.assign(fields, readSlashDate(input, parts));
          }
        } catch (error) {
          memberDialogStatus.textContent = error.message;
          saveMemberButton.disabled = false;
          return;
        }

        const formData = new FormData();
        const photoInput = newMemberFields.querySelector("input[type='file']");
        if (photoInput?.files?.[0] && photoInput.files[0].size > 5 * 1024 * 1024) {
          memberDialogStatus.textContent = "Photos must be 5 MB or smaller.";
          saveMemberButton.disabled = false;
          return;
        }
        if (photoInput && photoInput.files && photoInput.files.length > 0) {
          formData.append("photo", photoInput.files[0]);
        }
        Object.entries(fields).forEach(([name, value]) => {
          formData.append(name, value ?? "");
        });

        const response = await fetch("create-member.php", {
          method: "POST",
          headers: {
            Accept: "application/json"
          },
          body: formData
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          memberDialogStatus.textContent = result.message || "Unable to create the member.";
          return;
        }

        memberForm.reset();
        memberDialog.close();
        if (await loadMembers()) {
          tableStatus.textContent = "Member created successfully.";
        }
      } catch (error) {
        memberDialogStatus.textContent = "Unable to reach the member service. Check that this page is hosted with PHP.";
        console.error("Could not create member:", error);
      } finally {
        saveMemberButton.disabled = false;
      }
    });

    async function loadMembers() {
      tableStatus.textContent = "Loading members...";

      try {
        const response = await fetch("members.php", {
          headers: { Accept: "application/json" }
        });
        const result = await response.json();

        if (
          !response.ok ||
          !result.success ||
          !Array.isArray(result.members) ||
          !Array.isArray(result.columns)
        ) {
          throw new Error(result.message || "Unable to retrieve members.");
        }

        memberColumns = result.columns.filter((column) => !/^(user|family|family[_-]?role)[_-]?id$/i.test(column.name));
        memberPrimaryKey = result.primary_key;
        memberSchemaLoaded = true;
        members = result.members.map((record) => ({
          ...record,
          name: getMemberFullName(record),
          membershipDate: String(record.MEMBERSHIP_START_DATE ?? "")
        }));
        renderMembers();
        return true;
      } catch (error) {
        membersList.replaceChildren();
        tableStatus.textContent = "Unable to load members. Check the database connection and try again.";
        console.error("Could not load members:", error);
        return false;
      }
    }

    loadMembers();
  </script>
</body>
</html>
