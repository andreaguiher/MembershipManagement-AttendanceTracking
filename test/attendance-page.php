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
    .page-heading { position: relative; min-height: 52px; margin-bottom: 24px; padding-right: 52px; }
    .attendance-close {
      position: absolute;
      top: 0;
      right: 0;
      display: grid;
      width: 38px;
      height: 38px;
      place-items: center;
      border: 0;
      border-radius: 3px;
      color: var(--muted);
      background: transparent;
      font: inherit;
      font-size: 27px;
      line-height: 1;
      text-decoration: none;
    }
    .attendance-close:hover { color: var(--green-deep); background: #eef3ef; }
    .attendance-close:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
    .page-heading h1 { margin: 0; color: var(--green-deep); font-family: var(--serif); font-size: clamp(28px, 4vw, 38px); }
    .page-heading p { max-width: 680px; margin: 8px 0 0; color: var(--muted); font-size: 15px; line-height: 1.55; }
    .attendance-panel { width: 100%; padding: 26px; border: 1px solid #d7e0d8; border-radius: 4px; background: #fff; box-shadow: 0 8px 25px rgb(32 43 38 / 5%); }
    .attendance-panel h2 { margin: 0 0 8px; color: var(--green-deep); font-size: 22px; }
    .panel-copy { margin: 0 0 22px; color: var(--muted); font-size: 14px; line-height: 1.5; }
    .attendance-field { margin-top: 18px; }
    .attendance-field label { display: block; margin-bottom: 7px; font-size: 14px; font-weight: 600; }
    .attendance-field select, .attendance-field input, .attendance-field textarea { width: 100%; min-height: 46px; padding: 0 12px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; font-size: 14px; }
    .service-selection-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .service-selection-fields > .attendance-field { min-width: 0; margin-top: 0; }
    .service-date-field input[readonly] { color: var(--ink); background: #f5f6f4; }
    .attendance-field textarea { min-height: 90px; padding: 10px 12px; resize: vertical; }
    .attendance-details { margin-top: 20px; padding: 16px; border: 1px solid #d7e0d8; border-radius: 4px; }
    .attendance-details legend { padding: 0 8px; color: var(--green-deep); font-weight: 700; }
    .attendance-details-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; }
    .attendance-details-fields .attendance-field { margin-top: 0; }
    .attendance-details-fields .attendance-field.is-wide { grid-column: 1 / -1; }
    .service-picker { position: relative; }
    .service-picker-button { width: 100%; min-height: 46px; padding: 0 38px 0 12px; border: 1px solid #cbd4cd; border-radius: 3px; color: var(--ink); background: #fff; font: inherit; font-size: 14px; text-align: left; cursor: pointer; }
    .service-picker-button::after { position: absolute; top: 19px; right: 14px; width: 8px; height: 8px; border-right: 1px solid currentColor; border-bottom: 1px solid currentColor; content: ""; transform: rotate(45deg); }
    .service-picker-button:disabled { color: var(--muted); background: #f5f6f4; cursor: not-allowed; }
    .service-picker-options { position: absolute; z-index: 2; top: calc(100% + 4px); right: 0; left: 0; max-height: 220px; overflow-y: auto; border: 1px solid #cbd4cd; border-radius: 3px; background: #fff; box-shadow: 0 8px 20px rgb(32 43 38 / 14%); }
    .service-picker-options[hidden] { display: none; }
    .service-picker-option { display: block; width: 100%; padding: 10px 12px; border: 0; color: var(--ink); background: #fff; font: inherit; font-size: 14px; text-align: left; cursor: pointer; }
    .service-picker-option[aria-selected="true"], .service-picker-option[aria-current="true"], .service-picker-option:hover, .service-picker-option:focus { background: #eef3ef; }
    .service-picker-source { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); clip-path: inset(50%); white-space: nowrap; }
    .attendance-field input:disabled, .attendance-field select:disabled { color: var(--muted); background: #f5f6f4; }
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
    .footer { width: min(100% - 48px, 1060px); margin: 0 auto; padding: 14px 12px 16px; border-top: 1px solid #dfe7df; color: #858f88; font-size: 11px; text-align: center; }
    @media (max-width: 760px) {
      .content { padding: 0 14px 22px; }
      .section-nav { overflow-x: auto; justify-content: flex-start; }
      .section-nav a { flex: 0 0 auto; padding: 10px 12px; font-size: 12px; }
      .attendance-panel { padding: 21px 16px; }
      .service-selection-fields { grid-template-columns: 1fr; gap: 0; }
      .attendance-details-fields { grid-template-columns: 1fr; }
      .attendance-details-fields .attendance-field.is-wide { grid-column: auto; }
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
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
        <a href="settings-page.php">Settings</a>
      </nav>

      <div class="page-heading">
        <a class="attendance-close" href="services-page.php" aria-label="Close attendance and return to all services" title="Back to all services">&times;</a>
        <h1 id="page-title">Record attendance</h1>
        <p>Enter the service headcount and any available attendance details. This records service attendance totals, not attendance for individual members.</p>
      </div>

      <section class="attendance-panel" aria-labelledby="attendance-form-title">
        <h2 id="attendance-form-title">Service headcount</h2>
        <p class="panel-copy">Choose a service, enter its attendance totals and details, then save them to that service.</p>
        <form id="attendance-form">
          <div class="service-selection-fields">
            <div class="attendance-field">
              <label id="service-select-label" for="service-picker-button">Service</label>
              <div class="service-picker" id="service-picker">
                <button class="service-picker-button" id="service-picker-button" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="service-picker-options" disabled>Loading services...</button>
                <div class="service-picker-options" id="service-picker-options" role="listbox" aria-labelledby="service-select-label" hidden></div>
              </div>
              <select class="service-picker-source" id="service-select" name="service_id" aria-hidden="true" tabindex="-1" disabled>
                <option value="">Loading services...</option>
              </select>
            </div>
            <div class="attendance-field service-date-field">
              <label for="service-date">Date</label>
              <input id="service-date" type="date" readonly disabled>
            </div>
          </div>
          <p class="selected-service" id="selected-service" aria-live="polite"></p>
          <div class="attendance-field">
            <label for="attendance-count">Attendance count</label>
            <input id="attendance-count" name="attendance" type="text" inputmode="numeric" pattern="[0-9]+" placeholder="Enter the total headcount" required disabled>
            <p class="attendance-help">Numbers only. Enter a whole number of zero or more.</p>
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

    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script src="church-calendar.js?v=20261110-sunday-name"></script>
  <script>
    const username = sessionStorage.getItem("churchUsername");
    const serviceSelect = document.querySelector("#service-select");
    const servicePicker = document.querySelector("#service-picker");
    const servicePickerButton = document.querySelector("#service-picker-button");
    const servicePickerOptions = document.querySelector("#service-picker-options");
    const serviceDate = document.querySelector("#service-date");
    const attendanceCount = document.querySelector("#attendance-count");
    const attendanceDetails = document.querySelector("#attendance-details");
    const attendanceDetailsFields = document.querySelector("#attendance-details-fields");
    const selectedService = document.querySelector("#selected-service");
    const formStatus = document.querySelector("#form-status");
    const saveButton = document.querySelector("#save-attendance");
    const attendanceForm = document.querySelector("#attendance-form");
    const pageTitle = document.querySelector("#page-title");
    let services = [];
    let attendanceFieldDefinitions = [];
    let currentUserName = username || "";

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

    function requireWholeNumber(field) {
      const validate = () => {
        field.setCustomValidity(
          field.value !== "" && !/^\d+$/.test(field.value)
            ? "Enter numbers only using a whole number of zero or more."
            : ""
        );
      };
      field.addEventListener("input", validate);
      field.addEventListener("change", validate);
      validate();
    }

    function updateAttendanceCountFromDetails(editedKey = null) {
      const values = new Map(
        [...attendanceDetailsFields.querySelectorAll("[data-attendance-detail]")]
          .map((field) => [field.dataset.attendanceDetail, field.value.trim()])
      );
      const keys = ["total_in_person", "in_person", "choir_musician", "zoom", "others"];
      const enteredValues = keys.filter((key) => values.get(key) !== undefined && values.get(key) !== "");
      if (enteredValues.some((key) => !/^\d+$/.test(values.get(key)))) return;
      attendanceCount.readOnly = enteredValues.length > 0;
      if (enteredValues.length === 0 && editedKey === null) return;

      const deriveTotalInPerson = ["in_person", "choir_musician"].some(
        (key) => values.get(key) !== undefined && values.get(key) !== ""
      ) || ["in_person", "choir_musician"].includes(editedKey);
      const totalInPersonField = attendanceDetailsFields.querySelector(
        '[data-attendance-detail="total_in_person"]'
      );
      const totalInPerson = values.get("total_in_person");
      const inPersonTotal = deriveTotalInPerson
        ? Number(values.get("in_person") || 0) + Number(values.get("choir_musician") || 0)
        : Number(totalInPerson || 0);
      if (deriveTotalInPerson && totalInPersonField) {
        totalInPersonField.value = String(inPersonTotal);
        totalInPersonField.readOnly = true;
      } else if (totalInPersonField) {
        totalInPersonField.readOnly = false;
      }
      attendanceCount.value = String(
        inPersonTotal + Number(values.get("zoom") || 0) + Number(values.get("others") || 0)
      );
    }

    attendanceDetailsFields.addEventListener("input", (event) => {
      const key = event.target.dataset.attendanceDetail;
      if (["total_in_person", "in_person", "choir_musician", "zoom", "others"].includes(key)) {
        updateAttendanceCountFromDetails(key);
      }
    });

    requireWholeNumber(attendanceCount);

    function closeServicePicker(returnFocus = false) {
      servicePickerOptions.hidden = true;
      servicePickerButton.setAttribute("aria-expanded", "false");
      if (returnFocus) servicePickerButton.focus();
    }

    function openServicePicker() {
      if (servicePickerButton.disabled) return;
      servicePickerOptions.hidden = false;
      servicePickerButton.setAttribute("aria-expanded", "true");
      const selectedOption = servicePickerOptions.querySelector('[aria-selected="true"]');
      const firstOption = servicePickerOptions.querySelector(".service-picker-option");
      (selectedOption || firstOption)?.focus();
    }

    function renderServicePickerOptions() {
      const options = [...serviceSelect.options].filter((option) => option.value !== "");
      servicePickerOptions.replaceChildren(...options.map((option, index) => {
        const item = document.createElement("div");
        item.className = "service-picker-option";
        item.id = `service-picker-option-${index}`;
        item.dataset.value = option.value;
        item.setAttribute("role", "option");
        item.setAttribute("aria-selected", String(option.value === serviceSelect.value));
        item.tabIndex = -1;
        item.textContent = option.textContent;
        item.addEventListener("click", () => {
          serviceSelect.value = item.dataset.value;
          closeServicePicker(true);
          serviceSelect.dispatchEvent(new Event("change", { bubbles: true }));
        });
        item.addEventListener("keydown", (event) => {
          const items = [...servicePickerOptions.querySelectorAll(".service-picker-option")];
          const index = items.indexOf(item);
          if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            const offset = event.key === "ArrowDown" ? 1 : -1;
            items[(index + offset + items.length) % items.length]?.focus();
          } else if (event.key === "Home") {
            event.preventDefault();
            items[0]?.focus();
          } else if (event.key === "End") {
            event.preventDefault();
            items.at(-1)?.focus();
          } else if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            item.click();
          } else if (event.key === "Escape") {
            event.preventDefault();
            closeServicePicker(true);
          }
        });
        return item;
      }));
      const selectedOption = serviceSelect.selectedOptions[0];
      servicePickerButton.textContent = selectedOption?.value
        ? selectedOption.textContent
        : serviceSelect.options.length > 1
          ? "Choose a service"
          : serviceSelect.options[0]?.textContent || "No services available";
      servicePickerButton.disabled = serviceSelect.disabled;
      servicePickerOptions.hidden = true;
      servicePickerButton.setAttribute("aria-expanded", "false");
    }

    function updateSelectedService() {
      const service = getSelectedService();
      const editingAttendance = service !== null && service.attendance !== null && service.attendance !== "";
      serviceDate.value = service?.date ? String(service.date).slice(0, 10) : "";
      serviceDate.disabled = service === null || !service?.date;
      const title = editingAttendance ? "Edit service headcount" : "Record attendance";
      pageTitle.textContent = title;
      document.title = `${title} | Messiah Lutheran Church`;
      selectedService.textContent = service
        ? `Current attendance: ${service.attendance === null || service.attendance === "" ? "Not recorded" : service.attendance}`
        : "";
      attendanceCount.value = service && service.attendance !== null && service.attendance !== ""
        ? String(service.attendance)
        : "";
      attendanceCount.disabled = service === null;
      const currentDetails = new Map(
        (service?.attendance_details ?? []).map((detail) => [detail.key, detail.value])
      );
      attendanceDetailsFields.replaceChildren(...attendanceFieldDefinitions.map((definition) => {
        const wrapper = document.createElement("div");
        const label = document.createElement("label");
        const value = definition.key === "reporter"
          ? currentUserName
          : currentDetails.get(definition.key) ?? "";
        const field = definition.key === "notes"
          ? document.createElement("textarea")
          : document.createElement("input");
        wrapper.className = "attendance-field";
        if (definition.key === "notes") wrapper.classList.add("is-wide");
        label.htmlFor = `attendance-detail-${definition.key}`;
        label.textContent = definition.key === "reporter" ? "Recorder" : definition.label;
        field.id = label.htmlFor;
        field.name = definition.name;
        field.dataset.attendanceDetail = definition.key;
        field.disabled = service === null;
        field.value = value;
        if (definition.numeric) {
          field.type = "text";
          field.inputMode = "numeric";
          field.pattern = "[0-9]*";
          field.placeholder = "Numbers only (whole number)";
          requireWholeNumber(field);
        } else if (definition.key === "reporter") {
          field.type = "text";
          field.readOnly = true;
          field.value = currentUserName;
          field.setAttribute("aria-label", `Recorder: ${currentUserName}`);
        } else {
          field.placeholder = "Enter notes";
        }
        wrapper.append(label, field);
        return wrapper;
      }));
      attendanceDetails.hidden = attendanceFieldDefinitions.length === 0;
      updateAttendanceCountFromDetails();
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
        attendanceFieldDefinitions = result.attendance_fields ?? [];
        currentUserName = result.current_user_name || "";
        if (!result.attendance_available) {
          serviceSelect.replaceChildren(new Option("Attendance count unavailable", ""));
          serviceSelect.disabled = true;
          renderServicePickerOptions();
          selectedService.textContent = "The SERVICES table does not have an attendance count field.";
          formStatus.dataset.error = "true";
          formStatus.textContent = "Attendance cannot be recorded until the service table includes an attendance count field.";
          return;
        }
        if (services.length === 0) {
          serviceSelect.replaceChildren(new Option("No services are available", ""));
          serviceSelect.disabled = true;
          renderServicePickerOptions();
          selectedService.textContent = "Create a service before recording its attendance.";
          return;
        }

        const options = [new Option("Choose a service", "")];
        services.forEach((service) => {
          const serviceName = formatSundayServiceName(service.title || `Service ${service.id}`);
          options.push(new Option(serviceName, String(service.id)));
        });
        serviceSelect.replaceChildren(...options);
        serviceSelect.disabled = false;
        const selectedId = [previousSelection, requestedService].find((candidate) =>
          candidate && services.some((service) => String(service.id) === candidate)
        );
        serviceSelect.value = selectedId || "";
        renderServicePickerOptions();
        updateSelectedService();
      } catch (error) {
        serviceSelect.replaceChildren(new Option("Unable to load services", ""));
        serviceSelect.disabled = true;
        renderServicePickerOptions();
        selectedService.textContent = error.message;
        formStatus.dataset.error = "true";
        formStatus.textContent = "Services are unavailable. Check the database connection and try again.";
        console.error("Could not load attendance services:", error);
      }
    }

    servicePickerButton.addEventListener("click", () => {
      if (servicePickerOptions.hidden) openServicePicker();
      else closeServicePicker();
    });
    servicePickerButton.addEventListener("keydown", (event) => {
      if (event.key === "ArrowDown" || event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        openServicePicker();
      }
    });
    document.addEventListener("click", (event) => {
      if (!servicePicker.contains(event.target)) closeServicePicker();
    });
    serviceSelect.addEventListener("change", () => {
      renderServicePickerOptions();
      updateSelectedService();
    });
    attendanceForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!serviceSelect.value) {
        formStatus.dataset.error = "true";
        formStatus.textContent = "Choose a service before saving attendance.";
        servicePickerButton.focus();
        return;
      }
      if (!attendanceForm.reportValidity()) return;
      saveButton.disabled = true;
      formStatus.textContent = "";
      formStatus.removeAttribute("data-error");
      formStatus.removeAttribute("data-success");
      try {
        const result = await requestServices("PUT", {
          service_id: serviceSelect.value,
          attendance: attendanceCount.value,
          details: Object.fromEntries([...attendanceDetailsFields.querySelectorAll("[data-attendance-detail]")]
            .map((field) => [field.dataset.attendanceDetail, field.value]))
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
            ).value
          }))
          .filter((detail) => detail.value !== "");
        updateSelectedService();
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
