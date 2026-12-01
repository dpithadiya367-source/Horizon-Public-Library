// Due-date notifications are generated from database-backed active loans.
function renderNotifications(notifications) {
    const box = document.getElementById('notifications');
    if (!box) return;
    if (!Array.isArray(notifications) || notifications.length === 0) {
        box.innerHTML = '<div class="notification-card"><h3>✅ All caught up</h3><p>No books are due within the next five days.</p></div>';
        return;
    }
    box.innerHTML = notifications.map(item => {
        const overdue = item.type === 'overdue';
        const text = overdue
            ? `Overdue by ${Math.abs(Number(item.days_until_due))} day(s). Please return it as soon as possible.`
            : Number(item.days_until_due) === 0
                ? 'This book is due today.'
                : `This book is due in ${Number(item.days_until_due)} day(s).`;
        return `<div class="notification-card">
            <h3>${overdue ? '⚠️ Overdue Notice' : '📚 Return Reminder'}</h3>
            <p>Book: <strong>${escapeHtml(item.title)}</strong></p>
            <p>Due date: ${escapeHtml(item.due_date)}</p>
            <p>${text}</p>
            ${overdue ? '<p>Late fines accrue at ₹5 per day until the book is returned.</p>' : ''}
        </div>`;
    }).join('');
}
