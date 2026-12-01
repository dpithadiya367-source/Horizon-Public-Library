<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Horizon Public Library | HPL</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <!-- Navigation -->

    <header>
        <nav class="navbar">

            <div class="logo">
                📚 Horizon Public Library
            </div>

            <ul class="nav-links">
                <li><a href="#">Home</a></li>
                <li><a href="#books">Books</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#membership">Membership</a></li>
                <li><a href="login.php" class="login-btn">Member Login</a></li>
            </ul>

        </nav>
    </header>


    <!-- Hero Section -->

    <section class="hero">

        <div class="hero-content">

            <h1>
                Discover.
                Learn.
                Grow.
            </h1>
            <p>
                Access thousands of books, digital services,
                and a community built around knowledge.
            </p>

            <div class="hero-buttons">

                <a href="register.php" class="primary-btn">
                    Become a Member
                </a>

                <a href="#books" class="secondary-btn">
                    Explore Books
                </a>

            </div>

        </div>


    </section>



    <!-- Search Section -->

    <section class="search-section">

        <h2>
            Find Your Next Book
        </h2>

        <div class="search-box home-search-box" role="search" aria-label="Search the library collection">
            <label class="visually-hidden" for="homeBookSearch">Search books by title, author, category or ISBN</label>
            <input id="homeBookSearch" type="search" autocomplete="off" placeholder="Search by title, author, category or ISBN" aria-controls="homeBooks">
            <button id="homeSearchButton" type="button">Find Books <span aria-hidden="true">→</span></button>
            <button id="homeClearSearch" class="search-clear-btn" type="button" hidden>Clear</button>
        </div>

    </section>




    <!-- Services -->

    <section id="services" class="services">

        <h2>
            Our Library Services
        </h2>


        <div class="service-container">


            <div class="service-card">

                <h3>📖 Book Collection</h3>

                <p>
                    Thousands of books from fiction,
                    technology, science and literature.
                </p>

            </div>



            <div class="service-card">

                <h3>🔖 Book Reservation</h3>

                <p>
                    Reserve your favorite books online
                    before visiting the library.
                </p>

            </div>



            <div class="service-card">

                <h3>⏰ Due Date Reminder</h3>

                <p>
                    Get reminders about upcoming
                    return dates and fines.
                </p>

            </div>



            <div class="service-card">

                <h3>💳 Digital Membership</h3>

                <p>
                    Manage your library account,
                    borrowed books and history.
                </p>

            </div>


        </div>

    </section>





    <!-- Popular books are loaded from the MySQL catalog -->
    <section id="books" class="books">
        <h2>Popular Books</h2>
        <div id="popularBooks" class="book-container">
            <div class="book-card">Loading popular books…</div>
        </div>
    </section>


    <!-- Membership -->

    <section id="membership" class="membership">


        <h2>
            Join Horizon Public Library
        </h2>


        <p>
            Get access to thousands of books,
            online services and personalized recommendations.
        </p>


        <a href="register.php" class="primary-btn">
            Create Membership
        </a>


    </section>

    <section class="catalog-preview" aria-labelledby="catalogHeading">
        <div class="catalog-heading-row">
            <div class="catalog-heading-copy">
                <span class="section-eyebrow">THE HPL COLLECTION</span>
                <h2 id="catalogHeading">Find your next favourite</h2>
                <p class="section-intro">Browse thoughtful reads, timeless stories and practical knowledge for every curious mind.</p>
            </div>
            <span id="homeCatalogCount" class="catalog-count" aria-live="polite">Loading collection…</span>
        </div>

        <div id="homeCategoryFilters" class="home-category-filters" aria-label="Filter books by category">
            <button type="button" class="category-chip is-active" data-category="all" aria-pressed="true">All books</button>
        </div>

        <div id="homeBooks" class="book-container" aria-live="polite" aria-busy="true"></div>
        <p class="catalog-footnote">Your next chapter is waiting at Horizon Public Library.</p>
    </section>

    <section class="stats">


        <div class="stat-card">

            <h2 id="homeTotalCopies">—</h2>

            <p>
                Books Available
            </p>

        </div>



        <div class="stat-card">

            <h2 id="homeMemberCount">—</h2>

            <p>
                Members
            </p>

        </div>



        <div class="stat-card">

            <h2 id="homeIssuedCount">—</h2>

            <p>
                Books Issued
            </p>

        </div>



        <div class="stat-card">

            <h2>
                24/7
            </h2>

            <p>
                Online Access
            </p>

        </div>


    </section>

    <!-- Footer -->

    <footer>


        <h3>
            📚 Horizon Public Library (HPL)
        </h3>


        <p>
            Connecting People Through Knowledge
        </p>


        <p>
            © 2026 Horizon Public Library. All Rights Reserved.
        </p>


    </footer>



    <script src="js/books.js"></script>
    <script src="js/home.js"></script>
</body>

</html>