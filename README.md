# Student Library — university deployment

PHP 8.1+ (8.3 recommended), PDO MySQL, sessions, Composer dependencies included (Twig 3.31.1). The actual server version and MySQL extension must be verified. This project uses no CDN assets.

## Deployment (FileZilla and phpMyAdmin)
1. Export your existing database and keep a copy of the current site. Rotate the database password previously exposed in source/chat. Do not reuse it for site accounts.
2. Select `db2414740` in phpMyAdmin. Import `init.sql` if tables are missing; this does not change existing tables. If the old `Book_id` schema exists, back it up and migrate it before proceeding. The five expected tables are books, users, favourites, reviews, activity_logs. Run `seed.sql` only if books is empty. Prices are illustrative.
3. Copy `library-private.example.php` to a new file named `library-private.php`, set the new password privately, and use SFTP to place this file in your home directory **outside** public_html (not inside the project). Restrict permissions to the minimum needed for PHP to read it. If the server uses a different home-directory layout, set the LIBRARY_CONFIG environment variable or adjust the private path in inc/config.php. Defaults are localhost and db2414740 for both database and MySQL username; verify with the university. The SFTP username is 2414740, not necessarily the database username.
4. SFTP to mi-linux.wlv.ac.uk port 22, username 2414740. Upload the application into the existing student_library_project web directory. Include api, assets, inc, templates, vendor, all root application PHP pages and the hidden .htaccess files. Do NOT upload tests, SQL, README, private config, Git metadata or sample private configuration. Remove the obsolete test.php and testdb.php from the remote directory. Do not overwrite unrelated sites.
5. Open https://mi-linux.wlv.ac.uk/~2414740/student_library_project/ . If HTTP 500 occurs, consult the server error log or tutor; common causes are missing PDO MySQL, incompatible PHP, private config path/permissions, or Apache .htaccess restrictions. Do not turn public error display on. If Apache disallows the supplied .htaccess directives, ask the tutor how to protect internal directories before going live. Verify direct requests for templates/base.twig and vendor/composer/installed.json return 403 or 404. Do not disable access protection just to resolve errors.
6. Register a fresh student account through register.php. In phpMyAdmin, promote only your own account using SQL, replacing the example username with your real registered username:

```sql
UPDATE users SET role='admin' WHERE username='your_registered_username';
```

Sign out and sign in again. The dashboard and add/edit/delete controls now appear. Do not create a public admin signup or reuse the database password for login.
7. Test with an ordinary student account and admin account. The cookie path and BASE_URL in inc/auth.php and inc/config.php are configured for the supplied HTTPS university URL; change both if the project directory changes.

## Architecture and rubric
- PHP controllers handle data and validation; Twig templates and reusable components handle all normal HTML pages. JSON endpoints use PDO queries and safe DOM updates.
- Catalogue supports simultaneous title, author, genre and year range filters, pagination and debounced autocomplete.
- Admin book CRUD uses POST for changes, session/role checks and CSRF tokens. Guest reads are public. Students can save favourites and maintain their own review per book.
- Registration uses password_hash; login uses password_verify, regenerated session IDs and an inactivity timeout. Basic arithmetic CAPTCHA is single-use, expires in five minutes and refreshes via Ajax. Per-session login throttling is intentionally basic; bots can solve arithmetic or start new sessions. This is not production-grade bot protection. No email ownership verification is implemented.
- Security headers and output escaping are enabled. No raw passwords are included in this archive. No external image assets are used; book covers are generated with CSS and title text.

## Tests and evidence
Run `php tests/smoke.php` locally from the project root. It uses the included Twig vendor folder and does not need a database. PHP syntax check (PowerShell): `Get-ChildItem -Recurse -Filter *.php | Where-Object {$_.FullName -notmatch '\\vendor\\'} | ForEach-Object { php -l $_.FullName }`.

Use the separate security-testing checklist to record actual results. No live MySQL connection or ZAP scan has been performed in the supplied build environment. Use OWASP ZAP against an authorised local/test copy; get explicit permission before active scans on university infrastructure. Save the actual report and screenshots. Do not claim zero vulnerabilities without evidence.

## Git
Keep your original repository locally, but do not upload .git to the web server. This archive excludes original Git history because it may contain credentials. Rotate exposed passwords and follow university/Git hosting guidance to purge secrets from any existing history. Copy the revised files into your existing local repository, review `git status` and `git diff`, and stage only safe files. Commit genuine work as you review, test and modify it; do not fabricate or backdate commits. The original upload had three commits; full version-control marks are not established by this ZIP. Keep composer.json and composer.lock tracked, vendor ignored, but include vendor in deployment and the submission ZIP if needed.
