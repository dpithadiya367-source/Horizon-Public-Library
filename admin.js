// Administrator inventory and member views. All persistent data is in MySQL.
let hplAdminData = null;

async function loadAdminData() {
    const response = await fetch('api/admin.php', { credentials: 'same-origin', cache: 'no-store' });
    const data = await response.json();
    if (!response.ok || !data.ok) {
        if (response.status === 401) window.location.href = 'admin-login.php';
        throw new Error(data.message || 'Could not load administration data.');
    }
    hplAdminData = data;
    loadStatistics(data.stats);
    displayInventory(data.books);
    displayMembers(data.members);
}

function loadStatistics(stats) {
    const values = {
        totalBooks: stats.total_copies,
        availableBooks: stats.available_copies,
        issuedBooks: stats.issued_copies,
        membersCount: stats.member_count
    };
    Object.entries(values).forEach(([id, value]) => {
        const node = document.getElementById(id);
        if (node) node.textContent = String(value ?? 0);
    });
    const titleTotal = document.getElementById('titleCount');
    if (titleTotal) titleTotal.textContent = String(stats.title_count ?? 0);
}

function displayInventory(list) {
    const area = document.getElementById('inventory');
    const recent = document.getElementById('recentBooks');
    if (!area) return;
    const allBooks = Array.isArray(list) ? list : [];
    area.innerHTML = allBooks.length ? allBooks.map(book => `
        <div class="book-card book-card--visual">
            ${bookCoverMarkup(book)}
            <div class="book-card-body">
                <span class="book-card-kicker">${escapeHtml(book.category)}</span>
                <h3>${escapeHtml(book.title)} ${book.is_active ? '' : '<span>(Archived)</span>'}</h3>
                <p class="book-author">Author: ${escapeHtml(book.author)}</p>
                <p class="book-detail">ISBN: ${escapeHtml(book.isbn || 'Not provided')}</p>
                <p class="book-availability">Available: <strong>${Number(book.available)}/${Number(book.copies)}</strong></p>
                <p class="book-rating">⭐ ${Number(book.rating).toFixed(1)}</p>
                ${book.is_active ? `<button type="button" onclick="removeBook(${Number(book.id)})">Remove from Catalog</button>` : '<p>This title is archived and hidden from members.</p>'}
            </div>
        </div>`).join('') : '<div class="borrow-card">No books found. Import database_upgrade.sql to seed the collection.</div>';
    if (recent) {
        const activeRecent = allBooks.filter(book => book.is_active).slice(0, 5);
        recent.innerHTML = activeRecent.length ? activeRecent.map(book => `
            <div class="book-card book-card--visual book-card--compact">
                ${bookCoverMarkup(book, 'compact')}
                <div class="book-card-body"><h3>${escapeHtml(book.title)}</h3><p class="book-availability">${Number(book.available)} available</p></div>
            </div>`).join('') : '<p>No active titles yet.</p>';
    }
}

function displayMembers(list) {
    const area = document.getElementById('membersList');
    if (!area) return;
    const members = Array.isArray(list) ? list : [];
    area.innerHTML = members.length ? members.map(member => `
        <div class="book-card">
            <h3>${escapeHtml(member.name)}</h3>
            <p>📧 Email: ${escapeHtml(member.email)}</p>
            <p>🪪 Member ID: ${escapeHtml(member.member_id)}</p>
            <p>📚 Active loans: ${Number(member.active_loans)}</p>
            <p>💰 Current/assessed fines: ₹${Number(member.total_fines)}</p>
        </div>`).join('') : '<div class="borrow-card"><p>No registered members yet.</p></div>';
}

async function addBook() {
    const payload = {
        action: 'add',
        title: document.getElementById('bookTitle')?.value ?? '',
        author: document.getElementById('bookAuthor')?.value ?? '',
        category: document.getElementById('bookCategory')?.value ?? '',
        isbn: document.getElementById('bookISBN')?.value ?? '',
        copies: Number(document.getElementById('bookCopies')?.value ?? 0)
    };
    try {
        const result = await hplPost('api/books.php', payload);
        alert(result.message);
        ['bookTitle', 'bookAuthor', 'bookCategory', 'bookISBN', 'bookCopies'].forEach(id => {
            const node = document.getElementById(id);
            if (node) node.value = '';
        });
        await loadAdminData();
    } catch (error) {
        alert(error.message);
    }
}

async function removeBook(bookId) {
    if (!confirm('Remove this title from the active catalog? Historical loan records will be preserved.')) return;
    try {
        const result = await hplPost('api/books.php', { action: 'remove', book_id: Number(bookId) });
        alert(result.message);
        await loadAdminData();
    } catch (error) {
        alert(error.message);
    }
}

async function sendReminder() {
    const box = document.getElementById('emailStatus');
    if (box) box.textContent = 'Sending email reminders…';
    try {
        const result = await hplPost('api/admin.php', { action: 'send_reminders' });
        if (box) box.textContent = result.message;
        else alert(result.message);
    } catch (error) {
        if (box) box.textContent = error.message;
        else alert(error.message);
    }
}

function adminLogout() { window.location.href = 'admin-logout.php'; }
document.addEventListener('DOMContentLoaded', async () => {
    try { await loadAdminData(); }
    catch (error) {
        const area = document.getElementById('inventory');
        if (area) area.innerHTML = `<div class="form-error">${escapeHtml(error.message)}</div>`;
        console.error(error);
    }
});
