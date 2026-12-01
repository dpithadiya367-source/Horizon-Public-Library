<?php
session_start();
if (empty($_SESSION['member_id'])) {
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['hpl_csrf_token'])) {
    $_SESSION['hpl_csrf_token'] = bin2hex(random_bytes(32));
}
$currentMember = [
    'name' => (string)($_SESSION['member_name'] ?? 'Library Member'),
    'email' => (string)($_SESSION['member_email'] ?? ''),
    'memberID' => (string)($_SESSION['membership_code'] ?? '')
];
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard | HPL</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <nav class="navbar">
        <div class="logo">📚 Horizon Public Library</div>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>
</header>

<section class="dashboard">
    <div class="welcome">
        <h1>Welcome, <span><?= h($currentMember['name']) ?></span> 👋</h1>
        <p>Manage your books and library account</p>
    </div>

    <div class="member-card">
        <h2>HPL Membership Card</h2>
        <p>Name: <strong><?= h($currentMember['name']) ?></strong></p>
        <p>Email: <strong><?= h($currentMember['email']) ?></strong></p>
        <p>Membership ID: <strong><?= h($currentMember['memberID']) ?></strong></p>
        <p>Status: <span class="active">Active</span></p>
    </div>

    <div class="stats">
        <div class="stat-card"><h2 id="borrowedBooks">0</h2><p>Books Borrowed</p></div>
        <div class="stat-card"><h2 id="dueSoon">0</h2><p>Books Due Soon</p></div>
        <div class="stat-card"><h2 id="fineAmount">₹0</h2><p>Current Fine</p></div>
    </div>

    <section class="dashboard-search">
        <h2>Search Library Collection</h2>
        <div class="search-box">
            <input id="bookSearch" placeholder="Search title, author, ISBN or category" aria-label="Search library books">
            <button type="button" onclick="searchBook()">Search</button>
        </div>
        <div id="searchResult" aria-live="polite"></div>
    </section>

    <section class="borrow-section">
        <h2>Currently Borrowed Books</h2>
        <div id="borrowedList"><div class="borrow-card">Loading your active loans…</div></div>
    </section>

    <section class="profile-section">
        <h2>Member Profile</h2>
        <div class="profile-card">
            <p>Name: <strong><?= h($currentMember['name']) ?></strong></p>
            <p>Email: <strong><?= h($currentMember['email']) ?></strong></p>
            <p>Membership ID: <strong><?= h($currentMember['memberID']) ?></strong></p>
            <p>Account Status: <span class="active">Active</span></p>
        </div>
    </section>

    <section class="history-section">
        <h2>Borrow History</h2>
        <div id="historyList"><div class="borrow-card">Loading your borrowing history…</div></div>
    </section>

    <section>
        <h2>Recommended Books</h2>
        <div id="recommendedBooks" class="book-container"><div class="book-card">Loading recommendations…</div></div>
    </section>

    <section class="reservation-section">
        <h2>📌 My Reservations</h2>
        <div id="reservationList"><div class="borrow-card">Loading reservations…</div></div>
    </section>

    <section>
        <h2>🔔 Notifications</h2>
        <div id="notifications"><div class="notification-card">Loading due-date notifications…</div></div>
    </section>
</section>
<script>window.HPL_CSRF = <?= json_encode($_SESSION['hpl_csrf_token']) ?>;</script>
<script src="js/books.js"></script>
<script src="js/notification.js"></script>
<script src="js/reservation.js"></script>
<script src="js/app.js"></script>
</body>
</html>
