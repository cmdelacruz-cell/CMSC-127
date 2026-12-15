<?php
  session_start();

  if (isset($_SESSION['success'])) {
      echo "<div class='success-message'>"
          . htmlspecialchars($_SESSION['success'])
          . "</div>";

      unset($_SESSION['success']);
  }
?>  

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="stylesheet" href="style.css">
  <title>Log In & Sign Up</title>
</head>
<body>
  <div class="auth-card" id="authCard">

  <?php if (!empty($success)): ?>
    <div class="success-message">
        <?= htmlspecialchars($success) ?>
    </div>
  <?php endif; ?> 
  
  <?php if (isset($_SESSION['error'])): ?>

    <div class="error-message">
        <?= htmlspecialchars($_SESSION['error']) ?>
    </div>

    <?php unset($_SESSION['error']); ?>

  <?php endif; ?>

  <!--Log-in Form-->
  <form class="form-panel" action="login.php" method="POST">  
    <h2>Log In</h2>
    <input type="email" name="email" placeholder="Email" required />
    <input type="password" name="password" placeholder="Password" required />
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
    <input type="number" name="contact_number" placeholder="Contact Number" required />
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

    <!--Agent Option-->    
    <select id="agent" type="text" name="agent" placeholder="Agent" style="display:none;">
      <option value="" disabled selected>Select Agent</option>
      <?php include 'agents.php'; ?>
    </select>

    <input type="password" name="password" placeholder="Password" required />
    <button class="btn-primary" type="submit" name="signup">Sign Up</button>
  </form>

  <div class="overlay-panel">
    <h2 id="overlayTitle">Looking for a new home?</h2>
    <p id="overlayText">New here? Create an account to get started.</p>
    <button class="btn-ghost" id="toggleBtn" type="button">Create Account</button>
  </div>
</div>


  <script>
    const registrationSuccess = <?php echo json_encode(!empty($success)); ?>;

    if (registrationSuccess) {
        authCard.classList.remove("signup-mode");
    }

    const authCard = document.getElementById("authCard");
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
    const agent = document.getElementById("agent");
    accountType.addEventListener("change", function() {
      client_type.style.display = "none";
      agent.style.display = "none";
      if (this.value === "client") {
        client_type.style.display = "block";
        agent.style.display = "block";
      }
   });
  </script>
</body>
</html>