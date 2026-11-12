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
  <title>Families | Messiah Lutheran Church</title>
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
    .primary-link {
      display: inline-flex;
      min-height: 42px;
      flex: 0 0 auto;
      align-items: center;
      justify-content: center;
      padding: 0 15px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: #fff;
      background: var(--green-deep);
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
    }
    .primary-link:hover { background: var(--green); }
    .summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
    .summary-card { padding: 18px 20px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; }
    .summary-label { margin: 0; color: var(--muted); font-size: 13px; font-weight: 600; }
    .summary-value { margin: 7px 0 0; color: var(--green-deep); font-size: 27px; font-weight: 700; line-height: 1; }
    .families-panel { padding: 24px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .panel-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
    .panel-heading h2 { margin: 0; color: var(--green-deep); font-size: 22px; }
    .panel-heading p { margin: 0; color: var(--muted); font-size: 13px; }
    .assignment-help { margin: -8px 0 16px; color: var(--muted); font-size: 12px; }
    .search-field { position: relative; margin-bottom: 18px; }
    .search-field label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); }
    .search-field input { width: 100%; min-height: 44px; padding: 0 14px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; font-size: 14px; }
    .search-field input:focus-visible, .primary-link:focus-visible, .section-nav a:focus-visible, .sign-out:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .household-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .household-card { min-width: 0; padding: 18px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fafbf9; }
    .household-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding-bottom: 13px; border-bottom: 1px solid #dfe3dd; }
    .household-heading h3 { margin: 0; color: var(--green-deep); font-size: 17px; }
    .household-count { flex: 0 0 auto; color: var(--muted); font-size: 12px; }
    .household-contact { margin: 13px 0 0; padding: 11px 12px; border-left: 3px solid var(--coral); background: #fff; }
    .household-contact strong { display: block; color: var(--green-deep); font-size: 12px; }
    .household-contact p { margin: 4px 0 0; color: var(--muted); font-size: 12px; line-height: 1.5; overflow-wrap: anywhere; }
    .member-list { display: grid; gap: 9px; margin: 14px 0 0; padding: 0; list-style: none; }
    .member-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .member-name { min-width: 0; color: var(--ink); font-size: 14px; line-height: 1.4; overflow-wrap: anywhere; }
    .member-role { display: block; margin-top: 2px; color: var(--muted); font-size: 12px; }
    .member-assignment { display: flex; flex: 0 0 auto; align-items: center; gap: 7px; }
    .member-assignment label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); }
    .member-assignment input { width: min(230px, 42vw); min-height: 36px; padding: 0 8px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; font-size: 12px; }
    .member-assignment button { min-height: 36px; padding: 0 9px; border: 1px solid var(--green-deep); border-radius: 3px; color: var(--green-deep); background: #fff; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }
    .member-assignment button:hover { color: #fff; background: var(--green-deep); }
    .member-assignment input:focus-visible, .member-assignment button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .member-assignment button:disabled, .member-assignment input:disabled { cursor: wait; opacity: 0.65; }
    .family-pagination { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 12px; margin-top: 16px; }
    .family-pagination button { min-height: 38px; padding: 0 14px; border: 1px solid var(--green-deep); border-radius: 3px; color: var(--green-deep); background: #fff; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .family-pagination button:disabled { cursor: not-allowed; opacity: 0.55; }
    .family-pagination button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .family-pagination span { color: var(--muted); font-size: 13px; }
    .table-status { min-height: 20px; margin: 16px 0 0; color: var(--muted); font-size: 13px; }
    .table-status[data-error="true"] { color: #a42b24; }
    .footer { width: min(100% - 48px, 1060px); margin: 0 auto; padding: 14px 12px 16px; border-top: 1px solid #dfe7df; color: #858f88; font-size: 11px; text-align: center; }
    @media (max-width: 760px) {
      .content { padding: 0 14px 22px; }
      .section-nav { overflow-x: auto; justify-content: flex-start; }
      .section-nav a { flex: 0 0 auto; padding: 10px 12px; font-size: 12px; }
      .families-panel { padding: 19px 14px; }
      .household-grid { grid-template-columns: 1fr; }
      .member-row { align-items: flex-start; flex-direction: column; }
      .member-assignment { width: 100%; }
      .member-assignment input { width: auto; min-width: 0; flex: 1; }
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
      .page-heading { align-items: flex-start; flex-direction: column; }
      .summary-grid { gap: 8px; }
      .summary-card { padding: 13px 11px; }
      .summary-label { font-size: 11px; }
      .summary-value { font-size: 23px; }
      .panel-heading { align-items: flex-start; flex-direction: column; gap: 5px; }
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
        <a href="families-page.php" aria-current="page">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

      <div class="page-heading">
        <div>
          <h1 id="page-title">Families</h1>
          <p>Explore household connections from the family assignments on member records.</p>
        </div>
        <a class="primary-link" href="members-page.php">Manage members</a>
      </div>

      <div class="summary-grid" aria-label="Family summary">
        <article class="summary-card">
          <p class="summary-label">Households</p>
          <p class="summary-value" id="household-total">—</p>
        </article>
        <article class="summary-card">
          <p class="summary-label">Assigned members</p>
          <p class="summary-value" id="assigned-total">—</p>
        </article>
        <article class="summary-card">
          <p class="summary-label">Unassigned members</p>
          <p class="summary-value" id="unassigned-total">—</p>
        </article>
      </div>

      <section class="families-panel" aria-labelledby="households-title">
        <div class="panel-heading">
          <h2 id="households-title">Households</h2>
          <p>Choose an existing household or type a new name. Leave the field blank to unassign a member.</p>
        </div>
        <p id="household-assignment-help" class="assignment-help">Start typing to see existing households, or enter a new name.</p>
        <div class="search-field">
          <label for="family-search">Search by household ID or member name</label>
          <input id="family-search" type="search" autocomplete="off" placeholder="Search households or members">
        </div>
        <div class="household-grid" id="household-list" aria-live="polite"></div>
        <nav class="family-pagination" aria-label="Family member pages">
          <button id="previous-family-page" type="button" disabled>Previous</button>
          <span id="family-page-status" aria-live="polite"></span>
          <button id="next-family-page" type="button" disabled>Next</button>
        </nav>
        <datalist id="household-options"></datalist>
        <p class="table-status" id="table-status" role="status" aria-live="polite">Loading households...</p>
      </section>
    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script>
    const accountName = document.querySelector("#account-name");
    const familySearch = document.querySelector("#family-search");
    const householdList = document.querySelector("#household-list");
    const householdTotal = document.querySelector("#household-total");
    const assignedTotal = document.querySelector("#assigned-total");
    const unassignedTotal = document.querySelector("#unassigned-total");
    const tableStatus = document.querySelector("#table-status");
    const previousFamilyPageButton = document.querySelector("#previous-family-page");
    const nextFamilyPageButton = document.querySelector("#next-family-page");
    const familyPageStatus = document.querySelector("#family-page-status");
    const householdOptions = document.querySelector("#household-options");
    const username = sessionStorage.getItem("churchUsername");
    const familyPageSize = 10;
    let households = [];
    let unassignedMembers = [];
    let familyPage = 1;

    if (username) {
      accountName.textContent = username;
    }

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    function getField(record, normalizedName) {
      const key = Object.keys(record).find((field) =>
        field.toLowerCase().replace(/[^a-z0-9]/g, "") === normalizedName
      );
      return key ? record[key] : null;
    }

    function getMemberName(record) {
      const firstName = String(getField(record, "firstname") ?? "").trim();
      const lastName = String(getField(record, "lastname") ?? "").trim();
      return [firstName, lastName].filter(Boolean).join(" ")
        || String(getField(record, "name") ?? "").trim()
        || "Unnamed member";
    }

    function isTrue(value) {
      return ["1", "true", "yes", "y", "on"].includes(String(value ?? "").trim().toLowerCase());
    }

    function isPrivateField(record, field) {
      const privateFields = field === "phonenumber"
        ? ["phonenumberprivate", "phoneprivate", "phonenumberprivateflag", "phoneprivateflag"]
        : [`${field}private`, `${field}privateflag`];
      const privateFlag = privateFields
        .map((privateField) => getField(record, privateField))
        .find((value) => value !== null);
      return privateFlag !== null && isTrue(privateFlag);
    }

    function getHouseholdName(household) {
      if (household.name) return household.name;
      const surnames = [...new Set(household.members
        .map((member) => String(getField(member.record, "lastname") ?? "").trim())
        .filter(Boolean))];
      return surnames.length === 1 ? `${surnames[0]} Household` : `Household ${household.id}`;
    }

    function getPrimaryContact(household) {
      return household.members.find((member) => {
        const role = String(getField(member.record, "familyrole") ?? "")
          || String(getField(member.record, "familyrolename") ?? "");
        return isTrue(getField(member.record, "maincontact"))
          || isTrue(getField(member.record, "primarycontact"))
          || /\b(primary contact|main contact|head of household)\b/i.test(role);
      }) ?? null;
    }

    function createContactSummary(household) {
      const summary = document.createElement("div");
      const title = document.createElement("strong");
      const details = document.createElement("p");
      const contact = getPrimaryContact(household);

      summary.className = "household-contact";
      title.textContent = contact ? `Primary contact: ${contact.name}` : "Primary contact not designated";
      if (contact) {
        const values = [
          ["email", "Email"],
          ["phonenumber", "Phone"],
          ["phone", "Phone"],
          ["address", "Address"]
        ];
        const seen = new Set();
        const contactDetails = values.flatMap(([field, label]) => {
          if (seen.has(label)) return [];
          const value = getField(contact.record, field);
          if (value === null || String(value).trim() === "" || isPrivateField(contact.record, field)) return [];
          seen.add(label);
          return [`${label}: ${String(value).trim()}`];
        });
        details.textContent = contactDetails.length > 0
          ? contactDetails.join(" · ")
          : "No non-private contact details are available.";
      } else {
        details.textContent = "Assign a household role to identify the main point of contact.";
      }
      summary.append(title, details);
      return summary;
    }

    function createAssignmentControl(member) {
      const form = document.createElement("form");
      const assignment = document.createElement("div");
      const label = document.createElement("label");
      const input = document.createElement("input");
      const save = document.createElement("button");
      const inputId = `family-assignment-${member.id}`;

      form.className = "member-assignment";
      input.id = inputId;
      input.name = "family_name";
      input.type = "text";
      input.maxLength = 255;
      input.setAttribute("list", "household-options");
      input.setAttribute("aria-describedby", "household-assignment-help");
      label.htmlFor = inputId;
      label.textContent = `Household for ${member.name}`;
      input.value = member.familyId === null
        ? ""
        : getHouseholdName(households.find((household) => household.id === member.familyId) ?? { id: member.familyId, members: [member] });
      input.placeholder = "Choose or type a name";
      save.type = "submit";
      save.textContent = "Save";
      assignment.append(label, input, save);
      form.append(assignment);
      form.addEventListener("submit", async (event) => {
        event.preventDefault();
        save.disabled = true;
        input.disabled = true;
        tableStatus.textContent = "";
        tableStatus.removeAttribute("data-error");

        try {
          const response = await fetch("update-family-assignment.php", {
            method: "POST",
            headers: { Accept: "application/json", "Content-Type": "application/json" },
            body: JSON.stringify({
              member_id: member.id,
              family_name: input.value.trim()
            })
          });
          const result = await response.json();
          if (!response.ok || !result.success) {
            throw new Error(result.message || "Unable to update the household assignment.");
          }
          await loadHouseholds();
          if (!tableStatus.dataset.error) {
            tableStatus.textContent = result.message || "Household assignment updated successfully.";
          }
        } catch (error) {
          save.disabled = false;
          input.disabled = false;
          tableStatus.dataset.error = "true";
          tableStatus.textContent = error.message || "Unable to update the household assignment.";
          console.error("Could not update family assignment:", error);
        }
      });
      return form;
    }

    function createHouseholdCard(household, visibleMembers = household.members) {
      const card = document.createElement("article");
      const heading = document.createElement("div");
      const title = document.createElement("h3");
      const count = document.createElement("span");
      const memberList = document.createElement("ul");

      card.className = "household-card";
      heading.className = "household-heading";
      title.textContent = household.id === null ? "Not assigned" : getHouseholdName(household);
      count.className = "household-count";
      count.textContent = visibleMembers.length < household.members.length
        ? `${visibleMembers.length} of ${household.members.length} members shown`
        : `${household.members.length} ${household.members.length === 1 ? "member" : "members"}`;
      memberList.className = "member-list";

      visibleMembers.forEach((member) => {
        const item = document.createElement("li");
        const row = document.createElement("div");
        const name = document.createElement("span");
        row.className = "member-row";
        name.className = "member-name";
        const role = String(getField(member.record, "familyrole") ?? "").trim()
          || String(getField(member.record, "familyrolename") ?? "").trim()
          || String(getField(member.record, "relationshipstatus") ?? "").trim();
        name.textContent = member.name;
        if (role) {
          const roleLabel = document.createElement("span");
          roleLabel.className = "member-role";
          roleLabel.textContent = role;
          name.append(roleLabel);
        } else {
          const relationship = String(getField(member.record, "relationshiptype") ?? "").trim()
            || String(getField(member.record, "spousename") ?? "").trim();
          if (relationship) {
            const roleLabel = document.createElement("span");
            roleLabel.className = "member-role";
            roleLabel.textContent = relationship;
            name.append(roleLabel);
          }
        }
        row.append(name);
        if (member.id !== null) {
          row.append(createAssignmentControl(member));
        }
        item.append(row);
        memberList.append(item);
      });

      heading.append(title, count);
      card.append(heading);
      if (household.id !== null) card.append(createContactSummary(household));
      card.append(memberList);
      card.dataset.search = `${household.id ?? ""} ${getHouseholdName(household)} ${household.members.map((member) => member.name).join(" ")}`.toLowerCase();
      return card;
    }

    function renderHouseholds() {
      const searchTerm = familySearch.value.trim().toLowerCase();
      const memberEntries = households.flatMap((household) =>
        household.members
          .filter((member) => `${household.id} ${getHouseholdName(household)} ${member.name}`.toLowerCase().includes(searchTerm))
          .map((member) => ({ household, member }))
      );
      if (unassignedMembers.length > 0) {
        const unassignedHousehold = { id: null, members: unassignedMembers };
        memberEntries.push(...unassignedMembers
          .filter((member) => `not assigned ${member.name}`.toLowerCase().includes(searchTerm))
          .map((member) => ({ household: unassignedHousehold, member })));
      }

      const pageCount = Math.max(1, Math.ceil(memberEntries.length / familyPageSize));
      familyPage = Math.min(familyPage, pageCount);
      const firstMember = (familyPage - 1) * familyPageSize;
      const pageEntries = memberEntries.slice(firstMember, firstMember + familyPageSize);
      const pageHouseholds = new Map();
      pageEntries.forEach(({ household, member }) => {
        const group = pageHouseholds.get(household.id) ?? { household, members: [] };
        group.members.push(member);
        pageHouseholds.set(household.id, group);
      });
      householdList.replaceChildren(...[...pageHouseholds.values()].map(({ household, members }) =>
        createHouseholdCard(household, members)
      ));
      const lastMember = Math.min(firstMember + pageEntries.length, memberEntries.length);
      familyPageStatus.textContent = `Page ${familyPage} of ${pageCount}`;
      previousFamilyPageButton.disabled = familyPage <= 1;
      nextFamilyPageButton.disabled = familyPage >= pageCount;
      tableStatus.textContent = memberEntries.length === 0
        ? households.length === 0 && unassignedMembers.length === 0
          ? "No members found."
          : searchTerm ? "No households or members match your search." : ""
        : `Showing ${firstMember + 1}–${lastMember} of ${memberEntries.length} members.`;
    }

    async function loadHouseholds() {
      tableStatus.textContent = "Loading households...";
      tableStatus.removeAttribute("data-error");

      try {
        const response = await fetch("members.php", {
          headers: { Accept: "application/json" }
        });
        const result = await response.json();

        if (!response.ok || !result.success || !Array.isArray(result.members)) {
          throw new Error(result.message || "Unable to retrieve members.");
        }

        const groupedHouseholds = new Map();
        unassignedMembers = [];
        result.members.forEach((record) => {
          const familyId = getField(record, "familyid");
          const memberName = getMemberName(record);
          const memberId = result.primary_key ? record[result.primary_key] : null;
          const member = {
            id: memberId === null || memberId === undefined ? null : String(memberId),
            familyId: familyId === null || String(familyId).trim() === "" ? null : String(familyId).trim(),
            name: memberName,
            record
          };

          if (member.familyId === null) {
            unassignedMembers.push(member);
            return;
          }

          const householdId = member.familyId;
          const members = groupedHouseholds.get(householdId) ?? [];
          members.push(member);
          groupedHouseholds.set(householdId, members);
        });

        households = [...groupedHouseholds.entries()]
          .map(([id, members]) => ({
            id,
            name: String(getField(members[0].record, "familyname") ?? "").trim(),
            members: members.sort((a, b) => a.name.localeCompare(b.name))
          }))
          .sort((a, b) => getHouseholdName(a).localeCompare(getHouseholdName(b), undefined, { numeric: true }));
        householdOptions.replaceChildren(...households.map((household) => {
          const option = document.createElement("option");
          option.value = getHouseholdName(household);
          return option;
        }));
        unassignedMembers.sort((a, b) => a.name.localeCompare(b.name));

        householdTotal.textContent = String(households.length);
        assignedTotal.textContent = String(households.reduce((total, household) => total + household.members.length, 0));
        unassignedTotal.textContent = String(unassignedMembers.length);
        renderHouseholds();
      } catch (error) {
        householdList.replaceChildren();
        tableStatus.dataset.error = "true";
        tableStatus.textContent = "Unable to load households. Check the database connection and try again.";
        console.error("Could not load family households:", error);
      }
    }

    familySearch.addEventListener("input", () => {
      familyPage = 1;
      renderHouseholds();
    });
    previousFamilyPageButton.addEventListener("click", () => {
      if (familyPage > 1) {
        familyPage -= 1;
        renderHouseholds();
      }
    });
    nextFamilyPageButton.addEventListener("click", () => {
      familyPage += 1;
      renderHouseholds();
    });
    loadHouseholds();
  </script>
</body>
</html>
