<?php
require_once __DIR__ . '/_common.php';
hpl_api_require_admin();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $statsRow = mysqli_query($conn, "SELECT COUNT(*) AS title_count, COALESCE(SUM(copies),0) AS total_copies,
            COALESCE(SUM(available_copies),0) AS available_copies FROM books WHERE is_active = 1")->fetch_assoc();
        $issuedRow = mysqli_query($conn, 'SELECT COUNT(*) AS active_loans FROM loans WHERE returned_at IS NULL')->fetch_assoc();
        $memberRow = mysqli_query($conn, 'SELECT COUNT(*) AS member_count FROM members')->fetch_assoc();
        $booksResult = mysqli_query($conn, "SELECT id, title, author, category, isbn, copies,
            available_copies AS available, rating, popular, is_active, created_at
            FROM books ORDER BY is_active DESC, created_at DESC, id DESC");
        $books = [];
        while ($row = mysqli_fetch_assoc($booksResult)) {
            $row['id'] = (int)$row['id'];
            $row['copies'] = (int)$row['copies'];
            $row['available'] = (int)$row['available'];
            $row['rating'] = (float)$row['rating'];
            $row['popular'] = (bool)$row['popular'];
            $row['is_active'] = (bool)$row['is_active'];
            $books[] = $row;
        }
        $membersSql = "SELECT m.id, m.name, m.email, m.member_id,
            COALESCE(l.active_loans,0) AS active_loans,
            COALESCE(l.assessed_fines,0) + COALESCE(l.accrued_fines,0) AS total_fines
            FROM members m
            LEFT JOIN (
                SELECT member_id,
                    SUM(CASE WHEN returned_at IS NULL THEN 1 ELSE 0 END) AS active_loans,
                    SUM(fine_amount) AS assessed_fines,
                    SUM(CASE WHEN returned_at IS NULL AND due_date < CURDATE() THEN DATEDIFF(CURDATE(), due_date) * 5 ELSE 0 END) AS accrued_fines
                FROM loans GROUP BY member_id
            ) l ON l.member_id = m.id
            ORDER BY m.created_at DESC, m.id DESC";
        $membersResult = mysqli_query($conn, $membersSql);
        $members = [];
        while ($row = mysqli_fetch_assoc($membersResult)) {
            $row['id'] = (int)$row['id'];
            $row['active_loans'] = (int)$row['active_loans'];
            $row['total_fines'] = (int)$row['total_fines'];
            $members[] = $row;
        }
        hpl_api_json([
            'ok' => true,
            'stats' => [
                'title_count' => (int)$statsRow['title_count'],
                'total_copies' => (int)$statsRow['total_copies'],
                'available_copies' => (int)$statsRow['available_copies'],
                'issued_copies' => (int)$issuedRow['active_loans'],
                'member_count' => (int)$memberRow['member_count']
            ],
            'books' => $books,
            'members' => $members
        ]);
    }

    if ($method !== 'POST') {
        hpl_api_json(['ok' => false, 'message' => 'Method not allowed.'], 405);
    }
    hpl_api_check_csrf();
    $input = hpl_api_input();
    $action = (string)($input['action'] ?? '');
    if ($action !== 'send_reminders') {
        hpl_api_json(['ok' => false, 'message' => 'Unknown admin action.'], 400);
    }

    require_once dirname(__DIR__) . '/includes/mailer.php';
    $query = mysqli_query($conn, "SELECT l.id AS loan_id, l.member_id, l.book_id, l.due_date,
        DATEDIFF(l.due_date, CURDATE()) AS days_until_due,
        m.name, m.email, b.title
        FROM loans l JOIN members m ON m.id = l.member_id JOIN books b ON b.id = l.book_id
        WHERE l.returned_at IS NULL AND l.due_date <= DATE_ADD(CURDATE(), INTERVAL 5 DAY)
        ORDER BY l.due_date ASC");
    $sent = 0;
    $skipped = 0;
    $failed = 0;
    while ($loan = mysqli_fetch_assoc($query)) {
        $days = (int)$loan['days_until_due'];
        $type = $days < 0 ? 'overdue_reminder' : 'due_reminder';
        $loanId = (int)$loan['loan_id'];
        $stmt = mysqli_prepare($conn, 'SELECT id FROM email_logs WHERE loan_id = ? AND email_type = ? AND sent_on = CURDATE() LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'is', $loanId, $type);
        mysqli_stmt_execute($stmt);
        $alreadySent = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if ($alreadySent) {
            $skipped++;
            continue;
        }
        $name = (string)$loan['name'];
        $bookTitle = (string)$loan['title'];
        $dueDate = (string)$loan['due_date'];
        if ($days < 0) {
            $subject = 'Overdue book notice - Horizon Public Library';
            $status = 'is overdue by ' . abs($days) . ' day(s)';
            $plainStatus = 'is overdue by ' . abs($days) . ' day(s)';
        } elseif ($days === 0) {
            $subject = 'Book due today - Horizon Public Library';
            $status = 'is due today';
            $plainStatus = 'is due today';
        } else {
            $subject = 'Book return reminder - Horizon Public Library';
            $status = 'is due in ' . $days . ' day(s)';
            $plainStatus = 'is due in ' . $days . ' day(s)';
        }
        $config = hplMailConfig();
        $baseUrl = rtrim((string)($config['base_url'] ?? 'http://localhost/Horizon%20Public%20Library'), '/');
        $dashboardUrl = $baseUrl . '/dashboard.php';
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($bookTitle, ENT_QUOTES, 'UTF-8');
        $safeDue = htmlspecialchars($dueDate, ENT_QUOTES, 'UTF-8');
        $safeDashboard = htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8');
        $html = '<!doctype html><html lang="en"><body style="font-family:Arial,sans-serif;color:#26352f;line-height:1.6">'
            . '<h2 style="color:#245b4a">Horizon Public Library</h2><p>Hello ' . $safeName . ',</p>'
            . '<p>Your library book <strong>' . $safeTitle . '</strong> ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '.</p>'
            . '<p><strong>Due date:</strong> ' . $safeDue . '</p>'
            . '<p>Please sign in to view your account: <a href="' . $safeDashboard . '">Member Dashboard</a></p>'
            . '<p>Regards,<br>Horizon Public Library</p></body></html>';
        $plain = "Hello {$name},\n\nYour library book '{$bookTitle}' {$plainStatus}.\nDue date: {$dueDate}\n\nSign in to your account: {$dashboardUrl}\n\nHorizon Public Library";
        $mailError = null;
        if (hplSendEmail((string)$loan['email'], $name, $subject, $html, $plain, $mailError)) {
            $memberForLog = (int)$loan['member_id'];
            $stmt = mysqli_prepare($conn, 'INSERT IGNORE INTO email_logs (member_id, loan_id, email_type, sent_on) VALUES (?, ?, ?, CURDATE())');
            mysqli_stmt_bind_param($stmt, 'iis', $memberForLog, $loanId, $type);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $sent++;
        } else {
            $failed++;
            error_log('HPL reminder email failed for loan ' . $loanId . ': ' . (string)$mailError);
        }
    }
    $message = "Reminder batch complete. Sent: {$sent}; already sent today: {$skipped}; failed: {$failed}.";
    if ($failed > 0) {
        $message .= ' Check the mail configuration and PHP error log for failed messages.';
    }
    hpl_api_json(['ok' => true, 'message' => $message, 'sent' => $sent, 'skipped' => $skipped, 'failed' => $failed]);
} catch (mysqli_sql_exception $e) {
    error_log('HPL admin API database error: ' . $e->getMessage());
    hpl_api_json(['ok' => false, 'message' => 'The admin request could not be completed.'], 500);
} catch (Throwable $e) {
    error_log('HPL admin API error: ' . $e->getMessage());
    hpl_api_json(['ok' => false, 'message' => 'The admin request could not be completed.'], 500);
}
