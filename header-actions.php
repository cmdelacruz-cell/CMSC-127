<div class="header-actions">
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="agent_profile.php" class="btn-ghost">My Profile</a>
        <a href="logout.php" class="btn-crimson">Log Out</a>
    <?php else: ?>
        <a href="loginpage.php" class="btn-ghost">Log In</a>
        <a href="loginpage.php" class="btn-crimson">Create Account</a>
    <?php endif; ?>
</div>