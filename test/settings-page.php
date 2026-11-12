<?php
require_once "auth.php";
require_authenticated_user();
require_once "db.php";
require_full_access_user($pdo);
require_once "home-screen-options.php";
$isAdminUser = is_admin_user($pdo);
$homeScreenAudienceLabels = [
    "light_user" => "Light Users",
    "power_user" => "Power Users"
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f4ef">
  <title>Settings | Messiah Lutheran Church</title>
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
    .settings-panel { padding: 26px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .settings-panel + .settings-panel { margin-top: 18px; }
    .panel-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 8px; }
    .panel-heading h2 { margin: 0; color: var(--green-deep); font-size: 27px; }
    .panel-copy { margin: 0 0 22px; color: var(--muted); font-size: 14px; line-height: 1.5; }
    .home-screen-groups { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .home-screen-group { margin: 0; padding: 16px; border: 1px solid #d7e0d8; border-radius: 4px; }
    .home-screen-group legend { padding: 0 7px; color: var(--green-deep); font-weight: 700; }
    .home-screen-options { display: grid; gap: 12px; }
    .home-screen-option { display: flex; align-items: center; gap: 10px; color: var(--ink); font-size: 14px; cursor: pointer; }
    .home-screen-option input { width: 18px; height: 18px; margin: 0; accent-color: var(--green-deep); }
    .home-screen-option input:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .home-screen-save { margin-top: 18px; }
    .primary-button, .role-action {
      min-height: 40px;
      padding: 0 14px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: #fff;
      background: var(--green-deep);
      font: inherit;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
    }
    .primary-button:hover, .role-action:hover { background: var(--green); }
    .catalog-list { width: 100%; border-collapse: collapse; text-align: left; }
    .catalog-list th, .catalog-list td { padding: 12px 14px; border: 1px solid #d7e0d8; font-size: 14px; }
    .catalog-list th { color: var(--green-deep); background: #eef3ef; font-weight: 700; }
    .catalog-list tbody tr:nth-child(even) { background: #fafbf9; }
    .catalog-list td:last-child { width: 190px; }
    .church-roles-list { table-layout: fixed; }
    .church-roles-list th:first-child { width: 30%; }
    .church-roles-list th:nth-child(2) { width: 70%; }
    .catalog-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .role-action { min-height: 34px; padding: 0 10px; color: var(--green-deep); background: #fff; font-size: 13px; }
    .role-action:hover { color: #fff; }
    .role-action.delete { border-color: #a42b24; color: #a42b24; }
    .role-action.delete:hover { color: #fff; background: #a42b24; }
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
    .delete-confirmation-actions button:disabled { cursor: wait; opacity: 0.7; }
    .delete-confirmation-status { flex-basis: 100%; margin-top: 5px !important; color: #a42b24; }
    .table-status { min-height: 20px; margin: 16px 0 0; color: var(--muted); font-size: 13px; }
    .role-dialog { width: min(calc(100% - 32px), 480px); padding: 28px 32px 30px; border: 1px solid #d7e0d8; border-radius: 5px; color: var(--ink); background: #fff; box-shadow: 0 12px 36px rgb(32 43 38 / 20%); }
    .role-dialog::backdrop { background: rgb(15 31 26 / 55%); }
    .role-dialog h2 { margin: 0; color: var(--green-deep); font-size: 24px; }
    .role-dialog-copy { margin: 8px 0 20px; color: var(--muted); font-size: 14px; }
    .role-dialog label { display: block; margin: 14px 0 7px; font-size: 14px; font-weight: 600; }
    .role-dialog input { width: 100%; min-height: 44px; padding: 0 12px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; font-size: 14px; }
    .role-dialog input:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .dialog-status { min-height: 20px; margin: 12px 0 0; color: #a42b24; font-size: 13px; }
    .dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
    .dialog-actions button { min-height: 40px; padding: 0 14px; border: 1px solid var(--green-deep); border-radius: 3px; color: #fff; background: var(--green-deep); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
    .dialog-actions button[type="button"] { color: var(--green-deep); background: #fff; }
    .dialog-actions button:disabled { cursor: wait; opacity: 0.7; }
    .footer { width: min(100% - 48px, 1060px); margin: 0 auto; padding: 14px 12px 16px; border-top: 1px solid #dfe7df; color: #858f88; font-size: 11px; text-align: center; }
    @media (max-width: 700px) {
      .topbar { min-height: 76px; gap: 12px; padding: 10px 16px; }
      .brand { gap: 9px; }
      .brand-mark { width: 40px; height: 40px; }
      .brand-title { font-size: 14px; }
      .brand-subtitle { font-size: 11px; }
      .account { gap: 8px; font-size: 11px; }
      .account-label { display: none; }
      .sign-out { padding: 7px 9px; }
      .content { padding: 0 14px 22px; }
      .section-nav { overflow-x: auto; justify-content: flex-start; }
      .section-nav a { flex: 0 0 auto; padding: 10px 12px; font-size: 12px; }
      .settings-panel { padding: 19px 14px; }
      .home-screen-groups { grid-template-columns: 1fr; }
      .panel-heading h2 { font-size: 23px; }
      .primary-button { padding: 0 10px; font-size: 12px; }
      .delete-confirmation { align-items: stretch; flex-direction: column; }
      .delete-confirmation-actions { justify-content: flex-end; }
      .catalog-list th, .catalog-list td { padding: 10px; }
      .catalog-list td:last-child { width: auto; }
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
        <a href="users-page.php">Users</a>
        <a href="members-page.php">Members</a>
        <a href="families-page.php">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php" aria-current="page">Settings</a>
      </nav>

      <div class="delete-confirmation" id="delete-confirmation" role="region" aria-label="Confirm deletion" hidden>
        <p id="delete-confirmation-copy" aria-live="assertive"></p>
        <div class="delete-confirmation-actions">
          <button id="cancel-catalog-delete" type="button">Cancel</button>
          <button id="confirm-catalog-delete" type="button">Delete</button>
        </div>
        <p class="delete-confirmation-status" id="delete-confirmation-status" role="status" aria-live="polite"></p>
      </div>

      <section class="settings-panel" aria-labelledby="church-roles-title">
        <div class="panel-heading">
          <h2 id="church-roles-title">Church Roles</h2>
        </div>
        <p class="panel-copy">Read-only list of roles from the church role table.</p>
        <div class="table-wrap">
          <table class="catalog-list church-roles-list">
            <thead id="church-roles-header"></thead>
            <tbody id="church-roles-list">
              <tr><td>Loading church roles...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="table-status" id="church-roles-status" role="status" aria-live="polite"></p>
      </section>

      <?php if ($isAdminUser): ?>
      <section class="settings-panel" aria-labelledby="home-screen-title">
        <div class="panel-heading">
          <h2 id="home-screen-title">Home Screen Options</h2>
        </div>
        <p class="panel-copy">Choose which sections appear on the initial home screen for Light Users and Power Users.</p>
        <p class="panel-copy">These options control card visibility only; they do not grant access to restricted sections.</p>
        <form id="home-screen-settings-form">
          <div class="home-screen-groups">
            <?php foreach (HOME_SCREEN_AUDIENCES as $audience): ?>
              <fieldset class="home-screen-group">
                <legend><?= htmlspecialchars($homeScreenAudienceLabels[$audience], ENT_QUOTES, "UTF-8") ?></legend>
                <div class="home-screen-options">
                  <?php foreach (HOME_SCREEN_OPTION_LABELS as $option => $label): ?>
                    <label class="home-screen-option">
                      <input type="checkbox" name="<?= $audience ?>[<?= $option ?>]" data-audience="<?= $audience ?>" data-option="<?= $option ?>" disabled>
                      <span><?= htmlspecialchars($label, ENT_QUOTES, "UTF-8") ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            <?php endforeach; ?>
          </div>
          <button class="primary-button home-screen-save" id="save-home-screen-options" type="submit" disabled>Save home screen options</button>
          <p class="table-status" id="home-screen-options-status" role="status" aria-live="polite">Loading home screen options...</p>
        </form>
      </section>
      <?php endif; ?>

      <section class="settings-panel" aria-labelledby="roles-title">
        <div class="panel-heading">
          <h2 id="roles-title">Family roles</h2>
          <button class="primary-button" id="add-role" type="button">Add family role</button>
        </div>
        <p class="panel-copy">Add, rename, or remove the roles used to describe a member's relationship to their family.</p>
        <div class="table-wrap">
          <table class="catalog-list">
            <thead>
              <tr>
                <th scope="col">Family role</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody id="roles-list" data-kind="roles">
              <tr><td colspan="2">Loading family roles...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="table-status" id="roles-status" role="status" aria-live="polite"></p>
      </section>

      <section class="settings-panel" aria-labelledby="groups-title">
        <div class="panel-heading">
          <h2 id="groups-title">Groups</h2>
          <button class="primary-button" id="add-group" type="button">Add group</button>
        </div>
        <p class="panel-copy">Manage the church groups members can be connected with, including each group's name and description.</p>
        <div class="table-wrap">
          <table class="catalog-list">
            <thead>
              <tr>
                <th scope="col">Group name</th>
                <th scope="col">Description</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody id="groups-list" data-kind="groups">
              <tr><td colspan="3">Loading groups...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="table-status" id="groups-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <dialog class="role-dialog" id="role-dialog" aria-labelledby="dialog-title">
      <form id="role-form">
        <h2 id="dialog-title">Add family role</h2>
        <p class="role-dialog-copy" id="dialog-copy">Enter a short description for this family role.</p>
        <div id="group-name-field" hidden>
          <label for="group-name">Group name</label>
          <input id="group-name" name="name" type="text" maxlength="255">
        </div>
        <label for="role-description" id="description-label">Role description</label>
        <input id="role-description" name="description" type="text" maxlength="255" required>
        <p class="dialog-status" id="dialog-status" role="status" aria-live="polite"></p>
        <div class="dialog-actions">
          <button id="cancel-role" type="button">Cancel</button>
          <button id="save-role" type="submit">Save role</button>
        </div>
      </form>
    </dialog>
    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script>
    const accountName = document.querySelector("#account-name");
    const roleDialog = document.querySelector("#role-dialog");
    const roleForm = document.querySelector("#role-form");
    const roleDescription = document.querySelector("#role-description");
    const groupName = document.querySelector("#group-name");
    const groupNameField = document.querySelector("#group-name-field");
    const dialogTitle = document.querySelector("#dialog-title");
    const dialogCopy = document.querySelector("#dialog-copy");
    const descriptionLabel = document.querySelector("#description-label");
    const dialogStatus = document.querySelector("#dialog-status");
    const saveRoleButton = document.querySelector("#save-role");
    const churchRolesHeader = document.querySelector("#church-roles-header");
    const churchRolesList = document.querySelector("#church-roles-list");
    const churchRolesStatus = document.querySelector("#church-roles-status");
    const deleteConfirmation = document.querySelector("#delete-confirmation");
    const deleteConfirmationCopy = document.querySelector("#delete-confirmation-copy");
    const deleteConfirmationStatus = document.querySelector("#delete-confirmation-status");
    const cancelCatalogDelete = document.querySelector("#cancel-catalog-delete");
    const confirmCatalogDelete = document.querySelector("#confirm-catalog-delete");
    const username = sessionStorage.getItem("churchUsername");
    const homeScreenSettingsForm = document.querySelector("#home-screen-settings-form");
    const homeScreenOptionsStatus = document.querySelector("#home-screen-options-status");
    const saveHomeScreenOptionsButton = document.querySelector("#save-home-screen-options");
    const catalogs = {
      roles: {
        label: "family role",
        plural: "family roles",
        endpoint: "settings-catalog.php?type=roles",
        items: [],
        list: document.querySelector("#roles-list"),
        status: document.querySelector("#roles-status"),
        columns: 2
      },
      groups: {
        label: "group",
        plural: "groups",
        endpoint: "settings-catalog.php?type=groups",
        items: [],
        list: document.querySelector("#groups-list"),
        status: document.querySelector("#groups-status"),
        columns: 3
      }
    };
    let activeKind = "roles";
    let itemBeingEdited = null;
    let catalogItemToDelete = null;

    if (username) accountName.textContent = username;

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    function renderCatalog(kind) {
      const catalog = catalogs[kind];
      catalog.list.replaceChildren();
      if (catalog.items.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = catalog.columns;
        cell.textContent = `No ${catalog.plural} have been added yet.`;
        row.append(cell);
        catalog.list.append(row);
        catalog.status.textContent = "";
        return;
      }

      const fragment = document.createDocumentFragment();
      for (const item of catalog.items) {
        const row = document.createElement("tr");
        if (kind === "groups") {
          const nameCell = document.createElement("td");
          nameCell.textContent = item.name;
          row.append(nameCell);
        }
        const descriptionCell = document.createElement("td");
        const actionCell = document.createElement("td");
        const actions = document.createElement("div");
        const editButton = document.createElement("button");
        const deleteButton = document.createElement("button");

        descriptionCell.textContent = item.description;
        actions.className = "catalog-actions";
        editButton.className = "role-action";
        editButton.type = "button";
        editButton.dataset.itemId = item.id;
        editButton.textContent = "Edit";
        deleteButton.className = "role-action delete";
        deleteButton.type = "button";
        deleteButton.dataset.itemId = item.id;
        deleteButton.textContent = "Delete";
        actions.append(editButton, deleteButton);
        actionCell.append(actions);
        row.append(descriptionCell, actionCell);
        fragment.append(row);
      }

      catalog.list.append(fragment);
      catalog.status.textContent = `${catalog.items.length} ${catalog.items.length === 1 ? catalog.label : catalog.plural}`;
    }

    async function loadChurchRoles() {
      try {
        const response = await fetch("church-roles.php", {
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success || !Array.isArray(result.columns) || !Array.isArray(result.rows)) {
          throw new Error(result.message || "Unable to load church roles.");
        }

        const headerRow = document.createElement("tr");
        for (const column of result.columns) {
          const cell = document.createElement("th");
          cell.scope = "col";
          cell.textContent = column;
          headerRow.append(cell);
        }
        churchRolesHeader.replaceChildren(headerRow);
        churchRolesList.replaceChildren();

        if (result.rows.length === 0) {
          const row = document.createElement("tr");
          const cell = document.createElement("td");
          cell.colSpan = Math.max(result.columns.length, 1);
          cell.textContent = "No church roles found.";
          row.append(cell);
          churchRolesList.append(row);
        } else {
          for (const role of result.rows) {
            const row = document.createElement("tr");
            for (const column of result.columns) {
              const cell = document.createElement("td");
              const value = role[column];
              cell.textContent = value === null || value === undefined ? "" : String(value);
              row.append(cell);
            }
            churchRolesList.append(row);
          }
        }

        churchRolesStatus.textContent = `${result.rows.length} ${result.rows.length === 1 ? "church role" : "church roles"}`;
      } catch (error) {
        churchRolesHeader.replaceChildren();
        churchRolesList.replaceChildren();
        churchRolesStatus.textContent = error.message;
      }
    }

    async function loadHomeScreenOptions() {
      if (!homeScreenSettingsForm) return;
      try {
        const response = await fetch("home-screen-settings.php", {
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success || !result.options) {
          throw new Error(result.message || "Unable to load home screen options.");
        }
        for (const checkbox of homeScreenSettingsForm.querySelectorAll("input[data-audience][data-option]")) {
          checkbox.checked = result.options[checkbox.dataset.audience]?.[checkbox.dataset.option] === true;
          checkbox.disabled = false;
        }
        saveHomeScreenOptionsButton.disabled = false;
        homeScreenOptionsStatus.textContent = "Choose which sections each user group sees, then save.";
      } catch (error) {
        homeScreenOptionsStatus.textContent = error.message || "Unable to load home screen options.";
        homeScreenOptionsStatus.dataset.error = "true";
        saveHomeScreenOptionsButton.disabled = true;
      }
    }

    if (homeScreenSettingsForm) {
      homeScreenSettingsForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        saveHomeScreenOptionsButton.disabled = true;
        const checkboxes = homeScreenSettingsForm.querySelectorAll("input[data-audience][data-option]");
        checkboxes.forEach((checkbox) => { checkbox.disabled = true; });
        homeScreenOptionsStatus.textContent = "Saving home screen options...";
        delete homeScreenOptionsStatus.dataset.error;
        const options = { light_user: {}, power_user: {} };
        for (const checkbox of checkboxes) {
          options[checkbox.dataset.audience][checkbox.dataset.option] = checkbox.checked;
        }

        try {
          const response = await fetch("home-screen-settings.php", {
            method: "PUT",
            headers: { Accept: "application/json", "Content-Type": "application/json" },
            body: JSON.stringify({ options })
          });
          const result = await response.json();
          if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to save home screen options.");
          }
          homeScreenOptionsStatus.textContent = result.message || "Home screen options saved.";
        } catch (error) {
          homeScreenOptionsStatus.textContent = error.message || "Unable to save home screen options.";
          homeScreenOptionsStatus.dataset.error = "true";
        } finally {
          saveHomeScreenOptionsButton.disabled = false;
          checkboxes.forEach((checkbox) => { checkbox.disabled = false; });
        }
      });
    }

    async function requestCatalog(kind, method, body) {
      const response = await fetch(catalogs[kind].endpoint, {
        method,
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        ...(body ? { body: JSON.stringify(body) } : {})
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || `Unable to manage ${catalogs[kind].plural}.`);
      }
      return result;
    }

    async function loadCatalog(kind) {
      const catalog = catalogs[kind];
      catalog.status.textContent = `Loading ${catalog.plural}...`;
      try {
        const result = await requestCatalog(kind, "GET");
        catalog.items = result.items;
        roleDescription.maxLength = result.max_description_length;
        groupName.maxLength = result.max_name_length || groupName.maxLength;
        renderCatalog(kind);
      } catch (error) {
        catalog.list.replaceChildren();
        catalog.status.textContent = error.message;
      }
    }

    function openItemDialog(kind, item = null) {
      activeKind = kind;
      itemBeingEdited = item;
      roleForm.reset();
      dialogStatus.textContent = "";
      const catalog = catalogs[kind];
      dialogTitle.textContent = `${item ? "Edit" : "Add"} ${catalog.label}`;
      saveRoleButton.textContent = `Save ${catalog.label}`;
      dialogCopy.textContent = kind === "groups"
        ? "Enter a name and description for this group."
        : "Enter a short description for this family role.";
      groupNameField.hidden = kind !== "groups";
      groupName.required = kind === "groups";
      descriptionLabel.textContent = kind === "groups" ? "Group description" : "Role description";
      roleDescription.value = item ? item.description : "";
      groupName.value = item ? item.name : "";
      roleDialog.showModal();
      (kind === "groups" ? groupName : roleDescription).focus();
    }

    document.querySelector("#add-role").addEventListener("click", () => openItemDialog("roles"));
    document.querySelector("#add-group").addEventListener("click", () => openItemDialog("groups"));
    document.querySelector("#cancel-role").addEventListener("click", () => roleDialog.close());

    function dismissCatalogDelete(returnFocus = false) {
      const trigger = catalogItemToDelete?.trigger;
      catalogItemToDelete = null;
      deleteConfirmation.hidden = true;
      deleteConfirmationStatus.textContent = "";
      cancelCatalogDelete.disabled = false;
      confirmCatalogDelete.disabled = false;
      confirmCatalogDelete.textContent = "Delete";
      if (returnFocus && trigger?.isConnected) trigger.focus();
    }

    cancelCatalogDelete.addEventListener("click", () => dismissCatalogDelete(true));

    confirmCatalogDelete.addEventListener("click", async () => {
      if (!catalogItemToDelete) return;
      const { kind, item } = catalogItemToDelete;
      cancelCatalogDelete.disabled = true;
      confirmCatalogDelete.disabled = true;
      confirmCatalogDelete.textContent = "Deleting...";
      deleteConfirmationStatus.textContent = "";
      try {
        await requestCatalog(kind, "DELETE", { id: Number(item.id) });
        dismissCatalogDelete();
        await loadCatalog(kind);
      } catch (error) {
        deleteConfirmationStatus.textContent = error.message;
        cancelCatalogDelete.disabled = false;
        confirmCatalogDelete.disabled = false;
        confirmCatalogDelete.textContent = "Delete";
      }
    });

    for (const [kind, catalog] of Object.entries(catalogs)) {
      catalog.list.addEventListener("click", async (event) => {
        const button = event.target.closest("button[data-item-id]");
        if (!button) return;

        const item = catalog.items.find((entry) => Number(entry.id) === Number(button.dataset.itemId));
        if (!item) return;

        if (!button.classList.contains("delete")) {
          openItemDialog(kind, item);
          return;
        }

        const itemName = kind === "groups" ? item.name : item.description;
        catalogItemToDelete = { kind, item, trigger: button };
        deleteConfirmationCopy.textContent = `Delete "${itemName}"? Items assigned to members or families cannot be removed.`;
        deleteConfirmationStatus.textContent = "";
        deleteConfirmation.hidden = false;
        cancelCatalogDelete.focus();
      });
    }

    roleForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      saveRoleButton.disabled = true;
      dialogStatus.textContent = "";
      const catalog = catalogs[activeKind];
      const body = { description: roleDescription.value };
      if (activeKind === "groups") body.name = groupName.value;
      if (itemBeingEdited) body.id = Number(itemBeingEdited.id);

      try {
        await requestCatalog(activeKind, itemBeingEdited ? "PUT" : "POST", body);
        roleDialog.close();
        await loadCatalog(activeKind);
      } catch (error) {
        dialogStatus.textContent = error.message;
      } finally {
        saveRoleButton.disabled = false;
      }
    });

    loadCatalog("roles");
    loadCatalog("groups");
    loadChurchRoles();
    loadHomeScreenOptions();
  </script>
</body>
</html>
