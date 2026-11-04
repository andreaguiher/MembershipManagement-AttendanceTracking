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
  <title>Change User Permissions | Messiah Lutheran Church</title>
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

    .form-panel {
      width: min(100%, 680px);
      margin: 0 auto;
      padding: 28px 36px 36px;
      border: 1px solid #d7e0d8;
      border-radius: 4px;
      background: #fff;
      box-shadow: 0 8px 25px rgb(32 43 38 / 5%);
    }

    .form-panel h2 { margin: 0; color: var(--green-deep); font-size: 27px; }
    .target-account { margin: 8px 0 24px; color: var(--muted); font-size: 14px; }
    .field-row { margin-top: 16px; }
    .field-label { margin: 0 0 7px; color: var(--ink); font-size: 14px; font-weight: 600; }
    .field-row label {
      display: block;
      margin-bottom: 7px;
      color: var(--ink);
      font-size: 14px;
      font-weight: 600;
    }

    .field-row select,
    .field-row input[type="email"] {
      width: 100%;
      min-height: 45px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 2px;
      color: var(--ink);
      background: #fff;
      font: inherit;
    }

    .field-row select { font-size: 14px; }

    .field-row select:focus-visible,
    .field-row input[type="email"]:focus-visible {
      outline: 2px solid var(--green);
      outline-offset: 2px;
    }

    .access-option {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 14px 0;
      color: var(--ink);
      font-size: 14px;
      font-weight: 600;
    }

    .access-option input { width: 18px; height: 18px; accent-color: var(--green-deep); }
    .access-note { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.5; }

    .member-search {
      display: flex;
      gap: 8px;
    }

    .member-search input {
      min-width: 0;
      flex: 1;
      min-height: 45px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 2px;
      font: inherit;
    }

    .member-search button,
    .member-selection button,
    .member-search-results button {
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

    .member-search button:hover,
    .member-selection button:hover,
    .member-search-results button:hover { color: #fff; background: var(--green-deep); }
    .member-search button:disabled { cursor: wait; opacity: 0.7; }

    .member-search-results {
      display: grid;
      max-height: 220px;
      gap: 6px;
      margin: 8px 0 0;
      padding: 0;
      overflow-y: auto;
      list-style: none;
    }

    .member-search-results button { width: 100%; text-align: left; }
    .member-selection { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 10px; }
    .member-selection[hidden], .member-search-results:empty { display: none; }
    .member-selection-name { color: var(--green-deep); font-size: 13px; font-weight: 600; }
    .member-link-status { min-height: 18px; margin: 7px 0 0; color: var(--muted); font-size: 12px; }

    .form-status {
      min-height: 22px;
      margin: 16px 0 0;
      color: var(--green-deep);
      font-size: 13px;
    }

    .form-status[data-error="true"] { color: #a42b24; }
    .form-actions { display: flex; justify-content: flex-end; gap: 12px; margin-top: 12px; }

    .form-actions a,
    .submit-button {
      display: inline-flex;
      min-height: 44px;
      align-items: center;
      justify-content: center;
      padding: 0 16px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      font: inherit;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
    }

    .form-actions a { color: var(--green-deep); background: #fff; }
    .submit-button { color: #fff; background: var(--green-deep); }
    .submit-button:hover { background: var(--green); }
    .submit-button:disabled { cursor: wait; opacity: 0.7; }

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
      .form-panel { padding: 22px 17px 28px; }
      .form-panel h2 { font-size: 23px; }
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

      <section class="form-panel">
        <h2 id="page-title">Change User Permissions</h2>
        <p class="target-account" id="target-account">Loading selected account...</p>
        <form id="permissions-form">
          <div class="field-row">
            <label for="user-email">Email</label>
            <input id="user-email" name="email" type="email" autocomplete="email" maxlength="254" required disabled>
          </div>
          <div class="field-row">
            <label for="church-role">Church Role</label>
            <select id="church-role" name="church_role_id" required disabled>
              <option value="" selected disabled>Loading church roles...</option>
            </select>
          </div>
          <div class="field-row">
            <p class="field-label">System Access</p>
            <label class="access-option" for="membership-access">
              <input id="membership-access" name="membership_access" type="checkbox" disabled>
              Membership side
            </label>
            <label class="access-option" for="finance-access">
              <input id="finance-access" name="finance_access" type="checkbox" disabled>
              Finance side
            </label>
            <p class="access-note" id="membership-access-note" hidden>Membership access is required for your current session and cannot be turned off here.</p>
          </div>
          <div class="field-row">
            <label for="member-search">Member account (optional)</label>
            <div class="member-search">
              <input id="member-search" type="search" placeholder="Search by member name or email" autocomplete="off" disabled>
              <button id="clear-member-link" type="button" hidden>Unlink</button>
            </div>
            <ul class="member-search-results" id="member-search-results" role="listbox" aria-label="Available members"></ul>
            <div class="member-selection" id="member-selection" hidden>
              <span class="member-selection-name" id="member-selection-name"></span>
            </div>
            <p class="member-link-status" id="member-link-status" role="status" aria-live="polite"></p>
          </div>
          <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
          <div class="form-actions">
            <a href="users-page.php">Cancel</a>
            <button class="submit-button" id="save-account" type="submit" disabled>Save Changes</button>
          </div>
        </form>
      </section>
    </section>

    <footer class="footer">Messiah Lutheran Church</footer>
  </main>

  <script>
    const accountName = document.querySelector("#account-name");
    const signedInUsername = sessionStorage.getItem("churchUsername");
    const query = new URLSearchParams(window.location.search);
    const targetUserId = Number(query.get("user_id"));
    const targetAccount = document.querySelector("#target-account");
    const form = document.querySelector("#permissions-form");
    const userEmail = document.querySelector("#user-email");
    const churchRoleSelect = document.querySelector("#church-role");
    const membershipAccess = document.querySelector("#membership-access");
    const financeAccess = document.querySelector("#finance-access");
    const membershipAccessNote = document.querySelector("#membership-access-note");
    const memberSearch = document.querySelector("#member-search");
    const memberSearchResults = document.querySelector("#member-search-results");
    const memberSelection = document.querySelector("#member-selection");
    const memberSelectionName = document.querySelector("#member-selection-name");
    const clearMemberLinkButton = document.querySelector("#clear-member-link");
    const memberLinkStatus = document.querySelector("#member-link-status");
    const status = document.querySelector("#form-status");
    const saveButton = document.querySelector("#save-account");
    let targetUsername = "";
    let members = [];
    let memberPrimaryKey = null;
    let memberUserIdField = null;
    let memberLinkAvailable = false;
    let selectedMemberId = null;

    if (signedInUsername) {
      accountName.textContent = signedInUsername;
    }

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    function normalizeMemberField(name) {
      return name.toLowerCase().replace(/[^a-z0-9]/g, "");
    }

    function getMemberValue(member, fieldName) {
      const key = Object.keys(member).find((field) => normalizeMemberField(field) === fieldName);
      return key ? member[key] : null;
    }

    function getMemberLabel(member) {
      const firstName = String(getMemberValue(member, "firstname") ?? "").trim();
      const lastName = String(getMemberValue(member, "lastname") ?? "").trim();
      const fullName = [firstName, lastName].filter(Boolean).join(" ");
      const email = String(getMemberValue(member, "email") ?? "").trim();
      return `${fullName || "Unnamed member"}${email ? ` — ${email}` : ""}`;
    }

    function renderMemberSelection() {
      const selectedMember = members.find(
        (member) => String(member[memberPrimaryKey]) === String(selectedMemberId)
      );
      if (selectedMemberId === null) {
        memberSelection.hidden = true;
        memberSelectionName.textContent = "";
        memberSearch.value = "";
        clearMemberLinkButton.hidden = true;
        return;
      }

      const selectedMemberLabel = selectedMember
        ? getMemberLabel(selectedMember)
        : `Member ${selectedMemberId}`;
      memberSearch.value = selectedMemberLabel;
      memberSelection.hidden = false;
      memberSelectionName.textContent = `Linked member: ${selectedMemberLabel}`;
      clearMemberLinkButton.hidden = false;
    }

    function renderMemberSearchResults() {
      memberSearchResults.replaceChildren();
      if (!memberLinkAvailable) return;

      const queryText = memberSearch.value.trim().toLocaleLowerCase();
      if (queryText.length < 2) return;

      const matches = members.filter((member) => {
        const memberId = member[memberPrimaryKey];
        const linkedUserId = member[memberUserIdField];
        const isAvailable = linkedUserId === null ||
          linkedUserId === undefined ||
          String(linkedUserId).trim() === "" ||
          Number(linkedUserId) === targetUserId;
        return isAvailable &&
          String(memberId) !== String(selectedMemberId) &&
          getMemberLabel(member).toLocaleLowerCase().includes(queryText);
      }).slice(0, 20);

      for (const member of matches) {
        const item = document.createElement("li");
        const button = document.createElement("button");
        button.type = "button";
        button.role = "option";
        button.textContent = getMemberLabel(member);
        button.addEventListener("click", () => {
          selectedMemberId = member[memberPrimaryKey];
          memberSearch.value = "";
          memberSearchResults.replaceChildren();
          memberLinkStatus.textContent = "";
          renderMemberSelection();
        });
        item.append(button);
        memberSearchResults.append(item);
      }
      memberLinkStatus.textContent = matches.length === 0
        ? "No available members match that search."
        : `${matches.length} available ${matches.length === 1 ? "member" : "members"} found.`;
    }

    memberSearch.addEventListener("input", renderMemberSearchResults);
    memberSearch.addEventListener("focus", () => {
      if (selectedMemberId !== null) memberSearch.select();
    });
    clearMemberLinkButton.addEventListener("click", () => {
      selectedMemberId = null;
      memberSearch.value = "";
      memberSearchResults.replaceChildren();
      memberLinkStatus.textContent = "This user will not be linked to a member.";
      renderMemberSelection();
    });

    async function loadAccount() {
      if (!Number.isSafeInteger(targetUserId) || targetUserId < 1) {
        targetAccount.textContent = "No valid user was selected.";
        status.textContent = "Return to the users list and select an account.";
        status.dataset.error = "true";
        return;
      }

      try {
        const [usersResponse, rolesResponse] = await Promise.all([
          fetch("users.php", { headers: { Accept: "application/json" } }),
          fetch("church-role-options.php", { headers: { Accept: "application/json" } })
        ]);
        const [usersResult, rolesResult] = await Promise.all([
          usersResponse.json(),
          rolesResponse.json()
        ]);

        if (!usersResponse.ok || !usersResult.success || !Array.isArray(usersResult.users)) {
          throw new Error(usersResult.message || "Unable to load user accounts.");
        }
        if (!rolesResponse.ok || !rolesResult.success || !Array.isArray(rolesResult.roles)) {
          throw new Error(rolesResult.message || "Unable to load church roles.");
        }
        const user = usersResult.users.find((item) => Number(item.user_id) === targetUserId);
        if (!user) {
          targetAccount.textContent = "The selected user could not be found.";
          status.textContent = "Return to the users list and select another account.";
          status.dataset.error = "true";
          return;
        }
        if (rolesResult.roles.length === 0) {
          throw new Error("No church roles are available. Add a church role before editing this account.");
        }

        targetUsername = user.username;
        const editingCurrentUser = Number(usersResult.current_user_id) === targetUserId;
        userEmail.value = user.email || "";
        userEmail.disabled = false;
        targetAccount.textContent = user.email
          ? `${user.username} | ${user.email}`
          : user.username;
        churchRoleSelect.replaceChildren(new Option("Select a role", "", true, true));
        churchRoleSelect.options[0].disabled = true;
        for (const role of rolesResult.roles) {
          churchRoleSelect.add(new Option(role.label, String(role.id)));
        }
        churchRoleSelect.value = user.church_role_id == null ? "" : String(user.church_role_id);
        churchRoleSelect.disabled = false;
        membershipAccess.checked = editingCurrentUser || Boolean(user.membership_access);
        membershipAccess.disabled = editingCurrentUser;
        membershipAccessNote.hidden = !editingCurrentUser;
        financeAccess.checked = Boolean(user.finance_access);
        financeAccess.disabled = false;

        try {
          const membersResponse = await fetch("members.php", { headers: { Accept: "application/json" } });
          const membersResult = await membersResponse.json();
          if (!membersResponse.ok || !membersResult.success || !Array.isArray(membersResult.members)) {
            throw new Error(membersResult.message || "Unable to load member records.");
          }

          members = membersResult.members;
          memberPrimaryKey = membersResult.primary_key;
          memberUserIdField = membersResult.member_user_id_field;
          memberLinkAvailable = Boolean(memberPrimaryKey && memberUserIdField);
          if (memberLinkAvailable) {
            const linkedMember = members.find(
              (member) => Number(member[memberUserIdField]) === targetUserId
            );
            selectedMemberId = linkedMember ? linkedMember[memberPrimaryKey] : null;
            memberSearch.disabled = false;
            memberLinkStatus.textContent = "Linking a member is optional.";
            renderMemberSelection();
          } else {
            memberLinkStatus.textContent = "Member account linking is not set up yet. Apply the migrations/add-member-user-link.sql database migration.";
          }
        } catch (error) {
          memberLinkStatus.textContent = error.message || "Unable to load member records. Permissions can still be changed.";
          console.error("Could not load member records for account linking:", error);
        }
        saveButton.disabled = false;
      } catch (error) {
        targetAccount.textContent = "Unable to load the selected account.";
        status.textContent = error.message || "Unable to load this account. Please try again later.";
        status.dataset.error = "true";
        console.error("Could not load user account:", error);
      }
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      status.textContent = "";
      delete status.dataset.error;
      saveButton.disabled = true;

      try {
        const response = await fetch("update-user-permissions.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify({
            user_id: targetUserId,
            email: userEmail.value.trim(),
            church_role_id: Number(churchRoleSelect.value),
            membership_access: membershipAccess.checked,
            finance_access: financeAccess.checked,
            ...(memberLinkAvailable ? { member_id: selectedMemberId } : {})
          })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          status.textContent = result.message || "Unable to update user permissions.";
          status.dataset.error = "true";
          return;
        }

        sessionStorage.setItem("userManagementToast", `User account updated for ${targetUsername}.`);
        window.location.replace("./users-page.php");
      } catch (error) {
        status.textContent = "Unable to reach the user service. Check that this page is hosted with PHP.";
        status.dataset.error = "true";
        console.error("Could not update user permissions:", error);
      } finally {
        saveButton.disabled = false;
      }
    });

    loadAccount();
  </script>
</body>
</html>
