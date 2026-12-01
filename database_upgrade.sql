-- Horizon Public Library: upgrade the existing horizon_library database.
-- Import this file into the EXISTING database in phpMyAdmin; do not drop the database.
USE horizon_library;

CREATE TABLE IF NOT EXISTS books (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    author VARCHAR(180) NOT NULL,
    category VARCHAR(100) NOT NULL,
    isbn VARCHAR(32) NULL,
    copies INT UNSIGNED NOT NULL DEFAULT 1,
    available_copies INT UNSIGNED NOT NULL DEFAULT 1,
    rating DECIMAL(2,1) NOT NULL DEFAULT 4.5,
    popular TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_books_isbn (isbn),
    KEY idx_books_active (is_active),
    KEY idx_books_popular (popular, rating)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    book_id INT UNSIGNED NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    returned_at DATE NULL DEFAULT NULL,
    fine_amount INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_loans_member_active (member_id, returned_at),
    KEY idx_loans_book_active (book_id, returned_at),
    KEY idx_loans_due_date (due_date, returned_at),
    CONSTRAINT fk_loans_member FOREIGN KEY (member_id) REFERENCES members(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_loans_book FOREIGN KEY (book_id) REFERENCES books(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    book_id INT UNSIGNED NOT NULL,
    status ENUM('pending','ready','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ready_at DATETIME NULL DEFAULT NULL,
    fulfilled_at DATETIME NULL DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_reservations_book_status (book_id, status, created_at),
    KEY idx_reservations_member_status (member_id, status),
    CONSTRAINT fk_reservations_member FOREIGN KEY (member_id) REFERENCES members(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_book FOREIGN KEY (book_id) REFERENCES books(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS email_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    loan_id BIGINT UNSIGNED NULL,
    email_type ENUM('due_reminder','overdue_reminder','reservation_ready') NOT NULL,
    sent_on DATE NOT NULL,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_email_logs_member (member_id, sent_at),
    UNIQUE KEY uq_email_log_day (loan_id, email_type, sent_on),
    CONSTRAINT fk_email_logs_member FOREIGN KEY (member_id) REFERENCES members(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_email_logs_loan FOREIGN KEY (loan_id) REFERENCES loans(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Initial collection. INSERT IGNORE preserves any books already in the database.
INSERT IGNORE INTO books (title, author, category, isbn, copies, available_copies, rating, popular) VALUES
('Clean Code', 'Robert C. Martin', 'Technology', '9780132350884', 8, 8, 4.8, 1),
('Artificial Intelligence: A Modern Approach', 'Stuart Russell & Peter Norvig', 'Technology', '9780136042594', 6, 6, 4.7, 1),
('Introduction to Algorithms', 'Thomas Cormen', 'Computer Science', '9780262033848', 10, 10, 4.9, 1),
('The Alchemist', 'Paulo Coelho', 'Fiction', '9780061122415', 12, 12, 4.6, 1),
('The Hobbit', 'J.R.R. Tolkien', 'Fantasy', '9780547928227', 9, 9, 4.8, 0),
('1984', 'George Orwell', 'Classic Literature', '9780451524935', 10, 10, 4.7, 1),
('A Brief History of Time', 'Stephen Hawking', 'Science', '9780553380163', 6, 6, 4.6, 0),
('Cosmos', 'Carl Sagan', 'Science', '9780345539434', 7, 7, 4.8, 1),
('Atomic Habits', 'James Clear', 'Self Development', '9780735211292', 15, 15, 4.9, 1),
('The Lean Startup', 'Eric Ries', 'Business', '9780307887894', 8, 8, 4.5, 0),
('Wings of Fire', 'A.P.J. Abdul Kalam', 'Biography', '9788173711466', 12, 12, 4.9, 1),
('The Discovery of India', 'Jawaharlal Nehru', 'History', '9780143031031', 5, 5, 4.5, 0),
('Pride and Prejudice', 'Jane Austen', 'Literature', '9780141439518', 7, 7, 4.8, 1),
('The Kite Runner', 'Khaled Hosseini', 'Novel', '9781594631931', 9, 9, 4.7, 1),
('The Book Thief', 'Markus Zusak', 'Historical Fiction', '9780375842207', 6, 6, 4.6, 0);
