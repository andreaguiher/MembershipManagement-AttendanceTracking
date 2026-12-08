<?php
require_once "auth.php";
require_authenticated_user();
require_once "db.php";
$currentChurchRoleName = get_current_church_role_name($pdo);
$isLightUser = strcasecmp((string) $currentChurchRoleName, "Light User") === 0;
$canDeleteMembers = in_array(
    strtolower((string) $currentChurchRoleName),
    ["admin", "admin user", "power user"],
    true
);
?>
<!doctype html>
<html lang="en-US">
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

    .panel-heading {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 20px;
    }

    .panel-heading h2 { margin: 0; }

    .toolbar {
      display: grid;
      align-items: end;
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
      height: 44px;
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

    .toolbar-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .member-filter-panel {
      margin: -5px 0 20px;
      padding: 14px;
      border: 1px solid #d7e0d8;
      border-radius: 4px;
      background: #fafbf9;
    }

    .member-filter-heading {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 10px;
    }

    .member-filter-heading strong { color: var(--green-deep); font-size: 14px; }
    .member-filter-heading p { margin: 3px 0 0; color: var(--muted); font-size: 12px; }
    .member-filter-rows { display: grid; gap: 8px; }
    .member-filter-row { display: grid; grid-template-columns: minmax(160px, 0.8fr) minmax(130px, 0.6fr) minmax(150px, 1fr) minmax(150px, 1fr) auto; gap: 8px; }
    .member-filter-field-picker { position: relative; min-width: 0; }
    .member-filter-field-button {
      display: flex;
      width: 100%;
      min-height: 40px;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding: 0 10px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 13px;
      text-align: left;
      cursor: pointer;
    }

    .member-filter-field-button::after { content: "▾"; color: var(--muted); }
    .member-filter-options {
      position: absolute;
      z-index: 20;
      top: calc(100% + 4px);
      left: 0;
      width: max(100%, 220px);
      max-width: min(360px, calc(100vw - 48px));
      max-height: min(280px, 42vh);
      overflow-y: auto;
      overscroll-behavior: contain;
      padding: 4px;
      border: 1px solid #cbd4cd;
      border-radius: 4px;
      background: #fff;
      box-shadow: 0 8px 20px rgb(32 43 38 / 16%);
    }

    .member-filter-options[hidden] { display: none; }
    .member-filter-option {
      display: block;
      width: 100%;
      min-height: 36px;
      padding: 7px 9px;
      border: 0;
      border-radius: 2px;
      color: var(--ink);
      background: transparent;
      font: inherit;
      font-size: 13px;
      text-align: left;
      cursor: pointer;
    }

    .member-filter-option:hover,
    .member-filter-option:focus-visible { background: #eef3ef; outline: none; }

    .member-filter-row input,
    .member-filter-row select {
      width: 100%;
      min-width: 0;
      min-height: 40px;
      padding: 0 10px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 13px;
    }

    .member-filter-row > button,
    .member-filter-add {
      min-height: 40px;
      padding: 0 12px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      background: #fff;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }

    .member-filter-heading .member-filter-add { flex: 0 0 auto; }
    .member-filter-row > button:hover,
    .member-filter-add:hover:not(:disabled) { background: #eef3ef; }
    .member-filter-row > button:disabled,
    .member-filter-add:disabled { cursor: not-allowed; opacity: 0.55; }
    .member-filter-field-button:focus-visible,
    .member-filter-row input:focus-visible,
    .member-filter-row select:focus-visible,
    .member-filter-row > button:focus-visible,
    .member-filter-add:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .toolbar-button {
      display: inline-flex;
      min-height: 44px;
      align-items: center;
      justify-content: center;
      padding: 0 14px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      background: #fff;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      text-align: center;
      text-decoration: none;
    }

    .toolbar-button:hover { background: #eef3ef; }

    .directory-options {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 12px;
      margin: 0;
      padding: 0;
      border: 0;
    }

    .directory-options label {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px;
      border: 1px solid #d7e0d8;
      border-radius: 3px;
      font-size: 14px;
      font-weight: 600;
    }

    .directory-options input { width: 18px; height: 18px; accent-color: var(--green-deep); }
    .directory-export-status { min-height: 20px; margin: 12px 0 0; color: #a42b24; font-size: 13px; }

    .toolbar input:focus-visible,
    .toolbar select:focus-visible,
    .toolbar button:focus-visible,
    .toolbar-button:focus-visible {
      outline: 2px solid var(--green);
      outline-offset: 2px;
    }

    .search-field { position: relative; }
    .search-field input { padding-right: 42px; }

    .sort-field { display: grid; gap: 4px; color: var(--muted); font-size: 11px; font-weight: 600; }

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
      flex-wrap: wrap;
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
    .member-pagination label { display: flex; align-items: center; gap: 7px; margin-right: auto; color: var(--muted); font-size: 13px; }
    .member-pagination select { min-height: 38px; padding: 0 8px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; }
    .member-pagination select:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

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
    .member-form-field label { display: block; margin-bottom: 5px; font-size: 14px; font-weight: 600; }
    .member-form-field.is-name-affix,
    .detail-field.is-name-affix { width: min(100%, 160px); }
    .member-form-field.is-short-name,
    .detail-field.is-short-name { width: min(100%, 180px); }
    #member-name-fields,
    .new-member-name-fields { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .new-member-name-fields {
      display: grid;
      grid-column: 1 / -1;
      gap: 5px 12px;
    }
    .new-member-name-fields > .member-form-field { margin-top: 0; }
    #member-name-fields > .is-name-prefix,
    .new-member-name-fields > .is-name-prefix { grid-column: 1; grid-row: 1; }
    #member-name-fields > .is-name-nickname,
    .new-member-name-fields > .is-name-nickname { grid-column: 2; grid-row: 1; }
    #member-name-fields > .is-name-maiden,
    .new-member-name-fields > .is-name-maiden { grid-column: 1; grid-row: 2; }
    #member-name-fields > .is-name-suffix,
    .new-member-name-fields > .is-name-suffix { grid-column: 2; grid-row: 2; }
    #member-name-fields > .is-name-first,
    .new-member-name-fields > .is-name-first { grid-column: 3 / span 2; grid-row: 1; }
    #member-name-fields > .is-name-middle,
    .new-member-name-fields > .is-name-middle { grid-column: 3 / span 2; grid-row: 2; }
    #member-name-fields > .is-name-last,
    .new-member-name-fields > .is-name-last { grid-column: 3 / span 2; grid-row: 3; }
    #member-name-fields .is-short-name { width: min(100%, 160px); }
    .new-member-name-fields .is-name-affix,
    .new-member-name-fields .is-short-name { width: 100%; }

    .private-field-flag-icon {
      width: 18px;
      height: 18px;
      color: #64746c;
    }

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

    .private-field-input-wrap { position: relative; }

    .private-field-input-wrap > input:not([type="checkbox"]),
    .private-field-input-wrap > textarea { padding-right: 68px; }

    .contact-field-actions {
      position: absolute;
      top: 0;
      right: 7px;
      display: flex;
      align-items: flex-start;
      gap: 1px;
      margin: 10px 0;
    }

    .private-field-toggle {
      display: grid;
      flex: 0 0 24px;
      width: 24px;
      height: 26px;
      place-items: center;
      margin: 0;
      border: 1px solid transparent;
      border-radius: 4px;
      color: #64746c;
      background: transparent;
      cursor: pointer;
    }

    .private-field-toggle.is-private {
      border-color: transparent;
      color: #c62828;
      background: #fff;
    }

    .private-field-toggle.is-private .private-field-flag-shape { fill: #c62828; }
    .private-field-toggle.is-preferred { color: #9a7a00; }
    .private-field-toggle.is-preferred .communication-preference-star { fill: #f2c94c; }

    .private-field-toggle.is-disabled { cursor: not-allowed; opacity: 0.6; }
    .private-field-toggle:focus-within { border-radius: 3px; outline: 2px solid var(--green); outline-offset: 1px; }
    .private-field-toggle input {
      position: absolute;
      width: 1px !important;
      height: 1px;
      min-height: 1px !important;
      padding: 0 !important;
      opacity: 0;
    }
    .private-field-toggle .private-field-flag-icon {
      display: block;
      color: inherit;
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

    .date-parts-group {
      display: grid;
      grid-column: 1 / -1;
      grid-template-columns: minmax(0, 1fr);
      gap: 10px 12px;
      min-width: 0;
      margin: 16px 0 0;
      padding: 0;
      border: 0;
    }
    .date-parts-group legend {
      grid-column: 1 / -1;
      padding: 0;
      color: var(--ink);
      font-size: 14px;
      font-weight: 700;
    }
    .date-parts-hint { grid-column: 1 / -1; margin: -5px 0 0; color: var(--muted); font-size: 12px; }
    #new-member-fields > .date-parts-group,
    #member-details-fields > .date-parts-group { grid-column: auto; width: 100%; }
    .member-photo-upload-hint { margin: 4px 0 0; color: var(--muted); font-size: 12px; }
    .date-parts-group .member-form-field,
    .date-parts-group .detail-field { min-width: 0; margin-top: 0; }
    .date-parts-group .date-part-field[hidden] { display: none; }
    .date-parts-control { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) 44px; gap: 8px; }
    .date-parts-control > input[type="text"] {
      width: 100%;
      min-width: 0;
      min-height: 46px;
      padding: 9px 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }

    .date-parts-control > input[type="text"]:focus-visible {
      outline: 2px solid var(--green);
      outline-offset: 2px;
    }

    .date-parts-calendar {
      display: grid;
      width: 44px;
      min-height: 44px;
      place-items: center;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--green-deep);
      background: #fff;
      cursor: pointer;
    }

    .date-parts-calendar svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-width: 1.8; }
    .date-parts-calendar:hover { background: #eef3ef; }
    .date-parts-calendar:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .date-parts-native-picker {
      position: absolute;
      top: 0;
      right: 0;
      width: 1px;
      height: 1px;
      padding: 0;
      border: 0;
      opacity: 0;
      pointer-events: none;
    }


    .date-input-wrap {
      position: relative;
    }

    .date-input-wrap:not(.has-value) input:is([type="date"], [type="datetime-local"]) {
      color: transparent;
    }

    .date-input-wrap:not(.has-value)::after {
      position: absolute;
      top: 50%;
      left: 12px;
      color: #a6bcb2;
      content: attr(data-date-hint);
      pointer-events: none;
      transform: translateY(-50%);
    }

    .death-date-input-wrap input { padding-right: 76px; }
    .death-date-lock {
      position: absolute;
      top: 50%;
      right: 38px;
      z-index: 1;
      display: grid;
      width: 30px;
      height: 30px;
      place-items: center;
      padding: 5px;
      border: 0;
      border-radius: 3px;
      color: var(--green-deep);
      background: transparent;
      cursor: pointer;
      transform: translateY(-50%);
    }
    .death-date-lock:hover { background: #eef3ef; }
    .death-date-lock:focus-visible { outline: 2px solid var(--green); outline-offset: 1px; }
    .death-date-lock:disabled { cursor: not-allowed; opacity: 0.55; }
    .death-date-lock svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
    .death-date-input-wrap.is-unlocked input { border-color: var(--green); }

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

    .member-dialog-status[data-caution="true"],
    .member-details-status[data-caution="true"] {
      padding: 8px 10px;
      border-left: 4px solid #d5a000;
      border-radius: 3px;
      color: #755000;
      background: #fff4d2;
      font-weight: 600;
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

    .duplicate-member-dialog {
      width: min(calc(100% - 32px), 520px);
      padding: 26px;
      border: 1px solid #d7e0d8;
      border-radius: 6px;
      color: var(--ink);
      background: #fff;
      box-shadow: 0 18px 48px rgb(32 43 38 / 20%);
    }

    .duplicate-member-dialog::backdrop { background: rgb(15 31 26 / 58%); }
    .duplicate-member-dialog h2 { margin: 0; color: var(--green-deep); font-size: 22px; }
    .duplicate-member-dialog p { line-height: 1.5; }
    .duplicate-member-profile-link { color: var(--green-deep); font-weight: 700; }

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
    .member-update-toast {
      position: fixed;
      z-index: 50;
      right: 24px;
      bottom: 24px;
      max-width: min(520px, calc(100vw - 32px));
      padding: 14px 18px;
      border-radius: 4px;
      color: #fff;
      background: var(--green-deep);
      box-shadow: 0 5px 20px rgb(32 43 38 / 20%);
      font-size: 14px;
      opacity: 0;
      pointer-events: none;
      transform: translateY(12px);
      transition: opacity 180ms ease, transform 180ms ease;
    }
    .member-update-toast.is-visible { opacity: 1; transform: translateY(0); }

    body.member-details-fallback::before {
      position: fixed;
      z-index: 999;
      background: rgb(15 31 26 / 58%);
      content: "";
      inset: 0;
    }

    .member-details-dialog.is-open-fallback {
      position: fixed;
      z-index: 1000;
      display: block;
      top: 50%;
      left: 50%;
      margin: 0;
      transform: translate(-50%, -50%);
    }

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
      gap: 5px 12px;
    }

    .details-fields > .member-form-field,
    .details-fields > .detail-field { margin-top: 0; }

    .detail-field { min-width: 0; }
    .detail-field.is-wide { grid-column: 1 / -1; }
    .detail-field label { display: block; margin-bottom: 5px; color: var(--ink); font-size: 13px; font-weight: 700; }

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

    .detail-field .private-field-input-wrap > input:not([type="checkbox"]),
    .detail-field .private-field-input-wrap > textarea { padding-right: 68px; }

    .detail-field textarea { min-height: 100px; resize: vertical; }
    .detail-field input:not([type="checkbox"]):focus-visible,
    .detail-field select:focus-visible,
    .detail-field textarea:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .detail-field input[readonly] { color: var(--muted); background: #f0f2f1; }

    .member-modification-date {
      margin: 6px 0 0;
      color: var(--muted);
      font-size: 12px;
      line-height: 1.4;
    }

    .member-record-timestamps {
      display: flex;
      flex-wrap: wrap;
      gap: 5px 20px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #dfe3dd;
      color: var(--muted);
      font-size: 12px;
    }

    .member-record-timestamp { margin: 0; }
    .member-record-timestamp strong { color: var(--ink); }
    .detail-field > .member-record-timestamp {
      margin-top: 6px;
      color: var(--muted);
      font-size: 12px;
    }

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
      .member-filter-row { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
      .details-fields { grid-template-columns: 1fr; }
      #member-name-fields,
      .new-member-name-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      #member-name-fields > .is-name-first,
      .new-member-name-fields > .is-name-first { grid-column: 1 / -1; grid-row: 3; }
      #member-name-fields > .is-name-middle,
      .new-member-name-fields > .is-name-middle { grid-column: 1 / -1; grid-row: 4; }
      #member-name-fields > .is-name-last,
      .new-member-name-fields > .is-name-last { grid-column: 1 / -1; grid-row: 5; }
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
        <?php if (!$isLightUser): ?><a href="users-page.php">Users</a><?php endif; ?>
        <a href="members-page.php" aria-current="page">Members</a>
        <a href="services-page.php">Services</a>
        <?php if (!$isLightUser): ?>
          <a href="dashboard-page.php">Dashboard</a>
          <a href="settings-page.php">Settings</a>
        <?php endif; ?>
      </nav>

      <section class="members-panel" aria-label="Member directory">
        <div class="panel-heading">
          <h2 id="page-title">Members</h2>
          <?php if (!$isLightUser): ?>
            <button class="toolbar-button" id="export-member-directory" type="button">Export Member Directory</button>
          <?php endif; ?>
        </div>

        <div class="toolbar">
          <div class="toolbar-actions">
            <button id="create-member" type="button" <?= $isLightUser ? "hidden" : "" ?>>Create New Member</button>
          </div>
          <label class="search-field">
            <span class="sr-only">Search all member fields</span>
            <input id="member-search" type="search" placeholder="Search all member fields" autocomplete="off">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
          </label>
          <label class="sort-field" for="member-sort">
            <span>Sort members by</span>
            <select id="member-sort">
              <option value="last-name-asc">Last name (A to Z)</option>
              <option value="last-name-desc">Last name (Z to A)</option>
              <option value="membership-newest">Membership date (newest first)</option>
              <option value="membership-oldest">Membership date (oldest first)</option>
            </select>
          </label>
        </div>

        <section class="member-filter-panel" aria-labelledby="member-filter-title">
          <div class="member-filter-heading">
            <div>
              <strong id="member-filter-title">Filter members by field</strong>
              <p>Add a filter to choose a member field. Text fields match partial values; dates support comparisons, ranges, and recurring birthday matches.</p>
            </div>
            <button class="member-filter-add" id="add-member-filter" type="button" disabled>Add member-field filter</button>
          </div>
          <div class="member-filter-rows" id="member-filter-rows"></div>
        </section>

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
          <label for="member-page-size">
            Results per page
            <select id="member-page-size">
              <option value="15">15</option>
              <option value="20" selected>20</option>
              <option value="30">30</option>
              <option value="50">50</option>
            </select>
          </label>
          <button id="previous-member-page" type="button" disabled>Previous</button>
          <span id="member-page-status" aria-live="polite"></span>
          <button id="next-member-page" type="button" disabled>Next</button>
        </nav>
        <p class="table-status" id="table-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>
  <p class="member-update-toast" id="member-update-toast" role="status" aria-live="polite"></p>

  <dialog class="member-dialog" id="member-directory-dialog" aria-labelledby="member-directory-title">
    <form id="member-directory-form">
      <div class="member-dialog-heading">
        <h2 id="member-directory-title">Export Member Directory</h2>
        <button class="dialog-close" id="close-member-directory" type="button" aria-label="Close dialog">&times;</button>
      </div>
      <p class="member-dialog-copy">Choose which details to include for each member. Information marked private is always excluded.</p>
      <fieldset class="directory-options" aria-label="Information to include">
        <label><input type="checkbox" name="fields[]" value="name" checked> Name</label>
        <label><input type="checkbox" name="fields[]" value="email" checked> Email</label>
        <label><input type="checkbox" name="fields[]" value="address" checked> Address</label>
        <label><input type="checkbox" name="fields[]" value="phone" checked> Phone numbers</label>
        <label><input type="checkbox" name="fields[]" value="photo" checked> Photo</label>
      </fieldset>
      <p class="directory-export-status" id="directory-export-status" role="status" aria-live="polite"></p>
      <div class="member-dialog-actions">
        <button id="cancel-member-directory" type="button">Cancel</button>
        <button id="generate-member-directory" type="submit">Download Word Document</button>
      </div>
    </form>
  </dialog>

  <dialog class="member-dialog" id="member-dialog" aria-labelledby="member-dialog-title">
    <form id="member-form" novalidate>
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

  <dialog class="duplicate-member-dialog" id="duplicate-member-dialog" aria-labelledby="duplicate-member-title">
    <div class="member-dialog-heading">
      <h2 id="duplicate-member-title">Possible duplicate member</h2>
      <button class="dialog-close" id="close-duplicate-member-dialog" type="button" aria-label="Close dialog">&times;</button>
    </div>
    <p id="duplicate-member-copy"></p>
    <a class="duplicate-member-profile-link" id="duplicate-member-profile-link" target="_blank" rel="noopener noreferrer" hidden>
      Open the existing member profile in a new tab
    </a>
    <div class="member-dialog-actions">
      <button id="dismiss-duplicate-member-dialog" type="button">Close</button>
      <button id="create-duplicate-member-anyway" type="button">Create member anyway</button>
    </div>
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
            <button class="edit-member-name-button" id="edit-member-name-from-details" type="button" aria-label="Edit member name" title="Edit member name" <?= $isLightUser ? "hidden" : "" ?>>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.9L19 8.3a2.1 2.1 0 0 0-3-3L5.2 16.1 4 20Z"/></svg>
            </button>
          </div>
          <p><?= $isLightUser ? "View this member's information." : "View and update this member's information." ?></p>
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
          <div class="member-record-timestamps" id="member-record-timestamps" aria-label="Record dates" hidden></div>
          <p class="member-details-status" id="member-details-status" role="status" aria-live="polite"></p>
          <div class="member-details-actions">
            <button class="delete-member-button" id="delete-member" type="button" <?= $canDeleteMembers ? "" : "hidden" ?>>Delete member</button>
            <button id="cancel-member-details" type="button">Close</button>
            <button id="save-member-details" type="submit" <?= $isLightUser ? "hidden" : "" ?>>Save</button>
          </div>
        </div>
      </div>
    </form>
  </dialog>

  <script>
    const isLightUser = <?= json_encode($isLightUser) ?>;
    const canDeleteMembers = <?= json_encode($canDeleteMembers) ?>;
    const accountName = document.querySelector("#account-name");
    const membersList = document.querySelector("#members-list");
    const memberSearch = document.querySelector("#member-search");
    const memberFilterRows = document.querySelector("#member-filter-rows");
    const addMemberFilterButton = document.querySelector("#add-member-filter");
    const memberSort = document.querySelector("#member-sort");
    const tableStatus = document.querySelector("#table-status");
    const previousMemberPageButton = document.querySelector("#previous-member-page");
    const nextMemberPageButton = document.querySelector("#next-member-page");
    const memberPageStatus = document.querySelector("#member-page-status");
    const memberPageSizeSelect = document.querySelector("#member-page-size");
    const memberDirectoryDialog = document.querySelector("#member-directory-dialog");
    const memberDirectoryForm = document.querySelector("#member-directory-form");
    const memberDirectoryStatus = document.querySelector("#directory-export-status");
    const generateMemberDirectoryButton = document.querySelector("#generate-member-directory");
    const memberDialog = document.querySelector("#member-dialog");
    const memberForm = document.querySelector("#member-form");
    const newMemberFields = document.querySelector("#new-member-fields");
    const memberDialogStatus = document.querySelector("#member-dialog-status");
    const saveMemberButton = document.querySelector("#save-member");
    const duplicateMemberDialog = document.querySelector("#duplicate-member-dialog");
    const duplicateMemberCopy = document.querySelector("#duplicate-member-copy");
    const duplicateMemberProfileLink = document.querySelector("#duplicate-member-profile-link");
    const createDuplicateMemberAnywayButton = document.querySelector("#create-duplicate-member-anyway");
    const memberNameDialog = document.querySelector("#member-name-dialog");
    const memberNameForm = document.querySelector("#member-name-form");
    const memberNameFields = document.querySelector("#member-name-fields");
    const memberNameDialogTitle = document.querySelector("#member-name-dialog-title");
    const memberNameDialogStatus = document.querySelector("#member-name-dialog-status");
    const saveMemberNameButton = document.querySelector("#save-member-name");
    const memberDetailsDialog = document.querySelector("#member-details-dialog");
    const memberDetailsForm = document.querySelector("#member-details-form");
    const memberDetailsFields = document.querySelector("#member-details-fields");
    const memberRecordTimestamps = document.querySelector("#member-record-timestamps");
    const memberDetailsTitle = document.querySelector("#member-details-title");
    const editMemberNameFromDetailsButton = document.querySelector("#edit-member-name-from-details");
    const memberDetailsStatus = document.querySelector("#member-details-status");
    const memberUpdateToast = document.querySelector("#member-update-toast");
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
    let memberUpdateToastTimeout;
    let allowDuplicateMemberCreation = false;
    let memberPageSize = Number(memberPageSizeSelect.value);
    const deathDateControlStates = new WeakMap();
    const memberNameFieldOrder = new Map([
      ["prefix", 0],
      ["nameprefix", 0],
      ["firstname", 1],
      ["givenname", 1],
      ["first", 1],
      ["nickname", 1.25],
      ["maidenname", 1.5],
      ["middlename", 2],
      ["lastname", 4],
      ["surname", 4],
      ["familyname", 4],
      ["last", 4],
      ["suffix", 5],
      ["namesuffix", 5]
    ]);
    const memberNameFieldNames = new Set([
      "prefix", "nameprefix", "firstname", "first", "givenname", "nickname", "middlename",
      "maidenname", "lastname", "last", "surname", "familyname", "suffix",
      "namesuffix", "name", "fullname", "membername"
    ]);
    const requiredMemberNameFieldNames = new Set([
      "firstname", "first", "givenname", "lastname", "last", "surname"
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
      const getNamePart = (fieldNames) => {
        const matchingColumn = memberColumns.find(({ name }) =>
          fieldNames.includes(normalizeMemberFieldName(name))
        );
        return matchingColumn ? String(member[matchingColumn.name] ?? "").trim() : "";
      };
      const lastName = getNamePart(["lastname", "surname", "last"]);
      const nameParts = [
        getNamePart(["prefix", "nameprefix"]),
        getNamePart(["firstname", "givenname", "first"]),
        getNamePart(["nickname"]),
        getNamePart(["middlename"]),
        lastName,
        getNamePart(["suffix", "namesuffix"])
      ].filter(Boolean);
      const familyName = getNamePart(["maidenname", "familyname"]);
      if (familyName && familyName !== lastName) {
        nameParts.push(`(${familyName})`);
      }
      const name = nameParts.join(" ");
      if (name) return name;

      const fullNameColumn = memberColumns.find(({ name }) =>
        ["name", "fullname", "membername"].includes(normalizeMemberFieldName(name))
      );
      return fullNameColumn ? String(member[fullNameColumn.name] ?? "").trim() : "";
    }

    function getMemberFirstLastName(member) {
      const getNamePart = (aliases) => {
        const column = memberColumns.find(({ name }) => aliases.includes(normalizeMemberFieldName(name)));
        return column ? String(member[column.name] ?? "").trim() : "";
      };
      return [getNamePart(["firstname", "givenname", "first"]), getNamePart(["lastname", "surname", "last"])]
        .filter(Boolean)
        .join(" ") || getMemberDisplayName(member) || "member";
    }

    function showMemberUpdateToast(memberName) {
      window.clearTimeout(memberUpdateToastTimeout);
      memberUpdateToast.textContent = `Updates to "${memberName}" completed successfully.`;
      memberUpdateToast.classList.add("is-visible");
      memberUpdateToastTimeout = window.setTimeout(
        () => memberUpdateToast.classList.remove("is-visible"),
        4500
      );
    }

    function getMemberMembershipDate(member) {
      const dateColumn = memberColumns.find(({ name }) =>
        ["membershipstartdate", "membershipdate", "datejoined", "joindate"]
          .includes(normalizeMemberFieldName(name))
      );
      return dateColumn ? String(member[dateColumn.name] ?? "") : "";
    }

    function handleOpenMemberDetails(member) {
      try {
        openMemberDetails(member);
      } catch (error) {
        console.error("Could not open member details:", error);
        const detail = error instanceof Error ? error.message : String(error);
        tableStatus.textContent = `Unable to open member details: ${detail}`;
      }
    }

    function showMemberDetailsDialog() {
      if (typeof memberDetailsDialog.showModal === "function") {
        try {
          memberDetailsDialog.showModal();
          return;
        } catch (error) {
          console.warn("Native member details dialog failed; using the visible fallback.", error);
        }
      }

      memberDetailsDialog.setAttribute("open", "");
      memberDetailsDialog.classList.add("is-open-fallback");
      document.body.classList.add("member-details-fallback");
    }

    function closeMemberDetailsDialog() {
      if (memberDetailsDialog.classList.contains("is-open-fallback")) {
        memberDetailsDialog.removeAttribute("open");
        memberDetailsDialog.classList.remove("is-open-fallback");
        document.body.classList.remove("member-details-fallback");
        return;
      }

      if (typeof memberDetailsDialog.close === "function") {
        memberDetailsDialog.close();
      } else {
        memberDetailsDialog.removeAttribute("open");
      }
    }

    function renderMembers() {
      membersList.replaceChildren(...members.map((member, index) => {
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
        nameButton.dataset.memberDetailsIndex = String(index);
        viewAccountButton.className = "view-account-button";
        viewAccountButton.type = "button";
        viewAccountButton.textContent = isLightUser ? "View Member" : "View/Edit Account";
        viewAccountButton.dataset.memberDetailsIndex = String(index);
        viewAccountButton.setAttribute("aria-haspopup", "dialog");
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
      const hasSearchOrFilters = memberSearch.value.trim() !== "" || getActiveMemberFilters().length > 0;
      tableStatus.textContent = memberTotal === 0
        ? hasSearchOrFilters ? "No members match the current search and filters." : "No members found."
        : `Showing ${firstMember}–${lastMember} of ${memberTotal} members.`;
    }

    membersList.addEventListener("click", (event) => {
      const target = event.target;
      if (!(target instanceof Element)) return;
      const button = target.closest("button[data-member-details-index]");
      if (!button || !membersList.contains(button)) return;

      const memberIndex = Number(button.dataset.memberDetailsIndex);
      if (!Number.isInteger(memberIndex) || !members[memberIndex]) return;
      handleOpenMemberDetails(members[memberIndex]);
    });

    document.querySelector("#export-member-directory")?.addEventListener("click", () => {
      memberDirectoryStatus.textContent = "";
      memberDirectoryDialog.showModal();
    });
    document.querySelector("#close-member-directory").addEventListener("click", () => memberDirectoryDialog.close());
    document.querySelector("#cancel-member-directory").addEventListener("click", () => memberDirectoryDialog.close());
    memberDirectoryForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      const selectedFields = [...memberDirectoryForm.querySelectorAll('input[name="fields[]"]:checked')];
      if (selectedFields.length === 0) {
        memberDirectoryStatus.textContent = "Select at least one type of information to export.";
        return;
      }

      generateMemberDirectoryButton.disabled = true;
      memberDirectoryStatus.textContent = "Preparing the directory...";
      try {
        const parameters = new URLSearchParams(new FormData(memberDirectoryForm));
        const response = await fetch(`member-directory.php?${parameters}`, {
          headers: { Accept: "application/vnd.openxmlformats-officedocument.wordprocessingml.document" },
          cache: "no-store"
        });
        if (response.redirected) {
          throw new Error("Your session may have expired. Sign in again and retry the export.");
        }
        if (!response.ok) {
          throw new Error("Unable to generate the member directory. Please try again or contact an administrator.");
        }
        if (!(response.headers.get("content-type") || "").includes("application/vnd.openxmlformats-officedocument.wordprocessingml.document")) {
          throw new Error("The server returned an unexpected response instead of a Word document.");
        }

        const documentBlob = await response.blob();
        if (documentBlob.size === 0) {
          throw new Error("The generated member directory is empty.");
        }
        const downloadUrl = URL.createObjectURL(documentBlob);
        const downloadLink = document.createElement("a");
        downloadLink.href = downloadUrl;
        downloadLink.download = "member-directory.docx";
        downloadLink.click();
        setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
        memberDirectoryStatus.textContent = "The Word directory has been downloaded.";
      } catch (error) {
        memberDirectoryStatus.textContent = error instanceof Error
          ? error.message
          : "Unable to generate the member directory.";
      } finally {
        generateMemberDirectoryButton.disabled = false;
      }
    });

    let memberSearchTimeout;
    let memberFilterCounter = 0;

    function scheduleMemberSearch() {
      clearTimeout(memberSearchTimeout);
      memberSearchTimeout = setTimeout(() => {
        memberPage = 1;
        loadMembers();
      }, 250);
    }

    function getFilterableMemberColumns() {
      return memberColumns.filter(({ name, type }) => {
        const normalizedType = String(type).toLowerCase();
        return name.toLowerCase() !== "photo"
          && !isMemberModificationTimestampField(name, type)
          && !isMemberPrivateFlagField(name)
          && !isMemberCommunicationPreferenceField(name)
          && !normalizedType.includes("blob")
          && !normalizedType.includes("binary");
      });
    }

    function isMemberDateColumn(column) {
      const field = normalizeMemberFieldName(column.name);
      return /^(date|datetime|timestamp|year)\b/i.test(String(column.type))
        || ["birthdate", "dateofbirth", "dob", "birthday", "membershipdate", "membershipstartdate", "datejoined", "joindate"]
          .includes(field);
    }

    function isMemberBirthdayColumn(column) {
      return ["birthdate", "dateofbirth", "dob", "birthday"]
        .includes(normalizeMemberFieldName(column.name));
    }

    function closeMemberFilterFieldPickers(exceptPicker = null) {
      for (const picker of memberFilterRows.querySelectorAll(".member-filter-field-picker")) {
        if (picker === exceptPicker) continue;
        const button = picker.querySelector(".member-filter-field-button");
        const options = picker.querySelector(".member-filter-options");
        button.setAttribute("aria-expanded", "false");
        options.hidden = true;
      }
    }

    function addMemberFilterRow() {
      const filterableColumns = getFilterableMemberColumns();
      if (filterableColumns.length === 0 || memberFilterRows.childElementCount >= 20) return;

      memberFilterCounter += 1;
      const row = document.createElement("div");
      const fieldPicker = document.createElement("div");
      const fieldButton = document.createElement("button");
      const fieldOptions = document.createElement("div");
      const operatorSelect = document.createElement("select");
      const valueInput = document.createElement("input");
      const valueToInput = document.createElement("input");
      const removeButton = document.createElement("button");

      row.className = "member-filter-row";
      row.dataset.memberFilter = "true";
      fieldPicker.className = "member-filter-field-picker";
      fieldButton.className = "member-filter-field-button";
      fieldButton.type = "button";
      fieldButton.textContent = "Choose a member field";
      fieldButton.setAttribute("aria-haspopup", "listbox");
      fieldButton.setAttribute("aria-expanded", "false");
      fieldButton.setAttribute("aria-label", "Choose a member field");
      fieldOptions.className = "member-filter-options";
      fieldOptions.id = `member-filter-options-${memberFilterCounter}`;
      fieldOptions.hidden = true;
      fieldOptions.setAttribute("role", "listbox");
      fieldOptions.setAttribute("aria-label", "Member fields");
      fieldButton.setAttribute("aria-controls", fieldOptions.id);
      filterableColumns.forEach((column) => {
        const optionButton = document.createElement("button");
        optionButton.type = "button";
        optionButton.className = "member-filter-option";
        optionButton.setAttribute("role", "option");
        optionButton.setAttribute("aria-selected", "false");
        optionButton.tabIndex = -1;
        optionButton.textContent = formatFieldLabel(column.name);
        optionButton.addEventListener("click", () => {
          for (const option of fieldOptions.querySelectorAll(".member-filter-option")) {
            option.setAttribute("aria-selected", String(option === optionButton));
          }
          row.dataset.field = column.name;
          fieldButton.textContent = formatFieldLabel(column.name);
          fieldButton.setAttribute("aria-label", `Filter by ${formatFieldLabel(column.name)}`);
          fieldOptions.hidden = true;
          fieldButton.setAttribute("aria-expanded", "false");
          operatorSelect.replaceChildren();
          const operators = isMemberDateColumn(column)
            ? [
                ["contains", "Contains"],
                ["on", "On"],
                ["after", "After"],
                ["before", "Before"],
                ["between", "Between"]
              ]
            : [["contains", "Contains"]];
          if (isMemberBirthdayColumn(column)) {
            operators.push(["birthday", "Birthday (any year)"]);
          }
          for (const [value, label] of operators) {
            const option = document.createElement("option");
            option.value = value;
            option.textContent = label;
            operatorSelect.append(option);
          }
          operatorSelect.value = isMemberBirthdayColumn(column)
            ? "birthday"
            : (isMemberDateColumn(column) ? "on" : "contains");
          row.dataset.field = column.name;
          updateMemberFilterValueInputs();
          removeButton.setAttribute("aria-label", `Remove ${formatFieldLabel(column.name)} filter`);
          fieldButton.focus();
          scheduleMemberSearch();
        });
        fieldOptions.append(optionButton);
      });

      operatorSelect.setAttribute("aria-label", "Filter operator");
      valueInput.type = "search";
      valueInput.placeholder = "Contains…";
      valueInput.autocomplete = "off";
      valueInput.setAttribute("aria-label", "Value to match");
      valueToInput.type = "date";
      valueToInput.setAttribute("aria-label", "End date");
      valueToInput.hidden = true;
      removeButton.type = "button";
      removeButton.textContent = "Remove";
      removeButton.setAttribute("aria-label", "Remove member filter");
      function updateMemberFilterValueInputs() {
        const operator = operatorSelect.value;
        const isDateValue = operator !== "contains";
        valueInput.type = isDateValue ? "date" : "search";
        valueInput.placeholder = isDateValue ? "" : "Contains…";
        valueInput.setAttribute(
          "aria-label",
          operator === "between" ? "Start date" : "Value to match"
        );
        valueToInput.hidden = operator !== "between";
      }

      operatorSelect.addEventListener("change", () => {
        updateMemberFilterValueInputs();
        scheduleMemberSearch();
      });
      fieldButton.addEventListener("click", () => {
        const shouldOpen = fieldOptions.hidden;
        closeMemberFilterFieldPickers();
        fieldOptions.hidden = !shouldOpen;
        fieldButton.setAttribute("aria-expanded", String(shouldOpen));
      });
      fieldButton.addEventListener("keydown", (event) => {
        if (event.key !== "ArrowDown" && event.key !== "ArrowUp") return;
        event.preventDefault();
        closeMemberFilterFieldPickers(fieldPicker);
        fieldOptions.hidden = false;
        fieldButton.setAttribute("aria-expanded", "true");
        const options = [...fieldOptions.querySelectorAll(".member-filter-option")];
        options[event.key === "ArrowDown" ? 0 : options.length - 1]?.focus();
      });
      fieldOptions.addEventListener("keydown", (event) => {
        const options = [...fieldOptions.querySelectorAll(".member-filter-option")];
        const currentIndex = options.indexOf(document.activeElement);
        if (event.key === "Escape") {
          event.preventDefault();
          fieldOptions.hidden = true;
          fieldButton.setAttribute("aria-expanded", "false");
          fieldButton.focus();
        } else if (event.key === "ArrowDown" || event.key === "ArrowUp") {
          event.preventDefault();
          const direction = event.key === "ArrowDown" ? 1 : -1;
          options[(currentIndex + direction + options.length) % options.length]?.focus();
        }
      });
      valueInput.addEventListener("input", scheduleMemberSearch);
      valueToInput.addEventListener("input", scheduleMemberSearch);
      removeButton.addEventListener("click", () => {
        row.remove();
        addMemberFilterButton.disabled =
          getFilterableMemberColumns().length === 0 || memberFilterRows.childElementCount >= 20;
        scheduleMemberSearch();
      });
      fieldPicker.append(fieldButton, fieldOptions);
      row.append(fieldPicker, operatorSelect, valueInput, valueToInput, removeButton);
      memberFilterRows.append(row);
      addMemberFilterButton.disabled = memberFilterRows.childElementCount >= 20;
      fieldButton.focus();
    }

    function getActiveMemberFilters() {
      return [...memberFilterRows.querySelectorAll("[data-member-filter]")].flatMap((row) => {
        const field = row.dataset.field;
        const operator = row.querySelector("select").value;
        const inputs = row.querySelectorAll("input");
        const value = inputs[0].value.trim();
        const valueTo = inputs[1].value.trim();
        if (!field || !value || (operator === "between" && !valueTo)) return [];
        return [{
          field,
          operator,
          value,
          ...(operator === "between" ? { value_to: valueTo } : {})
        }];
      });
    }

    document.addEventListener("click", (event) => {
      if (!(event.target instanceof Element) || !event.target.closest(".member-filter-field-picker")) {
        closeMemberFilterFieldPickers();
      }
    });
    addMemberFilterButton.addEventListener("click", addMemberFilterRow);
    memberSearch.addEventListener("input", () => {
      scheduleMemberSearch();
    });
    memberSort.addEventListener("change", () => {
      memberPage = 1;
      loadMembers();
    });
    memberPageSizeSelect.addEventListener("change", () => {
      memberPageSize = Number(memberPageSizeSelect.value);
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
      delete memberDialogStatus.dataset.caution;
      delete memberDialogStatus.dataset.error;
      memberDialog.showModal();
      newMemberFields.querySelector("input, select, textarea")?.focus();
    });
    document.querySelector("#close-member-dialog").addEventListener("click", () => memberDialog.close());
    document.querySelector("#cancel-member").addEventListener("click", () => memberDialog.close());
    document.querySelector("#close-member-details").addEventListener("click", closeMemberDetailsDialog);
    document.querySelector("#cancel-member-details").addEventListener("click", closeMemberDetailsDialog);
    memberDetailsDialog.addEventListener("click", (event) => {
      if (event.target === memberDetailsDialog && memberDetailsDialog.classList.contains("is-open-fallback")) {
        closeMemberDetailsDialog();
      }
    });
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && memberDetailsDialog.classList.contains("is-open-fallback")) {
        closeMemberDetailsDialog();
      }
    });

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

    function isMemberFirstOrLastNameField(fieldName) {
      return requiredMemberNameFieldNames.has(normalizeMemberFieldName(fieldName));
    }

    function isMemberNameAffixField(fieldName) {
      return ["prefix", "nameprefix", "suffix", "namesuffix"]
        .includes(normalizeMemberFieldName(fieldName));
    }

    function isShortMemberNameField(fieldName) {
      return ["nickname", "maidenname"].includes(normalizeMemberFieldName(fieldName));
    }

    function isFamilyNameField(fieldName) {
      return normalizeMemberFieldName(fieldName) === "familyname";
    }

    function addMemberNameLayoutClasses(wrapper, fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      if (isMemberNameAffixField(fieldName)) wrapper.classList.add("is-name-affix");
      if (isShortMemberNameField(fieldName)) wrapper.classList.add("is-short-name");
      if (["prefix", "nameprefix"].includes(normalizedName)) wrapper.classList.add("is-name-prefix");
      if (normalizedName === "nickname") wrapper.classList.add("is-name-nickname");
      if (normalizedName === "maidenname") wrapper.classList.add("is-name-maiden");
      if (["suffix", "namesuffix"].includes(normalizedName)) wrapper.classList.add("is-name-suffix");
      if (["firstname", "givenname", "first"].includes(normalizedName)) wrapper.classList.add("is-name-first");
      if (normalizedName === "middlename") wrapper.classList.add("is-name-middle");
      if (["lastname", "surname", "familyname", "last"].includes(normalizedName)) {
        wrapper.classList.add("is-name-last");
      }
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

    function getMemberPrivateFlagType(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      for (const type of ["phone", "email", "address"]) {
        if (
          normalizedName.includes(type) &&
          (/private(?:flag)?$/.test(normalizedName) || /^private(?:flag)?/.test(normalizedName))
        ) return type;
      }
      return null;
    }

    function isMemberPrivateFlagField(fieldName) {
      return getMemberPrivateFlagType(fieldName) !== null;
    }

    function getMemberCommunicationPreferenceType(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return ({
        emailcp: "email",
        cellphonecp: "cell",
        homephonecp: "home"
      })[normalizedName] || null;
    }

    function isMemberCommunicationPreferenceField(fieldName) {
      return getMemberCommunicationPreferenceType(fieldName) !== null;
    }

    function isMemberModificationTimestampField(fieldName, fieldType = "") {
      const normalizedName = normalizeMemberFieldName(fieldName);
      const isDateType = /^(date|datetime|timestamp)\b/i.test(String(fieldType));
      const isModificationDate = /^(?:(?:last)?(?:mod|modified|modification|update|updated)(?:at|date|datetime|on|dt)?|(?:date|datetime|dt)(?:mod|modified|modification|update|updated))$/.test(normalizedName);
      const hasContactField = /email|phone|mobile|telephone|address/.test(normalizedName);
      const hasContactModificationDate = hasContactField
        && /mod|modified|modification|update|updated/.test(normalizedName);
      return isDateType && (isModificationDate || hasContactModificationDate);
    }

    function formatMemberModificationTimestamp(value) {
      if (value === null || value === undefined || String(value).trim() === "") return "";
      const text = String(value).trim();
      const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/.exec(text);
      if (!match) return text;
      const [, year, month, day, hour, minute, second = "0"] = match;
      const date = new Date(Date.UTC(
        Number(year),
        Number(month) - 1,
        Number(day),
        Number(hour),
        Number(minute),
        Number(second)
      ));
      if (Number.isNaN(date.getTime())) return text;
      return new Intl.DateTimeFormat(undefined, {
        dateStyle: "medium",
        timeStyle: "short",
        timeZone: "UTC"
      }).format(date) + " ET";
    }

    function renderMemberRecordTimestamps(member) {
      const createTimestampElement = (label, column, recordDate) => {
        if (!column) return null;
        const value = member[column.name];
        const formattedValue = formatMemberModificationTimestamp(value);
        if (!formattedValue) return null;

        const timestamp = document.createElement("p");
        const labelElement = document.createElement("strong");
        const timeElement = document.createElement("time");
        timestamp.className = "member-record-timestamp";
        timestamp.dataset.recordDate = recordDate;
        labelElement.textContent = `${label}: `;
        timeElement.dateTime = String(value);
        timeElement.textContent = formattedValue;
        timestamp.append(labelElement, timeElement);
        return timestamp;
      };
      const creationColumn = memberColumns.find(({ creation_timestamp }) => creation_timestamp);
      const creationTimestamp = createTimestampElement("Creation date", creationColumn, "created");
      memberDetailsFields.querySelector(".member-record-timestamp[data-record-date='created']")?.remove();

      const creationUserField = [...memberDetailsFields.querySelectorAll("[name]")]
        .find((field) => isMemberCreationUserField(field.name));
      const creationUserWrapper = creationUserField?.closest(".detail-field");
      if (creationTimestamp && creationUserWrapper) {
        creationUserWrapper.append(creationTimestamp);
      }

      const updatedColumn = memberColumns.find(({ modification_timestamp, contact_modification_timestamp }) =>
        modification_timestamp && !contact_modification_timestamp
      );
      const timestampElements = [
        ...(!creationUserWrapper && creationTimestamp ? [creationTimestamp] : []),
        createTimestampElement("Last updated", updatedColumn, "updated")
      ].filter(Boolean);
      memberRecordTimestamps.replaceChildren(...timestampElements);
      memberRecordTimestamps.hidden = timestampElements.length === 0;
    }

    function getModificationTimestampContact(timestampFieldName, fieldsContainer) {
      const normalizedTimestamp = normalizeMemberFieldName(timestampFieldName);
      const contactName = normalizedTimestamp.replace(/mod(?:date|timestamp)$/, "");
      const fields = [...fieldsContainer.querySelectorAll("input[name], select[name], textarea[name]")]
        .filter((field) => field.type !== "checkbox" && !isMemberPrivateFlagField(field.name));
      const matches = (field) => normalizeMemberFieldName(field.name) === contactName;

      if (contactName === "email") {
        return fields.find((field) => field.type === "email" || matches(field)) || null;
      }
      if (contactName === "homephone") {
        return fields.find((field) => {
          const normalized = normalizeMemberFieldName(field.name);
          return field.type === "tel" && /home/.test(normalized);
        }) || null;
      }
      if (contactName === "cellphone" || contactName === "mobilephone") {
        return fields.find((field) => {
          const normalized = normalizeMemberFieldName(field.name);
          return field.type === "tel" && /cell|mobile/.test(normalized);
        }) || null;
      }
      if (contactName === "address") {
        const addressFields = fields.filter((field) => isMemberAddressField(field.name));
        return addressFields[addressFields.length - 1] || null;
      }
      return fields.find(matches) || null;
    }

    function embedMemberModificationTimestamps(fieldsContainer, member) {
      for (const column of memberColumns.filter(({ name, type }) => isMemberModificationTimestampField(name, type))) {
        const contactField = getModificationTimestampContact(column.name, fieldsContainer);
        const formattedTimestamp = formatMemberModificationTimestamp(member[column.name]);
        const wrapper = contactField?.closest(".detail-field");
        if (!wrapper || !formattedTimestamp) continue;

        const timestamp = document.createElement("p");
        timestamp.className = "member-modification-date";
        timestamp.dataset.modificationDateField = column.name;
        timestamp.textContent = `Last modified: ${formattedTimestamp}`;
        wrapper.append(timestamp);
      }
    }

    function isMemberCreationUserField(fieldName) {
      return normalizeMemberFieldName(fieldName) === "creationuser";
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

    function isMemberMembershipDateField(fieldName) {
      return ["membershipstartdate", "membershipdate", "datejoined", "joindate"]
        .includes(normalizeMemberFieldName(fieldName));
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

    function syncDeathDateFieldLock(fieldsContainer) {
      const deathDateField = [...fieldsContainer.querySelectorAll("input, select, textarea")]
        .find((field) => isDeathDateField(field.name));
      const lockButton = fieldsContainer.querySelector("[data-death-date-lock]");
      const memberForm = fieldsContainer.closest("form");
      if (!deathDateField || !lockButton || !memberForm) return;

      const hasDeathDate = Boolean(deathDateField.value)
        && deathDateField.value.slice(0, 10) !== "0000-00-00";
      const shouldLockOtherFields = lockButton.getAttribute("aria-pressed") === "true" || hasDeathDate;
      const controls = [...memberForm.querySelectorAll("input, select, textarea, [data-death-date-lock]")];
      for (const control of controls) {
        if (control === deathDateField || control === lockButton) continue;
        if (!deathDateControlStates.has(control)) {
          deathDateControlStates.set(control, control.disabled);
        }
        control.disabled = shouldLockOtherFields || deathDateControlStates.get(control);
      }
    }

    function watchDeathDateStatus(fieldsContainer) {
      const deathDateFields = [...fieldsContainer.querySelectorAll("input, select, textarea")]
        .filter((field) => isDeathDateField(field.name));
      deathDateFields.forEach((field) => {
        const sync = () => {
          syncMemberStatusWithDeathDate(fieldsContainer);
          syncDeathDateFieldLock(fieldsContainer);
        };
        field.addEventListener("input", sync);
        field.addEventListener("change", sync);
      });
      syncMemberStatusWithDeathDate(fieldsContainer);
      syncDeathDateFieldLock(fieldsContainer);
    }

    function isCalendarDateField(fieldName) {
      return isBirthDateField(fieldName) || isDeathDateField(fieldName) || [
        "dateofmarriage", "datemarriage", "marriagedate",
        "dateofwedding", "weddingdate",
        "membershipstartdate", "membershipdate", "datejoined", "joindate"
      ].includes(normalizeMemberFieldName(fieldName));
    }

    function isMarriageDateField(fieldName) {
      return [
        "dateofmarriage", "datemarriage", "marriagedate",
        "dateofwedding", "weddingdate"
      ].includes(normalizeMemberFieldName(fieldName));
    }

    function isOptionalPersonalDateField(fieldName) {
      return isBirthDateField(fieldName) ||
        isMarriageDateField(fieldName) ||
        getDatePart(fieldName, "birthday") !== null ||
        getDatePart(fieldName, "marriage") !== null;
    }

    function isMarriageDatePartField(fieldName) {
      return /(?:marriage|married|wedding).*(?:day|month|year)|(?:day|month|year).*(?:marriage|married|wedding)/
        .test(normalizeMemberFieldName(fieldName));
    }

    function getDatePart(fieldName, kind) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      const contextPattern = kind === "birthday" ? /birth|born|dob/ : /marriage|married|wedding/;
      if (!contextPattern.test(normalizedName)) return null;

      const isBirthdayName = kind === "birthday" && normalizedName.includes("birthday");
      const nameWithoutContext = normalizedName.replace(
        kind === "birthday" ? /birthday|birth|born|dob/g : /marriage|married|wedding/g,
        ""
      );
      if (nameWithoutContext.includes("month")) return "month";
      if (nameWithoutContext.includes("year")) return "year";
      if (isBirthdayName || /(?:^|of|date)day/.test(nameWithoutContext)) return "day";
      return null;
    }

    function isMemberAddressField(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return /address|street|city|province|postal|zipcode|zip|country|region/.test(normalizedName)
        || normalizedName === "state";
    }

    function prioritizeMemberContactColumns(columns) {
      const emailFields = columns.filter((column) =>
        isRequiredMemberEmailField(column.name)
      );
      const statusFields = columns.filter((column) =>
        isMemberStatusField(column.name)
      );
      const homePhoneFields = columns.filter((column) => {
        const normalizedName = normalizeMemberFieldName(column.name);
        return isPhoneNumberField(column.name) && normalizedName.includes("home");
      });
      const cellPhoneFields = columns.filter((column) => {
        const normalizedName = normalizeMemberFieldName(column.name);
        return isPhoneNumberField(column.name) &&
          (normalizedName.includes("cell") || normalizedName.includes("mobile"));
      });
      const addressFields = columns.filter((column) =>
        isMemberAddressField(column.name)
      );
      const prioritizedFields = new Set([
        ...emailFields,
        ...statusFields,
        ...homePhoneFields,
        ...cellPhoneFields,
        ...addressFields
      ]);
      return [
        ...emailFields,
        ...statusFields,
        ...homePhoneFields,
        ...cellPhoneFields,
        ...addressFields,
        ...columns.filter((column) => !prioritizedFields.has(column))
      ];
    }

    function isTransferOutDateField(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return normalizedName.includes("transfer") && normalizedName.includes("out");
    }

    function isDateInputField(field) {
      return field instanceof HTMLInputElement &&
        (field.type === "date" || field.type === "datetime-local");
    }

    function createDateInputWithHint(field) {
      const wrapper = document.createElement("div");
      wrapper.className = "date-input-wrap";
      wrapper.setAttribute(
        "data-date-hint",
        field.type === "datetime-local" ? "MM/DD/YYYY HH:MM" : "MM/DD/YYYY"
      );

      const syncValueState = () => wrapper.classList.toggle("has-value", Boolean(field.value));
      field.addEventListener("input", syncValueState);
      field.addEventListener("change", syncValueState);
      wrapper.append(field);
      syncValueState();
      return wrapper;
    }

    function createDeathDateInputWithLock(field, canUnlock = true) {
      const wrapper = createDateInputWithHint(field);
      const lockButton = document.createElement("button");
      const icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      const shackle = document.createElementNS("http://www.w3.org/2000/svg", "path");
      const body = document.createElementNS("http://www.w3.org/2000/svg", "rect");
      const keyhole = document.createElementNS("http://www.w3.org/2000/svg", "path");

      wrapper.classList.add("death-date-input-wrap");
      field.readOnly = true;
      lockButton.type = "button";
      lockButton.className = "death-date-lock";
      lockButton.dataset.deathDateLock = "true";
      lockButton.disabled = !canUnlock;
      lockButton.setAttribute("aria-label", "Unlock Date of Death");
      lockButton.setAttribute("aria-pressed", "false");
      lockButton.title = canUnlock ? "Unlock Date of Death" : "Date of Death is not editable";
      icon.setAttribute("viewBox", "0 0 24 24");
      icon.setAttribute("aria-hidden", "true");
      shackle.setAttribute("d", "M6 10V7a6 6 0 0 1 12 0v3");
      body.setAttribute("x", "4");
      body.setAttribute("y", "10");
      body.setAttribute("width", "16");
      body.setAttribute("height", "11");
      body.setAttribute("rx", "2");
      keyhole.setAttribute("d", "M12 14v3");
      icon.append(shackle, body, keyhole);
      lockButton.append(icon);
      lockButton.addEventListener("click", () => {
        const isUnlocked = lockButton.getAttribute("aria-pressed") !== "true";
        if (
          isUnlocked &&
          !window.confirm("Unlocking Date of Death will lock all other member fields until Date of Death is locked again. Continue?")
        ) return;
        const fieldsContainer = wrapper.closest(".details-fields");
        if (!fieldsContainer) return;
        field.readOnly = !isUnlocked;
        shackle.setAttribute(
          "d",
          isUnlocked ? "M6 10V7a6 6 0 0 1 11.7-1.8" : "M6 10V7a6 6 0 0 1 12 0v3"
        );
        wrapper.classList.toggle("is-unlocked", isUnlocked);
        lockButton.setAttribute("aria-pressed", String(isUnlocked));
        lockButton.setAttribute(
          "aria-label",
          `${isUnlocked ? "Lock" : "Unlock"} Date of Death`
        );
        lockButton.title = `${isUnlocked ? "Lock" : "Unlock"} Date of Death`;
        syncDeathDateFieldLock(fieldsContainer);
        if (isUnlocked) field.focus();
      });
      wrapper.append(lockButton);
      return wrapper;
    }

    function prioritizeMemberDateColumns(columns, keepNameFieldsFirst = false, movePersonalDatesAfterPhones = false) {
      const nameFields = keepNameFieldsFirst
        ? columns.filter((column) => isMemberNameField(column.name))
        : [];
      const prioritizedNames = new Set(nameFields);
      const birthdayFields = columns.filter((column) =>
        !prioritizedNames.has(column) &&
        (isBirthDateField(column.name) || getDatePart(column.name, "birthday") !== null)
      );
      const birthdayNames = new Set(birthdayFields);
      const marriageFields = columns.filter((column) =>
        !prioritizedNames.has(column) &&
        !birthdayNames.has(column) &&
        (isMarriageDateField(column.name) || getDatePart(column.name, "marriage") !== null)
      );
      const prioritizedDates = new Set([...birthdayFields, ...marriageFields]);
      const remainingFields = columns.filter((column) =>
        !prioritizedNames.has(column) && !prioritizedDates.has(column)
      );
      const addressFields = remainingFields.filter((column) => isMemberAddressField(column.name));
      const addressNames = new Set(addressFields);
      const firstAddressIndex = remainingFields.findIndex((column) => addressNames.has(column));
      let orderedRemainingFields = remainingFields.filter((column) => !addressNames.has(column));
      if (firstAddressIndex >= 0) {
        orderedRemainingFields.splice(firstAddressIndex, 0, ...addressFields);
      }

      const transferOutIndex = orderedRemainingFields.findIndex((column) =>
        isTransferOutDateField(column.name)
      );
      const statusIndex = orderedRemainingFields.findIndex((column) => isMemberStatusField(column.name));
      if (transferOutIndex >= 0 && statusIndex >= 0 && statusIndex !== transferOutIndex + 1) {
        const [statusField] = orderedRemainingFields.splice(statusIndex, 1);
        const updatedTransferOutIndex = orderedRemainingFields.findIndex((column) =>
          isTransferOutDateField(column.name)
        );
        orderedRemainingFields.splice(updatedTransferOutIndex + 1, 0, statusField);
      }

      const phoneFields = orderedRemainingFields.filter((column) => isPhoneNumberField(column.name));
      if (phoneFields.length > 1) {
        const phoneGroup = [];
        const groupedPhoneFields = new Set();
        const firstPhoneIndex = Math.min(...phoneFields.map((column) =>
          orderedRemainingFields.indexOf(column)
        ));
        for (const phoneField of phoneFields) {
          const normalizedPhoneName = normalizeMemberFieldName(phoneField.name);
          const privateFlag = orderedRemainingFields.find((column) => {
            if (getMemberPrivateFlagType(column.name) !== "phone") return false;
            const normalizedFlagName = normalizeMemberFieldName(column.name);
            return normalizedFlagName.replace(/private(?:flag)?$/, "") === normalizedPhoneName;
          });
          phoneGroup.push(phoneField);
          groupedPhoneFields.add(phoneField);
          if (privateFlag) {
            phoneGroup.push(privateFlag);
            groupedPhoneFields.add(privateFlag);
          }
        }
        orderedRemainingFields = orderedRemainingFields.filter((column) => !groupedPhoneFields.has(column));
        orderedRemainingFields.splice(firstPhoneIndex, 0, ...phoneGroup);
      }

      if (movePersonalDatesAfterPhones) {
        const personalDateFields = [...birthdayFields, ...marriageFields];
        const personalDateNames = new Set(personalDateFields);
        const creationFields = orderedRemainingFields.filter((column) =>
          !personalDateNames.has(column)
        );
        const phoneIndexes = creationFields
          .map((column, index) => ({ column, index }))
          .filter(({ column }) => {
            const normalizedName = normalizeMemberFieldName(column.name);
            return isPhoneNumberField(column.name) && (
              normalizedName.includes("home") ||
              normalizedName.includes("cell") ||
              normalizedName.includes("mobile")
            );
          })
          .map(({ index }) => index);
        const insertIndex = phoneIndexes.length > 0
          ? Math.max(...phoneIndexes) + 1
          : 0;
        creationFields.splice(insertIndex, 0, ...personalDateFields);
        return [...nameFields, ...creationFields];
      }

      return [
        ...nameFields,
        ...birthdayFields,
        ...marriageFields,
        ...orderedRemainingFields
      ];
    }

    function moveMemberPersonalDatesBeforeNotes(columns) {
      const personalDateColumns = columns.filter((column) =>
        isBirthDateField(column.name) ||
        getDatePart(column.name, "birthday") !== null ||
        isMarriageDateField(column.name) ||
        getDatePart(column.name, "marriage") !== null
      );
      if (personalDateColumns.length === 0) return columns;

      const remainingColumns = columns.filter((column) => !personalDateColumns.includes(column));
      const notesIndex = remainingColumns.findIndex(({ name }) => {
        const normalizedName = normalizeMemberFieldName(name);
        return normalizedName === "notes" || normalizedName.endsWith("notes");
      });
      if (notesIndex === -1) return columns;

      return [
        ...remainingColumns.slice(0, notesIndex),
        ...personalDateColumns,
        ...remainingColumns.slice(notesIndex)
      ];
    }

    function addDatePartFields(fieldsContainer, columns) {
      const controls = [...fieldsContainer.querySelectorAll("input[name], select[name], textarea[name]")];
      for (const kind of ["birthday", "marriage"]) {
        const parts = new Map();
        for (const column of columns) {
          const part = getDatePart(column.name, kind);
          if (part && !parts.has(part)) {
            const field = controls.find((candidate) => candidate.name === column.name);
            if (field) parts.set(part, { column, field });
          }
        }

        if (!parts.has("month") || !parts.has("day")) continue;
        const hasYearField = parts.has("year");
        const partEntries = [...parts.values()];
        if (partEntries.some(({ column }) => column.editable === false)) continue;
        const partWrappers = partEntries.map(({ field }) => field.closest(".member-form-field, .detail-field"));
        if (partWrappers.some((wrapper) => !wrapper)) continue;

        const group = document.createElement("fieldset");
        const legend = document.createElement("legend");
        const dateControl = document.createElement("div");
        const dateEntry = document.createElement("input");
        const calendarButton = document.createElement("button");
        const datePicker = document.createElement("input");
        group.className = "date-parts-group";
        legend.textContent = kind === "birthday" ? "Date of Birth" : "Date of Marriage";
        dateControl.className = "date-parts-control";
        dateEntry.type = "text";
        dateEntry.inputMode = "numeric";
        dateEntry.maxLength = hasYearField ? 10 : 5;
        dateEntry.placeholder = "MM/DD";
        dateEntry.autocomplete = "off";
        dateEntry.setAttribute("aria-label", `${legend.textContent}${hasYearField ? ", year optional" : ""}`);
        dateEntry.required = false;
        calendarButton.className = "date-parts-calendar";
        calendarButton.type = "button";
        calendarButton.setAttribute("aria-label", `Choose ${legend.textContent.toLowerCase()} from calendar`);
        calendarButton.innerHTML = '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>';
        datePicker.type = "date";
        datePicker.className = "date-parts-native-picker";
        datePicker.max = getTodayDateValue();
        datePicker.tabIndex = -1;
        datePicker.setAttribute("aria-hidden", "true");
        calendarButton.addEventListener("click", () => {
          if (typeof datePicker.showPicker === "function") {
            datePicker.showPicker();
          } else {
            datePicker.focus();
            datePicker.click();
          }
        });
        dateControl.append(dateEntry, calendarButton, datePicker);
        group.append(legend, dateControl);
        const hint = document.createElement("p");
        hint.className = "date-parts-hint";
        hint.textContent = hasYearField
          ? "Enter MM/DD. Add /YYYY if known. Leave blank if unknown."
          : "Leave blank if unknown.";
        group.append(hint);
        const firstWrapper = partWrappers.reduce((first, candidate) =>
          first.compareDocumentPosition(candidate) & Node.DOCUMENT_POSITION_FOLLOWING ? first : candidate
        );
        firstWrapper.before(group);

        for (const part of ["month", "day", "year"]) {
          const entry = parts.get(part);
          if (!entry) continue;

          const { column, field } = entry;
          const partWrapper = field.closest(".member-form-field, .detail-field");
          partWrapper.classList.add("date-part-field");
          partWrapper.hidden = true;
          partWrapper.setAttribute("aria-hidden", "true");
          field.required = false;
          field.tabIndex = -1;
          field.removeAttribute("aria-label");
          if (field instanceof HTMLInputElement) {
            field.type = "number";
            field.step = "1";
            field.inputMode = "numeric";
            field.min = part === "month" ? "1" : part === "day" ? "1" : "1";
            field.max = part === "month" ? "12" : part === "day" ? "31" : "9999";
          }
          group.append(partWrapper);
        }

        const monthField = parts.get("month").field;
        const dayField = parts.get("day").field;
        const yearField = parts.get("year")?.field;
        const validateParts = () => {
          dateEntry.setCustomValidity("");
          const monthValue = monthField.value;
          const dayValue = dayField.value;
          const yearValue = yearField?.value || "";
          if (!monthValue && !dayValue && !yearValue) return;
          if (!monthValue || !dayValue) {
            dateEntry.setCustomValidity("Enter both a month and day.");
            return;
          }

          const monthNumber = Number(monthValue);
          const dayNumber = Number(dayValue);
          const yearNumber = yearValue ? Number(yearValue) : 2000;
          const isLeapYear = yearNumber % 4 === 0 && (yearNumber % 100 !== 0 || yearNumber % 400 === 0);
          const daysInMonth = [
            31,
            isLeapYear ? 29 : 28,
            31,
            30,
            31,
            30,
            31,
            31,
            30,
            31,
            30,
            31
          ][monthNumber - 1] || 0;
          if (!Number.isInteger(yearNumber) || !Number.isInteger(monthNumber) ||
              !Number.isInteger(dayNumber) || monthNumber < 1 || monthNumber > 12 ||
              dayNumber < 1 || dayNumber > daysInMonth) {
            dateEntry.setCustomValidity("Enter a valid date.");
            return;
          }
          if ((kind === "birthday" || kind === "marriage") && yearValue) {
            const memberDate = `${String(yearNumber).padStart(4, "0")}-${String(monthNumber).padStart(2, "0")}-${String(dayNumber).padStart(2, "0")}`;
            if (memberDate > getTodayDateValue()) {
              const dateLabel = kind === "marriage" ? "Marriage" : "Birth";
              dateEntry.setCustomValidity(`${dateLabel} date cannot be after today.`);
            }
          }
        }

        const updatePartsFromDateEntry = () => {
          const selectionStart = dateEntry.selectionStart ?? dateEntry.value.length;
          const digitsBeforeCaret = dateEntry.value.slice(0, selectionStart).replace(/\D/g, "").length;
          const digits = dateEntry.value.replace(/\D/g, "").slice(0, hasYearField ? 8 : 4);
          let formatted = digits;
          if (digits.length > 2) formatted = `${digits.slice(0, 2)}/${digits.slice(2)}`;
          if (digits.length > 4) formatted = `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
          dateEntry.value = formatted;
          let nextCaret = digitsBeforeCaret;
          if (digitsBeforeCaret > 2) nextCaret += 1;
          if (digitsBeforeCaret > 4) nextCaret += 1;
          dateEntry.setSelectionRange(nextCaret, nextCaret);

          if (digits.length !== 4 && (!hasYearField || digits.length !== 8)) {
            monthField.value = "";
            dayField.value = "";
            if (yearField) yearField.value = "";
            datePicker.value = "";
            dateEntry.setCustomValidity(digits.length === 0
              ? ""
              : "Enter the date as MM/DD or MM/DD/YYYY.");
            return;
          }

          monthField.value = String(Number(digits.slice(0, 2)));
          dayField.value = String(Number(digits.slice(2, 4)));
          if (yearField) yearField.value = digits.length === 8 ? digits.slice(4) : "";
          datePicker.value = yearField && digits.length === 8
            ? `${digits.slice(4)}-${digits.slice(0, 2)}-${digits.slice(2, 4)}`
            : "";
          validateParts();
        };
        const existingMonthValue = monthField.value;
        const existingDayValue = dayField.value;
        const existingYear = yearField?.value || "";
        if (Number(existingMonthValue) > 0 && Number(existingDayValue) > 0) {
          const existingMonth = String(existingMonthValue).padStart(2, "0");
          const existingDay = String(existingDayValue).padStart(2, "0");
          const usableYear = Number(existingYear) > 0 ? existingYear : "";
          dateEntry.value = `${existingMonth}/${existingDay}${usableYear ? `/${usableYear}` : ""}`;
          if (yearField && usableYear) datePicker.value = `${usableYear}-${existingMonth}-${existingDay}`;
        }
        dateEntry.addEventListener("input", updatePartsFromDateEntry);
        datePicker.addEventListener("change", () => {
          if (!datePicker.value) return;
          const [year, month, day] = datePicker.value.split("-");
          dateEntry.value = `${month}/${day}${yearField ? `/${year}` : ""}`;
          dateEntry.dispatchEvent(new Event("input", { bubbles: true }));
        });
        validateParts();
      }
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

    function limitMemberDateToToday(field, dateLabel) {
      const validate = () => {
        field.setCustomValidity(
          field.value && field.value > getTodayDateValue()
            ? `${dateLabel} date cannot be after today.`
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
      return !normalizedName.includes("private") &&
        ["phone", "mobile", "telephone"].some((contactType) => normalizedName.includes(contactType));
    }

    function isMemberCellPhoneField(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return normalizedName.includes("cellphone") &&
        !normalizedName.includes("private") &&
        !isMemberCommunicationPreferenceField(fieldName);
    }

    function isRequiredMemberEmailField(fieldName) {
      const normalizedName = normalizeMemberFieldName(fieldName);
      return normalizedName.includes("email") &&
        !normalizedName.includes("private") &&
        !isMemberCommunicationPreferenceField(fieldName);
    }

    function setEmailValidationMessage(field) {
      if (!(field instanceof HTMLInputElement) || field.type !== "email") return;
      const validate = () => {
        field.setCustomValidity("");
        if (field.value.trim() && field.validity.typeMismatch) {
          field.setCustomValidity("Enter a valid email address.");
        }
      };
      field.addEventListener("input", validate);
      field.addEventListener("change", validate);
      validate();
    }

    function isRequiredMemberContactField(fieldName) {
      return isRequiredMemberEmailField(fieldName);
    }

    function setMemberSaveError(statusElement, result, fallbackMessage) {
      const isDuplicate = result.code === "duplicate_member";
      delete statusElement.dataset.success;
      if (isDuplicate) {
        statusElement.dataset.caution = "true";
      } else {
        delete statusElement.dataset.caution;
      }
      const message = result.message || fallbackMessage;
      statusElement.textContent = isDuplicate ? `Caution: ${message}` : message;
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
      const validateLength = () => {
        const digitCount = field.value.replace(/\D/g, "").length;
        field.setCustomValidity(
          digitCount > 0 && digitCount < 10
            ? "Phone numbers must be at least 10 digits long."
            : ""
        );
      };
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
        validateLength();
      });
      field.addEventListener("change", validateLength);
      validateLength();
    }

    function isCheckedValue(value) {
      return ["1", "true", "yes", "y", "on"].includes(String(value).toLowerCase());
    }

    function placeMemberPrivateFlagsAfterContact(columns) {
      const orderedColumns = columns.slice();
      const privateFlags = orderedColumns.filter((column) => isMemberPrivateFlagField(column.name));
      for (const privateFlag of privateFlags) {
        const privateFlagIndex = orderedColumns.indexOf(privateFlag);
        const type = getMemberPrivateFlagType(privateFlag.name);
        const normalizedFlagName = normalizeMemberFieldName(privateFlag.name);
        const contactName = normalizedFlagName
          .replace(/private(?:flag)?$/, "")
          .replace(new RegExp(`^is(?=${type})`), "");
        const matchingContact = orderedColumns.find((column) =>
          normalizeMemberFieldName(column.name) === contactName
        );
        const contact = matchingContact || orderedColumns.find((column) =>
          !isMemberPrivateFlagField(column.name) &&
          (type === "address"
            ? isMemberAddressField(column.name)
            : normalizeMemberFieldName(column.name).includes(type))
        );
        const contactIndex = orderedColumns.indexOf(contact);

        if (privateFlagIndex < 0 || contactIndex < 0 || privateFlagIndex === contactIndex + 1) {
          continue;
        }

        orderedColumns.splice(privateFlagIndex, 1);
        orderedColumns.splice(orderedColumns.indexOf(contact) + 1, 0, privateFlag);
      }
      return orderedColumns;
    }

    function createMemberPrivateToggle(checkbox, contactField) {
      const toggle = document.createElement("label");
      const flagIcon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      const flagPole = document.createElementNS("http://www.w3.org/2000/svg", "path");
      const flagShape = document.createElementNS("http://www.w3.org/2000/svg", "path");
      toggle.className = "private-field-toggle";
      const syncToggleState = () => {
        const isPrivate = checkbox.checked;
        const toggleLabel = `Mark ${formatFieldLabel(contactField.name)} as ${isPrivate ? "public" : "private"}`;
        toggle.classList.toggle("is-private", isPrivate);
        toggle.title = checkbox.disabled ? `${toggleLabel} (read only)` : toggleLabel;
        checkbox.setAttribute("aria-label", checkbox.disabled ? `${toggleLabel} (read only)` : toggleLabel);
      };
      if (checkbox.disabled) toggle.classList.add("is-disabled");
      flagIcon.classList.add("private-field-flag-icon");
      flagIcon.setAttribute("viewBox", "0 0 24 24");
      flagIcon.setAttribute("aria-hidden", "true");
      flagPole.setAttribute("d", "M5 3v18");
      flagShape.classList.add("private-field-flag-shape");
      flagShape.setAttribute("d", "M6 4c5-2 8 2 13 0v9c-5 2-8-2-13 0z");
      flagShape.setAttribute("fill", "none");
      for (const shape of [flagPole, flagShape]) {
        shape.setAttribute("stroke", "currentColor");
        shape.setAttribute("stroke-linecap", "round");
        shape.setAttribute("stroke-linejoin", "round");
        shape.setAttribute("stroke-width", "2");
      }
      flagIcon.append(flagPole, flagShape);
      toggle.append(checkbox, flagIcon);

      checkbox.addEventListener("change", syncToggleState);
      syncToggleState();
      return toggle;
    }

    function toggleLabelForContact(contactField, isPreferred) {
      return `Mark ${formatFieldLabel(contactField.name)} as ${isPreferred ? "not a communication preference" : "a communication preference"}`;
    }

    function createMemberCommunicationPreferenceToggle(checkbox, contactField) {
      const toggle = document.createElement("label");
      const starIcon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      const starShape = document.createElementNS("http://www.w3.org/2000/svg", "path");
      toggle.className = "private-field-toggle communication-preference-toggle";
      toggle.title = toggleLabelForContact(contactField, checkbox.checked);
      toggle.setAttribute("aria-label", toggle.title);
      if (checkbox.disabled) toggle.classList.add("is-disabled");

      starIcon.classList.add("private-field-flag-icon");
      starIcon.setAttribute("viewBox", "0 0 24 24");
      starIcon.setAttribute("aria-hidden", "true");
      starShape.classList.add("communication-preference-star");
      starShape.setAttribute("d", "m12 2.8 2.85 5.78 6.38.93-4.62 4.5 1.09 6.35L12 17.36l-5.7 3 1.09-6.35-4.62-4.5 6.38-.93L12 2.8Z");
      starShape.setAttribute("fill", "none");
      starShape.setAttribute("stroke", "currentColor");
      starShape.setAttribute("stroke-linecap", "round");
      starShape.setAttribute("stroke-linejoin", "round");
      starShape.setAttribute("stroke-width", "1.8");
      starIcon.append(starShape);
      toggle.append(checkbox, starIcon);

      const syncToggleState = () => {
        const isPreferred = checkbox.checked;
        const label = toggleLabelForContact(contactField, isPreferred);
        toggle.classList.toggle("is-preferred", isPreferred);
        toggle.title = checkbox.disabled ? `${label} (read only)` : label;
        toggle.setAttribute("aria-label", toggle.title);
        checkbox.setAttribute("aria-label", toggle.title);
      };
      checkbox.addEventListener("change", syncToggleState);
      syncToggleState();
      return toggle;
    }

    function getContactActions(inputWrap) {
      let actions = inputWrap.querySelector(".contact-field-actions");
      if (!actions) {
        actions = document.createElement("div");
        actions.className = "contact-field-actions";
        inputWrap.append(actions);
      }
      return actions;
    }

    function embedMemberPrivateFlags(fieldsContainer, columns) {
      const fields = [...fieldsContainer.querySelectorAll("input[name], select[name], textarea[name]")];
      for (const column of columns.filter(({ name }) => isMemberPrivateFlagField(name))) {
        const type = getMemberPrivateFlagType(column.name);
        const normalizedFlagName = normalizeMemberFieldName(column.name);
        const contactName = normalizedFlagName
          .replace(/private(?:flag)?$/, "")
          .replace(new RegExp(`^is(?=${type})`), "");
        const matchingContact = fields.find((field) =>
          normalizeMemberFieldName(field.name) === contactName &&
          (type === "phone" ? field.type === "tel" : type === "email" ? field.type === "email" : true)
        );
        const contactField = matchingContact || fields.find((field) =>
          field.type !== "checkbox" &&
          !isMemberPrivateFlagField(field.name) &&
          (type === "address"
            ? isMemberAddressField(field.name)
            : field.type === type)
        );
        const checkbox = fields.find((field) => field.name === column.name && field.type === "checkbox");
        if (!contactField || !checkbox) continue;

        const contactWrapper = contactField.closest(".member-form-field, .detail-field");
        const checkboxWrapper = checkbox.closest(".member-form-field, .detail-field");
        if (!contactWrapper || !checkboxWrapper) continue;

        const inputWrap = document.createElement("div");
        inputWrap.className = "private-field-input-wrap";
        contactField.before(inputWrap);
        inputWrap.append(contactField);
        getContactActions(inputWrap).append(createMemberPrivateToggle(checkbox, contactField));
        checkboxWrapper.remove();
      }
    }

    function embedMemberCommunicationPreferences(fieldsContainer, columns) {
      const fields = [...fieldsContainer.querySelectorAll("input[name], select[name], textarea[name]")];
      for (const column of columns.filter(({ name }) => isMemberCommunicationPreferenceField(name))) {
        const type = getMemberCommunicationPreferenceType(column.name);
        const contactField = fields.find((field) => {
          if (field.type === "checkbox" || isMemberPrivateFlagField(field.name) ||
              isMemberCommunicationPreferenceField(field.name)) return false;
          const normalizedName = normalizeMemberFieldName(field.name);
          if (type === "email") return field.type === "email";
          return field.type === "tel" &&
            (type === "cell"
              ? /cell|mobile/.test(normalizedName)
              : /home/.test(normalizedName));
        });
        const checkbox = fields.find((field) =>
          field.name === column.name && field.type === "checkbox"
        );
        if (!contactField || !checkbox) continue;

        const checkboxWrapper = checkbox.closest(".member-form-field, .detail-field");
        if (!checkboxWrapper) continue;
        let inputWrap = contactField.closest(".private-field-input-wrap");
        if (!inputWrap) {
          inputWrap = document.createElement("div");
          inputWrap.className = "private-field-input-wrap";
          contactField.before(inputWrap);
          inputWrap.append(contactField);
        }
        getContactActions(inputWrap).append(
          createMemberCommunicationPreferenceToggle(checkbox, contactField)
        );
        checkboxWrapper.remove();
      }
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
      const isPrivateFlag = isMemberPrivateFlagField(fieldName);
      const isCommunicationPreference = isMemberCommunicationPreferenceField(fieldName);
      const isCheckboxFlag = isPrivateFlag || isCommunicationPreference;
      const field = isCheckboxFlag
        ? document.createElement("input")
        : isEnum
          ? document.createElement("select")
          : isLongText
            ? document.createElement("textarea")
            : document.createElement("input");
      const fieldId = `member-detail-${fieldName}`;

      wrapper.className = "detail-field";
      addMemberNameLayoutClasses(wrapper, fieldName);
      if ((isLongText || databaseType.includes("text")) && !isMemberNameField(fieldName)) {
        wrapper.classList.add("is-wide");
      }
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
      const isRequired = (
        (
          column.required &&
          !isPhoneNumberField(fieldName) &&
          !isMemberCellPhoneField(fieldName) &&
          !isOptionalPersonalDateField(fieldName)
        ) ||
        isRequiredMemberContactField(fieldName)
      ) && !isCheckboxFlag;
      if (isRequired) {
        label.append(" ");
        const marker = document.createElement("span");
        marker.className = "required-marker";
        marker.textContent = "*";
        label.append(marker);
      }

      if (isCheckboxFlag) {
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
        field.type = isCheckboxFlag ? "checkbox" : inputType;
      }
      if (field instanceof HTMLInputElement && field.type === "date") {
        field.lang = "en-US";
      }

      if (value !== null && value !== undefined) {
        const stringValue = String(value);
        if (isCheckboxFlag) {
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
      setEmailValidationMessage(field);
      if (isRequired) {
        field.required = true;
      }
      if (
        (isBirthDateField(fieldName) || isMarriageDateField(fieldName)) &&
        field instanceof HTMLInputElement &&
        field.type === "date"
      ) {
        limitMemberDateToToday(field, isMarriageDateField(fieldName) ? "Marriage" : "Birth");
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
      if (isDeathDateField(fieldName)) {
        wrapper.append(label, createDeathDateInputWithLock(field, column.editable !== false));
        return wrapper;
      }
      wrapper.append(
        label,
        isDateInputField(field)
          ? createDateInputWithHint(field)
          : field
      );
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
      const isPrivateFlag = isMemberPrivateFlagField(fieldName);
      const isCommunicationPreference = isMemberCommunicationPreferenceField(fieldName);
      const isCheckboxFlag = isPrivateFlag || isCommunicationPreference;

      if (isCheckboxFlag) {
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
      const isRequired = (
        !isCheckboxFlag &&
        (
          (
            column.required &&
            !isPhoneNumberField(fieldName) &&
            !isMemberMembershipDateField(fieldName) &&
            !isMemberCellPhoneField(fieldName) &&
            !isOptionalPersonalDateField(fieldName)
          ) ||
          isMemberFirstOrLastNameField(fieldName) ||
          isRequiredMemberContactField(fieldName)
        )
      );
      if (isRequired) {
        label.append(" ");
        const marker = document.createElement("span");
        marker.className = "required-marker";
        marker.textContent = "*";
        label.append(marker);
        field.required = !isStatusField && !isCheckboxFlag;
      }

      field.id = fieldId;
      field.name = fieldName;
      field.dataset.nullable = String(column.nullable);
      if (field instanceof HTMLInputElement && field.type === "date") {
        field.lang = "en-US";
      }
      if (
        (isBirthDateField(fieldName) || isMarriageDateField(fieldName)) &&
        field instanceof HTMLInputElement &&
        field.type === "date"
      ) {
        limitMemberDateToToday(field, isMarriageDateField(fieldName) ? "Marriage" : "Birth");
      }
      if (isMarriageDatePartField(fieldName) && field instanceof HTMLInputElement && field.type === "number") {
        field.min = "0";
      }
      if (!isStatusField && !isRelationshipStatusField && column.default !== null && !/^(current_timestamp|current_date|current_time)/i.test(String(column.default))) {
        if (isCheckboxFlag) {
          field.checked = isCheckedValue(column.default);
        } else {
          field.value = String(column.default);
        }
      }
      if (!isStatusField && !isRelationshipStatusField && column.default !== null && /^(current_timestamp|current_date|current_time)/i.test(String(column.default))) {
        field.placeholder = "Database default";
      }
      setEmailValidationMessage(field);
      if (lowerName.includes("phone") && !isPrivateFlag && field instanceof HTMLInputElement) {
        field.value = formatPhoneNumber(field.value);
        attachPhoneNumberFormatting(field);
      }
      wrapper.className = "member-form-field";
      addMemberNameLayoutClasses(wrapper, fieldName);
      if (isDeathDateField(fieldName)) {
        wrapper.append(label, createDeathDateInputWithLock(field));
        return wrapper;
      }
      wrapper.append(
        label,
        isDateInputField(field)
          ? createDateInputWithHint(field)
          : field
      );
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
      input.accept = ".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp";
      input.dataset.photoUpload = "true";

      const hint = document.createElement("p");
      hint.className = "member-photo-upload-hint";
      hint.textContent = "Accepted formats: JPG/JPEG, PNG, GIF, or WebP. Maximum file size: 5 MB.";
      wrapper.append(label, input, hint);
      return wrapper;
    }

    function getPhotoUploadError(file) {
      if (file.size > 5 * 1024 * 1024) {
        return "Photos must be 5 MB or smaller.";
      }
      const allowedTypes = ["image/jpeg", "image/png", "image/gif", "image/webp"];
      const allowedExtensions = [".jpg", ".jpeg", ".png", ".gif", ".webp"];
      const extension = file.name.slice(file.name.lastIndexOf(".")).toLowerCase();
      if (
        file.type
          ? !allowedTypes.includes(file.type)
          : !allowedExtensions.includes(extension)
      ) {
        return "Choose a JPG/JPEG, PNG, GIF, or WebP image.";
      }
      return "";
    }

    function renderCreateMemberFields() {
      const insertableColumns = memberColumns.filter((column) => {
        const normalizedName = column.name.toLowerCase().replace(/[_\-\s]/g, "");
        return column.insertable &&
          !column.auto_fill &&
          !isMemberCreationUserField(column.name) &&
          !isFamilyNameField(column.name) &&
          column.name.toLowerCase() !== "photo" &&
          !["spousename", "committeemembership"].includes(normalizedName);
      });
      const orderedColumns = prioritizeMemberDateColumns(placeMemberPrivateFlagsAfterContact(insertableColumns
        .map((column, index) => ({
          column,
          index,
          order: memberNameFieldOrder.get(normalizeMemberFieldName(column.name))
        }))
        .sort((left, right) =>
          (left.order ?? Number.MAX_SAFE_INTEGER) - (right.order ?? Number.MAX_SAFE_INTEGER)
          || left.index - right.index
        )
        .map(({ column }) => column)), true, true);
      const nameColumns = orderedColumns.filter((column) =>
        memberNameFieldOrder.has(normalizeMemberFieldName(column.name))
      );
      const otherColumns = orderedColumns.filter((column) =>
        !memberNameFieldOrder.has(normalizeMemberFieldName(column.name))
      );
      const nameFieldsGroup = document.createElement("div");
      nameFieldsGroup.className = "new-member-name-fields";
      nameFieldsGroup.replaceChildren(...nameColumns.map(createMemberField));
      newMemberFields.replaceChildren(
        ...(nameColumns.length > 0 ? [nameFieldsGroup] : []),
        ...otherColumns.map(createMemberField),
        ...(memberColumns.some((column) => column.name.toLowerCase() === "photo")
          ? [createPhotoUploadField("photo", "new-member", "Member Photo")]
          : [])
      );
      addDatePartFields(newMemberFields, orderedColumns);
      embedMemberPrivateFlags(newMemberFields, orderedColumns);
      embedMemberCommunicationPreferences(newMemberFields, orderedColumns);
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
      delete memberNameDialogStatus.dataset.caution;
      memberNameFields.replaceChildren(
        ...getMemberNameColumns().filter((column) => !isFamilyNameField(column.name)).map((column) =>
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
      delete memberDetailsStatus.dataset.caution;
      delete memberDetailsStatus.dataset.success;
      editMemberNameFromDetailsButton.setAttribute("aria-label", `Edit name for ${member.name || "unnamed member"}`);
      memberDetailsTitle.textContent = member.name || "Member Details";
      displayMemberPhoto(member.PHOTO);
      memberPhotoUpload.replaceChildren(
        ...(!isLightUser && memberColumns.some((column) => column.name.toLowerCase() === "photo")
          ? [createPhotoUploadField("photo", "member-details", "Update Member Photo")]
          : [])
      );
      const detailSourceColumns = memberColumns.filter((column) =>
        column.name.toLowerCase() !== "photo" &&
        !isMemberModificationTimestampField(column.name, column.type) &&
        !column.auto_fill &&
        !isFamilyNameField(column.name) &&
        !isMemberCreationUserField(column.name) &&
        !getMemberNameColumns().includes(column)
      );
      const creationUserColumns = memberColumns.filter((column) =>
        isMemberCreationUserField(column.name)
      );
      const orderedDetailColumns = prioritizeMemberDateColumns(
        placeMemberPrivateFlagsAfterContact(detailSourceColumns),
        false,
        true
      );
      const emailColumn = orderedDetailColumns.find((column) =>
        isRequiredMemberEmailField(column.name)
      );
      const statusColumn = orderedDetailColumns.find((column) =>
        isMemberStatusField(column.name)
      );
      if (emailColumn && statusColumn) {
        const reorderedDetailColumns = orderedDetailColumns.filter((column) =>
          column !== statusColumn
        );
        const emailIndex = reorderedDetailColumns.indexOf(emailColumn);
        reorderedDetailColumns.splice(emailIndex + 1, 0, statusColumn);
        orderedDetailColumns.splice(0, orderedDetailColumns.length, ...reorderedDetailColumns);
      }
      const detailColumns = orderedDetailColumns.concat(creationUserColumns);
      const detailFields = detailColumns.map((column) =>
        createDetailField(column, member[column.name])
      ).filter((field) => field !== null);

      memberDetailsFields.replaceChildren(...detailFields);
      addDatePartFields(memberDetailsFields, detailColumns);
      embedMemberPrivateFlags(memberDetailsFields, detailColumns);
      embedMemberCommunicationPreferences(memberDetailsFields, detailColumns);
      embedMemberModificationTimestamps(memberDetailsFields, member);
      renderMemberRecordTimestamps(member);
      if (isLightUser) {
        memberDetailsFields.querySelectorAll("input, select, textarea").forEach((field) => {
          field.disabled = true;
        });
        editMemberNameFromDetailsButton.hidden = true;
        saveMemberDetailsButton.hidden = true;
        deleteMemberButton.hidden = true;
      } else {
        watchDeathDateStatus(memberDetailsFields);
      }

      const canSave = Boolean(memberPrimaryKey && memberPrimaryKey in member);
      saveMemberDetailsButton.disabled = !canSave;
      deleteMemberButton.disabled = !canSave;
      deleteMemberButton.hidden = !canDeleteMembers;
      if (!canSave) {
        memberDetailsStatus.textContent = "Member updates are unavailable because the MEMBER table has no primary key.";
      }
      showMemberDetailsDialog();
    }

    editMemberNameFromDetailsButton.addEventListener("click", () => {
      if (selectedMember) openMemberNameEditor(selectedMember);
    });

    document.querySelector("#close-member-name-dialog").addEventListener("click", () => memberNameDialog.close());
    document.querySelector("#cancel-member-name").addEventListener("click", () => memberNameDialog.close());

    memberNameForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (isLightUser) return;
      if (!selectedMember || !memberPrimaryKey) return;

      memberNameDialogStatus.textContent = "";
      delete memberNameDialogStatus.dataset.caution;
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
          setMemberSaveError(memberNameDialogStatus, result, "Unable to save the member name.");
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
      if (isLightUser) return;
      if (!selectedMember || !memberPrimaryKey) return;

      memberDetailsStatus.textContent = "";
      delete memberDetailsStatus.dataset.caution;
      delete memberDetailsStatus.dataset.success;
      if (!memberDetailsForm.reportValidity()) return;
      saveMemberDetailsButton.disabled = true;

      const updates = {};
      for (const field of memberDetailsFields.querySelectorAll("input[name]:not([readonly]):not([type='file']), select[name], textarea[name]:not([readonly])")) {
        if (!field.name.trim()) continue;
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
        if (photoInput?.files?.[0] && getPhotoUploadError(photoInput.files[0])) {
          memberDetailsStatus.textContent = getPhotoUploadError(photoInput.files[0]);
          saveMemberDetailsButton.disabled = false;
          return;
        }
        if (photoInput && photoInput.files && photoInput.files.length > 0) {
          formData.append("photo", photoInput.files[0]);
        }
        formData.append("primary_key", memberPrimaryKey);
        formData.append("primary_value", String(selectedMember[memberPrimaryKey]));
        formData.append("fields", JSON.stringify(
          Object.entries(updates).map(([field, value]) => ({ field, value }))
        ));

        const response = await fetch("update-member.php", {
          method: "POST",
          headers: {
            Accept: "application/json"
          },
          body: formData
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          setMemberSaveError(memberDetailsStatus, result, "Unable to save member details.");
          return;
        }

        Object.assign(selectedMember, updates);
        if (typeof result.photo === "string") {
          selectedMember.PHOTO = result.photo;
          displayMemberPhoto(result.photo);
        }
        if (result.modification_dates && typeof result.modification_dates === "object") {
          Object.assign(selectedMember, result.modification_dates);
          for (const [fieldName, timestampValue] of Object.entries(result.modification_dates)) {
            const timestamp = [...memberDetailsFields.querySelectorAll("[data-modification-date-field]")]
              .find((element) => element.dataset.modificationDateField === fieldName);
            if (timestamp) {
              const formattedTimestamp = formatMemberModificationTimestamp(timestampValue);
              timestamp.textContent = formattedTimestamp ? `Last modified: ${formattedTimestamp}` : "";
            }
          }
          renderMemberRecordTimestamps(selectedMember);
        }
        selectedMember.name = getMemberDisplayName(selectedMember);
        selectedMember.membershipDate = getMemberMembershipDate(selectedMember);
        memberDetailsTitle.textContent = selectedMember.name || "Member Details";
        const updatedMemberName = getMemberFirstLastName(selectedMember);
        memberDetailsStatus.textContent = "";
        delete memberDetailsStatus.dataset.caution;
        delete memberDetailsStatus.dataset.success;
        renderMembers();
        closeMemberDetailsDialog();
        showMemberUpdateToast(updatedMemberName);
      } catch (error) {
        memberDetailsStatus.textContent = "Unable to reach the member service. Check that this page is hosted with PHP.";
        console.error("Could not save member details:", error);
      } finally {
        saveMemberDetailsButton.disabled = !memberPrimaryKey;
      }
    });

    deleteMemberButton.addEventListener("click", async () => {
      if (!canDeleteMembers) return;
      if (!selectedMember || !memberPrimaryKey || !(memberPrimaryKey in selectedMember)) return;
      const memberName = selectedMember.name || "this member";
      if (!window.confirm(`Are you sure you want to permanently delete ${memberName}? This action cannot be undone.`)) {
        return;
      }

      memberDetailsStatus.textContent = "";
      delete memberDetailsStatus.dataset.caution;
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

        closeMemberDetailsDialog();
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
      if (isLightUser) return;
      const allowDuplicate = allowDuplicateMemberCreation;
      allowDuplicateMemberCreation = false;
      memberDialogStatus.textContent = "";
      delete memberDialogStatus.dataset.caution;
      const missingFields = [...newMemberFields.querySelectorAll("[required]")]
        .filter((field) => !field.value.trim())
        .map((field) => {
          const label = [...newMemberFields.querySelectorAll("label")]
            .find((candidate) => candidate.htmlFor === field.id);
          return label?.textContent.replace(/\s*\*$/, "").trim() || formatFieldLabel(field.name);
        });
      if (missingFields.length > 0) {
        memberDialogStatus.textContent = `Complete these required member fields: ${missingFields.join(", ")}.`;
        return;
      }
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
          if (
            value === "" &&
            column &&
            column.default !== null &&
            !isOptionalPersonalDateField(field.name)
          ) continue;
          fields[field.name] = value === "" && field.dataset.nullable === "true"
            ? null
            : value;
        }

        const formData = new FormData();
        const photoInput = newMemberFields.querySelector("input[type='file']");
        if (photoInput?.files?.[0] && getPhotoUploadError(photoInput.files[0])) {
          memberDialogStatus.textContent = getPhotoUploadError(photoInput.files[0]);
          saveMemberButton.disabled = false;
          return;
        }
        if (photoInput && photoInput.files && photoInput.files.length > 0) {
          formData.append("photo", photoInput.files[0]);
        }
        if (allowDuplicate) {
          formData.append("allow_duplicate", "1");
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
          if (result.code === "duplicate_member") {
            duplicateMemberCopy.textContent = result.message;
            if (result.member_id !== null && result.member_id !== undefined) {
              const profileUrl = new URL("members-page.php", window.location.href);
              profileUrl.searchParams.set("member_id", String(result.member_id));
              duplicateMemberProfileLink.href = profileUrl.toString();
              duplicateMemberProfileLink.hidden = false;
            } else {
              duplicateMemberProfileLink.removeAttribute("href");
              duplicateMemberProfileLink.hidden = true;
            }
            duplicateMemberDialog.showModal();
            return;
          }
          setMemberSaveError(memberDialogStatus, result, "Unable to create the member.");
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

    document.querySelector("#close-duplicate-member-dialog").addEventListener("click", () => {
      duplicateMemberDialog.close();
    });
    document.querySelector("#dismiss-duplicate-member-dialog").addEventListener("click", () => {
      duplicateMemberDialog.close();
    });
    createDuplicateMemberAnywayButton.addEventListener("click", () => {
      duplicateMemberDialog.close();
      allowDuplicateMemberCreation = true;
      memberForm.requestSubmit();
    });

    async function loadMembers(profileMemberId = null) {
      const requestId = ++memberRequestId;
      tableStatus.textContent = "Loading members...";

      try {
        const parameters = new URLSearchParams({
          page: String(memberPage),
          limit: String(memberPageSize),
          search: memberSearch.value.trim(),
          sort: memberSort.value,
          filters: JSON.stringify(getActiveMemberFilters())
        });
        if (profileMemberId !== null) {
          parameters.set("member_id", profileMemberId);
        }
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
        addMemberFilterButton.disabled = getFilterableMemberColumns().length === 0;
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
          memberSort.value = "last-name-asc";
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

    const linkedMemberId = new URLSearchParams(window.location.search).get("member_id");
    if (linkedMemberId) {
      loadMembers(linkedMemberId).then((loaded) => {
        if (loaded && memberPrimaryKey) {
          const linkedMember = members.find(
            (member) => String(member[memberPrimaryKey]) === linkedMemberId
          );
          if (linkedMember) {
            handleOpenMemberDetails(linkedMember);
          } else {
            tableStatus.textContent = "The requested member could not be found.";
          }
        }
        window.history.replaceState({}, "", window.location.pathname);
        loadMembers();
      });
    } else {
      loadMembers();
    }
  </script>
</body>
</html>
