<?php
// Back link at the bottom of the page (same pattern as the call-to-action on Exhibitions)
$halaman_ini    = basename($_SERVER["SCRIPT_NAME"]);
$tautan_kembali = [
    "login.php"   => ["Not a staff member? Continue browsing the collection.", "katalog.php", "← Back to Database Catalog"],
    "katalog.php" => ["Continue exploring Museum MACAN Digital Archive.", "index.html", "← Back to Home"],
    "visitor_login.php"  => ["Continue exploring Museum MACAN Digital Archive.", "index.html", "← Back to Home"],
    "visitor_signup.php" => ["Already have an account?", "visitor_login.php", "← Back to Visitor Login"],
    "my_bookings.php"    => ["Continue exploring Museum MACAN Digital Archive.", "index.html", "← Back to Home"],
    "book_visit.php"     => ["Want to review your bookings?", "my_bookings.php", "← Back to My Bookings"],
    "edit_booking.php"   => ["Want to review your bookings?", "my_bookings.php", "← Back to My Bookings"],
    "pay_booking.php"    => ["Want to review your bookings?", "my_bookings.php", "← Back to My Bookings"],
];
if (isset($tautan_kembali[$halaman_ini])):
    [$teks_kembali, $href_kembali, $label_kembali] = $tautan_kembali[$halaman_ini];
?>
        <div class="exhibition-cta">
            <p><?php echo htmlspecialchars($teks_kembali); ?></p>
            <a href="<?php echo htmlspecialchars($href_kembali); ?>"><?php echo htmlspecialchars($label_kembali); ?></a>
        </div>
<?php endif; ?>
    </main>
    <footer>
        <div class="footer-content">
            <div class="footer-column">
                <h3>Visit</h3>
                <h4>Opening Hours</h4>
                <p>
                    Monday – Saturday<br>
                    10.00 – 19.00<br>
                    Last entry: 18.30
                </p>
                <p>
                    Museum MACAN<br>
                    Jakarta, Indonesia
                </p>
            </div>
            <div class="footer-column">
                <h3>Explore</h3>
                <a href="collection.html">Photography Collection</a>
                <a href="exhibitions.html">Exhibitions</a>
                <a href="index.html">Home</a>
            </div>
            <div class="footer-column">
                <h3>About Us</h3>
                <a href="index.html#about">About Museum MACAN</a>
                <a href="index.html#photography-focus">Photography Focus</a>
                <a href="tel:088212604017">Contact</a>
            </div>
            <div class="footer-column">
                <h3>Stay Connected</h3>
                <p>Follow our latest exhibitions, photography programs, and updates.</p>
                <a href="https://instagram.com/ziyankhairani" target="_blank">Instagram</a>
                <a href="https://x.com/eulaliye" target="_blank">X</a>
                <a href="https://youtube.com/@cortis_bighit" target="_blank">YouTube</a>
            </div>
        </div>
        <hr>
        <p class="copyright">Copyright © 2026 Ziyan Khairani - 250911720677</p>
    </footer>

    <script>
        const searchInput = document.getElementById('search-input');
        const searchButton = document.getElementById('search-button');

        function searchCollection() {
            const keyword = searchInput.value.trim().toLowerCase();

            if (keyword === '') {
                return;
            }

            document.body.classList.add('page-exit');

            setTimeout(function () {
                window.location.href = `collection.html?search=${encodeURIComponent(keyword)}`;
            }, 400);
        }

        searchButton.addEventListener('click', searchCollection);

        searchInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                searchCollection();
            }
        });
    </script>

    <script>
        const pageLinks = document.querySelectorAll('a[href]');

        pageLinks.forEach(link => {
            link.addEventListener('click', function (event) {
                const href = this.getAttribute('href');

                if (
                    !href ||
                    href.startsWith('#') ||
                    href.startsWith('http') ||
                    href.startsWith('mailto:') ||
                    href.startsWith('tel:')
                ) {
                    return;
                }

                event.preventDefault();

                document.body.classList.add('page-exit');

                setTimeout(function () {
                    window.location.href = href;
                }, 400);
            });
        });
    
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                document.body.classList.remove('page-exit');
            }
        });
    </script>

</body>

</html>
