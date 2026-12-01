// Member dashboard. Book, loan, reservation, history and fine data are fetched from MySQL APIs.
let hplDashboardData = null;

async function loadDashboardData() {
    const response = await fetch('api/member.php?action=data', { credentials: 'same-origin', cache: 'no-store' });
    const data = await response.json();
    if (!response.ok || !data.ok) {
        if (response.status === 401) window.location.href = 'login.php';
        throw new Error(data.message || 'Could not load member account data.');
    }
    hplDashboardData = data;
    renderDashboard(data);
    return data;
}
window.loadDashboardData = loadDashboardData;

function getDueStatus(days) {
    const value = Number(days);
    if (value < 0) return `Overdue by ${Math.abs(value)} day(s)`;
    if (value === 0) return 'Due today';
    return `Due in ${value} day(s)`;
}

function renderDashboard(data) {
    const stats = data.stats || {};
    const borrowedBooks = document.getElementById('borrowedBooks');
    const dueSoon = document.getElementById('dueSoon');
    const fineAmount = document.getElementById('fineAmount');
    if (borrowedBooks) borrowedBooks.textContent = String(stats.borrowed_count ?? 0);
    if (dueSoon) dueSoon.textContent = String(stats.due_soon_count ?? 0);
    if (fineAmount) fineAmount.textContent = `₹${Number(stats.fine_amount ?? 0)}`;

    const activeBox = document.getElementById('borrowedList');
    if (activeBox) {
        const loans = data.active_loans || [];
        activeBox.innerHTML = loans.length ? loans.map(loan => `
            <div class="borrow-card borrow-card--visual">
                ${bookCoverMarkup(loan, 'compact')}
                <div class="borrow-card-body">
                    <h3>${escapeHtml(loan.title)}</h3>
                    <p>Author: ${escapeHtml(loan.author)}</p>
                    <p>Issued: ${escapeHtml(loan.issue_date)}</p>
                    <p>Due date: <strong>${escapeHtml(loan.due_date)}</strong></p>
                    <p class="loan-due-status">${escapeHtml(getDueStatus(loan.days_until_due))}</p>
                    <button type="button" onclick="returnBook(${Number(loan.loan_id)})">Return Book</button>
                </div>
            </div>`).join('') : '<div class="borrow-card"><h3>No books currently borrowed</h3><p>Search for a book above to start borrowing.</p></div>';
    }

    const historyBox = document.getElementById('historyList');
    if (historyBox) {
        const history = data.history || [];
        historyBox.innerHTML = history.length ? history.map(loan => `
            <div class="borrow-card borrow-card--visual">
                ${bookCoverMarkup(loan, 'compact')}
                <div class="borrow-card-body">
                    <h3>${escapeHtml(loan.title)}</h3>
                    <p>Author: ${escapeHtml(loan.author)}</p>
                    <p>Issued: ${escapeHtml(loan.issue_date)}</p>
                    <p>Due: ${escapeHtml(loan.due_date)}</p>
                    <p>Status: <strong>${loan.returned_at ? 'Returned on ' + escapeHtml(loan.returned_at) : 'Currently borrowed'}</strong></p>
                    ${Number(loan.fine_amount) > 0 ? `<p>Assessed late fine: ₹${Number(loan.fine_amount)}</p>` : ''}
                </div>
            </div>`).join('') : '<div class="borrow-card"><p>No borrowing history yet.</p></div>';
    }

    const recommendationBox = document.getElementById('recommendedBooks');
    if (recommendationBox) {
        const recommended = getRecommendedBooks();
        recommendationBox.innerHTML = recommended.length ? recommended.map(book => `
            <div class="book-card book-card--visual">
                ${bookCoverMarkup(book)}
                <div class="book-card-body">
                    <span class="book-card-kicker">${escapeHtml(book.category)}</span>
                    <h3>${escapeHtml(book.title)}</h3>
                    <p class="book-author">${escapeHtml(book.author)}</p>
                    <p class="book-rating">⭐ ${Number(book.rating).toFixed(1)} <span class="book-rating-label">library rating</span></p>
                    ${Number(book.available) > 0
                        ? `<button type="button" onclick="issueBook(${Number(book.id)})">Borrow</button>`
                        : `<button type="button" onclick="reserveBook(${Number(book.id)})">Reserve</button>`}
                </div>
            </div>`).join('') : '<div class="book-card"><p>No recommendations available.</p></div>';
    }

    if (typeof renderReservations === 'function') renderReservations(data.reservations || []);
    if (typeof renderNotifications === 'function') renderNotifications(data.notifications || []);
    if (typeof renderSearchResults === 'function') renderSearchResults();
}

async function initializeDashboard() {
    try {
        await loadBooks();
        await loadDashboardData();
        const input = document.getElementById('bookSearch');
        if (input) input.addEventListener('keydown', event => {
            if (event.key === 'Enter') { event.preventDefault(); searchBook(); }
        });
    } catch (error) {
        const area = document.getElementById('searchResult');
        if (area) area.innerHTML = `<div class="form-error">${escapeHtml(error.message)}</div>`;
        console.error(error);
    }
}
document.addEventListener('DOMContentLoaded', initializeDashboard);
