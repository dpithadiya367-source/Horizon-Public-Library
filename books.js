// HPL catalog and book operations. All persistent data comes from PHP/MySQL APIs.
let books = [];

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));
}

async function loadBooks() {
    const response = await fetch('api/books.php', { credentials: 'same-origin', cache: 'no-store' });
    const data = await response.json();
    if (!response.ok || !data.ok) throw new Error(data.message || 'Could not load the library catalog.');
    books = Array.isArray(data.books) ? data.books : [];
    return books;
}



// Render a real cover from the Open Library Covers service when the ISBN is available.
// If no cover exists (or the visitor is offline), the local styled placeholder remains visible.
function bookCoverMarkup(book, variant = 'standard') {
    const title = String(book?.title ?? 'Horizon Public Library');
    const category = String(book?.category ?? 'Featured title');
    const isbn = String(book?.isbn ?? '').replace(/[^0-9Xx]/g, '');
    const monogram = title.split(/\s+/).filter(Boolean).slice(0, 2).map(word => word.charAt(0)).join('').toUpperCase() || 'HPL';
    const compactClass = variant === 'compact' ? ' book-cover--compact' : '';
    const coverImage = isbn
        ? `<img class="book-cover-image" src="https://covers.openlibrary.org/b/isbn/${isbn}-M.jpg?default=false" alt="Cover of ${escapeHtml(title)}" loading="lazy" decoding="async" onerror="this.remove()">`
        : '';
    return `<div class="book-cover${compactClass}" role="img" aria-label="Cover of ${escapeHtml(title)}">
        <div class="book-cover-placeholder">
            <span class="book-cover-seal">HPL · ${escapeHtml(monogram)}</span>
            <strong class="book-cover-placeholder-title">${escapeHtml(title)}</strong>
            <span class="book-cover-placeholder-category">${escapeHtml(category)}</span>
        </div>
        ${coverImage}
    </div>`;
}

function searchBooks(keyword) {
    const q = String(keyword ?? '').trim().toLowerCase();
    if (!q) return books;
    return books.filter(book =>
        [book.title, book.author, book.category, book.isbn].some(value => String(value ?? '').toLowerCase().includes(q))
    );
}

function getPopularBooks() {
    return books.filter(book => book.popular).sort((a, b) => b.rating - a.rating).slice(0, 4);
}

function getRecommendedBooks() {
    return [...books].sort((a, b) => b.rating - a.rating).slice(0, 5);
}

async function hplPost(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.HPL_CSRF || ''
        },
        body: JSON.stringify(body)
    });
    let data;
    try { data = await response.json(); }
    catch (e) { throw new Error('The server returned an unexpected response. Check the PHP error log.'); }
    if (!response.ok || !data.ok) throw new Error(data.message || 'The request could not be completed.');
    return data;
}

async function refreshHplDashboard() {
    try { await loadBooks(); } catch (e) { console.error(e); }
    if (typeof window.loadDashboardData === 'function') await window.loadDashboardData();
    if (typeof window.renderSearchResults === 'function') window.renderSearchResults();
}

async function issueBook(bookId) {
    try {
        const result = await hplPost('api/member.php', { action: 'borrow', book_id: Number(bookId) });
        alert(result.message);
        await refreshHplDashboard();
    } catch (error) {
        alert(error.message);
    }
}

async function returnBook(loanId) {
    if (!confirm('Return this book to Horizon Public Library?')) return;
    try {
        const result = await hplPost('api/member.php', { action: 'return', loan_id: Number(loanId) });
        alert(result.message);
        await refreshHplDashboard();
    } catch (error) {
        alert(error.message);
    }
}

async function reserveBook(bookId) {
    try {
        const result = await hplPost('api/member.php', { action: 'reserve', book_id: Number(bookId) });
        alert(result.message);
        await refreshHplDashboard();
    } catch (error) {
        alert(error.message);
    }
}

function searchBook() {
    renderSearchResults();
}

function renderSearchResults() {
    const input = document.getElementById('bookSearch');
    const area = document.getElementById('searchResult');
    if (!input || !area) return;
    const found = searchBooks(input.value);
    if (found.length === 0) {
        area.innerHTML = '<p class="borrow-card">No books found. Try another title, author, or category.</p>';
        return;
    }
    area.innerHTML = found.map(book => `
        <div class="book-card book-card--visual">
            ${bookCoverMarkup(book)}
            <div class="book-card-body">
                <span class="book-card-kicker">${escapeHtml(book.category)}</span>
                <h3>${escapeHtml(book.title)}</h3>
                <p class="book-author">${escapeHtml(book.author)}</p>
                <p class="book-detail">ISBN: ${escapeHtml(book.isbn || 'Not provided')}</p>
                <p class="book-availability">Available: <strong>${Number(book.available)}/${Number(book.copies)}</strong></p>
                <p class="book-rating">⭐ ${Number(book.rating).toFixed(1)} <span class="book-rating-label">library rating</span></p>
                ${Number(book.available) > 0
                    ? `<button type="button" onclick="issueBook(${Number(book.id)})">Borrow Book</button>`
                    : `<button type="button" onclick="reserveBook(${Number(book.id)})">Reserve Book</button>`}
            </div>
        </div>`).join('');
}
