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
  <title>Users | Messiah Lutheran Church</title>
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

    .brand {
      display: flex;
      min-width: 0;
      align-items: center;
      gap: 13px;
      color: #fff;
      text-decoration: none;
    }

    .brand-mark {
      display: block;
      width: 48px;
      height: 48px;
      flex: 0 0 auto;
      border-radius: 50%;
      background: #fff;
      object-fit: contain;
    }

    .brand-title { margin: 0; font-size: 19px; font-weight: 700; line-height: 1.3; }
    .brand-subtitle { margin: 2px 0 0; color: rgb(255 255 255 / 76%); font-size: 13px; }

    .account {
      display: flex;
      align-items: center;
      gap: 15px;
      color: rgb(255 255 255 / 76%);
      font-size: 13px;
      white-space: nowrap;
    }

    .account-name { color: #fff; font-weight: 600; }

    .sign-out {
      padding: 8px 13px;
      border: 1px solid rgb(255 255 255 / 76%);
      border-radius: 4px;
      color: #fff;
      font-weight: 600;
      text-decoration: none;
    }

    .content {
      width: min(100%, 1060px);
      flex: 1;
      margin: 0 auto;
      padding: 0 24px 32px;
    }

    .section-nav {
      display: flex;
      justify-content: center;
      gap: 0;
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

    .users-panel {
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
      margin-bottom: 22px;
    }

    .panel-heading h2 {
      margin: 0;
      color: var(--green-deep);
      font-size: 27px;
    }

    .create-button {
      display: inline-flex;
      min-height: 42px;
      align-items: center;
      justify-content: center;
      padding: 0 16px;
      border-radius: 3px;
      color: #fff;
      background: var(--green-deep);
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
    }

    .create-button:hover { background: var(--green); }

    .change-password-button {
      display: inline-flex;
      min-height: 36px;
      align-items: center;
      justify-content: center;
      padding: 0 12px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      white-space: nowrap;
    }

    .change-password-button:hover { color: #fff; background: var(--green-deep); }

    .access-button {
      min-height: 36px;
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

    .access-button:hover { color: #fff; background: var(--green-deep); }
    .access-button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .user-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .delete-user-button {
      min-height: 36px;
      padding: 0 12px;
      border: 1px solid #a42b24;
      border-radius: 3px;
      color: #a42b24;
      background: #fff;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      white-space: nowrap;
      cursor: pointer;
    }

    .delete-user-button:hover { color: #fff; background: #a42b24; }

    .delete-dialog {
      width: min(calc(100% - 32px), 440px);
      padding: 24px;
      border: 1px solid #d7e0d8;
      border-radius: 5px;
      color: var(--ink);
      background: #fff;
      box-shadow: 0 12px 36px rgb(32 43 38 / 20%);
    }

    .delete-dialog::backdrop { background: rgb(15 31 26 / 55%); }
    .delete-dialog h2 { margin: 0; color: var(--green-deep); font-size: 22px; }
    .delete-dialog p { line-height: 1.5; }
    .delete-dialog label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; }

    .delete-dialog input {
      width: 100%;
      min-height: 44px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      font: inherit;
    }

    .delete-dialog input:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .delete-dialog-status { min-height: 20px; color: #a42b24; font-size: 13px; }
    .delete-dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }

    .delete-dialog-actions button {
      min-height: 40px;
      padding: 0 13px;
      border: 1px solid #a42b24;
      border-radius: 3px;
      color: #fff;
      background: #a42b24;
      font: inherit;
      font-weight: 600;
      cursor: pointer;
    }

    .delete-dialog-actions button[type="button"] { border-color: #cbd4cd; color: var(--ink); background: #fff; }
    .delete-dialog-actions button:disabled { cursor: wait; opacity: 0.7; }

    .delete-confirmation {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin: 0 0 18px;
      padding: 14px 16px;
      border: 1px solid #d89a43;
      border-radius: 4px;
      color: #513710;
      background: #fff6e6;
    }

    .delete-confirmation[hidden] { display: none; }
    .delete-confirmation p { margin: 0; font-size: 14px; line-height: 1.5; }
    .delete-confirmation-actions { display: flex; flex: 0 0 auto; gap: 8px; }
    .delete-confirmation-actions button {
      min-height: 36px;
      padding: 0 12px;
      border: 1px solid #a42b24;
      border-radius: 3px;
      color: #fff;
      background: #a42b24;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }
    .delete-confirmation-actions button[type="button"] { border-color: #cbd4cd; color: var(--ink); background: #fff; }

    .access-dialog {
      width: min(calc(100% - 32px), 440px);
      padding: 24px;
      border: 1px solid #d7e0d8;
      border-radius: 5px;
      color: var(--ink);
      background: #fff;
      box-shadow: 0 12px 36px rgb(32 43 38 / 20%);
    }

    .access-dialog::backdrop { background: rgb(15 31 26 / 55%); }
    .access-dialog h2 { margin: 0; color: var(--green-deep); font-size: 22px; }
    .access-dialog-copy { margin: 8px 0 18px; color: var(--muted); font-size: 14px; }

    .access-option {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 14px 0;
      font-size: 14px;
      font-weight: 600;
    }

    .access-option input { width: 18px; height: 18px; accent-color: var(--green-deep); }
    .access-dialog-status { min-height: 20px; color: #a42b24; font-size: 13px; }
    .access-dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }

    .access-dialog-actions button {
      min-height: 40px;
      padding: 0 13px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: #fff;
      background: var(--green-deep);
      font: inherit;
      font-weight: 600;
      cursor: pointer;
    }

    .access-dialog-actions button[type="button"] { color: var(--green-deep); background: #fff; }
    .access-dialog-actions button:disabled { cursor: wait; opacity: 0.7; }

    .toast {
      position: fixed;
      z-index: 10;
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

    .toast.is-visible { opacity: 1; transform: translateY(0); }

    .toolbar {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(170px, 220px);
      gap: 12px;
      margin-bottom: 20px;
    }

    .toolbar input,
    .toolbar select {
      width: 100%;
      min-height: 44px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }

    .toolbar input:focus-visible,
    .toolbar select:focus-visible {
      outline: 2px solid var(--green);
      outline-offset: 2px;
    }

    .table-wrap { overflow-x: auto; }

    .users-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
    }

    .users-table th,
    .users-table td {
      padding: 12px 14px;
      border: 1px solid #d7e0d8;
      font-size: 14px;
    }

    .users-table th {
      color: var(--green-deep);
      background: #eef3ef;
      font-weight: 700;
    }

    .users-table tbody tr:nth-child(even) { background: #fafbf9; }

    .user-role-value { font-size: 14px; }

    .role-select {
      display: grid;
      gap: 6px;
      margin: 18px 0;
      font-size: 14px;
      font-weight: 600;
    }

    .role-select select {
      min-height: 40px;
      padding: 0 10px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-weight: 400;
    }

    .role-select select:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .table-status {
      margin: 16px 0 0;
      color: var(--muted);
      font-size: 13px;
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

    @media (max-width: 600px) {
      .topbar { min-height: 76px; gap: 12px; padding: 10px 16px; }
      .brand { gap: 9px; }
      .brand-mark { width: 40px; height: 40px; }
      .brand-title { font-size: 14px; }
      .brand-subtitle { font-size: 11px; }
      .account { gap: 8px; font-size: 11px; }
      .account-label { display: none; }
      .sign-out { padding: 7px 9px; }
      .content { padding: 0 14px 22px; }
      .section-nav a { padding: 10px 8px; font-size: 12px; }
      .users-panel { padding: 19px 14px; }
      .delete-confirmation { align-items: stretch; flex-direction: column; }
      .delete-confirmation-actions { justify-content: flex-end; }
      .panel-heading h2 { font-size: 23px; }
      .create-button { padding: 0 10px; font-size: 12px; }
      .toolbar { grid-template-columns: 1fr; }
      .users-table th, .users-table td { padding: 10px; }
      .footer { width: calc(100% - 28px); }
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
        <a href="users-page.php" aria-current="page">Users</a>
        <?php if (can_manage_database_migrations($pdo)): ?>
          <a href="migrations/allow-null-user-member-id.php">User Migration</a>
        <?php endif; ?>
        <a href="members-page.php">Members</a>
        <a href="families-page.php">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

      <div class="delete-confirmation" id="delete-confirmation" role="region" aria-label="Confirm user deletion" hidden>
        <p id="delete-confirmation-copy" aria-live="assertive"></p>
        <div class="delete-confirmation-actions">
          <button id="cancel-delete-confirmation" type="button">Cancel</button>
          <button id="continue-delete-confirmation" type="button">Continue</button>
        </div>
      </div>

      <section class="users-panel">
        <div class="panel-heading">
          <h2 id="page-title">Users</h2>
          <a class="create-button" href="user-creation-page.php">Create New User</a>
        </div>

        <div class="toolbar">
          <input id="user-search" type="search" placeholder="Search usernames or emails" aria-label="Search usernames or emails">
          <select id="sort-users" aria-label="Sort users">
            <option value="username-asc">Username (A to Z)</option>
            <option value="username-desc">Username (Z to A)</option>
          </select>
        </div>

        <div class="table-wrap">
          <table class="users-table">
            <colgroup>
              <col style="width: 20%">
              <col style="width: 18%">
              <col style="width: 14%">
              <col style="width: 48%">
            </colgroup>
            <thead>
              <tr>
                <th scope="col">Username</th>
                <th scope="col">Email</th>
                <th scope="col">Church Role</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody id="users-list">
              <tr><td colspan="4">Loading users...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="table-status" id="table-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <dialog class="delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
      <form id="delete-user-form">
        <h2 id="delete-dialog-title">Delete User</h2>
        <p id="delete-dialog-copy"></p>
        <label for="delete-current-password">Enter this user's current password to confirm</label>
        <input id="delete-current-password" name="current-password" type="password" autocomplete="current-password" maxlength="50" required>
        <p class="delete-dialog-status" id="delete-dialog-status" role="status" aria-live="polite"></p>
        <div class="delete-dialog-actions">
          <button id="cancel-delete" type="button">Cancel</button>
          <button id="confirm-delete" type="submit">Delete User</button>
        </div>
      </form>
    </dialog>
    <dialog class="access-dialog" id="access-dialog" aria-labelledby="access-dialog-title">
      <form id="access-form">
        <h2 id="access-dialog-title">Change System Access</h2>
        <p class="access-dialog-copy" id="access-dialog-copy"></p>
        <label class="role-select" for="church-role">
          Church role
          <select id="church-role" name="church_role_id">
            <option value="">Select a role</option>
          </select>
        </label>
        <label class="access-option" for="membership-access">
          <input id="membership-access" name="membership_access" type="checkbox">
          Membership side
        </label>
        <label class="access-option" for="finance-access">
          <input id="finance-access" name="finance_access" type="checkbox">
          Finance side
        </label>
        <p class="access-dialog-status" id="access-dialog-status" role="status" aria-live="polite"></p>
        <div class="access-dialog-actions">
          <button id="cancel-access" type="button">Cancel</button>
          <button id="save-access" type="submit">Save Access</button>
        </div>
      </form>
    </dialog>
    <p class="toast" id="users-toast" role="status" aria-live="polite"></p>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script>
    const accountName = document.querySelector("#account-name");
    const username = sessionStorage.getItem("churchUsername");
    const usersList = document.querySelector("#users-list");
    const userSearch = document.querySelector("#user-search");
    const sortUsers = document.querySelector("#sort-users");
    const tableStatus = document.querySelector("#table-status");
    const toast = document.querySelector("#users-toast");
    const deleteDialog = document.querySelector("#delete-dialog");
    const deleteConfirmation = document.querySelector("#delete-confirmation");
    const deleteConfirmCopy = document.querySelector("#delete-confirmation-copy");
    const continueDeleteConfirmation = document.querySelector("#continue-delete-confirmation");
    const deleteForm = document.querySelector("#delete-user-form");
    const deleteCurrentPassword = document.querySelector("#delete-current-password");
    const deleteDialogCopy = document.querySelector("#delete-dialog-copy");
    const deleteDialogStatus = document.querySelector("#delete-dialog-status");
    const confirmDeleteButton = document.querySelector("#confirm-delete");
    const accessDialog = document.querySelector("#access-dialog");
    const accessForm = document.querySelector("#access-form");
    const accessDialogCopy = document.querySelector("#access-dialog-copy");
    const accessDialogStatus = document.querySelector("#access-dialog-status");
    const membershipAccess = document.querySelector("#membership-access");
    const financeAccess = document.querySelector("#finance-access");
    const churchRoleSelect = document.querySelector("#church-role");
    const saveAccessButton = document.querySelector("#save-access");
    let users = [];
    let churchRoles = [];
    let userToDelete = null;
    let userToEditAccess = null;
    let currentUserId = null;

    if (username) {
      accountName.textContent = username;
    }

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    const toastMessage = sessionStorage.getItem("userManagementToast");
    if (toastMessage) {
      sessionStorage.removeItem("userManagementToast");
      toast.textContent = toastMessage;
      requestAnimationFrame(() => toast.classList.add("is-visible"));
      window.setTimeout(() => toast.classList.remove("is-visible"), 4500);
    }

    function renderUsers() {
      const query = userSearch.value.trim().toLocaleLowerCase();
      const visibleUsers = users
        .filter((user) =>
          user.username.toLocaleLowerCase().includes(query) ||
          (user.email || "").toLocaleLowerCase().includes(query)
        )
        .sort((left, right) => {
          switch (sortUsers.value) {
            case "username-desc":
              return right.username.localeCompare(left.username);
            default:
              return left.username.localeCompare(right.username);
          }
        });

      usersList.replaceChildren();

      if (visibleUsers.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 4;
        cell.textContent = users.length === 0 ? "No users found." : "No users match your search.";
        row.append(cell);
        usersList.append(row);
        tableStatus.textContent = "";
        return;
      }

      const fragment = document.createDocumentFragment();
      for (const user of visibleUsers) {
        const row = document.createElement("tr");
        const usernameCell = document.createElement("td");
        const emailCell = document.createElement("td");
        const churchRoleCell = document.createElement("td");
        const actionCell = document.createElement("td");
        const changePasswordLink = document.createElement("a");
        const accessButton = document.createElement("button");
        const actionButtons = document.createElement("div");
        const churchRoleValue = document.createElement("span");
        usernameCell.textContent = user.username;
        emailCell.textContent = user.email || "";
        churchRoleValue.className = "user-role-value";
        const currentRole = churchRoles.find((role) => String(role.id) === String(user.church_role_id));
        churchRoleValue.textContent = currentRole ? currentRole.label : "No role assigned";
        churchRoleCell.append(churchRoleValue);
        if (Number(user.user_id) === currentUserId || (currentUserId === null && username && user.username === username)) {
          usernameCell.style.fontWeight = "700";
        }
        changePasswordLink.className = "change-password-button";
        changePasswordLink.href = `change-password-page.php?user_id=${encodeURIComponent(user.user_id)}&username=${encodeURIComponent(user.username)}`;
        changePasswordLink.textContent = "Change Password";
        accessButton.className = "access-button";
        accessButton.type = "button";
        accessButton.dataset.userId = user.user_id;
        accessButton.textContent = "Change System Access";
        actionButtons.className = "user-actions";
        actionButtons.append(changePasswordLink, accessButton);
        if (Number(user.user_id) !== currentUserId) {
          const deleteButton = document.createElement("button");
          deleteButton.className = "delete-user-button";
          deleteButton.type = "button";
          deleteButton.dataset.userId = user.user_id;
          deleteButton.dataset.username = user.username;
          deleteButton.textContent = "Delete User";
          actionButtons.append(deleteButton);
        }
        actionCell.append(actionButtons);
        row.append(usernameCell, emailCell, churchRoleCell, actionCell);
        fragment.append(row);
      }

      usersList.append(fragment);
      tableStatus.textContent = `${visibleUsers.length} ${visibleUsers.length === 1 ? "user" : "users"}`;
    }

    userSearch.addEventListener("input", renderUsers);
    sortUsers.addEventListener("change", renderUsers);

    usersList.addEventListener("click", (event) => {
      const accessButton = event.target.closest(".access-button");
      if (accessButton) {
        userToEditAccess = users.find((user) => Number(user.user_id) === Number(accessButton.dataset.userId));
        if (!userToEditAccess) return;
        accessDialogCopy.textContent = `Set system access for "${userToEditAccess.username}".`;
        churchRoleSelect.replaceChildren(new Option("Select a role", ""));
        for (const role of churchRoles) {
          churchRoleSelect.add(new Option(role.label, String(role.id)));
        }
        churchRoleSelect.value = userToEditAccess.church_role_id == null
          ? ""
          : String(userToEditAccess.church_role_id);
        const editingCurrentUser = Number(userToEditAccess.user_id) === currentUserId;
        membershipAccess.checked = editingCurrentUser || Boolean(userToEditAccess.membership_access);
        membershipAccess.disabled = editingCurrentUser;
        if (editingCurrentUser) {
          accessDialogCopy.textContent += " Membership access is required for your current session and cannot be turned off here.";
        }
        financeAccess.checked = Boolean(userToEditAccess.finance_access);
        accessDialogStatus.textContent = "";
        accessDialog.showModal();
        churchRoleSelect.focus();
        return;
      }

      const button = event.target.closest(".delete-user-button");
      if (!button) return;

      userToDelete = {
        userId: Number(button.dataset.userId),
        username: button.dataset.username
      };
      deleteConfirmCopy.textContent = `Delete "${userToDelete.username}"? This action cannot be undone.`;
      deleteConfirmation.hidden = false;
      document.querySelector("#cancel-delete-confirmation").focus();
    });

    document.querySelector("#cancel-delete-confirmation").addEventListener("click", () => {
      deleteConfirmation.hidden = true;
      userToDelete = null;
    });

    continueDeleteConfirmation.addEventListener("click", () => {
      if (!userToDelete) return;
      deleteConfirmation.hidden = true;
      deleteDialogCopy.textContent = `Delete "${userToDelete.username}"? This cannot be undone.`;
      deleteDialogStatus.textContent = "";
      deleteForm.reset();
      deleteDialog.showModal();
      deleteCurrentPassword.focus();
    });

    document.querySelector("#cancel-delete").addEventListener("click", () => {
      deleteDialog.close();
      userToDelete = null;
    });

    document.querySelector("#cancel-access").addEventListener("click", () => {
      accessDialog.close();
      userToEditAccess = null;
    });

    accessDialog.addEventListener("close", () => {
      userToEditAccess = null;
    });

    deleteDialog.addEventListener("close", () => {
      userToDelete = null;
    });

    accessForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!userToEditAccess) return;

      saveAccessButton.disabled = true;
      accessDialogStatus.textContent = "";
      let churchRoleUpdated = false;
      try {
        const selectedRoleId = churchRoleSelect.value;
        const currentRoleId = userToEditAccess.church_role_id == null
          ? ""
          : String(userToEditAccess.church_role_id);
        if (selectedRoleId !== currentRoleId) {
          const parsedRoleId = Number(selectedRoleId);
          if (!Number.isSafeInteger(parsedRoleId) || parsedRoleId < 1) {
            accessDialogStatus.textContent = "Select a valid church role.";
            return;
          }

          const roleResponse = await fetch("update-user-role.php", {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json" },
            body: JSON.stringify({
              user_id: Number(userToEditAccess.user_id),
              church_role_id: parsedRoleId
            })
          });
          const roleResult = await roleResponse.json();
          if (!roleResponse.ok || !roleResult.success) {
            accessDialogStatus.textContent = roleResult.message || "Unable to update the church role.";
            return;
          }
          userToEditAccess.church_role_id = roleResult.church_role_id;
          churchRoleUpdated = true;
        }

        const response = await fetch("update-user-access.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify({
            user_id: Number(userToEditAccess.user_id),
            membership_access: membershipAccess.checked,
            finance_access: financeAccess.checked
          })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          if (churchRoleUpdated) {
            renderUsers();
            accessDialogStatus.textContent = `Church role updated, but ${result.message || "system access could not be updated."}`;
          } else {
            accessDialogStatus.textContent = result.message || "Unable to update system access.";
          }
          return;
        }

        const updatedUsername = userToEditAccess.username;
        userToEditAccess.membership_access = result.membership_access;
        userToEditAccess.finance_access = result.finance_access;
        accessDialog.close();
        renderUsers();
        toast.textContent = churchRoleUpdated
          ? `Church role and system access updated for "${updatedUsername}".`
          : `System access updated for "${updatedUsername}".`;
        requestAnimationFrame(() => toast.classList.add("is-visible"));
        window.setTimeout(() => toast.classList.remove("is-visible"), 4500);
      } catch (error) {
        accessDialogStatus.textContent = "Unable to reach the user service. Check that this page is hosted with PHP.";
        console.error("Could not update user access:", error);
      } finally {
        saveAccessButton.disabled = false;
      }
    });

    deleteForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!userToDelete) return;

      confirmDeleteButton.disabled = true;
      deleteDialogStatus.textContent = "";
      try {
        const response = await fetch("delete-user.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify({
            user_id: userToDelete.userId,
            current_password: deleteCurrentPassword.value
          })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          deleteDialogStatus.textContent = result.message || "Unable to delete this user.";
          return;
        }

        const deletedUsername = result.username;
        deleteDialog.close();
        sessionStorage.setItem("userManagementToast", `User "${deletedUsername}" deleted successfully.`);
        await loadUsers();
        toast.textContent = sessionStorage.getItem("userManagementToast");
        sessionStorage.removeItem("userManagementToast");
        requestAnimationFrame(() => toast.classList.add("is-visible"));
        window.setTimeout(() => toast.classList.remove("is-visible"), 4500);
      } catch (error) {
        deleteDialogStatus.textContent = "Unable to reach the user service. Check that this page is hosted with PHP.";
        console.error("Could not delete user:", error);
      } finally {
        confirmDeleteButton.disabled = false;
      }
    });

    async function loadUsers() {
      try {
        const rolesResponse = await fetch("church-role-options.php", {
          headers: { Accept: "application/json" }
        });
        const rolesResult = await rolesResponse.json();
        if (!rolesResponse.ok || !rolesResult.success || !Array.isArray(rolesResult.roles)) {
          throw new Error(rolesResult.message || "Unable to load church roles.");
        }
        churchRoles = rolesResult.roles;

        const response = await fetch("users.php", { headers: { Accept: "application/json" } });
        const result = await response.json();

        if (!response.ok || !result.success || !Array.isArray(result.users)) {
          throw new Error(result.message || "Unable to load users.");
        }

        users = result.users;
        currentUserId = result.current_user_id !== null &&
          Number.isSafeInteger(Number(result.current_user_id)) &&
          Number(result.current_user_id) > 0
          ? Number(result.current_user_id)
          : null;
        renderUsers();
      } catch (error) {
        usersList.replaceChildren();
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 4;
        cell.textContent = "Unable to load users. Please try again later.";
        row.append(cell);
        usersList.append(row);
        tableStatus.textContent = "";
        console.error("Could not load users:", error);
      }
    }

    loadUsers();
  </script>
</body>
</html>
