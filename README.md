# ContactVault

A personal contact manager for the COP 4331C Small Project (Fall 2026). Each user signs up, logs in, and manages their own private list of contacts: add, edit, delete, and search. Search runs on the server with partial matching, so the browser never holds the full contact list.

Built on the LAMP stack with no frameworks: vanilla HTML/CSS/JavaScript on the front end, PHP 8 endpoints that take and return JSON, and MySQL 8.

Live at https://contactvaultjp.xyz (demo login `demo` / `Knights-Demo-2026`). The API is documented on SwaggerHub: https://app.swaggerhub.com/apis/jatinphalswal/contactvault-api/1.0.0

## Repository layout

```
contact-manager/
├── public/                 web root (Apache DocumentRoot points here)
│   ├── index.html          sign in / create account
│   ├── contacts.html       contact list, search, add/edit/delete dialogs
│   ├── css/styles.css
│   ├── js/api.js           fetch wrapper + session storage for the token
│   ├── js/auth.js          sign-in page logic
│   ├── js/contacts.js      contacts page logic
│   └── LAMPAPI/            one PHP file per endpoint
├── lib/                    shared PHP, kept outside the web root
│   ├── db.php              mysqli connection from environment variables
│   ├── auth.php            HS256 JWT create/verify, requireUserId()
│   ├── http.php            JSON responses, CORS, method checks, error handling
│   └── validate.php        input validation
├── database/schema.sql     creates the ContactVault database and both tables
├── apache/contactvault.conf.example
├── docs/                   swagger.yaml (SwaggerHub), UML/ERD sources, Gantt
└── tests/api_test.py       end-to-end API checks
```

## API

Every response is JSON with an `error` field (empty string on success). Contact endpoints need `Authorization: Bearer <token>`, where the token comes from Login or Register. The user ID is always read from the token, never from the request.

| Method | Endpoint | Body / query | Success | Errors |
|---|---|---|---|---|
| POST | `/LAMPAPI/Register.php` | `firstName, lastName, login, password` | 201 `{id, firstName, lastName, token}` | 400, 409 username taken |
| POST | `/LAMPAPI/Login.php` | `login, password` | 200 `{id, firstName, lastName, token}` | 400, 401 |
| GET | `/LAMPAPI/SearchContacts.php` | `?search=` | 200 `{results: [...], count}` | 400, 401 |
| POST | `/LAMPAPI/AddContact.php` | `firstName, lastName, phone, email` | 201 contact | 400, 401 |
| PUT | `/LAMPAPI/UpdateContact.php` | `id, firstName, lastName, phone, email` | 200 contact | 400, 401, 404 |
| DELETE | `/LAMPAPI/DeleteContact.php` | `?id=` | 200 `{id}` | 400, 401, 404 |

A contact needs a first name and at least one of phone or email. Search is case-insensitive; every word has to match first name, last name, email, or phone, and a digits-only word also matches phone numbers with their formatting stripped (`407555` finds `(407) 555-0142`). An empty search returns all of the user's contacts, up to 100.

`docs/swagger.yaml` documents Login and SearchContacts for the SwaggerHub demo.

## Setup on a LAMP server

Tested on the DigitalOcean LAMP droplet (Ubuntu 24.04, Apache 2.4, PHP 8.4 with mod_php, MySQL 8.0). The code only needs the mysqli, json, pcre, ctype, and filter extensions; mbstring is not required.

1. Copy the repo to the server, for example `/var/www/contactvault`, so the web root is `/var/www/contactvault/public`.

2. Create the database and a user that can only touch it:

   ```bash
   sudo mysql < database/schema.sql
   sudo mysql -e "CREATE USER 'contactvault'@'localhost' IDENTIFIED BY '<pick a password>';
                  GRANT SELECT, INSERT, UPDATE, DELETE ON ContactVault.* TO 'contactvault'@'localhost';"
   ```

3. Copy `apache/contactvault.conf.example` to `/etc/apache2/sites-available/contactvault.conf`. Set `ServerName`, `DB_PASS`, and `JWT_SECRET` (generate one with `openssl rand -hex 32`), then lock it down since it holds secrets:

   ```bash
   sudo chmod 600 /etc/apache2/sites-available/contactvault.conf
   sudo a2enmod headers
   sudo a2dissite 000-default
   sudo a2ensite contactvault
   sudo apache2ctl configtest && sudo systemctl reload apache2
   ```

   The `SetEnvIf Authorization` line in that file matters. Apache with mod_php doesn't pass the Authorization header to PHP without it (the code also falls back to `getallheaders()`).

4. File permissions: directories 755, files 644.

   ```bash
   sudo find /var/www/contactvault -type d -exec chmod 755 {} +
   sudo find /var/www/contactvault -type f -exec chmod 644 {} +
   ```

5. HTTPS, once the domain's A record points at the droplet:

   ```bash
   sudo certbot --apache -d contactvaultjp.xyz -d www.contactvaultjp.xyz --redirect
   ```

## Running locally

PHP's built-in server works for development. It reads the same environment variables:

```bash
export DB_HOST=127.0.0.1 DB_NAME=ContactVault DB_USER=contactvault DB_PASS=<password> \
       JWT_SECRET=$(openssl rand -hex 32) CORS_ORIGINS=https://app.swaggerhub.com
php -S 127.0.0.1:8080 -t public
```

## Tests

`tests/api_test.py` registers two users and runs 38 checks: sign-up, login, validation errors, partial search, multi-word search, phone-digit search, wildcard escaping, SQL injection text, update/delete ownership (404 for another user's contact), missing and tampered tokens, wrong methods, and CORS. It uses only the Python standard library.

```bash
python3 tests/api_test.py http://127.0.0.1:8080
```

It creates and deletes data, so point it at a local or test database, not the one used for the demo.

## Known limitations

- No rate limiting on Login, so passwords can be brute-forced slowly.
- Tokens can't be revoked before they expire (8 hours). Logging out only clears the browser's copy.
- Search returns at most 100 results and doesn't paginate.
