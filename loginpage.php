<?php
  session_start();

  $login_success = $_SESSION['success'] ?? null;
  $login_error = $_SESSION['error'] ?? null;

  unset($_SESSION['success'], $_SESSION['error']);
?>  

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="css/style.css?v=20261218-1">
  <link rel="stylesheet" href="css/app.css?v=20261218-1">
  <title>Log In & Sign Up</title>
</head>
<body>
  <div class="auth-card" id="authCard">

  <!--Log-in Form-->
  <form class="form-panel" action="login.php" method="POST">  
    <h2>Log In</h2>
    <input type="email" name="email" placeholder="Email" required />
    <input type="password" name="password" placeholder="Password (minimum 8 characters)"
      minlength="8" required />
    <!-- Account Type Dropdown -->
    <select id="login_account_type" name="login_account_type" required>
        <option value="" disabled selected>Select Account Type</option>
        <option value="agent">Agent</option>
        <option value="client">Client</option>
    </select>
    <button class="btn-primary" name="login" type="submit">Log In</button>
  </form>

  <!--Sign-up Form-->
  <form class="form-panel" action="signup.php" method="POST">
    <h2>Sign Up</h2>
    <input type="text" name="first_name" placeholder="First Name" required />
    <input type="text" name="last_name" placeholder="Last Name" required />
    <input type="email" name="email" placeholder="Email" required />
    <input type="tel" name="contact_number" placeholder="Contact Number" required />
      <!-- Account Type Dropdown -->
      <select id="account_type" name="account_type" required>
          <option value="" disabled selected>Select Account Type</option>
          <option value="agent">Agent</option>
          <option value="client">Client</option>
      </select>
      <!--Client Type Field-->    
    <select id="client_type" type="text" name="client_type" placeholder="Client Type" style="display:none;">
      <option value="" disabled selected>Select Account Type</option>
      <option value="exclusive">Exclusive</option>
      <option value="non-exclusive">Non-Exclusive</option>
    </select>
    <input type="password" name="password"
      placeholder="Password (minimum 8 characters)" minlength="8" required />
    <button class="btn-primary" type="submit" name="signup">Sign Up</button>
  </form>

  <div class="overlay-panel">
    <h2 id="overlayTitle">Looking for a new home?</h2>
    <p id="overlayText">New here? Create an account to get started.</p>
    <button class="btn-ghost" id="toggleBtn" type="button">Create Account</button>
  </div>
</div>

<?php if (!empty($login_error)): ?>
  <dialog class="login-popup-overlay" id="loginErrorPopup"
    role="dialog" aria-modal="true" aria-labelledby="loginErrorTitle">
    <div class="login-popup-box">
      <div class="login-popup-container">
        <h3 id="loginErrorTitle">Login Failed</h3>
        <p><?= htmlspecialchars($login_error) ?></p>
        <button type="button" class="login-popup-close" id="loginPopupClose">
          OK
        </button>
      </div>
    </div>
  </dialog>
<?php endif; ?>

<?php if (!empty($login_success)): ?>
  <dialog class="login-popup-overlay" id="loginSuccessPopup"
    role="dialog" aria-modal="true" aria-labelledby="loginSuccessTitle">
    <div class="login-popup-box login-success-box">
      <div class="login-popup-container login-success-container">
        <div class="login-success-icon">✓</div>
        <h3 id="loginSuccessTitle">Account Created</h3>
        <p><?= htmlspecialchars($login_success) ?></p>
        <button type="button" class="login-popup-close" id="loginSuccessClose">
          OK
        </button>
      </div>
    </div>
  </dialog>
<?php endif; ?>

  <script>
    const authCard = document.getElementById("authCard");
    const loginErrorPopup = document.getElementById("loginErrorPopup");
    const loginPopupClose = document.getElementById("loginPopupClose");
    const loginSuccessPopup = document.getElementById("loginSuccessPopup");
    const loginSuccessClose = document.getElementById("loginSuccessClose");
    const registrationSuccess = <?= json_encode(!empty($login_success)); ?>;

    if (registrationSuccess) {
        authCard.classList.remove("signup-mode");
    }

    if (loginErrorPopup) {
      loginErrorPopup.showModal();
      const closeLoginPopup = () => loginErrorPopup.close();

      loginPopupClose.addEventListener("click", closeLoginPopup);

      loginErrorPopup.addEventListener("click", (event) => {
        if (event.target === loginErrorPopup) {
          closeLoginPopup();
        }
      });

      document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
          closeLoginPopup();
        }
      });
    }

    if (loginSuccessPopup) {
      loginSuccessPopup.showModal();
      const closeSuccessPopup = () => loginSuccessPopup.close();

      loginSuccessClose.addEventListener("click", closeSuccessPopup);

      loginSuccessPopup.addEventListener("click", (event) => {
        if (event.target === loginSuccessPopup) {
          closeSuccessPopup();
        }
      });

      document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
          closeSuccessPopup();
        }
      });
    }
    const toggleBtn = document.getElementById("toggleBtn");
    const overlayTitle = document.getElementById("overlayTitle");
    const overlayText = document.getElementById("overlayText");

    toggleBtn.addEventListener("click", () => {
      const isSignUp = authCard.classList.toggle("signup-mode");
      if (isSignUp) {
        overlayTitle.textContent = "";
        overlayText.textContent = "Already have an account? Log in instead.";
        toggleBtn.textContent = "Sign In";
      } else {
        overlayTitle.textContent = "Looking for a new home?";
        overlayText.textContent = "New here? Create an account to get started.";
        toggleBtn.textContent = "Create Account";
      }
    });

    const accountType = document.getElementById("account_type");
    
    //Client Type Field    
    const client_type = document.getElementById("client_type");
    accountType.addEventListener("change", function() {
      client_type.style.display = "none";
      if (this.value === "client") {
        client_type.style.display = "block";
        client_type.required = true;
      } else {
        client_type.required = false;
        client_type.value = "";
      }
   });
  </script>
</body>
</html>