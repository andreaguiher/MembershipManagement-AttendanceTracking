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
  <meta name="theme-color" content="#193e34">
  <title>User Creation | Messiah Lutheran Church</title>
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

    .brand-title {
      margin: 0;
      font-size: 19px;
      font-weight: 700;
      line-height: 1.3;
    }

    .brand-subtitle {
      margin: 2px 0 0;
      color: rgb(255 255 255 / 76%);
      font-size: 13px;
    }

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
      width: min(100%, 960px);
      flex: 1;
      margin: 0 auto;
      padding: 40px 24px 32px;
    }

    .form-panel {
      position: relative;
      min-height: 510px;
      padding: 28px 36px 38px;
      border: 1px solid #d7e0d8;
      border-radius: 4px;
      background: #fff;
      box-shadow: 0 8px 25px rgb(32 43 38 / 5%);
      animation: rise-in 450ms ease both;
    }

    .panel-heading {
      display: flex;
      min-height: 48px;
      align-items: center;
      justify-content: center;
      margin-bottom: 26px;
    }

    .panel-heading h2 {
      margin: 0;
      color: var(--green-deep);
      font-size: 27px;
      font-weight: 700;
      line-height: 1.3;
      text-align: center;
    }

    .close-link {
      position: absolute;
      top: 26px;
      right: 27px;
      display: grid;
      width: 40px;
      height: 40px;
      place-items: center;
      border-radius: 3px;
      color: var(--ink);
    }

    .close-link:hover { color: var(--green); background: #eef3ef; }
    .close-link:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .close-link svg {
      width: 24px;
      height: 24px;
      fill: none;
      stroke: currentColor;
      stroke-linecap: round;
      stroke-width: 2;
    }

    .user-form { width: min(100%, 560px); margin: 0 auto; }

    .field-row {
      display: grid;
      grid-template-columns: 112px minmax(0, 1fr);
      align-items: center;
      gap: 18px;
      margin-top: 12px;
    }

    .field-row label,
    .field-label {
      color: var(--ink);
      font-size: 14px;
      font-weight: 500;
      line-height: 1.2;
    }

    .field-row input,
    .field-row select {
      width: 100%;
      min-width: 0;
      min-height: 45px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 2px;
      outline: none;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }

    .field-row input::placeholder { color: #737e77; }

    .password-field {
      position: relative;
      min-width: 0;
    }

    .password-field input { padding-right: 76px; }

    .password-toggle {
      position: absolute;
      top: 50%;
      right: 10px;
      padding: 5px 4px;
      border: 0;
      color: var(--green-deep);
      background: transparent;
      font: inherit;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transform: translateY(-50%);
    }

    .password-toggle:hover { text-decoration: underline; }
    .password-toggle:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }

    .password-requirements {
      grid-column: 2;
      margin: -8px 0 0;
      color: var(--muted);
      font-size: 12px;
      line-height: 1.5;
    }
    .password-feedback {
      grid-column: 2;
      margin: -6px 0 0;
      color: #a42b24;
      font-size: 12px;
      line-height: 1.5;
    }
    .password-feedback:empty { display: none; }

    .field-row input:focus-visible,
    .field-row select:focus-visible {
      border-color: var(--green);
      box-shadow: 0 0 0 3px rgb(40 87 71 / 13%);
    }

    .access-options {
      grid-column: 2;
      display: grid;
      gap: 10px;
    }

    .access-option {
      display: flex;
      align-items: center;
      gap: 9px;
      color: var(--ink);
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
    }

    .access-option input {
      width: 18px;
      min-height: 18px;
      margin: 0;
      accent-color: var(--green-deep);
    }

    .member-search {
      display: flex;
      min-width: 0;
      border: 1px solid #9baa9e;
    }

    .member-search input {
      min-height: 43px;
      border: 0;
      box-shadow: none;
    }

    .search-button {
      display: grid;
      width: 44px;
      flex: 0 0 auto;
      place-items: center;
      border: 0;
      color: var(--muted);
      background: #fff;
      cursor: pointer;
    }

    .search-button:hover { color: var(--green-deep); }
    .search-button:focus-visible { outline: 2px solid var(--green); outline-offset: -3px; }

    .search-button svg {
      width: 21px;
      height: 21px;
      fill: none;
      stroke: currentColor;
      stroke-linecap: round;
      stroke-width: 1.7;
    }

    .member-search-results {
      grid-column: 2;
      display: grid;
      gap: 6px;
      margin: -5px 0 0;
      padding: 0;
      list-style: none;
    }

    .member-search-results:empty { display: none; }

    .member-search-results button {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #d7e0d8;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 13px;
      text-align: left;
      cursor: pointer;
    }

    .member-search-results button:hover,
    .member-search-results button:focus-visible {
      border-color: var(--green);
      background: #eef3ef;
    }

    .member-selection {
      grid-column: 2;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      color: var(--green-deep);
      font-size: 13px;
      font-weight: 600;
    }

    .member-selection[hidden] { display: none; }

    .member-selection button {
      min-height: 34px;
      padding: 0 10px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--green-deep);
      background: #fff;
      font: inherit;
      font-size: 12px;
      cursor: pointer;
    }

    .member-search-status {
      grid-column: 2;
      min-height: 18px;
      margin: -5px 0 0;
      color: var(--muted);
      font-size: 12px;
    }

    .member-search-status[data-error="true"] { color: #a42b24; }

    .status {
      min-height: 22px;
      margin: 12px 0 0 130px;
      color: var(--green-deep);
      font-size: 12px;
      line-height: 1.5;
    }

    .submit-button {
      display: block;
      width: min(100%, 255px);
      min-height: 57px;
      margin: 28px auto 0;
      border: 0;
      border-radius: 2px;
      color: #fff;
      background: var(--green-deep);
      font: inherit;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: background 160ms ease, transform 160ms ease;
    }

    .submit-button:hover { background: var(--green); }
    .submit-button:active { transform: translateY(1px); }
    .submit-button:focus-visible { outline: 3px solid #95b6a5; outline-offset: 3px; }
    .submit-button:disabled { cursor: wait; opacity: 0.7; }

    .footer {
      width: min(100% - 48px, 912px);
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
      .content { padding: 22px 14px; }
      .form-panel { min-height: 0; padding: 22px 17px 28px; }
      .panel-heading { min-height: 42px; margin-bottom: 22px; }
      .panel-heading h2 { font-size: 23px; }
      .close-link { top: 17px; right: 14px; width: 34px; height: 34px; }
      .field-row { grid-template-columns: 1fr; gap: 7px; margin-top: 15px; }
      .password-requirements { grid-column: 1; margin-top: 0; }
      .password-feedback { grid-column: 1; margin-top: -3px; }
      .access-options { grid-column: 1; }
      .field-row label { font-size: 13px; }
      .status { margin-left: 0; }
      .submit-button { margin-top: 20px; }
      .footer { width: calc(100% - 28px); }
    }
  </style>
</head>
<body>
  <main class="page-shell">
    <header class="topbar">
      <div class="brand">
        <img class="brand-mark" src="church-seal.png" alt="">
        <div>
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

    <section class="content" aria-labelledby="page-title">
      <div class="form-panel">
        <a class="close-link" href="main-page.php" aria-label="Close and return to main menu">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </a>
        <div class="panel-heading">
          <h2 id="page-title">User Creation</h2>
        </div>

        <form class="user-form" id="create-user-form">
          <div class="field-row">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
          </div>

          <div class="field-row">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" autocomplete="username" maxlength="50" required>
          </div>

          <div class="field-row">
            <label for="password">Password</label>
            <div class="password-field">
              <input id="password" name="password" type="password" autocomplete="new-password" maxlength="50" aria-describedby="password-requirements" required>
              <button class="password-toggle" type="button" aria-controls="password" aria-pressed="false">Show</button>
            </div>
            <p class="password-requirements" id="password-requirements">Must include at least one uppercase letter, one lowercase letter, one number, and one special character (not a space), and be no more than 50 bytes.</p>
            <p class="password-feedback" id="password-feedback" role="status" aria-live="polite"></p>
          </div>

          <div class="field-row">
            <label for="confirm-password">Confirm Password</label>
            <div class="password-field">
              <input id="confirm-password" name="confirm-password" type="password" autocomplete="new-password" maxlength="50" required>
              <button class="password-toggle" type="button" aria-controls="confirm-password" aria-pressed="false">Show</button>
            </div>
          </div>

          <div class="field-row">
            <label for="church-role">Church Role</label>
            <select id="church-role" name="church-role" required>
              <option value="" selected disabled>Loading church roles...</option>
            </select>
          </div>

          <div class="field-row">
            <span class="field-label">System Access</span>
            <div class="access-options" role="group" aria-label="System access">
              <label class="access-option" for="membership-access">
                <input id="membership-access" name="membership_access" type="checkbox" checked>
                Membership side
              </label>
              <label class="access-option" for="finance-access">
                <input id="finance-access" name="finance_access" type="checkbox" checked>
                Finance side
              </label>
            </div>
          </div>

          <div class="field-row">
            <label for="member-search">Link Member</label>
            <div class="member-search">
              <input id="member-search" name="member-search" type="search" placeholder="Member Search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="member-search-results" aria-expanded="false">
              <button class="search-button" id="search-member" type="button" aria-label="Search members">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
              </button>
            </div>
            <ul class="member-search-results" id="member-search-results" role="listbox" aria-label="Available members"></ul>
            <div class="member-selection" id="member-selection" hidden>
              <span id="selected-member-name"></span>
              <button id="clear-selected-member" type="button">Remove</button>
            </div>
            <p class="member-search-status" id="member-search-status" role="status" aria-live="polite"></p>
          </div>

          <p class="status" id="form-status" role="status" aria-live="polite"></p>
          <button class="submit-button" type="submit">Enter</button>
        </form>
      </div>
    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script>
    const accountName = document.querySelector("#account-name");
    const username = sessionStorage.getItem("churchUsername");
    const createUserForm = document.querySelector("#create-user-form");
    const formStatus = document.querySelector("#form-status");
    const submitButton = createUserForm.querySelector("button[type=submit]");
    const membershipAccess = document.querySelector("#membership-access");
    const financeAccess = document.querySelector("#finance-access");
    const churchRoleSelect = document.querySelector("#church-role");
    const memberSearch = document.querySelector("#member-search");
    const memberSearchResults = document.querySelector("#member-search-results");
    const memberSearchStatus = document.querySelector("#member-search-status");
    const memberSelection = document.querySelector("#member-selection");
    const selectedMemberName = document.querySelector("#selected-member-name");
    const searchMemberButton = document.querySelector("#search-member");
    const passwordInput = createUserForm.elements.password;
    const confirmPasswordInput = createUserForm.elements["confirm-password"];
    const passwordFeedback = document.querySelector("#password-feedback");
    let selectedMember = null;
    let memberSearchCache = null;
    let memberSearchTimeout = null;
    let activeMemberResultIndex = -1;

    function getPasswordRequirementErrors(password) {
      const errors = [];
      if (!/[A-Z]/.test(password)) errors.push("an uppercase letter (A-Z)");
      if (!/[a-z]/.test(password)) errors.push("a lowercase letter (a-z)");
      if (!/[0-9]/.test(password)) errors.push("a number (0–9)");
      if (!/[^A-Za-z0-9\s]/.test(password)) errors.push("a special character other than a space");
      if (new TextEncoder().encode(password).length > 50) errors.push("50 bytes or fewer");
      return errors;
    }

    function updatePasswordFeedback() {
      const errors = getPasswordRequirementErrors(passwordInput.value);
      if (passwordInput.value === "") {
        passwordFeedback.textContent = "";
      } else if (errors.length > 0) {
        passwordFeedback.textContent = `Password needs: ${errors.join("; ")}.`;
      } else {
        passwordFeedback.textContent = "";
      }
      return errors;
    }

    if (username) {
      accountName.textContent = username;
    }

    async function loadChurchRoles() {
      churchRoleSelect.disabled = true;
      formStatus.textContent = "Loading church roles...";

      try {
        const response = await fetch("church-role-options.php", {
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success || !Array.isArray(result.roles)) {
          throw new Error(result.message || "Unable to load church roles.");
        }
        if (result.roles.length === 0) {
          throw new Error("No church roles are available. Add a church role before creating a user.");
        }

        churchRoleSelect.replaceChildren(new Option("Select a role", "", true, true));
        churchRoleSelect.options[0].disabled = true;
        for (const role of result.roles) {
          churchRoleSelect.add(new Option(role.label, String(role.id)));
        }
        churchRoleSelect.disabled = false;
        formStatus.textContent = "";
      } catch (error) {
        churchRoleSelect.replaceChildren(new Option("Unable to load church roles", ""));
        formStatus.textContent = error.message || "Unable to load church roles.";
        console.error("Could not load church roles:", error);
      }
    }

    loadChurchRoles();

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    document.querySelectorAll(".password-toggle").forEach((toggle) => {
      toggle.addEventListener("click", () => {
        const passwordInput = document.getElementById(toggle.getAttribute("aria-controls"));
        const isVisible = passwordInput.type === "text";
        passwordInput.type = isVisible ? "password" : "text";
        toggle.textContent = isVisible ? "Show" : "Hide";
        toggle.setAttribute("aria-pressed", String(!isVisible));
        toggle.setAttribute("aria-label", `${isVisible ? "Show" : "Hide"} ${passwordInput.id === "password" ? "password" : "password confirmation"}`);
      });
    });

    function normalizeMemberField(name) {
      return name.toLowerCase().replace(/[^a-z0-9]/g, "");
    }

    function getMemberValue(record, fieldName) {
      const key = Object.keys(record).find((field) => normalizeMemberField(field) === fieldName);
      return key ? record[key] : null;
    }

    function getMemberLabel(member) {
      const firstName = String(getMemberValue(member, "firstname") ?? "").trim();
      const lastName = String(getMemberValue(member, "lastname") ?? "").trim();
      const fullName = [firstName, lastName].filter(Boolean).join(" ");
      const email = String(getMemberValue(member, "email") ?? "").trim();
      return `${fullName || "Unnamed member"}${email ? ` — ${email}` : ""}`;
    }

    async function searchMembers() {
      const query = memberSearch.value.trim().toLocaleLowerCase();
      memberSearchResults.replaceChildren();
      activeMemberResultIndex = -1;
      memberSearch.setAttribute("aria-expanded", "false");
      memberSearch.removeAttribute("aria-activedescendant");
      memberSearchStatus.textContent = "";
      memberSearchStatus.removeAttribute("data-error");

      if (selectedMember) {
        memberSearchStatus.textContent = "Remove the selected member before searching again.";
        return;
      }
      if (query.length < 2) {
        memberSearchStatus.textContent = "Enter at least two characters to search.";
        return;
      }

      searchMemberButton.disabled = true;
      memberSearchStatus.textContent = "Searching members...";
      try {
        if (!memberSearchCache) {
          const response = await fetch("members.php", {
            headers: { Accept: "application/json" }
          });
          const result = await response.json();
          if (!response.ok || !result.success || !Array.isArray(result.members)) {
            throw new Error(result.message || "Unable to search members.");
          }
          if (result.members.length > 0 && !Object.keys(result.members[0]).some(
            (field) => normalizeMemberField(field) === "userid"
          )) {
            throw new Error("Member account linking is not available in the current database.");
          }
          memberSearchCache = result;
        }

        const result = memberSearchCache;
        const matches = result.members.filter((member) => {
          const userId = getMemberValue(member, "userid");
          const isLinked = userId !== null && String(userId).trim() !== "";
          const searchable = [
            getMemberLabel(member),
            getMemberValue(member, "phone")
          ].map((value) => String(value ?? "").toLocaleLowerCase()).join(" ");
          return !isLinked && searchable.includes(query);
        }).slice(0, 20);

        if (matches.length === 0) {
          memberSearchStatus.textContent = "No available members match your search.";
          return;
        }

        matches.forEach((member, index) => {
          const item = document.createElement("li");
          const button = document.createElement("button");
          const memberId = result.primary_key ? member[result.primary_key] : null;
          if (memberId === null || memberId === undefined) return;
          button.type = "button";
          button.id = `member-result-${index}`;
          button.role = "option";
          button.setAttribute("aria-selected", "false");
          button.textContent = getMemberLabel(member);
          button.addEventListener("click", () => {
            selectedMember = { id: memberId, label: getMemberLabel(member) };
            selectedMemberName.textContent = `Linked member: ${selectedMember.label}`;
            memberSelection.hidden = false;
            memberSearchResults.replaceChildren();
            memberSearch.value = "";
            memberSearch.setAttribute("aria-expanded", "false");
            memberSearch.removeAttribute("aria-activedescendant");
            activeMemberResultIndex = -1;
            memberSearchStatus.textContent = "This member will be linked to the new user account.";
          });
          item.append(button);
          memberSearchResults.append(item);
        });
        memberSearchStatus.textContent = memberSearchResults.childElementCount === 0
          ? "Member records do not have a usable identifier."
          : `${memberSearchResults.childElementCount} available ${memberSearchResults.childElementCount === 1 ? "member" : "members"} found.`;
        memberSearch.setAttribute("aria-expanded", "true");
      } catch (error) {
        memberSearchStatus.dataset.error = "true";
        memberSearchStatus.textContent = error.message || "Unable to search members.";
        console.error("Could not search members:", error);
      } finally {
        searchMemberButton.disabled = false;
      }
    }

    searchMemberButton.addEventListener("click", searchMembers);
    memberSearch.addEventListener("input", () => {
      clearTimeout(memberSearchTimeout);
      if (!memberSearch.value.trim()) {
        memberSearchResults.replaceChildren();
        memberSearch.setAttribute("aria-expanded", "false");
        memberSearch.removeAttribute("aria-activedescendant");
        memberSearchStatus.textContent = "";
        activeMemberResultIndex = -1;
        return;
      }
      if (selectedMember) return;
      memberSearchTimeout = setTimeout(searchMembers, 180);
    });
    memberSearch.addEventListener("keydown", (event) => {
      const resultButtons = [...memberSearchResults.querySelectorAll('[role="option"]')];
      if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        if (resultButtons.length === 0) return;
        event.preventDefault();
        const direction = event.key === "ArrowDown" ? 1 : -1;
        activeMemberResultIndex = activeMemberResultIndex < 0
          ? (direction === 1 ? 0 : resultButtons.length - 1)
          : (activeMemberResultIndex + direction + resultButtons.length) % resultButtons.length;
        resultButtons.forEach((button, index) => {
          const isActive = index === activeMemberResultIndex;
          button.setAttribute("aria-selected", String(isActive));
        });
        const activeButton = resultButtons[activeMemberResultIndex];
        memberSearch.setAttribute("aria-activedescendant", activeButton.id);
        activeButton.scrollIntoView({ block: "nearest" });
      } else if (event.key === "Enter") {
        event.preventDefault();
        if (activeMemberResultIndex >= 0 && resultButtons[activeMemberResultIndex]) {
          resultButtons[activeMemberResultIndex].click();
        } else {
          searchMembers();
        }
      } else if (event.key === "Escape") {
        memberSearchResults.replaceChildren();
        memberSearch.setAttribute("aria-expanded", "false");
        memberSearch.removeAttribute("aria-activedescendant");
        activeMemberResultIndex = -1;
      }
    });
    document.querySelector("#clear-selected-member").addEventListener("click", () => {
      selectedMember = null;
      memberSelection.hidden = true;
      selectedMemberName.textContent = "";
      memberSearchStatus.textContent = "Member link removed.";
      memberSearch.focus();
    });

    passwordInput.addEventListener("input", updatePasswordFeedback);
    confirmPasswordInput.addEventListener("input", () => {
      if (confirmPasswordInput.value && confirmPasswordInput.value !== passwordInput.value) {
        passwordFeedback.textContent = "Password confirmation does not match the password.";
      } else {
        updatePasswordFeedback();
      }
    });

    createUserForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      formStatus.textContent = "";

      const passwordErrors = updatePasswordFeedback();
      if (passwordErrors.length > 0) {
        formStatus.textContent = `Password needs: ${passwordErrors.join("; ")}.`;
        passwordInput.focus();
        return;
      }

      if (passwordInput.value !== confirmPasswordInput.value) {
        formStatus.textContent = "The password confirmation does not match the password. Re-enter it.";
        confirmPasswordInput.focus();
        return;
      }

      submitButton.disabled = true;

      try {
        const response = await fetch("register.php", {
          method: "POST",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json"
          },
          body: JSON.stringify({
            email: createUserForm.elements.email.value,
            username: createUserForm.elements.username.value,
            password: createUserForm.elements.password.value,
            church_role_id: Number(churchRoleSelect.value),
            membership_access: membershipAccess.checked,
            finance_access: financeAccess.checked,
            member_id: selectedMember ? selectedMember.id : null
          })
        });
        let result;
        try {
          result = await response.json();
        } catch {
          throw new Error(`Registration service returned an invalid response (HTTP ${response.status}).`);
        }

        if (!response.ok || !result.success) {
          formStatus.textContent = result.message || "Unable to create the account.";
          return;
        }

        try {
          sessionStorage.setItem("userManagementToast", "User created successfully.");
        } catch (error) {
          console.error("Could not save the user creation confirmation:", error);
        }
        window.location.assign("users-page.php");
      } catch (error) {
        formStatus.textContent = error.message || "Unable to reach the registration service.";
        console.error("Could not create the user:", error);
      } finally {
        submitButton.disabled = false;
      }
    });
  </script>
</body>
</html>