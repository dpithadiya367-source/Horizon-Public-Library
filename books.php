<?php
require_once __DIR__ . '/_common.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $where = ['is_active = 1'];
        $params = [];
        $types = '';
        $keyword = trim((string)($_GET['q'] ?? ''));
        if ($keyword !== '') {
            $where[] = '(title LIKE ? OR author LIKE ? OR category LIKE ? OR isbn LIKE ?)';
            $like = '%' . $keyword . '%';
            $params = [$like, $like, $like, $like];
            $types = 'ssss';
        }
        if (isset($_GET['popular']) && $_GET['popular'] === '1') {
            $where[] = 'popular = 1';
        }
        $sql = 'SELECT id, title, author, category, isbn, copies, available_copies AS available, rating, popular, created_at FROM books WHERE '
            . implode(' AND ', $where) . ' ORDER BY popular DESC, rating DESC, title ASC';
        $stmt = mysqli_prepare($conn, $sql);
        if ($params) {
            mysqli_stmt_bind_param($stmt, 'ssss', $params[0], $params[1], $params[2], $params[3]);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $books = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $row['id'] = (int)$row['id'];
            $row['copies'] = (int)$row['copies'];
            $row['available'] = (int)$row['available'];
            $row['rating'] = (float)$row['rating'];
            $row['popular'] = (bool)$row['popular'];
            $books[] = $row;
        }
        mysqli_stmt_close($stmt);
        hpl_api_json(['ok' => true, 'books' => $books]);
    }

    if ($method !== 'POST') {
        hpl_api_json(['ok' => false, 'message' => 'Method not allowed.'], 405);
    }
    hpl_api_require_admin();
    hpl_api_check_csrf();
    $input = hpl_api_input();
    $action = (string)($input['action'] ?? 'add');

    if ($action === 'add') {
        $title = hpl_api_text($input['title'] ?? '', 180);
        $author = hpl_api_text($input['author'] ?? '', 180);
        $category = hpl_api_text($input['category'] ?? '', 100);
        $isbn = hpl_api_text($input['isbn'] ?? '', 32);
        $copies = filter_var($input['copies'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if ($title === '' || $author === '' || $category === '' || $copies === false) {
            hpl_api_json(['ok' => false, 'message' => 'Enter a title, author, category, and a copy count from 1 to 500.'], 422);
        }
        $isbnValue = $isbn === '' ? null : $isbn;
        $rating = isset($input['rating']) && is_numeric($input['rating']) ? max(0, min(5, (float)$input['rating'])) : 4.5;
        $popular = !empty($input['popular']) ? 1 : 0;
        $stmt = mysqli_prepare($conn, 'INSERT INTO books (title, author, category, isbn, copies, available_copies, rating, popular, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
        mysqli_stmt_bind_param($stmt, 'ssssiidi', $title, $author, $category, $isbnValue, $copies, $copies, $rating, $popular);
        mysqli_stmt_execute($stmt);
        $newId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        hpl_api_json(['ok' => true, 'message' => 'Book added to the database.', 'book_id' => $newId]);
    }

    if ($action === 'remove') {
        $bookId = filter_var($input['book_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bookId === false) {
            hpl_api_json(['ok' => false, 'message' => 'Invalid book.'], 422);
        }
        $conn->begin_transaction();
        $stmt = mysqli_prepare($conn, 'SELECT id FROM books WHERE id = ? AND is_active = 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $book = mysqli_stmt_get_result($stmt)->fetch_assoc();
        mysqli_stmt_close($stmt);
        if (!$book) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'Book not found.'], 404);
        }
        $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM loans WHERE book_id = ? AND returned_at IS NULL');
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        $activeLoans = (int)mysqli_stmt_get_result($stmt)->fetch_assoc()['total'];
        mysqli_stmt_close($stmt);
        if ($activeLoans > 0) {
            $conn->rollback();
            hpl_api_json(['ok' => false, 'message' => 'This book has active loans. Return all copies before removing it from the catalog.'], 409);
        }
        $stmt = mysqli_prepare($conn, "UPDATE books SET is_active = 0 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $stmt = mysqli_prepare($conn, "UPDATE reservations SET status = 'cancelled' WHERE book_id = ? AND status IN ('pending','ready')");
        mysqli_stmt_bind_param($stmt, 'i', $bookId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $conn->commit();
        hpl_api_json(['ok' => true, 'message' => 'Book removed from the active catalog. Borrowing history is preserved.']);
    }

    hpl_api_json(['ok' => false, 'message' => 'Unknown book action.'], 400);
} catch (mysqli_sql_exception $e) {
    if ($conn->errno) { try { $conn->rollback(); } catch (Throwable $ignored) {} }
    $message = $e->getCode() === 1062 ? 'A book with this ISBN already exists.' : 'The book request could not be completed.';
    error_log('HPL books API error: ' . $e->getMessage());
    hpl_api_json(['ok' => false, 'message' => $message], $e->getCode() === 1062 ? 409 : 500);
} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    error_log('HPL books API error: ' . $e->getMessage());
    hpl_api_json(['ok' => false, 'message' => 'The request could not be completed.'], 500);
}
