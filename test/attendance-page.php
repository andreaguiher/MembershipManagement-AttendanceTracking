<?php
require_once "auth.php";
require_authenticated_user();
if (!isset($_SESSION["csv_import_token"])) {
    $_SESSION["csv_import_token"] = bin2hex(random_bytes(32));
}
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
    .brand-mark { display: grid; width: 48px; height: 48px; flex: 0 0 auto; place-items: center; border: 1px solid rgb(255 255 255 / 62%); border-radius: 50%; font-family: var(--serif); font-size: 22px; }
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
    .attendance-import { margin: 0 0 24px; padding: 18px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fafbf9; }
    .attendance-import h3 { margin: 0 0 7px; color: var(--green-deep); font-size: 18px; }
    .attendance-import p { margin: 0 0 12px; color: var(--muted); font-size: 13px; line-height: 1.5; }
    .attendance-import input { max-width: 100%; font: inherit; }
    .attendance-import button { min-height: 40px; margin: 12px 8px 0 0; padding: 0 14px; border: 1px solid var(--green-deep); border-radius: 3px; color: #fff; background: var(--green-deep); font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
    .attendance-import button:disabled { cursor: wait; opacity: 0.65; }
    .attendance-import-status { margin-top: 12px !important; }
    .attendance-import-status[data-error="true"], .attendance-import-errors { color: #a42b24; }
    .attendance-import-status[data-success="true"] { color: var(--green-deep); }
    .attendance-import-errors { margin: 8px 0 0; padding-left: 22px; font-size: 13px; }
    .attendance-field { margin-top: 18px; }
    .attendance-field label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; }
    .attendance-field select, .attendance-field input { width: 100%; min-height: 46px; padding: 0 12px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; font-size: 14px; }
    .attendance-field input:disabled, .attendance-field select:disabled { color: var(--muted); background: #f5f6f4; }
    .attendance-field input:focus-visible, .attendance-field select:focus-visible, .primary-button:focus-visible, .sign-out:focus-visible, .section-nav a:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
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
      .history-panel { padding: 19px 14px; }
      .attendance-history th, .attendance-history td { padding: 10px; }
      .footer { width: calc(100% - 28px); }
    }
    @media (max-width: 600px) {
      .topbar { min-height: 76px; gap: 12px; padding: 10px 16px; }
      .brand { gap: 9px; }
      .brand-mark { width: 40px; height: 40px; font-size: 18px; }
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
        <span class="brand-mark" aria-hidden="true">M</span>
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
        <section class="attendance-import" aria-labelledby="attendance-import-title">
          <h3 id="attendance-import-title">Import attendance totals</h3>
          <p>Choose your attendance spreadsheet to get started. We’ll import TOTAL and the report details you’ve filled in. Dates without a matching service are added as Sunday Service.</p>
          <form id="attendance-import-form">
            <input name="csrf_token" type="hidden" value="<?= htmlspecialchars($_SESSION["csv_import_token"], ENT_QUOTES, "UTF-8") ?>">
            <label for="attendance-import-file">Attendance spreadsheet</label>
            <input id="attendance-import-file" name="file" type="file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required>
            <div>
              <button id="preview-attendance-import" type="submit">Preview and validate</button>
              <button id="confirm-attendance-import" type="button" hidden>Import attendance totals</button>
            </div>
            <p class="attendance-import-status" id="attendance-import-status" role="status" aria-live="polite"></p>
            <ul class="attendance-import-errors" id="attendance-import-errors"></ul>
          </form>
        </section>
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
            <p class="attendance-help">Use a whole number of zero or more. Leave the field unchanged to preserve a recorded total; enter a new value to replace it.</p>
          </div>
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
    const selectedService = document.querySelector("#selected-service");
    const formStatus = document.querySelector("#form-status");
    const saveButton = document.querySelector("#save-attendance");
    const attendanceForm = document.querySelector("#attendance-form");
    const historyList = document.querySelector("#history-list");
    const historyStatus = document.querySelector("#history-status");
    const attendanceImportForm = document.querySelector("#attendance-import-form");
    const attendanceImportFile = document.querySelector("#attendance-import-file");
    const attendanceImportStatus = document.querySelector("#attendance-import-status");
    const attendanceImportErrors = document.querySelector("#attendance-import-errors");
    const previewAttendanceImportButton = document.querySelector("#preview-attendance-import");
    const confirmAttendanceImportButton = document.querySelector("#confirm-attendance-import");
    let services = [];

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

    function renderAttendanceImportResult(result) {
      attendanceImportStatus.removeAttribute("data-error");
      attendanceImportStatus.removeAttribute("data-success");
      attendanceImportStatus.textContent = result.message
        || `${result.valid_rows} of ${result.total_rows} rows are ready to import.`;
      if (result.ignored_rows > 0) {
        attendanceImportStatus.textContent += ` ${result.ignored_rows} blank rows skipped.`;
      }
      if (result.missing_totals > 0) {
        attendanceImportStatus.textContent += ` ${result.missing_totals} rows without an attendance total skipped.`;
      }
      if (result.errors?.length) attendanceImportStatus.dataset.error = "true";
      else attendanceImportStatus.dataset.success = "true";
      attendanceImportErrors.replaceChildren();
      (result.errors || []).slice(0, 8).forEach((issue) => {
        const item = document.createElement("li");
        item.textContent = `Row ${issue.row}: ${issue.message}`;
        attendanceImportErrors.append(item);
      });
      if ((result.errors || []).length > 8) {
        const item = document.createElement("li");
        item.textContent = `And ${(result.errors || []).length - 8} more row errors.`;
        attendanceImportErrors.append(item);
      }
      confirmAttendanceImportButton.hidden = result.success !== true
        || result.errors?.length > 0
        || !(result.valid_rows > 0);
    }

    async function submitAttendanceImport(action) {
      const formData = new FormData(attendanceImportForm);
      formData.append("action", action);
      const response = await fetch("import-attendance.php", {
        method: "POST",
        headers: { Accept: "application/json" },
        body: formData
      });
      let result;
      try {
        result = await response.json();
      } catch {
        throw new Error("The attendance import service did not return a valid response.");
      }
      if (!response.ok || !result.success) {
        renderAttendanceImportResult(result);
        throw new Error(result.message || "Unable to import attendance totals.");
      }
      renderAttendanceImportResult(result);
      return result;
    }

    attendanceImportFile.addEventListener("change", () => {
      confirmAttendanceImportButton.hidden = true;
      attendanceImportStatus.textContent = "";
      attendanceImportStatus.removeAttribute("data-error");
      attendanceImportStatus.removeAttribute("data-success");
      attendanceImportErrors.replaceChildren();
    });

    attendanceImportForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!attendanceImportFile.files[0]) return;
      previewAttendanceImportButton.disabled = true;
      confirmAttendanceImportButton.hidden = true;
      attendanceImportStatus.textContent = "Checking CSV rows...";
      try {
        const result = await submitAttendanceImport("preview");
        attendanceImportStatus.textContent = `${result.valid_rows} row${result.valid_rows === 1 ? "" : "s"} ready to import.`
          + (result.create_count > 0 ? ` ${result.create_count} new service${result.create_count === 1 ? "" : "s"} will be added.` : "")
          + (result.update_count > 0 ? ` ${result.update_count} existing service${result.update_count === 1 ? "" : "s"} will be updated.` : "")
          + (result.ignored_rows > 0 ? ` ${result.ignored_rows} blank rows skipped.` : "")
          + (result.missing_totals > 0 ? ` ${result.missing_totals} rows without an attendance total skipped.` : "");
      } catch (error) {
        attendanceImportStatus.dataset.error = "true";
        attendanceImportStatus.textContent = error.message;
        console.error("Could not preview attendance import:", error);
      } finally {
        previewAttendanceImportButton.disabled = false;
      }
    });

    confirmAttendanceImportButton.addEventListener("click", async () => {
      if (!attendanceImportFile.files[0]) return;
      confirmAttendanceImportButton.disabled = true;
      previewAttendanceImportButton.disabled = true;
      try {
        const result = await submitAttendanceImport("import");
        attendanceImportStatus.dataset.success = "true";
        attendanceImportStatus.textContent = result.message;
        confirmAttendanceImportButton.hidden = true;
        attendanceImportFile.value = "";
        await loadServices();
      } catch (error) {
        attendanceImportStatus.dataset.error = "true";
        attendanceImportStatus.textContent = error.message;
        console.error("Could not import attendance totals:", error);
      } finally {
        confirmAttendanceImportButton.disabled = false;
        previewAttendanceImportButton.disabled = false;
      }
    });

    serviceSelect.addEventListener("change", updateSelectedService);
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
          attendance: attendanceCount.value
        });
        const selected = getSelectedService();
        if (selected === null) {
          throw new Error("The selected service is no longer available.");
        }
        selected.attendance = Number(attendanceCount.value);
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
