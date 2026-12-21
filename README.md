# Sarawak Crafts Store

Mock online store selling Sarawak crafts. TMT3693 Web Application Development final assessment.

## Tech stack
- PHP (server-side), MySQL (database)
- HTML, CSS, JavaScript (front-end)
- Libraries used are listed in `docs/third-party.md`

## Team and modules
| Member | Module |
|---|---|
| 1 | Front-end development |
| 2 | User account and authentication |
| 3 | Database and product management |
| 4 | Shopping cart and checkout |
| 5 | Admin dashboard and analytics |
| 6 | Testing, security and deployment |

## Run locally (XAMPP)
1. Install XAMPP and start Apache and MySQL.
2. Clone this repository into the `htdocs` folder.
3. Create a database in phpMyAdmin and import `database/schema.sql`.
4. Copy `config/config.example.php` to `config/config.php` and enter your database details.
5. Open `http://localhost/sarawak-crafts-store` in your browser.

## Folder structure
- `config/` configuration (only the example file is committed)
- `database/` SQL export and ERD
- `docs/` ERD, architecture diagram, AI usage log, third-party list, contribution statement
- `tests/` testing report and test evidence
- `uploads/` product images (not committed)

## Git workflow
1. Never push directly to `main`.
2. Create a branch for your work, for example `member2-login`.
3. Commit small and often, with clear messages.
4. Open a Pull Request and ask a teammate to review it.
5. Merge using "Create a merge commit" so every member's commits stay visible.
6. Pull the latest `main` before you start work each day.

## Security rules for everyone
- Use prepared statements for all SQL.
- Escape output to prevent XSS.
- Add CSRF tokens to every form.
- Check role and permission on the server for every protected action.
- Never commit passwords or keys.

## Member 1 frontend pages (demo version)
- `index.php` — homepage and featured products.
- `products.php` — product catalogue with search, category filters and sorting.
- `product-details.php` — individual product details using the `id` query parameter.
- `includes/` — shared header, footer, product card and temporary sample catalogue.
- `api/products.php` — JSON endpoint used by Fetch/AJAX on the product listing page.
- `assets/css/style.css` and `assets/js/app.js` — responsive styling and browser interactions.

The current catalogue is sample data for frontend development. The demo bag is stored in browser `localStorage` and is not connected to the group's database, user accounts or payment processing. Replace `includes/products.php` / the demo API logic with the agreed backend endpoint once Member 3's product module is ready.

### Run the frontend demo
1. Put the project folder inside XAMPP `htdocs`.
2. Start Apache in XAMPP. MySQL is not required for the sample frontend pages.
3. Open `http://localhost/Sarawak-Crafts-Store-main/` (adjust the folder name if you rename it).
4. Open Shop and try search, category filters and sorting to test the AJAX endpoint.
