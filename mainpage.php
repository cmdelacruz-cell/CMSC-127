<?php
    if(isset($_POST['add'])){
      include('db.php');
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
      background-image: url('BACKDROP.png');
      background-repeat: no-repeat;
      background-attachment: fixed;
      background-size: cover;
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

    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      font-family: 'Geneva', -apple-system, Verdana, Geneva, Tahoma, sans-serif;
      background: radial-gradient(circle at 50% 0%, #24111a 0%, var(--bg-stage) 55%);
      color: var(--text-light);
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
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <a href="#" class="brand">
        <span>BALAY</span=\?
      </a>

      <nav aria-label="Primary Navigation">
        <ul class="nav-links">
          <li><a href="#" class="active">Home</a></li>
          <li><a href="Listings.php">Listing</a></li>
          <li><a href="Viewing.php">Viewing</a></li>
          <li><a href="Transactions.php">Transactions</a></li>
          <li><a href="Profile.php">Profile</a></li>

        </ul>
      </nav>

      <div class="header-actions">
        <a href="login.php" class="btn-ghost">Log In</a>
        <a href="login.php" class="btn-crimson">Create Account</a>
      </div>
    </div>
  </header>

  <main class="main-stage">
    <span class="hero-pill">FIND YOUR NEXT HOME WITH US</span>
    <h1>Looking for your new <i>home</i>?</h1>
    <p class="subtitle">
    </p>

    <form id="search-form" class="search-box" role="search">
      <input
        id="search-input"
        type="search"
        placeholder="Search by location or ID"
        aria-label="Search by location or ID
        autocomplete="off"
      />
      <button type="submit" class="search-btn">Search</button>
    </form>


    <p id="search-feedback" class="search-feedback" role="status"></p>
  </main>

</body>
</html>
