<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profile — Haven</title>
  <style>
    :root {
      --bg: #0c0a0d;
      --surface: #151118;
      --surface-2: #1d1722;
      --border: rgba(255, 255, 255, 0.1);
      --text: #f9fafb;
      --muted: #9ca3af;
      --accent: #be123c;
      --accent-hover: #e11d48;
      --accent-soft: rgba(190, 18, 60, 0.16);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Geneva', -apple-system, Verdana, Geneva, Tahoma, sans-serif;
      background: radial-gradient(circle at 50% 0%, #24111a 0%, var(--bg) 55%);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.5;
    }

    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 2rem;
      border-bottom: 1px solid var(--border);
      background: rgba(12, 10, 13, 0.85);
      backdrop-filter: blur(10px);
    }

    .brand {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      font-weight: 700;
      font-size: 1.1rem;
      text-decoration: none;
      color: var(--text);
    }

    .brand-badge {
      width: 28px;
      height: 28px;
      border-radius: 7px;
      background: var(--accent);
      display: grid;
      place-items: center;
      font-weight: 800;
    }

    .nav-links {
      display: flex;
      gap: 1.5rem;
      list-style: none;
      font-size: 0.92rem;
    }

    .nav-links a {
      color: var(--muted);
      text-decoration: none;
    }

    .nav-links a.active,
    .nav-links a:hover {
      color: var(--text);
    }

    .container {
      max-width: 1040px;
      margin: 2.5rem auto;
      padding: 0 1.5rem;
    }

    .profile-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1.25rem;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
    }

    .identity {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .avatar {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      background: var(--accent-soft);
      border: 1px solid rgba(225, 29, 72, 0.45);
      color: #fda4af;
      display: grid;
      place-items: center;
      font-weight: 700;
      font-size: 1.25rem;
    }

    .stats {
      display: flex;
      gap: 1rem;
    }

    .stat-box {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 0.75rem 1.1rem;
      text-align: center;
      min-width: 105px;
    }

    .stat-num {
      font-size: 1.25rem;
      font-weight: 700;
    }

    .stat-label {
      font-size: 0.78rem;
      color: var(--muted);
    }

    .grid {
      display: grid;
      grid-template-columns: 1.2fr 1fr;
      gap: 1.5rem;
    }

    @media (max-width: 820px) {
      .grid { grid-template-columns: 1fr; }
    }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 1.5rem;
    }

    .card h2 {
      font-size: 1.15rem;
      margin-bottom: 1rem;
    }

    .field {
      margin-bottom: 1rem;
    }

    label {
      display: block;
      font-size: 0.85rem;
      color: var(--muted);
      margin-bottom: 0.4rem;
    }

    input, select {
      width: 100%;
      padding: 0.7rem 0.85rem;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface-2);
      color: var(--text);
      font-size: 0.95rem;
    }

    .btn-primary {
      padding: 0.75rem 1.2rem;
      border: none;
      border-radius: 10px;
      background: var(--accent);
      color: #fff;
      font-weight: 600;
      font-size: 0.92rem;
      cursor: pointer;
    }

    .btn-primary:hover {
      background: var(--accent-hover);
    }

    .saved-msg {
      margin-left: 0.75rem;
      font-size: 0.85rem;
      color: #6ee7b7;
    }

    .pref-list {
      list-style: none;
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }

    .pref-item {
      background: var(--surface-2);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 0.85rem 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.9rem;
    }

    .pref-key { color: var(--muted); }
    .pref-val { font-weight: 600; }
  </style>
</head>
<body>
  <nav class="navbar">
    <a class="brand" href="mainpage.html">
      <span>BALAY</span>
    </a>
    <ul class="nav-links">
      <li><a href="mainpage.html">Home</a></li>
      <li><a href="listing.html">Listing</a></li>
      <li><a href="viewing.html">Viewing</a></li>
      <li><a class="active" href="profile.html">Profile</a></li>
    </ul>
  </nav>

  <main class="container">
    <section class="profile-header">
      <div class="identity">
        <div class="avatar" id="avatarInitials">AR</div>
        <div>
          <h1 id="displayName" style="font-size: 1.5rem; margin-bottom: 0.15rem;"></h1>
          <p id="displayEmail" style="color: var(--muted); font-size: 0.9rem;"></p>
        </div>
      </div>

      <div class="stats">
        <div class="stat-box">
          <div class="stat-num"></div>
        </div>
        <div class="stat-box">
          <div class="stat-num"></div>
          <div class="stat-label">Viewings</div>
        </div>
      </div>
    </section>

    <div class="grid">
      <section class="card">
        <h2>Account & Search Preferences</h2>
        <form id="profileForm">
          <div class="field">
            <label for="nameInput">Full Name</label>
            <input id="nameInput" type="text" value="" required />
          </div>
          <div class="field">
            <label for="emailInput">Email Address</label>
            <input id="emailInput" type="email" value="" required />
          </div>
          </div>
          <div class="field">
            <label for="areaPref">Target Neighborhood / City</label>
            <input id="areaPref" type="text" value="" />
          </div>
          <button class="btn-primary" type="submit">Save Changes</button>
          <span class="saved-msg" id="savedMsg"></span>
        </form>
      </section>

      <aside class="card">
        <h2>Current Summary</h2>
        <ul class="pref-list">
          <li class="pref-item">
            <span class="pref-key">Focus Category</span>
            <span class="pref-val" id="summaryCategory">Apartments</span>
          </li>
          <li class="pref-item">
            <span class="pref-key">Preferred Area</span>
            <span class="pref-val" id="summaryArea"></span>
          </li>
          <li class="pref-item">
            <span class="pref-key"></span>
            <span class="pref-val"></span>
          </li>
        </ul>
      </aside>
    </div>
  </main>

  <script>
    const profileForm = document.getElementById('profileForm');
    const savedMsg = document.getElementById('savedMsg');

    profileForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const name = document.getElementById('nameInput').value.trim();
      const email = document.getElementById('emailInput').value.trim();
      const category = document.getElementById('propertyPref').value;
      const area = document.getElementById('areaPref').value.trim();

      document.getElementById('displayName').textContent = name;
      document.getElementById('displayEmail').textContent = `${email} • Member since 2025`;
      document.getElementById('summaryCategory').textContent = category;
      document.getElementById('summaryArea').textContent = area || 'Any';

      const parts = name.split(/\s+/).filter(Boolean);
      const initials = ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || 'U';
      document.getElementById('avatarInitials').textContent = initials;

      savedMsg.textContent = 'Saved';
      setTimeout(() => { savedMsg.textContent = ''; }, 2500);
    });
  </script>
</body>
</html>