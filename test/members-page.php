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
  <link rel="stylesheet" href="common.css?v=20261110-header-width">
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
      grid-template-columns: auto minmax(0, 1fr) minmax(190px, 230px);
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

    .member-pagination {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 12px;
      margin-top: 16px;
    }

    .member-pagination button {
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

    .member-pagination button:disabled { cursor: not-allowed; opacity: 0.55; }
    .member-pagination span { color: var(--muted); font-size: 13px; }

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

    .details-fields .is-name-compact input:not([type="checkbox"]),
    .details-fields .is-name-compact select,
    .details-fields .is-name-compact textarea { width: min(100%, 240px); }

    .detail-field { min-width: 0; }
    .detail-field.is-wide { grid-column: 1 / -1; }
    .detail-field label { display: block; margin-bottom: 7px; color: var(--ink); font-size: 13px; font-weight: 700; }

    .detail-field input:not([type="checkbox"]),
    .detail-field select,
    .detail-field textarea {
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

    .detail-field textarea { min-height: 100px; resize: vertical; }
    .detail-field input:not([type="checkbox"]):focus-visible,
    .detail-field select:focus-visible,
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
    .member-details-actions .delete-member-button {
      margin-right: auto;
      border-color: #a42b24;
      color: #a42b24;
      background: #fff;
    }
    .member-details-actions .delete-member-button:hover {
      color: #fff;
      background: #a42b24;
    }
    .member-details-actions button:hover { background: var(--green); }
    .member-details-actions button[type="button"]:hover { background: #eef3ef; }
    .member-details-actions .delete-member-button:hover { background: #a42b24; }
    .member-details-actions button:disabled { cursor: wait; opacity: 0.7; }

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
            <span class="sr-only">Sort members</span>
            <select id="member-sort">
              <option value="name-asc">Name (A to Z)</option>
              <option value="name-desc">Name (Z to A)</option>
              <option value="membership-newest">Membership date (newest first)</option>
              <option value="membership-oldest">Membership date (oldest first)</option>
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
        <nav class="member-pagination" aria-label="Member pages">
          <button id="previous-member-page" type="button" disabled>Previous</button>
          <span id="member-page-status" aria-live="polite"></span>
          <button id="next-member-page" type="button" disabled>Next</button>
        </nav>
        <p class="table-status" id="table-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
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
            <button class="delete-member-button" id="delete-member" type="button">Delete member</button>
            <button id="cancel-member-details" type="button">Close</button>
            <button id="save-member-details" type="submit">Save</button>
          </div>
        </div>
      </div>
    </form>
  </dialog>

  <script>
    const accountName = document.querySelector("#account-name");
    const membersList = document.querySelector("#members-list");
    const memberSearch = document.querySelector("#member-search");
    const memberSort = document.querySelector("#member-sort");
    const tableStatus = document.querySelector("#table-status");
    const previousMemberPageButton = document.querySelector("#previous-member-page");
    const nextMemberPageButton = document.querySelector("#next-member-page");
    const memberPageStatus = document.querySelector("#member-page-status");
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
    const username = sessionStorage.getItem("churchUsername");
    let members = [];
    let memberColumns = [];
    let memberPrimaryKey = null;
    let selectedMember = null;
    let memberSchemaLoaded = false;
    let memberPage = 1;
    let memberTotal = 0;
    let memberRequestId = 0;
    const memberPageSize = 20;
    const memberNameFieldOrder = new Map([
      ["prefix", 0],
      ["nameprefix", 0],
      ["firstname", 1],
      ["givenname", 1],
      ["first", 1],
      ["nickname", 2],
      ["maidenname", 3],
      ["middlename", 4],
      ["lastname", 5],
      ["surname", 5],
      ["familyname", 5],
      ["last", 5],
      ["suffix", 6],
      ["namesuffix", 6]
    ]);
    const memberNameFieldNames = new Set([
      "prefix", "nameprefix", "firstname", "first", "givenname", "nickname", "middlename",
      "maidenname", "lastname", "last", "surname", "familyname", "suffix",
      "namesuffix", "name", "fullname", "membername"
    ]);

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

    function getMemberDisplayName(member) {
      const name = getMemberNameColumns()
        .filter(({ name }) => normalizeMemberFieldName(name) !== "nickname")
        .map(({ name }) => String(member[name] ?? "").trim())
        .filter(Boolean)
        .join(" ");
      if (name) return name;

      const fullNameColumn = memberColumns.find(({ name }) =>
        ["name", "fullname", "membername"].includes(normalizeMemberFieldName(name))
      );
      return fullNameColumn ? String(member[fullNameColumn.name] ?? "").trim() : "";
    }

    function getMemberMembershipDate(member) {
      const dateColumn = memberColumns.find(({ name }) =>
        ["membershipstartdate", "membershipdate", "datejoined", "joindate"]
          .includes(normalizeMemberFieldName(name))
      );
      return dateColumn ? String(member[dateColumn.name] ?? "") : "";
    }

    function renderMembers() {
      membersList.replaceChildren(...members.map((member) => {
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

      const pageCount = Math.max(1, Math.ceil(memberTotal / memberPageSize));
      const firstMember = memberTotal === 0 ? 0 : (memberPage - 1) * memberPageSize + 1;
      const lastMember = Math.min(memberPage * memberPageSize, memberTotal);
      memberPageStatus.textContent = `Page ${memberPage} of ${pageCount}`;
      previousMemberPageButton.disabled = memberPage <= 1;
      nextMemberPageButton.disabled = memberPage >= pageCount;
      tableStatus.textContent = memberTotal === 0
        ? memberSearch.value.trim() ? "No members match your search." : "No members found."
        : `Showing ${firstMember}–${lastMember} of ${memberTotal} members.`;
    }

    let memberSearchTimeout;
    memberSearch.addEventListener("input", () => {
      clearTimeout(memberSearchTimeout);
      memberSearchTimeout = setTimeout(() => {
        memberPage = 1;
        loadMembers();
      }, 250);
    });
    memberSort.addEventListener("change", () => {
      memberPage = 1;
      loadMembers();
    });
    previousMemberPageButton.addEventListener("click", () => {
      if (memberPage > 1) {
        memberPage -= 1;
        loadMembers();
      }
    });
    nextMemberPageButton.addEventListener("click", () => {
      if (memberPage * memberPageSize < memberTotal) {
        memberPage += 1;
        loadMembers();
      }
    });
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

    function isMemberNameField(fieldName) {
      return memberNameFieldNames.has(normalizeMemberFieldName(fieldName));
    }

    function isCompactMemberNameField(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return normalizedName === "nickname" || normalizedName === "maidenname";
    }

    function getMemberNameColumns() {
      return memberColumns
        .map((column, index) => ({
          column,
          index,
          order: memberNameFieldOrder.get(normalizeMemberFieldName(column.name))
        }))
        .filter(({ order }) => order !== undefined)
        .sort((first, second) => first.order - second.order || first.index - second.index)
        .map(({ column }) => column);
    }

    function isPhonePrivateField(fieldName) {
      return /phone.*private|private.*phone/.test(fieldName.toLowerCase().replace(/[_\-\s]/g, ""));
    }

    function isBirthDateField(fieldName) {
      return ["dateofbirth", "birthdate", "birthday", "dob"]
        .includes(normalizeMemberFieldName(fieldName));
    }

    function isDeathDateField(fieldName) {
      return ["dateofdeath", "deathdate", "dateofpassing", "passingdate", "datepassedaway"]
        .includes(normalizeMemberFieldName(fieldName));
    }

    function isMemberStatusField(fieldName) {
      return ["status", "memberstatus"].includes(normalizeMemberFieldName(fieldName));
    }

    function syncMemberStatusWithDeathDate(fieldsContainer) {
      const deathDateField = [...fieldsContainer.querySelectorAll("input, select, textarea")]
        .find((field) => isDeathDateField(field.name));
      const statusField = [...fieldsContainer.querySelectorAll("input, select, textarea")]
        .find((field) => isMemberStatusField(field.name));
      if (!deathDateField?.value || !statusField || statusField.tagName !== "SELECT") return;
      const inactiveOption = [...statusField.options]
        .find((option) => option.value.trim().toLowerCase() === "inactive");
      if (inactiveOption) statusField.value = inactiveOption.value;
    }

    function watchDeathDateStatus(fieldsContainer) {
      const deathDateFields = [...fieldsContainer.querySelectorAll("input, select, textarea")]
        .filter((field) => isDeathDateField(field.name));
      deathDateFields.forEach((field) => {
        field.addEventListener("input", () => syncMemberStatusWithDeathDate(fieldsContainer));
        field.addEventListener("change", () => syncMemberStatusWithDeathDate(fieldsContainer));
      });
      syncMemberStatusWithDeathDate(fieldsContainer);
    }

    function isCalendarDateField(fieldName) {
      return isBirthDateField(fieldName) || isDeathDateField(fieldName) || [
        "dateofmarriage", "datemarriage", "marriagedate",
        "membershipstartdate", "membershipdate", "datejoined", "joindate"
      ].includes(normalizeMemberFieldName(fieldName));
    }

    function isMarriageDatePartField(fieldName) {
      return /(?:marriage|married|wedding).*(?:day|month|year)|(?:day|month|year).*(?:marriage|married|wedding)/
        .test(normalizeMemberFieldName(fieldName));
    }

    function getRelationshipStatusOptions(column, currentValue = "") {
      const options = column.enum_values.length > 0
        ? column.enum_values.slice()
        : ["Single", "Married", "Divorced", "Widowed", "Separated", "Other"];
      if (column.enum_values.length === 0 && currentValue && !options.includes(String(currentValue))) {
        options.push(String(currentValue));
      }
      return options;
    }

    function getTodayDateValue() {
      const today = new Date();
      const month = String(today.getMonth() + 1).padStart(2, "0");
      const day = String(today.getDate()).padStart(2, "0");
      return `${today.getFullYear()}-${month}-${day}`;
    }

    function limitBirthDateToToday(field) {
      const validate = () => {
        field.setCustomValidity(
          field.value && field.value > getTodayDateValue()
            ? "Birth date cannot be after today."
            : ""
        );
      };
      field.max = getTodayDateValue();
      field.addEventListener("input", validate);
      field.addEventListener("change", validate);
      validate();
    }

    function isPhoneNumberField(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return normalizedName.includes("phone") && !normalizedName.includes("private");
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

    function createDetailField(column, value) {
      if (column.name === memberPrimaryKey) {
        return null;
      }

      const wrapper = document.createElement("div");
      const label = document.createElement("label");
      const fieldName = column.name;
      const lowerName = fieldName.toLowerCase();
      const normalizedName = normalizeMemberFieldName(fieldName);
      const databaseType = column.type.toLowerCase();
      const inputType = isCalendarDateField(fieldName)
        ? "date"
        : lowerName.includes("email")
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
      const isStatusField = isMemberStatusField(fieldName);
      const isRelationshipStatusField = normalizedName === "relationshipstatus";
      const isEnum = column.enum_values.length > 0 || isStatusField || isRelationshipStatusField;
      const isLongText = !isCalendarDateField(fieldName)
        && (/note|address|comment|description/i.test(fieldName) || databaseType.includes("text"));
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
      if (isCompactMemberNameField(fieldName)) wrapper.classList.add("is-name-compact");
      if (isLongText || databaseType.includes("text")) wrapper.classList.add("is-wide");
      label.htmlFor = fieldId;
      label.textContent = isRelationshipStatusField
        ? "Relationship Status"
        : isBirthDateField(fieldName)
          ? "Date of Birth"
          : formatFieldLabel(fieldName);
      field.id = fieldId;
      field.name = fieldName;
      if (isMemberNameField(fieldName) && (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement)) {
        field.maxLength = Math.min(50, field.maxLength > 0 ? field.maxLength : 50);
      }
      if (column.required) {
        label.append(" ");
        const marker = document.createElement("span");
        marker.className = "required-marker";
        marker.textContent = "*";
        label.append(marker);
      }

      if (isPhonePrivate) {
        field.type = "checkbox";
      } else if (isEnum) {
        const placeholder = document.createElement("option");
        placeholder.value = "";
        placeholder.textContent = "Select an option";
        field.append(placeholder);
        const options = isStatusField && column.enum_values.length === 0
          ? ["Active", "Inactive"]
          : isRelationshipStatusField
            ? getRelationshipStatusOptions(column, value)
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
      if (column.required) {
        field.required = true;
      }
      if (isBirthDateField(fieldName) && field instanceof HTMLInputElement && field.type === "date") {
        limitBirthDateToToday(field);
      }
      if (isMarriageDatePartField(fieldName) && field instanceof HTMLInputElement && field.type === "number") {
        field.min = "0";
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
      const normalizedName = normalizeMemberFieldName(fieldName);
      const databaseType = column.type.toLowerCase();
      const fieldId = `new-member-${fieldName}`;
      let field;

      const isStatusField = isMemberStatusField(fieldName);
      const isRelationshipStatusField = normalizedName === "relationshipstatus";
      const isPhonePrivate = isPhonePrivateField(fieldName);

      if (isPhonePrivate) {
        field = document.createElement("input");
        field.type = "checkbox";
      } else if (column.enum_values.length > 0 || isStatusField || isRelationshipStatusField) {
        field = document.createElement("select");
        const options = isStatusField && column.enum_values.length === 0
          ? ["Active", "Inactive"]
          : isRelationshipStatusField
            ? getRelationshipStatusOptions(column)
            : column.enum_values;
        const placeholder = document.createElement("option");
        placeholder.value = "";
        placeholder.textContent = "Select an option";
        field.append(placeholder);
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
      } else if (!isCalendarDateField(fieldName)
        && (/note|address|comment|description/i.test(fieldName) || databaseType.includes("text"))) {
        field = document.createElement("textarea");
      } else {
        field = document.createElement("input");
        field.type = isCalendarDateField(fieldName)
          ? "date"
          : lowerName.includes("email")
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
      if (isMemberNameField(fieldName) && (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement)) {
        field.maxLength = Math.min(50, field.maxLength > 0 ? field.maxLength : 50);
      }

      label.htmlFor = fieldId;
      label.textContent = isStatusField
        ? "Member Status"
        : isRelationshipStatusField
          ? "Relationship Status"
          : isBirthDateField(fieldName)
            ? "Date of Birth"
            : formatFieldLabel(fieldName);
      const isRequired = column.required;
      if (isRequired) {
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
      if (isBirthDateField(fieldName) && field instanceof HTMLInputElement && field.type === "date") {
        limitBirthDateToToday(field);
      }
      if (isMarriageDatePartField(fieldName) && field instanceof HTMLInputElement && field.type === "number") {
        field.min = "0";
      }
      if (!isStatusField && !isRelationshipStatusField && column.default !== null && !/^(current_timestamp|current_date|current_time)/i.test(String(column.default))) {
        if (isPhonePrivate) {
          field.checked = isCheckedValue(column.default);
        } else {
          field.value = String(column.default);
        }
      }
      if (!isStatusField && !isRelationshipStatusField && column.default !== null && /^(current_timestamp|current_date|current_time)/i.test(String(column.default))) {
        field.placeholder = "Database default";
      }
      if (lowerName.includes("phone") && !isPhonePrivate && field instanceof HTMLInputElement) {
        field.value = formatPhoneNumber(field.value);
        attachPhoneNumberFormatting(field);
      }
      wrapper.className = "member-form-field";
      if (isCompactMemberNameField(fieldName)) wrapper.classList.add("is-name-compact");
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
          column.name.toLowerCase() !== "photo" &&
          !["spousename", "committeemembership"].includes(normalizedName);
      });
      const orderedColumns = placePhonePrivateFlagAfterPhone(insertableColumns
        .map((column, index) => ({
          column,
          index,
          order: memberNameFieldOrder.get(normalizeMemberFieldName(column.name))
        }))
        .sort((left, right) =>
          (left.order ?? Number.MAX_SAFE_INTEGER) - (right.order ?? Number.MAX_SAFE_INTEGER)
          || left.index - right.index
        )
        .map(({ column }) => column));
      newMemberFields.replaceChildren(
        ...orderedColumns.map(createMemberField),
        ...(memberColumns.some((column) => column.name.toLowerCase() === "photo")
          ? [createPhotoUploadField("photo", "new-member", "Member Photo")]
          : [])
      );
      watchDeathDateStatus(newMemberFields);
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
      memberDetailsTitle.textContent = member.name || "Member Details";
      displayMemberPhoto(member.PHOTO);
      memberPhotoUpload.replaceChildren(
        ...(memberColumns.some((column) => column.name.toLowerCase() === "photo")
          ? [createPhotoUploadField("photo", "member-details", "Update Member Photo")]
          : [])
      );
      const detailColumns = placePhonePrivateFlagAfterPhone(
        memberColumns.filter((column) =>
          column.name.toLowerCase() !== "photo" &&
          !column.auto_fill &&
          !getMemberNameColumns().includes(column)
        )
      );
      const detailFields = detailColumns.map((column) =>
        createDetailField(column, member[column.name])
      ).filter((field) => field !== null);

      memberDetailsFields.replaceChildren(...detailFields);
      watchDeathDateStatus(memberDetailsFields);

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
        selectedMember.name = getMemberDisplayName(selectedMember);
        memberNameDialogTitle.textContent = `Edit Name: ${selectedMember.name || "Unnamed Member"}`;
        renderMembers();
        memberDetailsTitle.textContent = selectedMember.name || "Member Details";
        memberNameDialogStatus.textContent = result.message || "Member name saved successfully.";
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
      if (!memberDetailsForm.reportValidity()) return;
      saveMemberDetailsButton.disabled = true;

      const updates = {};
      for (const field of memberDetailsFields.querySelectorAll("input:not([readonly]):not([type='file']), select, textarea:not([readonly])")) {
        const rawCurrentValue = field instanceof HTMLInputElement && field.type === "checkbox"
          ? (field.checked ? "1" : "0")
          : field.value;
        const currentValue = rawCurrentValue;
        const previousValue = selectedMember[field.name] == null
          ? ""
          : field instanceof HTMLInputElement && field.type === "date"
            ? String(selectedMember[field.name]).slice(0, 10)
            : String(selectedMember[field.name]);
        const hasChanged = field instanceof HTMLInputElement && field.type === "checkbox"
          ? isCheckedValue(previousValue) !== field.checked
          : currentValue !== previousValue;
        if (hasChanged) {
          updates[field.name] = currentValue === "" && field.dataset.nullable === "true"
            ? null
            : currentValue;
        }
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
        selectedMember.name = getMemberDisplayName(selectedMember);
        selectedMember.membershipDate = getMemberMembershipDate(selectedMember);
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

    deleteMemberButton.addEventListener("click", async () => {
      if (!selectedMember || !memberPrimaryKey || !(memberPrimaryKey in selectedMember)) return;
      const memberName = selectedMember.name || "this member";
      if (!window.confirm(`Are you sure you want to permanently delete ${memberName}? This action cannot be undone.`)) {
        return;
      }

      memberDetailsStatus.textContent = "";
      delete memberDetailsStatus.dataset.success;
      deleteMemberButton.disabled = true;
      saveMemberDetailsButton.disabled = true;

      try {
        const response = await fetch("delete-member.php", {
          method: "POST",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json"
          },
          body: JSON.stringify({
            primary_key: memberPrimaryKey,
            primary_value: selectedMember[memberPrimaryKey]
          })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          memberDetailsStatus.textContent = result.message || "Unable to delete this member.";
          return;
        }

        memberDetailsDialog.close();
        selectedMember = null;
        if (await loadMembers()) {
          tableStatus.textContent = result.message || "Member deleted successfully.";
        }
      } catch (error) {
        memberDetailsStatus.textContent = "Unable to reach the member service. Check that this page is hosted with PHP.";
        console.error("Could not delete member:", error);
      } finally {
        deleteMemberButton.disabled = !memberPrimaryKey;
        saveMemberDetailsButton.disabled = !memberPrimaryKey;
      }
    });

    memberForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      memberDialogStatus.textContent = "";
      if (!memberForm.reportValidity()) return;
      saveMemberButton.disabled = true;

      try {
        const fields = {};
        for (const field of newMemberFields.querySelectorAll("input:not([type='file']), select, textarea")) {
          const column = memberColumns.find((candidate) => candidate.name === field.name);
          if (field instanceof HTMLInputElement && field.type === "checkbox") {
            fields[field.name] = field.checked ? "1" : "0";
            continue;
          }
          const value = field.value;
          if (value === "" && column && column.default !== null) continue;
          fields[field.name] = value === "" && field.dataset.nullable === "true"
            ? null
            : value;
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
        memberPage = 1;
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
      const requestId = ++memberRequestId;
      tableStatus.textContent = "Loading members...";

      try {
        const parameters = new URLSearchParams({
          page: String(memberPage),
          limit: String(memberPageSize),
          search: memberSearch.value.trim(),
          sort: memberSort.value
        });
        const response = await fetch(`members.php?${parameters}`, {
          headers: { Accept: "application/json" },
          cache: "no-store"
        });
        const contentType = response.headers.get("content-type") || "unknown content type";
        const responseText = await response.text();
        let result;

        try {
          result = JSON.parse(responseText);
        } catch {
          if (requestId !== memberRequestId) return false;
          const message = response.redirected
            ? "The member request was redirected. Sign in again, then reload this page."
            : `The member service returned HTTP ${response.status} (${contentType}) instead of JSON. Check the PHP error log for members.php.`;
          throw new Error(message);
        }

        if (requestId !== memberRequestId) return false;

        if (
          !response.ok ||
          !result.success ||
          !Array.isArray(result.members) ||
          !Array.isArray(result.columns) ||
          !Number.isInteger(result.total) ||
          !Number.isInteger(result.page)
        ) {
          throw new Error(result.message || `Unable to retrieve members (HTTP ${response.status}).`);
        }

        memberColumns = result.columns.filter((column) => !/^(user|family|family[_-]?role)[_-]?id$/i.test(column.name));
        const hasMembershipDate = memberColumns.some((column) =>
          ["membershipstartdate", "membershipdate", "datejoined", "joindate"]
            .includes(normalizeMemberFieldName(column.name))
        );
        for (const option of memberSort.options) {
          if (option.value.startsWith("membership-")) {
            option.disabled = !hasMembershipDate;
          }
        }
        if (!hasMembershipDate && memberSort.value.startsWith("membership-")) {
          memberSort.value = "name-asc";
        }
        memberPrimaryKey = result.primary_key;
        memberSchemaLoaded = true;
        memberPage = result.page;
        memberTotal = result.total;
        members = result.members.map((record) => ({
          ...record,
          name: getMemberDisplayName(record),
          membershipDate: getMemberMembershipDate(record)
        }));
        renderMembers();
        return true;
      } catch (error) {
        if (requestId !== memberRequestId) return false;
        membersList.replaceChildren();
        previousMemberPageButton.disabled = true;
        nextMemberPageButton.disabled = true;
        memberPageStatus.textContent = "";
        tableStatus.textContent = error instanceof Error
          ? error.message
          : "Unable to load members.";
        console.error("Could not load members:", error);
        return false;
      }
    }

    loadMembers();
  </script>
</body>
</html>
