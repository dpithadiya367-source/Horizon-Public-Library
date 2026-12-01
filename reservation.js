// Reservation UI; reservation records are stored in MySQL through api/member.php.
async function cancelReservation(reservationId) {
    if (!confirm('Cancel this reservation?')) return;
    try {
        const result = await hplPost('api/member.php', { action: 'cancel_reservation', reservation_id: Number(reservationId) });
        alert(result.message);
        await refreshHplDashboard();
    } catch (error) {
        alert(error.message);
    }
}

function renderReservations(reservations) {
    const box = document.getElementById('reservationList');
    if (!box) return;
    if (!Array.isArray(reservations) || reservations.length === 0) {
        box.innerHTML = '<div class="borrow-card"><p>No active reservations.</p></div>';
        return;
    }
    box.innerHTML = reservations.map(item => `
        <div class="borrow-card borrow-card--visual">
            ${bookCoverMarkup(item, 'compact')}
            <div class="borrow-card-body">
                <h3>${escapeHtml(item.title)}</h3>
                <p>Author: ${escapeHtml(item.author)}</p>
                <p>Status: <strong>${item.status === 'ready' ? 'Ready to borrow' : 'Waiting for an available copy'}</strong></p>
                <p>Requested: ${escapeHtml(item.created_at || '')}</p>
                <button type="button" onclick="cancelReservation(${Number(item.reservation_id)})">Cancel Reservation</button>
            </div>
        </div>`).join('');
}
