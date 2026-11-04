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
  <title>Users | Messiah Lutheran Church</title>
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

    .permissions-link {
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

    .permissions-link:hover { color: #fff; background: var(--green-deep); }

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
        <a href="users-page.php" aria-current="page">Users</a>
        <a href="members-page.php">Members</a>
        <a href="families-page.php">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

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
        <h2 id="delete-dialog-title">Confirm User Deletion</h2>
        <p id="delete-dialog-copy"></p>
        <p class="delete-dialog-status" id="delete-dialog-status" role="status" aria-live="polite"></p>
        <div class="delete-dialog-actions">
          <button id="cancel-delete" type="button">Cancel</button>
          <button id="confirm-delete" type="submit">Delete User</button>
        </div>
      </form>
    </dialog>
    <p class="toast" id="users-toast" role="status" aria-live="polite"></p>

    <footer class="footer">Messiah Lutheran Church</footer>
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
    const deleteForm = document.querySelector("#delete-user-form");
    const deleteDialogCopy = document.querySelector("#delete-dialog-copy");
    const deleteDialogStatus = document.querySelector("#delete-dialog-status");
    const confirmDeleteButton = document.querySelector("#confirm-delete");
    let users = [];
    let churchRoles = [];
    let userToDelete = null;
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
        const permissionsLink = document.createElement("a");
        const actionButtons = document.createElement("div");
        usernameCell.textContent = user.username;
        emailCell.textContent = user.email || "";
        const churchRole = churchRoles.find((role) => String(role.id) === String(user.church_role_id));
        churchRoleCell.textContent = churchRole
          ? churchRole.label
          : user.church_role_id == null
            ? "Not assigned"
            : "Unknown role";
        if (Number(user.user_id) === currentUserId || (currentUserId === null && username && user.username === username)) {
          const currentUserNote = document.createElement("em");
          currentUserNote.textContent = " (currently logged in)";
          usernameCell.append(currentUserNote);
        }
        changePasswordLink.className = "change-password-button";
        changePasswordLink.href = `change-password-page.php?user_id=${encodeURIComponent(user.user_id)}&username=${encodeURIComponent(user.username)}`;
        changePasswordLink.textContent = "Change Password";
        permissionsLink.className = "permissions-link";
        permissionsLink.href = `edit-user-account-page.php?user_id=${encodeURIComponent(user.user_id)}`;
        permissionsLink.textContent = "Change User Permissions";
        actionButtons.className = "user-actions";
        actionButtons.append(permissionsLink, changePasswordLink);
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
      const button = event.target.closest(".delete-user-button");
      if (!button) return;

      userToDelete = {
        userId: Number(button.dataset.userId),
        username: button.dataset.username
      };
      deleteDialogCopy.textContent = `Are you sure you want to delete "${userToDelete.username}"? This action cannot be undone.`;
      deleteDialogStatus.textContent = "";
      deleteDialog.showModal();
      document.querySelector("#cancel-delete").focus();
    });

    document.querySelector("#cancel-delete").addEventListener("click", () => {
      deleteDialog.close();
      userToDelete = null;
    });

    deleteDialog.addEventListener("close", () => {
      userToDelete = null;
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
            user_id: userToDelete.userId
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
