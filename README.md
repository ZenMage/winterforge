# Winterforge

The Winterforge website: hand-forged ironwork from Ontario, Canada. Est. 2018. Live at **winterforge.ca**.

Plain PHP (7.4+ / 8.x), no database and no build step. It runs on any cPanel host.

## Pages

| File          | Page                                         |
|---------------|----------------------------------------------|
| `index.php`   | Home (banner hero, featured work, process)   |
| `shop.php`    | Ironware catalogue with category filter      |
| `custom.php`  | Custom commissions and how they work         |
| `about.php`   | The story of the forge                       |
| `contact.php` | Contact / quote form (sends email)           |
| `404.php`     | Not-found page                               |
| `admin/`      | Admin panel (password protected)             |

## Admin panel: `https://winterforge.ca/admin/`

Manage the site from a browser, including from your phone in the shop:

- **Products:** add, edit, hide, reorder or delete items; set prices; upload photos; choose which appear on the home page.
- **Page Text:** headlines and paragraphs on every page.
- **Site Photos:** the home banner, About photo and section backgrounds.
- **Settings:** email, phone, social links, shipping/tax notes, and your password.

Large phone photos are shrunk in the browser before uploading, then resized again on the server. The server also removes location data (EXIF/GPS) and fixes the rotation.

### First-time setup

1. Visit `/admin/`. It asks for a **setup code**.
2. In cPanel **File Manager**, open `public_html/data/setup-code.txt` and copy the code.
3. Enter the code and choose a password of at least 10 characters. The code file is then deleted.

**Forgot your password?** Delete `data/admin.json` in File Manager and run setup again. Your content is not affected.

After 5 wrong passwords, logins from that address are locked for 15 minutes.

### Where admin changes are stored

| Folder     | Contents                                                                                        |
|------------|-------------------------------------------------------------------------------------------------|
| `data/`    | `products.json`, `content.json`, `settings.json`, `images.json`, `admin.json` (password hash)   |
| `uploads/` | Photos uploaded from the admin panel                                                            |

These folders are **not in git**, and a deploy never overwrites them. The files in `includes/` (`config.php`, `products.php`, `content.php`) are only the starting defaults. Once you save something in the admin panel, the saved version wins.

**Back up `data/` and `uploads/`** (cPanel Backup, or download them from File Manager). They hold everything you've entered.

Both folders are protected by their own `.htaccess`: `data/` is never served to the web, and nothing in `uploads/` can run as a script.

## Contact form

Messages go to the "Send contact-form messages to" address in Settings and are sent through the server's PHP `mail()`. For delivery to work:

1. In cPanel **Email Accounts**, create `noreply@winterforge.ca` (the `mail_from` address in `includes/config.php`).
2. Make sure SPF and DKIM are valid under **Email Deliverability**.

The form uses a CSRF token, a hidden honeypot field and a minimum fill time to keep out spam bots.

## Deploying with cPanel Git Version Control

`.cpanel.yml` copies the site into `~/public_html/`. If the domain uses a different document root, change `DEPLOYPATH` in that file.

1. In cPanel, open **Git Version Control** → **Manage** → **Pull or Deploy**.
2. Click **Update from Remote**.
3. Click **Deploy HEAD Commit**.

`.user.ini` raises PHP's upload limit to 20 MB for photo uploads. The host may take up to 5 minutes to apply it.

## Running locally

```bash
php -S localhost:8000
```

Then open http://localhost:8000. The contact form won't send mail locally unless your machine has a mail server.
