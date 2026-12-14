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
  <title>Record Attendance | Messiah Lutheran Church</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Libre+Baskerville:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="common.css">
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
    .page-heading { margin-bottom: 24px; }
    .page-heading h1 { margin: 0; color: var(--green-deep); font-family: var(--serif); font-size: clamp(28px, 4vw, 38px); }
    .page-heading p { max-width: 680px; margin: 8px 0 0; color: var(--muted); font-size: 15px; line-height: 1.55; }
    .attendance-panel { max-width: 720px; padding: 26px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .attendance-panel h2 { margin: 0 0 8px; color: var(--green-deep); font-size: 22px; }
    .panel-copy { margin: 0 0 22px; color: var(--muted); font-size: 14px; line-height: 1.5; }
    .attendance-field { margin-top: 18px; }
    .attendance-field label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; }
    .attendance-field select, .attendance-field input, .attendance-field textarea { width: 100%; min-height: 46px; padding: 0 12px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; font-size: 14px; }
    .attendance-field textarea { min-height: 90px; padding: 10px 12px; resize: vertical; }
    .attendance-details { margin-top: 20px; padding: 16px; border: 1px solid #d7e0d8; border-radius: 4px; }
    .attendance-details legend { padding: 0 8px; color: var(--green-deep); font-weight: 700; }
    .attendance-details-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; }
    .attendance-details-fields .attendance-field { margin-top: 0; min-width: 0; }
    .attendance-details-fields .attendance-field.is-wide { grid-column: 1 / -1; }
    .attendance-field input:disabled, .attendance-field select:disabled, .attendance-field textarea:disabled { color: var(--muted); background: #f5f6f4; }
    .attendance-field input:focus-visible, .attendance-field select:focus-visible, .attendance-field textarea:focus-visible, .primary-button:focus-visible, .sign-out:focus-visible, .section-nav a:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .attendance-help { margin: 7px 0 0; color: var(--muted); font-size: 12px; line-height: 1.5; }
    .selected-service { min-height: 20px; margin: 14px 0 0; color: var(--muted); font-size: 13px; }
    .form-status { min-height: 20px; margin: 16px 0 0; color: var(--muted); font-size: 13px; }
    .form-status[data-error="true"] { color: #a42b24; }
    .form-status[data-success="true"] { color: var(--green-deep); }
    .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
    .primary-button { min-height: 42px; padding: 0 16px; border: 1px solid var(--green-deep); border-radius: 3px; color: #fff; background: var(--green-deep); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
    .primary-button:hover { background: var(--green); }
    .primary-button:disabled { cursor: wait; opacity: 0.65; }
    .history-panel { margin-top: 20px; padding: 24px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .history-panel h2 { margin: 0 0 16px; color: var(--green-deep); font-size: 20px; }
    .table-wrap { overflow-x: auto; }
    .attendance-history { width: 100%; border-collapse: collapse; text-align: left; }
    .attendance-history th, .attendance-history td { padding: 11px 14px; border: 1px solid #d7e0d8; font-size: 14px; }
    .attendance-history th { color: var(--green-deep); background: #eef3ef; font-weight: 700; }
    .attendance-history tbody tr:nth-child(even) { background: #fafbf9; }
    .history-status { min-height: 20px; margin: 14px 0 0; color: var(--muted); font-size: 13px; }
    .history-status[data-error="true"] { color: #a42b24; }
    .footer { width: min(100% - 48px, 1060px); margin: 0 auto; padding: 14px 12px 16px; border-top: 1px solid #dfe7df; color: #858f88; font-size: 11px; text-align: center; }
    @media (max-width: 760px) {
      .content { padding: 0 14px 22px; }
      .section-nav { overflow-x: auto; justify-content: flex-start; }
      .section-nav a { flex: 0 0 auto; padding: 10px 12px; font-size: 12px; }
      .attendance-panel { padding: 21px 16px; }
      .attendance-details-fields { grid-template-columns: 1fr; }
      .attendance-details-fields .attendance-field.is-wide { grid-column: auto; }
      .history-panel { padding: 19px 14px; }
      .attendance-history th, .attendance-history td { padding: 10px; }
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
        <a href="members-page.php">Members</a>
        <a href="families-page.php">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

      <div class="page-heading">
        <h1 id="page-title">Record attendance</h1>
        <p>Enter the total number of people who attended a service. This records a service headcount, not attendance for individual members.</p>
      </div>

      <section class="attendance-panel" aria-labelledby="attendance-form-title">
        <h2 id="attendance-form-title">Service headcount</h2>
        <p class="panel-copy">Choose a service and enter its attendance total. Saving replaces the current total for that service.</p>
        <form id="attendance-form">
          <div class="attendance-field">
            <label for="service-select">Service</label>
            <select id="service-select" name="service_id" required disabled>
              <option value="">Loading services...</option>
            </select>
          </div>
          <p class="selected-service" id="selected-service" aria-live="polite"></p>
          <div class="attendance-field">
            <label for="attendance-count">Attendance count</label>
            <input id="attendance-count" name="attendance" type="number" min="0" step="1" inputmode="numeric" placeholder="Enter the total headcount" required disabled>
            <p class="attendance-help">Enter a whole number, or edit a numeric detail below to calculate the total automatically. If you leave numeric details unchanged, your headcount entry is saved as entered.</p>
          </div>
          <fieldset class="attendance-details" id="attendance-details" hidden>
            <legend>Attendance details</legend>
            <div class="attendance-details-fields" id="attendance-details-fields"></div>
          </fieldset>
          <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
          <div class="form-actions">
            <button class="primary-button" id="save-attendance" type="submit" disabled>Save attendance</button>
          </div>
        </form>
      </section>

      <section class="history-panel" aria-labelledby="history-title">
        <h2 id="history-title">Service attendance history</h2>
        <div class="table-wrap">
          <table class="attendance-history">
            <thead>
              <tr>
                <th scope="col">Service</th>
                <th scope="col">Date</th>
                <th scope="col">Headcount</th>
              </tr>
            </thead>
            <tbody id="history-list">
              <tr><td colspan="3">Loading attendance records...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="history-status" id="history-status" role="status" aria-live="polite"></p>
      </section>
    </section>

    <footer class="footer">Messiah Lutheran Church</footer>
  </main>

  <script>
    const username = sessionStorage.getItem("churchUsername");
    const serviceSelect = document.querySelector("#service-select");
    const attendanceCount = document.querySelector("#attendance-count");
    const attendanceDetails = document.querySelector("#attendance-details");
    const attendanceDetailsFields = document.querySelector("#attendance-details-fields");
    const selectedService = document.querySelector("#selected-service");
    const formStatus = document.querySelector("#form-status");
    const saveButton = document.querySelector("#save-attendance");
    const attendanceForm = document.querySelector("#attendance-form");
    const historyList = document.querySelector("#history-list");
    const historyStatus = document.querySelector("#history-status");
    let services = [];
    let attendanceFieldDefinitions = [];
    let attendanceDetailsChangedFields = new Set();
    let attendanceBreakdownEdited = false;

    if (username) document.querySelector("#account-name").textContent = username;
    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    async function requestServices(method = "GET", body = null) {
      const response = await fetch("services.php", {
        method,
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        ...(body ? { body: JSON.stringify(body) } : {})
      });
      let result;
      try {
        result = await response.json();
      } catch (error) {
        throw new Error("The service endpoint did not return a valid response.");
      }
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Unable to manage service attendance.");
      }
      return result;
    }

    function getSelectedService() {
      return services.find((service) => String(service.id) === serviceSelect.value) ?? null;
    }

    function renderAttendanceDetails(service) {
      const currentDetails = new Map(
        (service?.attendance_details ?? []).map((detail) => [detail.key, detail.value])
      );
      attendanceDetailsChangedFields = new Set();
      attendanceBreakdownEdited = false;
      attendanceDetailsFields.replaceChildren(...attendanceFieldDefinitions.map((definition) => {
        const wrapper = document.createElement("div");
        wrapper.className = "attendance-field";
        if (definition.key === "notes") wrapper.classList.add("is-wide");

        const label = document.createElement("label");
        const fieldId = `attendance-detail-${definition.key}`;
        label.htmlFor = fieldId;
        label.textContent = definition.label;

        const field = definition.key === "notes"
          ? document.createElement("textarea")
          : document.createElement("input");
        field.id = fieldId;
        field.name = `details[${definition.key}]`;
        field.dataset.attendanceDetail = definition.key;
        field.disabled = service === null;
        field.value = currentDetails.get(definition.key) ?? "";
        if (
          definition.key === "total_in_person" &&
          attendanceFieldDefinitions.some((item) =>
            item.key === "in_person" || item.key === "choir_musician"
          )
        ) {
          field.readOnly = true;
        }
        if (definition.numeric) {
          field.type = "text";
          field.inputMode = "numeric";
          field.pattern = "[0-9]*";
          field.title = "Enter a whole number of zero or more.";
        }

        wrapper.append(label, field);
        return wrapper;
      }));
      attendanceDetails.hidden = attendanceFieldDefinitions.length === 0;
      updateAttendanceCountFromDetails();
    }

    function updateAttendanceCountFromDetails(editedKey = null) {
      const detailValues = new Map(
        [...attendanceDetailsFields.querySelectorAll("[data-attendance-detail]")]
          .map((field) => [field.dataset.attendanceDetail, field.value.trim()])
      );
      if (editedKey === null) {
        attendanceCount.readOnly = false;
        return;
      }

      const getCount = (key) => {
        const value = detailValues.get(key) ?? "";
        return /^\d+$/.test(value) ? BigInt(value) : 0n;
      };
      const hasInPersonComponents = attendanceFieldDefinitions.some((definition) =>
        definition.key === "in_person" || definition.key === "choir_musician"
      );
      const totalInPerson = hasInPersonComponents
        ? getCount("in_person") + getCount("choir_musician")
        : getCount("total_in_person");
      const totalInPersonField = attendanceDetailsFields.querySelector(
        '[data-attendance-detail="total_in_person"]'
      );
      if (hasInPersonComponents && totalInPersonField) {
        totalInPersonField.value = String(totalInPerson);
      }
      attendanceCount.value = String(
        totalInPerson + getCount("zoom") + getCount("others")
      );
      attendanceCount.readOnly = true;
    }

    function renderHistory() {
      const sortedServices = services.slice().sort((left, right) =>
        String(right.date ?? "").localeCompare(String(left.date ?? ""))
        || String(right.id).localeCompare(String(left.id), undefined, { numeric: true })
      );
      historyList.replaceChildren();
      if (sortedServices.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 3;
        cell.textContent = "No services have been added yet.";
        row.append(cell);
        historyList.append(row);
        return;
      }

      sortedServices.forEach((service) => {
        const row = document.createElement("tr");
        const titleCell = document.createElement("td");
        const dateCell = document.createElement("td");
        const attendanceCell = document.createElement("td");
        titleCell.textContent = service.title || `Service ${service.id}`;
        dateCell.textContent = service.date ? String(service.date).slice(0, 10) : "—";
        attendanceCell.textContent = service.attendance === null || service.attendance === ""
          ? "Not recorded"
          : String(service.attendance);
        row.append(titleCell, dateCell, attendanceCell);
        historyList.append(row);
      });
    }

    function updateSelectedService() {
      const service = getSelectedService();
      selectedService.textContent = service
        ? `Current attendance: ${service.attendance === null || service.attendance === "" ? "Not recorded" : service.attendance}`
        : "";
      attendanceCount.value = service && service.attendance !== null && service.attendance !== ""
        ? String(service.attendance)
        : "";
      attendanceCount.disabled = service === null;
      saveButton.disabled = service === null;
      renderAttendanceDetails(service);
      formStatus.textContent = "";
      formStatus.removeAttribute("data-error");
      formStatus.removeAttribute("data-success");
    }

    async function loadServices() {
      try {
        const requestedService = new URLSearchParams(window.location.search).get("service");
        const previousSelection = serviceSelect.value;
        const result = await requestServices();
        services = result.services;
        attendanceFieldDefinitions = result.attendance_available && Array.isArray(result.attendance_fields)
          ? result.attendance_fields
          : [];
        historyStatus.textContent = "";
        historyStatus.removeAttribute("data-error");
        if (!result.attendance_available) {
          historyList.replaceChildren();
          const row = document.createElement("tr");
          const cell = document.createElement("td");
          cell.colSpan = 3;
          cell.textContent = "Attendance totals are not available for the current service table.";
          row.append(cell);
          historyList.append(row);
          serviceSelect.replaceChildren(new Option("Attendance count unavailable", ""));
          selectedService.textContent = "The SERVICES table does not have an attendance count field.";
          renderAttendanceDetails(null);
          formStatus.dataset.error = "true";
          formStatus.textContent = "Attendance cannot be recorded until the service table includes an attendance count field.";
          return;
        }
        renderHistory();
        if (services.length === 0) {
          serviceSelect.replaceChildren(new Option("No services are available", ""));
          selectedService.textContent = "Create a service before recording its attendance.";
          return;
        }

        const options = [new Option("Choose a service", "")];
        services.forEach((service) => {
          const date = service.date ? ` — ${String(service.date).slice(0, 10)}` : "";
          options.push(new Option(`${service.title || `Service ${service.id}`}${date}`, String(service.id)));
        });
        serviceSelect.replaceChildren(...options);
        serviceSelect.disabled = false;
        const selectedId = [previousSelection, requestedService].find((candidate) =>
          candidate && services.some((service) => String(service.id) === candidate)
        );
        serviceSelect.value = selectedId || "";
        updateSelectedService();
      } catch (error) {
        attendanceDetails.hidden = true;
        serviceSelect.replaceChildren(new Option("Unable to load services", ""));
        historyList.replaceChildren();
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 3;
        cell.textContent = "Unable to load previous attendance records.";
        row.append(cell);
        historyList.append(row);
        selectedService.textContent = error.message;
        formStatus.dataset.error = "true";
        formStatus.textContent = "Services are unavailable. Check the database connection and try again.";
        historyStatus.dataset.error = "true";
        historyStatus.textContent = "Unable to load previous attendance records.";
        console.error("Could not load attendance services:", error);
      }
    }

    serviceSelect.addEventListener("change", updateSelectedService);
    attendanceDetailsFields.addEventListener("input", (event) => {
      const field = event.target;
      const key = field?.dataset?.attendanceDetail;
      if (!key) return;
      attendanceDetailsChangedFields.add(key);
      const definition = attendanceFieldDefinitions.find((item) => item.key === key);
      if (definition?.numeric) {
        attendanceBreakdownEdited = true;
        updateAttendanceCountFromDetails(key);
      }
    });
    attendanceForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!attendanceForm.reportValidity()) return;
      saveButton.disabled = true;
      formStatus.textContent = "";
      formStatus.removeAttribute("data-error");
      formStatus.removeAttribute("data-success");
      try {
        const result = await requestServices("PUT", {
          service_id: serviceSelect.value,
          attendance: attendanceCount.value,
          details: Object.fromEntries(
            [...attendanceDetailsFields.querySelectorAll("[data-attendance-detail]")]
              .filter((field) => attendanceDetailsChangedFields.has(field.dataset.attendanceDetail))
              .map((field) => [field.dataset.attendanceDetail, field.value])
          ),
          details_changed: attendanceDetailsChangedFields.size > 0,
          recalculate_total: attendanceBreakdownEdited
        });
        const selected = getSelectedService();
        if (selected === null) {
          throw new Error("The selected service is no longer available.");
        }
        selected.attendance = Number(result.attendance);
        selected.attendance_details = attendanceFieldDefinitions
          .map((definition) => ({
            key: definition.key,
            label: definition.label,
            value: attendanceDetailsFields.querySelector(
              `[data-attendance-detail="${definition.key}"]`
            )?.value ?? ""
          }))
          .filter((detail) => detail.value !== "");
        updateSelectedService();
        renderHistory();
        formStatus.dataset.success = "true";
        formStatus.textContent = result.message || "Attendance recorded successfully.";
      } catch (error) {
        formStatus.dataset.error = "true";
        formStatus.textContent = error.message;
        console.error("Could not record service attendance:", error);
      } finally {
        saveButton.disabled = getSelectedService() === null;
      }
    });

    loadServices();
  </script>
</body>
</html>
