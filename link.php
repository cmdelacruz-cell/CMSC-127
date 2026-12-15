<ul class="nav-links">

    <li>
        <a href="index.php"
           class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
            Home
        </a>
    </li>

    <li>
        <a href="Listings.php"
           class="<?= basename($_SERVER['PHP_SELF']) == 'Listings.php' ? 'active' : '' ?>">
            Listing
        </a>
    </li>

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
</ul>