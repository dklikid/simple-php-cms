![simple-php-cms](banner-github-dklik.png)

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4)
![SQLite](https://img.shields.io/badge/database-SQLite-003B57)
![License](https://img.shields.io/badge/license-MIT-green)

# simple-php-cms
Simple PHP + SQLite website with an admin dashboard.

## Features
- Posts with cover images, pages, categories and members
- Custom menu, home page settings, About section and footer styles
- Social links and copyable code blocks

## Install
1. Use PHP hosting (7.4+) with SQLite. GitHub Pages will not work.
2. Click **Code > Download ZIP**, then upload the files to your hosting.
3. Make sure the `data` and `uploads` folders are writable.
4. Change the website name in `site.php`.
5. Open `/login.php` right away to create the admin account.
6. Check that `/data/site.sqlite` cannot be downloaded. On Nginx, block the `data` folder.

## Notes
The code has not been security audited. Social icons are from Simple Icons.
