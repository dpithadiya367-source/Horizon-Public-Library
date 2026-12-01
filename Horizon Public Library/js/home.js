// Public homepage catalogue, category filters and search, powered by the MySQL catalogue API.
document.addEventListener('DOMContentLoaded', async () => {
    const searchInput = document.getElementById('homeBookSearch');
    const searchButton = document.getElementById('homeSearchButton');
    const clearButton = document.getElementById('homeClearSearch');
    const filtersBox = document.getElementById('homeCategoryFilters');
    const allBox = document.getElementById('homeBooks');
    const countBox = document.getElementById('homeCatalogCount');
    let activeCategory = 'all';

    const renderHomeBook = (book, detailed = false) => `
        <article class="book-card book-card--visual">
            ${bookCoverMarkup(book)}
            <div class="book-card-body">
                <span class="book-card-kicker">${escapeHtml(book.category)}</span>
                <h3>${escapeHtml(book.title)}</h3>
                <p class="book-author">${escapeHtml(book.author)}</p>
                <p class="book-rating">⭐ ${Number(book.rating).toFixed(1)} <span class="book-rating-label">library rating</span></p>
                ${detailed ? `<p class="book-availability">${Number(book.available)} of ${Number(book.copies)} copies available</p>` : `<p class="book-availability">${Number(book.available)} available</p>`}
            </div>
        </article>`;

    const renderFilters = () => {
        if (!filtersBox) return;
        const categories = [...new Set(books.map(book => String(book.category ?? '').trim()).filter(Boolean))]
            .sort((a, b) => a.localeCompare(b));
        const options = [{ key: 'all', label: 'All books' }, ...categories.map(category => ({ key: category, label: category }))];
        filtersBox.innerHTML = options.map(option => `
            <button type="button" class="category-chip${activeCategory === option.key ? ' is-active' : ''}"
                data-category="${escapeHtml(option.key)}" aria-pressed="${activeCategory === option.key ? 'true' : 'false'}">
                ${escapeHtml(option.label)}
            </button>`).join('');
    };

    const renderCollection = () => {
        if (!allBox) return;
        const query = String(searchInput?.value ?? '').trim().toLowerCase();
        const found = books.filter(book => {
            const categoryMatches = activeCategory === 'all' || String(book.category ?? '') === activeCategory;
            const queryMatches = !query || [book.title, book.author, book.category, book.isbn]
                .some(value => String(value ?? '').toLowerCase().includes(query));
            return categoryMatches && queryMatches;
        });
        const shown = (query || activeCategory !== 'all') ? found : found.slice(0, 8);
        if (countBox) {
            countBox.textContent = query || activeCategory !== 'all'
                ? `${found.length} ${found.length === 1 ? 'book' : 'books'} found`
                : `${books.length} titles in the collection · showing ${shown.length}`;
        }
        allBox.setAttribute('aria-busy', 'false');
        allBox.innerHTML = shown.map((book, index) => `<div class="book-card-entrance" style="--card-index:${Math.min(index, 7)}">${renderHomeBook(book, true)}</div>`).join('')
            || `<div class="empty-catalog"><span aria-hidden="true">⌕</span><h3>No books found</h3><p>Try another keyword or choose a different category.</p></div>`;
        if (clearButton) clearButton.hidden = !query;
    };

    try {
        await loadBooks();
        const popularBox = document.getElementById('popularBooks');
        if (popularBox) {
            popularBox.innerHTML = getPopularBooks().map(book => renderHomeBook(book)).join('')
                || '<p>No popular books are currently listed.</p>';
        }
        renderFilters();
        renderCollection();

        try {
            const statsResponse = await fetch('api/public-stats.php', { credentials: 'same-origin', cache: 'no-store' });
            const statsData = await statsResponse.json();
            if (statsResponse.ok && statsData.ok) {
                const statIds = {
                    homeTotalCopies: statsData.stats.total_copies,
                    homeMemberCount: statsData.stats.member_count,
                    homeIssuedCount: statsData.stats.active_loans
                };
                Object.entries(statIds).forEach(([id, value]) => {
                    const node = document.getElementById(id);
                    if (node) node.textContent = String(value);
                });
            }
        } catch (statsError) {
            console.warn('Could not load public library statistics.', statsError);
        }
    } catch (error) {
        ['popularBooks', 'homeBooks'].forEach(id => {
            const box = document.getElementById(id);
            if (box) box.innerHTML = `<p class="form-error">${escapeHtml(error.message)} Ensure the database upgrade SQL has been imported.</p>`;
        });
        if (countBox) countBox.textContent = 'Catalogue unavailable';
        if (allBox) allBox.setAttribute('aria-busy', 'false');
    }

    if (filtersBox) {
        filtersBox.addEventListener('click', event => {
            const button = event.target.closest('[data-category]');
            if (!button) return;
            activeCategory = button.dataset.category || 'all';
            renderFilters();
            renderCollection();
        });
    }
    if (searchButton) searchButton.addEventListener('click', () => {
        renderCollection();
        document.getElementById('catalogHeading')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    if (searchInput) searchInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            renderCollection();
            document.getElementById('catalogHeading')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
    if (clearButton) clearButton.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        activeCategory = 'all';
        renderFilters();
        renderCollection();
        searchInput?.focus();
    });
});
