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
| `cart.php`, `checkout.php`, `order-complete.php` | Online shop: cart, Square checkout, thank-you page |
| `square-webhook.php` | Receives instant updates from Square   |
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

## Square: online shop and two-way sync

Set up in **Admin → Square**. Nothing is sold online until you connect Square, match your products and switch on online shopping.

**How it works**

- **Checkout:** the cart is on the site. "Checkout" opens Square's secure hosted checkout, which handles card, Apple Pay, Google Pay, HST and the shipping address. No card data touches this server. Shipping is **not** charged at checkout: you get an email with the customer's address and quote shipping yourself.
- **Products sync both ways.** Name, description, price, category and photo:
  - Edits in the admin go to Square immediately.
  - Edits in Square come to the site within seconds through the webhook, or within 15 minutes through the scheduled sync.
- **Stock syncs both ways.** Online sales, in-person/market sales and count changes in Square all update the website. Changing a count in the admin updates Square.
- **Overselling:** before sending a customer to pay, the site re-checks live stock in Square. Square's API checkout links don't do this themselves.
- **Deletes:** deleting a product in the admin also deletes it in Square, and you're warned first. Deleting or archiving an item in Square removes it from the website.
- **New items made in Square** are added to the website hidden, unless you change that in settings.
- **Conflicts:** whichever side changed last wins. An admin edit that hasn't reached Square yet (for example, Square was unreachable) is retried and is never overwritten by a pull.
- Each product has one price and one stock count. For a Square item with several variations, the first variation is used.

**Setup steps**

1. **Connect.** Create an app at developer.squareup.com and paste its access token into Admin → Square. Use Sandbox to test, Production to go live.
2. **Settings.** Choose the location and your HST tax.
3. **Match products.** Same-name products are paired. Pick which side's details to keep, add website-only items to Square, and import Square-only items.
4. **Webhooks.** In the Square app, add a webhook subscription to `https://www.winterforge.ca/square-webhook.php`. Events: `catalog.version.updated`, `inventory.count.updated`, `payment.updated`. Paste its signature key into Admin → Square. This needs HTTPS (AutoSSL) working on the domain.
5. **Cron.** In cPanel → Cron Jobs, add a job every 15 minutes: `php -q /home/USERNAME/public_html/includes/cron-sync.php`.
6. **Go live.** Tick "Turn on online shopping".

The Square access token, webhook key, product links, orders and the sync log are all stored in `data/`. That folder is not in git and can't be reached from the web.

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
