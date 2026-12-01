<?php
session_start();
if (empty($_SESSION['is_admin'])) {
    header('Location: admin-login.php');
    exit;
}
if (empty($_SESSION['hpl_csrf_token'])) {
    $_SESSION['hpl_csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | HPL</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <nav class="navbar">
        <div class="logo">📚 Horizon Public Library</div>
        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="admin-logout.php">Logout</a></li>
        </ul>
    </nav>
</header>

<section class="dashboard">
    <h1>Library Administration Panel</h1>
    <p>Manage the shared catalog, inventory, members, and database-backed borrowing records.</p>

    <div class="stats">
        <div class="stat-card"><h2 id="titleCount">0</h2><p>Active Titles</p></div>
        <div class="stat-card"><h2 id="totalBooks">0</h2><p>Total Copies</p></div>
        <div class="stat-card"><h2 id="availableBooks">0</h2><p>Available Copies</p></div>
        <div class="stat-card"><h2 id="issuedBooks">0</h2><p>Active Loans</p></div>
        <div class="stat-card"><h2 id="membersCount">0</h2><p>Registered Members</p></div>
    </div>

    <section class="admin-box">
        <h2>Add New Book</h2>
        <label class="sr-only" for="bookTitle">Book title</label><input id="bookTitle" placeholder="Book Title" maxlength="180" required>
        <label class="sr-only" for="bookAuthor">Author</label><input id="bookAuthor" placeholder="Author" maxlength="180" required>
        <label class="sr-only" for="bookCategory">Category</label><input id="bookCategory" placeholder="Category" maxlength="100" required>
        <label class="sr-only" for="bookISBN">ISBN (optional)</label><input id="bookISBN" placeholder="ISBN (optional)" maxlength="32">
        <label class="sr-only" for="bookCopies">Number of copies</label><input id="bookCopies" placeholder="Number of Copies (1–500)" type="number" min="1" max="500" required>
        <button type="button" onclick="addBook()">Add Book</button>
    </section>

    <section class="admin-box">
        <h2>Library Inventory</h2>
        <p>Removing a title archives it from the member catalog while preserving historical borrowing records.</p>
        <div id="inventory"><div class="borrow-card">Loading inventory from MySQL…</div></div>
    </section>

    <section class="admin-box">
        <h2>Recently Added Books</h2>
        <div id="recentBooks"><div class="borrow-card">Loading recent titles…</div></div>
    </section>

    <section class="admin-box">
        <h2>👥 Registered Members</h2>
        <p>Member information and active loan/fine figures are loaded from MySQL. Member history is retained.</p>
        <div id="membersList"><div class="borrow-card">Loading members…</div></div>
    </section>

    <section class="admin-box">
        <h2>📧 Send Due-Date Reminders</h2>
        <p>Send real email reminders for active loans due within five days or already overdue. Repeated reminders for the same loan are limited to once per day.</p>
        <button type="button" onclick="sendReminder()">Send Due Date Reminders</button>
        <div id="emailStatus" class="notification-card" aria-live="polite"></div>
    </section>
</section>
<script>window.HPL_CSRF = <?= json_encode($_SESSION['hpl_csrf_token']) ?>;</script>
<script src="js/books.js"></script>
<script src="js/admin.js"></script>
</body>
</html>
