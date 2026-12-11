# Winterforge

The Winterforge website: hand-forged ironwork from Ontario, Canada. Est. 2018.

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

## Editing content

- **Business details** (email, phone, socials, region): `includes/config.php`
- **Shop items** (names, prices, photos, descriptions): `includes/products.php`
  - `'price' => null` shows "Price on request"; `'price' => 45` shows `$45`
  - `'from' => true` shows "From $45"
- **Photos**: put them in `assets/img/products/` (about 800×600 JPG) and update the `image` path.
  The current product photos are crops of the brand banner, used as placeholders.
- **About page story**: edit the text in `about.php` (look for `EDIT ME`).
- **Colours and fonts**: the variables at the top of `assets/css/style.css`.

## Contact form

Messages go to `contact_to` in `config.php` and are sent through the server's PHP `mail()`.
For delivery to work:

1. In cPanel, open **Email Accounts** and create the `mail_from` address (default `noreply@winterforge.com`).
2. Make sure SPF and DKIM are valid under **Email Deliverability**.

The form uses a CSRF token, a hidden honeypot field and a minimum fill time to keep out spam bots.

## Deploying with cPanel Git Version Control

`.cpanel.yml` copies the site into `~/public_html/`. If the domain uses a different document root
(for example an addon domain), change `DEPLOYPATH` in that file.

1. In cPanel, open **Git Version Control** → **Manage** → **Pull or Deploy**.
2. Click **Update from Remote**.
3. Click **Deploy HEAD Commit**.

## Running locally

```bash
php -S localhost:8000
```

Then open http://localhost:8000. (The contact form won't send mail locally unless your machine has a mail server.)
