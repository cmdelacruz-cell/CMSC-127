<?php
  session_start();

  if (($_SESSION['account_type'] ?? '') === 'agent') {
      header('Location: agent_dashboard.php');
      exit();
  }
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Home — Search &amp; Explore</title>
  <style>
    :root {
      --card-white: #ffffff;
      --accent-start: #ea2252;
      --accent-end: #b80f39;
      --text-dark: #111827;
      --text-light: #f9fafb;
      --text-muted: #9ca3af;;
      --border-subtle: rgba(255, 255, 255, 0.12);
      --focus-ring: rgba(234, 34, 82, 0.35);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    html,
    body,
    body.index-page {
      background-color: transparent !important;
    }

    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      font-family: 'Geneva', -apple-system, Verdana, Geneva, Tahoma, sans-serif;
      background: transparent !important;
      color: var(--text-light);
    }

    body.index-page {
      background: transparent !important;
    }

    .navbar,
    .main-stage {
      position: relative;
      z-index: 1;
    }

    .site-header {
      width: 100%;
      border-bottom: 1px solid var(--border-subtle);
      background: rgba(13, 14, 16, 0.85);
      backdrop-filter: blur(10px);
    }

    .header-inner {
      max-width: 1120px;
      margin: 0 auto;
      padding: 16px 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: var(--text-light);
      font-weight: 700;
      font-size: 1.1rem;
      letter-spacing: -0.01em;
    }


    .nav-links {
      display: flex;
      align-items: center;
      gap: 24px;
      list-style: none;
    }

    .nav-links a {
      text-decoration: none;
      color: #d1d5db;
      font-size: 0.94rem;
      font-weight: 500;
      transition: color 0.2s ease;
    }

    .nav-links a:hover,
    .nav-links a.active {
      color: #ffffff;
    }

    .header-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .btn-ghost {
      text-decoration: none;
      color: #f3f4f6;
      font-size: 0.92rem;
      font-weight: 600;
      padding: 9px 16px;
      border-radius: 9px;
      border: 1px solid rgba(255, 255, 255, 0.2);
      transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .btn-ghost:hover {
      background: rgba(255, 255, 255, 0.08);
      border-color: rgba(255, 255, 255, 0.35);
    }

    .btn-crimson {
      text-decoration: none;
      color: #ffffff;
      font-size: 0.92rem;
      font-weight: 600;
      padding: 9px 18px;
      border-radius: 9px;
      background: linear-gradient(135deg, var(--accent-start), var(--accent-end));
      box-shadow: 0 8px 18px rgba(234, 34, 82, 0.28);
      transition: transform 0.15s ease, filter 0.2s ease;
    }

    .btn-crimson:hover {
      filter: brightness(1.06);
      transform: translateY(-1px);
    }

    .main-stage {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 48px 24px 64px;
      text-align: center;
      background: transparent;
    }

    body.index-page::before {
      content: "";
      position: fixed;
      inset: 0;
      z-index: 0;
      background-image: url('Assets/Backdrop.png?v=5');
      background-repeat: no-repeat;
      background-position: center center;
      background-size: cover;
    }

    .hero-pill {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 600;
      letter-spacing: 0.02em;
      color: #fda4af;
      background: rgba(234, 34, 82, 0.14);
      border: 1px solid rgba(234, 34, 82, 0.35);
      margin-bottom: 18px;
    }

    .main-stage h1 {
      font-size: clamp(2rem, 4.5vw, 3.1rem);
      font-weight: 700;
      letter-spacing: -0.025em;
      line-height: 1.15;
      max-width: 680px;
      margin-bottom: 14px;
    }

    .main-stage .subtitle {
      font-size: 1.02rem;
      color: var(--text-muted);
      max-width: 520px;
      line-height: 1.55;
      margin-bottom: 30px;
    }

    .search-box {
      width: 100%;
      max-width: 640px;
      display: flex;
      align-items: center;
      background: var(--card-white);
      border-radius: 14px;
      padding: 7px 7px 7px 18px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
      border: 2px solid transparent;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .search-box:focus-within {
      border-color: var(--accent-start);
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.6), 0 0 0 4px var(--focus-ring);
    }

    .search-icon {
      color: #6b7280;
      font-size: 1.05rem;
      margin-right: 12px;
      user-select: none;
    }

    .search-box input {
      flex: 1;
      border: none;
      outline: none;
      font-size: 1rem;
      color: var(--text-dark);
      background: transparent;
      padding: 10px 6px;
    }

    .search-box input::placeholder {
      color: #9ca3af;
    }

    .search-btn {
      border: none;
      border-radius: 10px;
      padding: 12px 24px;
      font-size: 0.95rem;
      font-weight: 600;
      color: #ffffff;
      background: linear-gradient(135deg, var(--accent-start), var(--accent-end));
      cursor: pointer;
      transition: transform 0.15s ease, filter 0.2s ease;
    }

    .search-btn:hover {
      filter: brightness(1.06);
      transform: translateY(-1px);
    }

    .quick-tags {
      margin-top: 18px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 8px;
      font-size: 0.84rem;
      color: var(--text-muted);
    }

    .tag-btn {
      background: rgba(255, 255, 255, 0.06);
      color: #e5e7eb;
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 999px;
      padding: 5px 12px;
      font-size: 0.82rem;
      cursor: pointer;
      transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .tag-btn:hover {
      background: rgba(234, 34, 82, 0.2);
      border-color: rgba(234, 34, 82, 0.5);
    }

    .search-feedback {
      margin-top: 20px;
      min-height: 22px;
      font-size: 0.9rem;
      color: #fda4af;
      font-weight: 500;
    }

    @media (max-width: 720px) {
      .nav-links {
        display: none;
      }

      .header-inner {
        padding: 14px 18px;
      }

      .search-box {
        padding: 6px 6px 6px 14px;
      }

      .search-btn {
        padding: 11px 16px;
      }
    }
  </style>
  <link rel="stylesheet" href="app.css?v=5">
</head>
<body class="index-page">
  <nav class="navbar">
    <?php
      $brand_page = 'index.php';
      if (isset($_SESSION['account_type'])) {
        if ($_SESSION['account_type'] === 'agent') {
          $brand_page = 'agent_dashboard.php';
        } elseif ($_SESSION['account_type'] === 'client') {
          $brand_page = 'index.php';
        }
      }
    ?>
    <a class="brand" href="<?= htmlspecialchars($brand_page) ?>">BALAY</a>
    <?php include 'link.php'; ?>
  </nav>

  <main class="main-stage">
    <h1>Looking for your new <i>home</i>?</h1>
    <p class="subtitle">
    </p>

    <form id="search-form" class="search-box" role="search" action="Listings.php?return=index.php" method="get"
      style="margin: 0; display: flex; gap: 0.5rem; padding: 0; border: 0; background: transparent; box-shadow: none;">
      <input
        id="search-input"
        type="search"
        name="q"
        placeholder="Search by location or ID"
        aria-label="Search by location or ID"
        autocomplete="off"
        style="flex: 1; min-width: 0; padding: 0.75rem 1rem; border: 1px solid var(--border); border-radius: 8px;"
      />
      <button type="submit" class="search-btn"
        style="padding: 0.75rem 1.25rem; border: 0; border-radius: 8px; background: var(--accent); color: white; cursor: pointer;">Search</button>
    </form>


    <p id="search-feedback" class="search-feedback" role="status"></p>
  </main>

</body>
</html>
