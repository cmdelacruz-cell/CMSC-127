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