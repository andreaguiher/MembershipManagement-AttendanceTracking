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
  <title>Services | Messiah Lutheran Church</title>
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
    .services-panel { padding: 26px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .toolbar {
      display: grid;
      grid-template-columns: auto auto minmax(0, 1fr) minmax(190px, 240px);
      gap: 12px;
      margin-bottom: 20px;
    }
    .toolbar input, .toolbar select, .toolbar button {
      width: 100%;
      min-width: 0;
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
      width: auto;
      padding: 0 16px;
      border-color: var(--green-deep);
      color: #fff;
      background: var(--green-deep);
      font-weight: 600;
      cursor: pointer;
    }
    .toolbar button:hover { background: var(--green); }
    .toolbar button:focus-visible, .toolbar input:focus-visible, .toolbar select:focus-visible, .attendance-link:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .search-field { position: relative; }
    .attendance-link {
      display: inline-flex;
      min-height: 44px;
      align-items: center;
      justify-content: center;
      padding: 0 14px;
      border: 1px solid var(--green-deep);
      border-radius: 3px;
      color: var(--green-deep);
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      white-space: nowrap;
    }
    .attendance-link:hover { color: #fff; background: var(--green-deep); }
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
    .service-list { width: 100%; border-collapse: collapse; text-align: left; }
    .service-list th, .service-list td { padding: 11px 14px; border: 1px solid #d7e0d8; font-size: 14px; }
    .service-list th { color: var(--green-deep); background: #eef3ef; font-weight: 700; }
    .service-list tbody tr:nth-child(even) { background: #fafbf9; }
    .service-list th:nth-child(2), .service-list td:nth-child(2) { width: 210px; }
    .service-list th:nth-child(3), .service-list td:nth-child(3) { width: 180px; }
    .service-details summary { color: var(--green-deep); cursor: pointer; font-weight: 600; }
    .service-details dl { display: grid; grid-template-columns: auto 1fr; gap: 5px 12px; margin: 10px 0 0; font-size: 13px; }
    .service-details dt { color: var(--muted); font-weight: 600; }
    .service-details dd { margin: 0; overflow-wrap: anywhere; }
    .table-status { min-height: 20px; margin: 16px 0 0; color: var(--muted); font-size: 13px; }
    .service-dialog { width: min(calc(100% - 32px), 560px); max-height: min(90vh, 820px); padding: 28px 32px 30px; overflow-y: auto; border: 1px solid #d7e0d8; border-radius: 5px; color: var(--ink); background: #fff; box-shadow: 0 12px 36px rgb(32 43 38 / 20%); }
    .service-dialog::backdrop { background: rgb(15 31 26 / 55%); }
    .dialog-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .dialog-heading h2 { margin: 0; color: var(--green-deep); font-size: 24px; }
    .dialog-copy { margin: 8px 0 20px; color: var(--muted); font-size: 14px; line-height: 1.5; }
    .dialog-close { display: grid; width: 38px; height: 38px; flex: 0 0 auto; place-items: center; border: 0; border-radius: 3px; color: var(--muted); background: transparent; font: inherit; font-size: 27px; cursor: pointer; }
    .dialog-close:hover { color: var(--green-deep); background: #eef3ef; }
    .service-field { margin-top: 16px; }
    .service-field label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; text-transform: capitalize; }
    .service-field input, .service-field select, .service-field textarea {
      width: 100%;
      min-height: 44px;
      padding: 9px 12px;
      border: 1px solid #cbd4cd;
      border-radius: 3px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }
    .service-field textarea { min-height: 90px; resize: vertical; }
    .service-field input:focus-visible, .service-field select:focus-visible, .service-field textarea:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .dialog-status { min-height: 20px; margin: 12px 0 0; color: #a42b24; font-size: 13px; }
    .dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
    .dialog-actions button { min-height: 42px; padding: 0 15px; border: 1px solid var(--green-deep); border-radius: 3px; color: #fff; background: var(--green-deep); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
    .dialog-actions button[type="button"] { color: var(--green-deep); background: #fff; }
    .dialog-actions button:disabled { cursor: wait; opacity: 0.7; }
    .footer { width: min(100% - 48px, 1060px); margin: 0 auto; padding: 14px 12px 16px; border-top: 1px solid #dfe7df; color: #858f88; font-size: 11px; text-align: center; }
    .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); }
    @media (max-width: 760px) {
      .content { padding: 0 14px 22px; }
      .services-panel { padding: 19px 14px; }
      .toolbar { grid-template-columns: 1fr; }
      .service-list th, .service-list td { padding: 10px; }
      .service-dialog { padding: 23px 19px; }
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
      .section-nav { overflow-x: auto; justify-content: flex-start; }
      .section-nav a { flex: 0 0 auto; padding: 10px 12px; font-size: 12px; }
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
        <a href="services-page.php" aria-current="page">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

      <section class="services-panel">
        <h2 class="sr-only" id="page-title">Services</h2>
        <div class="toolbar">
          <button id="create-service" type="button">Create New Service</button>
          <a class="attendance-link" href="attendance-page.php">Record attendance</a>
          <div class="search-field">
            <label class="sr-only" for="service-search">Search services</label>
            <input id="service-search" type="search" placeholder="Search Sunday names">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
          </div>
          <label class="sr-only" for="sort-services">Sort services</label>
          <select id="sort-services">
            <option value="date-desc">Date (newest first)</option>
            <option value="date-asc">Date (oldest first)</option>
            <option value="title-asc">Sunday name (A to Z)</option>
            <option value="title-desc">Sunday name (Z to A)</option>
          </select>
        </div>

        <div class="table-wrap">
          <table class="service-list">
            <thead>
              <tr>
                <th scope="col">Sunday Name</th>
                <th scope="col">Date</th>
                <th scope="col">Attendance</th>
                <th scope="col">Report details</th>
              </tr>
            </thead>
            <tbody id="services-list">
              <tr><td colspan="4">Loading services...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="table-status" id="table-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <dialog class="service-dialog" id="service-dialog" aria-labelledby="dialog-title">
      <form id="service-form">
        <div class="dialog-heading">
          <h2 id="dialog-title">Create new service</h2>
          <button class="dialog-close" id="close-dialog" type="button" aria-label="Close dialog">&times;</button>
        </div>
        <p class="dialog-copy">Choose a year and Sunday. The Sunday name will be filled in automatically.</p>
        <div id="service-fields"></div>
        <p class="dialog-status" id="dialog-status" role="status" aria-live="polite"></p>
        <div class="dialog-actions">
          <button id="cancel-service" type="button">Cancel</button>
          <button id="save-service" type="submit">Create service</button>
        </div>
      </form>
    </dialog>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script src="church-calendar.js?v=20261110-sunday-name"></script>
  <script>
    const username = sessionStorage.getItem("churchUsername");
    const serviceList = document.querySelector("#services-list");
    const serviceSearch = document.querySelector("#service-search");
    const sortServices = document.querySelector("#sort-services");
    const tableStatus = document.querySelector("#table-status");
    const serviceDialog = document.querySelector("#service-dialog");
    const serviceForm = document.querySelector("#service-form");
    const serviceFields = document.querySelector("#service-fields");
    const dialogStatus = document.querySelector("#dialog-status");
    const saveServiceButton = document.querySelector("#save-service");
    let services = [];
    let fields = [];
    let memberFieldName = null;
    let memberOptions = [];
    let servicesLoaded = false;
    let serviceDateFieldName = null;
    let serviceTitleFieldName = null;
    let sundayDateSelect = null;
    let sundayNameInput = null;
    let yearInput = null;

    if (username) document.querySelector("#account-name").textContent = username;
    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    function displayDate(value) {
      if (!value) return "—";
      const datePart = String(value).slice(0, 10);
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(datePart);
      if (!match) return String(value);
      return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
        .toLocaleDateString(undefined, { year: "numeric", month: "short", day: "numeric" });
    }

    function formatServiceFieldLabel(value) {
      const label = String(value ?? "")
        .replace(/([a-z0-9])([A-Z])/g, "$1 $2")
        .replace(/[_-]+/g, " ")
        .replace(/\s+/g, " ")
        .trim()
        .toLocaleLowerCase();
      return label ? label[0].toLocaleUpperCase() + label.slice(1) : "";
    }

    function renderServices() {
      const query = serviceSearch.value.trim().toLocaleLowerCase();
      const [sortField, direction] = sortServices.value.split("-");
      const visibleServices = services
        .filter((service) => String(service.title || "").toLocaleLowerCase().includes(query))
        .sort((left, right) => {
          const first = sortField === "title" ? String(left.title || "") : String(left.date || "");
          const second = sortField === "title" ? String(right.title || "") : String(right.date || "");
          const comparison = first.localeCompare(second, undefined, { numeric: true });
          return direction === "desc" ? -comparison : comparison;
        });

      serviceList.replaceChildren();
      if (visibleServices.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 4;
        cell.textContent = servicesLoaded
          ? (services.length === 0 ? "No services have been added yet." : "No services match your search.")
          : "Unable to load services.";
        row.append(cell);
        serviceList.append(row);
        tableStatus.textContent = servicesLoaded ? "" : "Services are unavailable. Check that this page is hosted with PHP.";
        return;
      }

      const fragment = document.createDocumentFragment();
      for (const service of visibleServices) {
        const row = document.createElement("tr");
        const titleCell = document.createElement("td");
        const dateCell = document.createElement("td");
        const attendanceCell = document.createElement("td");
        const detailsCell = document.createElement("td");
        titleCell.textContent = formatSundayServiceName(service.title || `Service ${service.id}`);
        dateCell.textContent = displayDate(service.date);
        attendanceCell.textContent = service.attendance === null || service.attendance === ""
          ? "—"
          : String(service.attendance);
        const details = Array.isArray(service.attendance_details) ? service.attendance_details : [];
        if (details.length > 0) {
          const disclosure = document.createElement("details");
          const summary = document.createElement("summary");
          const list = document.createElement("dl");
          disclosure.className = "service-details";
          summary.textContent = `View ${details.length} detail${details.length === 1 ? "" : "s"}`;
          details.forEach((detail) => {
            const label = document.createElement("dt");
            const value = document.createElement("dd");
            label.textContent = detail.label;
            value.textContent = detail.value;
            list.append(label, value);
          });
          disclosure.append(summary, list);
          detailsCell.append(disclosure);
        } else {
          detailsCell.textContent = "—";
        }
        row.append(titleCell, dateCell, attendanceCell, detailsCell);
        fragment.append(row);
      }
      serviceList.append(fragment);
      tableStatus.textContent = `${visibleServices.length} ${visibleServices.length === 1 ? "service" : "services"}`;
    }

    function createFieldInput(field) {
      if (field.name === serviceDateFieldName) {
        const select = document.createElement("select");
        select.name = field.name;
        select.required = true;
        select.add(new Option("Select a Sunday", ""));
        select.addEventListener("change", updateSundayName);
        sundayDateSelect = select;
        return select;
      }

      if (field.name === memberFieldName) {
        const select = document.createElement("select");
        select.name = field.name;
        select.required = field.required;
        select.add(new Option(
          memberOptions.length > 0 ? "Select a member" : "No members available",
          ""
        ));
        for (const member of memberOptions) {
          select.add(new Option(member.name, member.id));
        }
        return select;
      }

      if (field.name === serviceTitleFieldName && serviceDateFieldName) {
        const input = document.createElement("input");
        input.name = field.name;
        input.type = "text";
        input.required = true;
        input.readOnly = true;
        input.autocomplete = "off";
        sundayNameInput = input;
        return input;
      }

      if (field.enum_values.length > 0) {
        const select = document.createElement("select");
        select.name = field.name;
        select.required = field.required;
        if (!field.required) {
          const blankOption = document.createElement("option");
          blankOption.value = "";
          blankOption.textContent = "Select an option";
          select.append(blankOption);
        }
        for (const value of field.enum_values) {
          const option = document.createElement("option");
          option.value = value;
          option.textContent = formatServiceFieldLabel(value);
          select.append(option);
        }
        return select;
      }

      const type = field.type.toLowerCase();
      if (/\btext\b/.test(type)) {
        const textarea = document.createElement("textarea");
        textarea.name = field.name;
        textarea.required = field.required;
        return textarea;
      }

      const input = document.createElement("input");
      input.name = field.name;
      input.required = field.required;
      const length = /^(?:var)?char\((\d+)\)/i.exec(field.type);
      if (length) input.maxLength = Number(length[1]);
      if (/^(?:date)/.test(type) && !/^datetime|^timestamp/.test(type)) {
        input.type = "date";
      } else if (/^(?:datetime|timestamp)/.test(type)) {
        input.type = "datetime-local";
      } else if (/^(?:time)/.test(type)) {
        input.type = "time";
      } else if (/^(?:tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double)/.test(type)) {
        input.type = "number";
        if (/^(?:tinyint|smallint|mediumint|int|integer|bigint)/.test(type)) input.step = "1";
        else input.step = "any";
      } else {
        input.type = "text";
      }
      return input;
    }

    function renderServiceFields() {
      serviceFields.replaceChildren();
      sundayDateSelect = null;
      sundayNameInput = null;
      yearInput = null;
      const visibleFields = fields.filter((field) =>
        !field.auto_fill || (
          serviceDateFieldName &&
          (field.name === serviceDateFieldName || field.name === serviceTitleFieldName)
        )
      );
      for (const field of visibleFields) {
        const wrapper = document.createElement("div");
        const label = document.createElement("label");
        const input = createFieldInput(field);
        wrapper.className = "service-field";
        label.htmlFor = `service-field-${field.name}`;
        label.textContent = field.name === serviceDateFieldName
          ? "Sunday"
          : field.name === serviceTitleFieldName && serviceDateFieldName
            ? "Sunday Name"
            : field.name === memberFieldName
              ? "Member Name"
              : formatServiceFieldLabel(field.label || field.name);
        input.id = label.htmlFor;

        if (field.name === serviceDateFieldName) {
          const yearWrapper = document.createElement("div");
          const yearLabel = document.createElement("label");
          yearInput = document.createElement("input");
          yearWrapper.className = "service-field";
          yearLabel.htmlFor = "service-year";
          yearLabel.textContent = "Year";
          yearInput.id = "service-year";
          yearInput.type = "number";
          yearInput.min = "1900";
          yearInput.max = "9999";
          yearInput.step = "1";
          yearInput.required = true;
          yearInput.value = String(new Date().getFullYear());
          yearInput.addEventListener("input", populateSundayOptions);
          yearWrapper.append(yearLabel, yearInput);
          serviceFields.append(yearWrapper);
        }

        wrapper.append(label, input);
        serviceFields.append(wrapper);
      }

      populateSundayOptions();
    }

    function updateSundayName() {
      if (!sundayDateSelect || !sundayNameInput) return;
      const selectedSunday = sundayDateSelect.selectedOptions[0]?.dataset.sundayName || "";
      sundayNameInput.value = selectedSunday;
    }

    function populateSundayOptions() {
      if (!sundayDateSelect || !yearInput) return;
      sundayDateSelect.replaceChildren(new Option("Select a Sunday", ""));
      if (sundayNameInput) sundayNameInput.value = "";

      const year = Number(yearInput.value);
      if (!yearInput.validity.valid || !Number.isInteger(year) || year < 1900 || year > 9999) {
        sundayDateSelect.disabled = true;
        return;
      }

      for (const sunday of churchSundayCalendar(year)) {
        const option = new Option(displayDate(sunday.date), sunday.date);
        option.dataset.sundayName = sunday.name;
        sundayDateSelect.add(option);
      }
      sundayDateSelect.disabled = false;
    }

    async function requestServices(method = "GET", body = null) {
      let response;
      try {
        response = await fetch("services.php", {
          method,
          headers: { Accept: "application/json", "Content-Type": "application/json" },
          ...(body ? { body: JSON.stringify(body) } : {})
        });
      } catch (error) {
        throw new Error("Unable to reach the service endpoint. Check that this page is hosted with PHP.");
      }

      let result;
      try {
        result = await response.json();
      } catch (error) {
        throw new Error("The service endpoint did not return JSON. Check that this page is hosted with PHP.");
      }
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Unable to manage services.");
      }
      return result;
    }

    async function loadServices() {
      tableStatus.textContent = "Loading services...";
      try {
        const result = await requestServices();
        services = result.services;
        fields = result.fields;
        serviceDateFieldName = result.date_field;
        serviceTitleFieldName = result.title_field;
        memberFieldName = result.member_field;
        memberOptions = result.member_options;
        servicesLoaded = true;
        renderServiceFields();
        renderServices();
        document.querySelector("#create-service").disabled = fields.length === 0;
      } catch (error) {
        servicesLoaded = false;
        services = [];
        renderServices();
        tableStatus.textContent = error.message;
        document.querySelector("#create-service").disabled = true;
      }
    }

    document.querySelector("#create-service").addEventListener("click", () => {
      dialogStatus.textContent = "";
      serviceForm.reset();
      populateSundayOptions();
      serviceDialog.showModal();
      const firstField = serviceFields.querySelector("input, select, textarea");
      if (firstField) firstField.focus();
    });
    document.querySelector("#close-dialog").addEventListener("click", () => serviceDialog.close());
    document.querySelector("#cancel-service").addEventListener("click", () => serviceDialog.close());
    serviceSearch.addEventListener("input", renderServices);
    sortServices.addEventListener("change", renderServices);

    serviceForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      saveServiceButton.disabled = true;
      dialogStatus.textContent = "";
      const data = new FormData(serviceForm);
      const values = {};
      for (const [name, originalValue] of data.entries()) {
        const value = typeof originalValue === "string" ? originalValue.trim() : originalValue;
        values[name] = value.includes("T") && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(value)
          ? value.replace("T", " ")
          : value;
      }

      try {
        await requestServices("POST", { fields: values });
        serviceDialog.close();
        await loadServices();
      } catch (error) {
        dialogStatus.textContent = error.message;
      } finally {
        saveServiceButton.disabled = false;
      }
    });

    loadServices();
  </script>
</body>
</html>
