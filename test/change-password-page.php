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
  <title>Change Password | Messiah Lutheran Church</title>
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

    .form-panel h2 {
      margin: 0;
      color: var(--green-deep);
      font-size: 27px;
    }

    .target-account { margin: 8px 0 24px; color: var(--muted); font-size: 14px; }

    .field-row { margin-top: 16px; }

    .field-row label {
      display: block;
      margin-bottom: 7px;
      color: var(--ink);
      font-size: 14px;
      font-weight: 600;
    }

    .field-row input {
      width: 100%;
      min-height: 45px;
      padding: 0 12px;
      border: 1px solid #cbd4cd;
      border-radius: 2px;
      color: var(--ink);
      background: #fff;
      font: inherit;
      font-size: 14px;
    }

    .field-row input:focus-visible {
      outline: 2px solid var(--green);
      outline-offset: 2px;
    }

    .password-requirements {
      margin: 7px 0 0;
      color: var(--muted);
      font-size: 12px;
      line-height: 1.5;
    }

    .form-status {
      min-height: 22px;
      margin: 16px 0 0;
      color: var(--green-deep);
      font-size: 13px;
    }

    .form-status[data-error="true"] { color: #a42b24; }

    .form-actions {
      display: flex;
      justify-content: flex-end;
      gap: 12px;
      margin-top: 12px;
    }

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
        <a href="users-page.php">Users</a>
        <a href="members-page.php">Members</a>
        <a href="families-page.php">Families</a>
        <a href="services-page.php">Services</a>
        <a href="dashboard-page.php">Dashboard</a>
      </nav>

      <section class="form-panel">
        <h2 id="page-title">Change Password</h2>
        <p class="target-account" id="target-account">Loading selected account...</p>

        <form id="change-password-form">
          <div class="field-row">
            <label for="current-password">Current password</label>
            <input id="current-password" name="current-password" type="password" autocomplete="current-password" maxlength="50" required>
          </div>
          <div class="field-row">
            <label for="new-password">New password</label>
            <input id="new-password" name="new-password" type="password" autocomplete="new-password" maxlength="50" aria-describedby="password-requirements" required>
            <p class="password-requirements" id="password-requirements">Must include at least one uppercase letter, one lowercase letter, one number, and one special character (not a space), and be no more than 50 bytes.</p>
          </div>
          <div class="field-row">
            <label for="confirm-password">Confirm new password</label>
            <input id="confirm-password" name="confirm-password" type="password" autocomplete="new-password" maxlength="50" required>
          </div>

          <p class="form-status" id="form-status" role="status" aria-live="polite"></p>
          <div class="form-actions">
            <a href="users-page.php">Cancel</a>
            <button class="submit-button" type="submit" disabled>Change Password</button>
          </div>
        </form>
      </section>
    </section>

    <footer class="footer">&copy; Messiah Lutheran Church. All rights reserved.</footer>
  </main>

  <script>
    const accountName = document.querySelector("#account-name");
    const signedInUsername = sessionStorage.getItem("churchUsername");
    const query = new URLSearchParams(window.location.search);
    const targetUserId = Number(query.get("user_id"));
    const targetUsername = query.get("username") || "";
    const form = document.querySelector("#change-password-form");
    const status = document.querySelector("#form-status");
    const submitButton = form.querySelector("button[type=submit]");
    const targetAccount = document.querySelector("#target-account");
    const passwordRequirementsMessage = "Password must include at least one uppercase letter, one lowercase letter, one number, and one special character (not a space), and be no more than 50 bytes.";

    function passwordMeetsRequirements(password) {
      return new TextEncoder().encode(password).length <= 50
        && /[A-Z]/.test(password)
        && /[a-z]/.test(password)
        && /[0-9]/.test(password)
        && /[^A-Za-z0-9\s]/.test(password);
    }

    if (signedInUsername) {
      accountName.textContent = signedInUsername;
    }

    document.querySelector("#sign-out").addEventListener("click", () => {
      sessionStorage.removeItem("churchUsername");
    });

    if (!Number.isSafeInteger(targetUserId) || targetUserId < 1) {
      targetAccount.textContent = "No valid user was selected.";
      status.textContent = "Return to the users list and select an account.";
      status.dataset.error = "true";
    } else {
      targetAccount.textContent = targetUsername
        ? `Changing password for ${targetUsername}`
        : `Changing password for user ID ${targetUserId}`;
      submitButton.disabled = false;
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      status.textContent = "";
      delete status.dataset.error;

      const currentPassword = form.elements["current-password"].value;
      const newPassword = form.elements["new-password"].value;
      const confirmPassword = form.elements["confirm-password"].value;

      if (!passwordMeetsRequirements(newPassword)) {
        status.textContent = passwordRequirementsMessage;
        status.dataset.error = "true";
        form.elements["new-password"].focus();
        return;
      }

      if (newPassword !== confirmPassword) {
        status.textContent = "The new passwords do not match.";
        status.dataset.error = "true";
        form.elements["confirm-password"].focus();
        return;
      }

      submitButton.disabled = true;
      try {
        const response = await fetch("change-password.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify({
            user_id: targetUserId,
            current_password: currentPassword,
            new_password: newPassword,
            confirm_password: confirmPassword
          })
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
          status.textContent = result.message || "Unable to change the password.";
          status.dataset.error = "true";
          return;
        }

        form.reset();
        sessionStorage.setItem(
          "userManagementToast",
          `Password changed for ${result.username} successfully.`
        );
        window.location.replace("./users-page.php");
      } catch (error) {
        status.textContent = "Unable to reach the password service. Check that this page is hosted with PHP.";
        status.dataset.error = "true";
        console.error("Could not change password:", error);
      } finally {
        submitButton.disabled = false;
      }
    });
  </script>
</body>
</html>
