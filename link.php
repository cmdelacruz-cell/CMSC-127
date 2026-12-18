<?php
$account_type = ($_SESSION['account_type'] ?? '');

if ($account_type === 'agent') {
    $home_page = 'agent_dashboard.php';
    $profile_page = 'agent_profile.php';
} elseif ($account_type === 'client') {
    $home_page = 'client_dashboard.php';
    $profile_page = 'client_profile.php';
} else {
    $home_page = 'index.php';
    $profile_page = 'loginpage.php';
}

$current_page = basename($_SERVER['PHP_SELF']);
$home_active = in_array(
    $current_page,
    ['agent_dashboard.php', 'client_dashboard.php', 'index.php'],
    true
) && (
    ($account_type === 'agent' && $current_page === 'agent_dashboard.php')
    || ($account_type === 'client' && $current_page === 'client_dashboard.php')
    || ($account_type === '' && $current_page === 'index.php')
);
?>
<button class="navbar-menu-toggle" type="button" aria-label="Open navigation menu"
        aria-expanded="false" aria-controls="main-navigation">
    <span></span>
    <span></span>
    <span></span>
</button>

<nav class="navbar-menu" id="main-navigation" aria-label="Main navigation">
    <ul class="nav-links">
        <li>
            <a href="<?= htmlspecialchars($home_page) ?>"
               class="<?= $home_active ? 'active' : '' ?>">
                Home
            </a>
        </li>
        <?php if ($account_type !== 'client'): ?>
            <li>
                <a href="Listings.php"
                   class="<?= basename($_SERVER['PHP_SELF']) == 'Listings.php' ? 'active' : '' ?>">
                    Listing
                </a>
            </li>
        <?php endif; ?>
        <li>
            <a href="Viewing.php"
               class="<?= basename($_SERVER['PHP_SELF']) == 'Viewing.php' ? 'active' : '' ?>">
                Viewing
            </a>
        </li>
        <li>
            <a href="Transactions.php"
               class="<?= basename($_SERVER['PHP_SELF']) == 'Transactions.php' ? 'active' : '' ?>">
                Transactions
            </a>
        </li>
        <li>
            <a href="<?= htmlspecialchars($profile_page) ?>"
               class="<?= in_array($current_page, ['agent_profile.php', 'client_profile.php', 'Profile.php'], true) ? 'active' : '' ?>">
                My Profile
            </a>
        </li>
        <?php
        $is_profile_page = in_array(
            $current_page,
            ['agent_profile.php', 'client_profile.php', 'Profile.php'],
            true
        );
        ?>
        <?php if (isset($_SESSION['user_id']) && $is_profile_page): ?>
            <li>
                <a href="logout.php" class="navbar-logout">Logout</a>
            </li>
        <?php endif; ?>
    </ul>
</nav>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.navbar-menu-toggle');
    const menu = document.getElementById('main-navigation');

    if (!toggle || !menu) return;

    toggle.addEventListener('click', function () {
        const isOpen = menu.classList.toggle('open');
        toggle.classList.toggle('open', isOpen);
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        toggle.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
    });

    document.addEventListener('click', function (event) {
        if (!menu.contains(event.target) && !toggle.contains(event.target)) {
            menu.classList.remove('open');
            toggle.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open navigation menu');
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 720) {
            menu.classList.remove('open');
            toggle.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open navigation menu');
        }
    });
});
</script>