# FB2Mate — Facebook Video Downloader

![FB2Mate Thumbnail](assets/images/thumbnail.png)

**FB2Mate** is a fast, free Facebook video downloader — save public Facebook videos, Reels and Stories in HD up to 1080p where available. It comes with a full **Admin Panel**, a **REST API** and a **standalone Telegram Bot** (with its own admin panel) in a single codebase.

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-MariaDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Version-2.0-1877F2?style=for-the-badge" alt="Version">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="License">
</p>

<p align="center">
  <a href="https://fb2mate.rf.gd" target="_blank">
    <img src="https://img.shields.io/badge/Live%20Demo-fb2mate.rf.gd-1877F2?style=for-the-badge&logo=googlechrome&logoColor=white" alt="Live Demo — fb2mate.rf.gd">
  </a>
</p>

---

## Features

### Frontend
- Paste a Facebook link and get **HD / SD** download options instantly
- Facebook **Reels, Stories & fb.watch** short links supported
- Thumbnail preview before downloading + in-page video preview
- No login, no sign-up, no watermark, no app installation
- Lightweight, mobile-first, SEO-ready (meta, OG, Twitter Cards, JSON-LD schema)
- **Ad placements** — header banner, video preview, native banner, FAQ banner, popup ad, social bar & popunder
- **Popup announcement** — shows on page load (message / image / both)
- **Custom CSS** support from the admin panel

<p align="center">
  <img src="assets/images/homepage-screenshot.png" alt="FB2Mate homepage with the Facebook video downloader" width="100%">
  <br><em>Fast, mobile-friendly Facebook video downloader</em>
</p>

### Website Admin Panel (`/admin/`)
- **Dashboard** — downloads, visitors, today/this-month counts, device & country charts
- **Analytics** — 30-day visits & downloads line chart, unique visitor IPs, top countries & referrers
- **Pasted Links** — searchable history of every link users pasted, grouped by IP address
- **Ads** — custom media ads (image / video / GIF / YouTube / Facebook / Google Drive embed with upload or URL) and paid ad-network code by placement
- **Popup** — enable/disable, type, title, message, image upload, button text & URL
- **SEO** — meta title/description/keywords, Open Graph + image upload, GA4, Search Console, Bing, AdSense, Facebook Pixel + **Sitemap & Robots.txt generator**
- **Site Settings** — site name, tagline, description, logo upload & admin password change
- **Maintenance** — maintenance mode with custom message (admins still have access)
- **Custom CSS** — inject custom styles into the homepage
- **Admin Users** (`setup_admin.php`) — add, update and remove admin accounts
- Fully responsive — Facebook-blue sidebar on desktop, slide-in side drawer on mobile
- Secure — password hashing, CSRF protection, session timeout, remember-me cookie, rate-limit hint

<p align="center">
  <img src="assets/images/admin-panel-screenshot.png" alt="FB2Mate website admin dashboard" width="100%">
  <br><em>Website administration and analytics dashboard</em>
</p>

### Telegram Bot & Bot Admin Panel (`/Telegram-Bot/`)
- **Standalone bot** — completely independent from the website (own config, own database, own extractors, own admin login)
- Send a **Facebook** link (videos, Reels, Stories, fb.watch) **or an Instagram link** (posts, Reels, IGTV) to the bot, choose **HD / SD**, and receive the video in Telegram

<p align="center">
  <img src="Telegram-Bot/assets/bot-screenshot.png" alt="FB2Mate Telegram bot chat and bot profile" width="720">
  <br><em>Send a video link to the bot and choose a quality</em>
</p>

- **Bot Dashboard** — bot users, pasted links, downloads, today's activity, 14-day chart, top users
- **Bot Users** — searchable list with link/download counts and last-seen time
- **Bot Pasted Links** — every link sent to the bot (Facebook & Instagram)
- **Bot Downloads** — videos delivered to users (quality, video link)
- **Commands** — command usage stats & history (start, fb, insta, help, about, donate, cancel)
- **Bot Logs** — `updates.log` & `errors.log` viewer
- **Broadcast** — send a message to all bot users (or test to one Chat ID)
- **DB Setup** — bot DB connection status, create/fix tables, clear command logs

<p align="center">
  <img src="Telegram-Bot/assets/admin-panel-screenshot.png" alt="FB2Mate Telegram bot admin dashboard" width="100%">
  <br><em>Dedicated dashboard for bot users, links and downloads</em>
</p>

### API
- **REST API** (`api/v1.php`) — JSON response with SD/HD download links; supports RapidAPI proxy secret or direct API key + same-origin frontend calls
- Maintenance mode is respected by the API too

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.x (PDO, cURL) |
| Database | MySQL / MariaDB (`utf8mb4`) — website & bot use separate databases |
| Frontend | HTML5, CSS3, Vanilla JS |
| Admin UI | Tailwind CSS (CDN), Font Awesome 6, Chart.js 3 |
| Font | Poppins (Google Fonts) |

---

## Directory Structure

```text
v2/
├── index.php                  # Homepage — downloader UI + admin-managed content
├── config.php                 # API keys (RapidAPI / Direct API)
├── setup_admin.php            # Admin user management (add / update / remove)
├── 404.html                   # Custom 404 page
├── contact.html               # Contact page
├── privacy-policy.html        # Privacy Policy page
├── terms-of-service.html      # Terms of Service page
├── robots.txt / sitemap.xml   # SEO files (generated from admin panel)
├── .htaccess                  # Rewrite rules
│
├── api/
│   └── v1.php                 # REST API endpoint (SD/HD link extractor)
├── assets/
│   └── images/                # Logo, icon, thumbnail
├── includes/
│   ├── config.php             # Website DB credentials, session, URL helpers
│   ├── db.php                 # PDO wrapper (singleton)
│   ├── functions.php          # Shared helpers (csrf, upload, settings, schema)
│   ├── analytics.php          # Visitor & download tracking
│   └── embeds.php             # YouTube / Facebook / Google Drive embed builder
├── uploads/                   # Uploaded images (popup, ads, logo, OG) — script execution blocked
├── bin/                       # Developer tools (lint.php) — blocked from web
│
├── Telegram-Bot/                        # Telegram Bot — standalone module
│   ├── bot.php                # Webhook handler (uses its own extractor, no website API)
│   ├── includes/
│   │   ├── config.php         # TG_* — bot token, bot DB, bot admin login, paths
│   │   ├── db.php             # Bot PDO connection (tg_pdo)
│   │   ├── functions.php      # tg_* helpers, doc schema, logging (CSRF, flash, log)
│   │   ├── extractor.php      # Facebook video extractor for the bot
│   │   ├── instagram.php      # Instagram video/reel extractor for the bot
│   │   ├── telegram.php       # Telegram Bot API wrapper (broadcast / webhook info)
│   │   └── logs/              # updates.log · errors.log (auto-created)
│   ├── cache/                 # Temporary per-user video cache (auto-created)
│   └── admin/                 # Bot Admin Panel (own login / session)
│       ├── index.php          # Entry → login / dashboard
│       ├── login.php          # Bot admin login
│       ├── logout.php         # Destroy bot admin session
│       ├── dashboard.php      # Bot overview dashboard
│       ├── users.php          # Bot users
│       ├── pasted-links.php   # Links sent to the bot
│       ├── downloads.php      # Videos delivered by the bot
│       ├── commands.php       # Command usage history
│       ├── bot-logs.php       # updates.log / errors.log viewer
│       ├── broadcast.php      # Send message to bot users
│       ├── db-setup.php       # Bot DB status & tools
│       ├── database/
│       │   ├── schema.sql     # Bot SQL schema (tg_* tables)
│       │   └── init_db.php    # One-click bot table installer
│       └── includes/
│           ├── bootstrap.php  # Standalone initializer (config, DB, helpers)
│           ├── auth.php       # tg_require_login(), tg_admin_logged_in()
│           ├── header.php     # Shared layout + sidebar/drawer
│           └── footer.php     # Shared footer
│
└── admin/                     # Website Admin Panel (own login / session)
    ├── index.php              # Entry → login
    ├── login.php              # Admin login (remember-me, CSRF)
    ├── logout.php             # Session destroy
    ├── dashboard.php          # Overview dashboard
    ├── analytics.php          # Detailed analytics (30 days)
    ├── pasted-links.php       # Pasted link history grouped by IP
    ├── ad-settings.php        # Custom ads + paid ad placements
    ├── popup-settings.php     # Popup settings
    ├── seo-settings.php       # SEO, tracking IDs, sitemap/robots generator
    ├── site-settings.php      # Site info, logo, admin password
    ├── maintenance.php        # Maintenance mode
    ├── custom-css.php         # Custom CSS editor
    ├── database/
    │   ├── schema.sql         # SQL schema (optional manual import)
    │   └── init_db.php        # One-click table + default data installer
    └── includes/
        ├── auth.php           # Login guard, flash messages
        ├── bootstrap.php      # No-output initializer (for POST redirects)
        ├── header.php         # Shared layout + sidebar/drawer
        └── footer.php         # Shared footer
```

> **Two separate panels:** the website admin (`/admin/`) manages the site, and the bot admin (`/Telegram-Bot/admin/`) manages the Telegram bot. They use **different logins, sessions and databases** — neither depends on the other.

---

## Installation

### Local (XAMPP)

1. Copy the `v2` folder into `C:\xampp\htdocs\fb\v2`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Edit `includes/config.php` with your website database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // your MySQL user
define('DB_PASS', '');            // your MySQL password
define('DB_NAME', 'fb2mate');     // website database (auto-created if missing)
```

4. Open `http://localhost/fb/v2/` — the database and all tables are created automatically on first load.
   - Optional: open `http://localhost/fb/v2/admin/database/init_db.php` to force-install tables & defaults.
5. Login to the website admin: `http://localhost/fb/v2/admin/`
6. (Optional, for the Telegram bot) edit `Telegram-Bot/includes/config.php` and open `http://localhost/fb/v2/Telegram-Bot/admin/`

### Shared Hosting (cPanel)

1. Upload the `v2` files to `public_html` (or a subfolder).
2. Create a MySQL database and user in cPanel, then put the credentials in `includes/config.php`.
   - For the bot, create a **separate** database (e.g. `fbtomate_bot`) and put its credentials in `Telegram-Bot/includes/config.php`.
3. Make sure `uploads/`, `Telegram-Bot/cache/` and `Telegram-Bot/includes/logs/` are writable (permission `755` or `775`).
4. Visit `https://yourdomain.com/admin/database/init_db.php` once, then **delete** the `admin/database/` folder and `setup_admin.php` if not needed.
5. Login at `https://yourdomain.com/admin/` (website) and `https://yourdomain.com/Telegram-Bot/admin/` (bot).

### Default Admin Logins

**Website Admin** — `http://localhost/fb/v2/admin/`

| Field | Value |
|---|---|
| Username | `admin` |
| Password | `admin123` |

> **Important:** Change the default password immediately from **Admin → Site Settings → Change Admin Password**. You can also manage admin accounts from `/setup_admin.php` (protected by admin login or the `SETUP_KEY` constant inside that file).

**Telegram Bot Admin** — `http://localhost/fb/v2/Telegram-Bot/admin/`

| Field | Value |
|---|---|
| Username | `tgadmin` |
| Password | `tgadmin123` |

> **Important:** Change `TG_ADMIN_USER` / `TG_ADMIN_PASS` in `Telegram-Bot/includes/config.php` before going live.

---

## Configuration

### `config.php` (root) — API Credentials

```php
<?php
define('RAPIDAPI_PROXY_SECRET', 'your_rapidapi_secret_here');
define('DIRECT_API_KEY', 'your_direct_api_key_here');
```

### `includes/config.php` — Website

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'fb2mate');

define('ADMIN_USERNAME', 'admin');    // default admin (first install only)
define('ADMIN_PASSWORD', 'admin123'); // change after first login
define('SESSION_TIMEOUT', 7200);      // website admin session timeout in seconds
```

### `Telegram-Bot/includes/config.php` — Telegram Bot (standalone)

```php
// Bot identity
define('TG_BOT_TOKEN',    '1234567890:ABCdefGHIjklMNOpqrsTUVwxyz'); // BotFather token
define('TG_BOT_USERNAME', 'fb2mate_bot');

// Bot's own database — does NOT touch the website database
define('TG_DB_HOST', 'localhost');
define('TG_DB_USER', 'your_bot_db_user');
define('TG_DB_PASS', 'your_bot_db_password');
define('TG_DB_NAME', 'fbtomate_bot');   // auto-created if missing

// Bot admin panel login — separate from the website admin
define('TG_ADMIN_USER',     'tgadmin');
define('TG_ADMIN_PASS',     'tgadmin123');
define('TG_SESSION_NAME',   'fb2mate_bot_admin');
define('TG_SESSION_TIMEOUT', 7200);
```

> `TG_DB_NAME` is the bot's **own** database. It is not shared with the website's `DB_NAME` — the bot keeps its tables (`tg_users`, `tg_pasted_links`, `tg_downloads`, `tg_commands`) separately and never reads the website's tables. If you prefer one shared database, set `TG_DB_NAME` to the same name as `DB_NAME` (the `tg_*` prefixes keep the tables apart).

> Never commit real credentials or bot tokens to a public repository.

---

## URL Routes

| Page | URL |
|---|---|
| Homepage | `/` or `/index.php` |
| Website Admin Login | `/admin/` |
| Website Admin Dashboard | `/admin/dashboard.php` |
| Website Admin Users | `/setup_admin.php` |
| Bot Admin Login | `/Telegram-Bot/admin/` |
| Bot Admin Dashboard | `/Telegram-Bot/admin/dashboard.php` |
| Telegram Webhook | `/Telegram-Bot/bot.php` |
| API | `/api/v1.php?url={facebook_url}` |
| Contact | `/contact.html` |
| Privacy Policy | `/privacy-policy.html` |
| Terms of Service | `/terms-of-service.html` |
| Sitemap / Robots | `/sitemap.xml` · `/robots.txt` |

---

## REST API

**Endpoint**

```http
GET /api/v1.php?url={facebook_video_url}
```

**Example**

```bash
curl "https://fb2mate.rf.gd/api/v1.php?url=https://www.facebook.com/watch/?v=123456789"
```

**Success response**

```json
{
  "success": true,
  "title": "Video title",
  "thumbnail": "https://...",
  "video_id": "123456789",
  "links": [
    { "quality": "hd", "url": "https://..." },
    { "quality": "sd", "url": "https://..." }
  ]
}
```

**Error response**

```json
{
  "success": false,
  "error": "Could not extract video links. The video may be private, age-restricted, or Facebook has blocked scraping."
}
```

**Authentication**
- Same-origin calls from the website work without a key.
- External calls: send `X-API-Key: <DIRECT_API_KEY>` or `X-RapidAPI-Proxy-Secret: <RAPIDAPI_PROXY_SECRET>`.

---

## Telegram Bot

The bot is **fully standalone** — it uses its own config (`Telegram-Bot/includes/config.php`), its own database (`TG_DB_NAME`), its own extractors (`Telegram-Bot/includes/extractor.php` for Facebook, `Telegram-Bot/includes/instagram.php` for Instagram) and its own admin panel (`Telegram-Bot/admin/`). It does **not** call the website's API or read the website's config/database.

### Supported links

| Platform | Link types |
|---|---|
| Facebook | `facebook.com/watch/`, `/videos/`, `/reel/`, `/share/v/`, `fb.watch` short links |
| Instagram | `instagram.com/p/…`, `instagram.com/reel/…`, `instagram.com/reels/…`, `instagram.com/tv/…`, `instagr.am/…` |

> Only **public** content can be downloaded. Private, friends-only, login-walled or photo-only posts are rejected with a clear error message.

### Setup

1. Create a bot with [@BotFather](https://t.me/BotFather) and copy the token into `Telegram-Bot/includes/config.php` → `TG_BOT_TOKEN`.
2. Set your bot database credentials in `Telegram-Bot/includes/config.php` → `TG_DB_*`.
3. Set the webhook:

```text
https://api.telegram.org/bot<TG_BOT_TOKEN>/setWebhook?url=https://yourdomain.com/Telegram-Bot/bot.php
```

4. Send a **Facebook** or **Instagram** video link to the bot — it replies with **HD / SD** buttons.
5. Ensure `Telegram-Bot/cache/` and `Telegram-Bot/includes/logs/` exist and are writable (`755`). The bot tables (`tg_users`, `tg_pasted_links`, `tg_downloads`, `tg_commands`) are created automatically on first run — or import `Telegram-Bot/admin/database/schema.sql`, open `/Telegram-Bot/admin/database/init_db.php` once, or use `/Telegram-Bot/admin/db-setup.php` → **Create / Fix Tables**.

### Bot Admin Panel

Open `https://yourdomain.com/Telegram-Bot/admin/` and login with `TG_ADMIN_USER` / `TG_ADMIN_PASS`:

- **Dashboard** — bot users, downloads, links, 14-day chart, top users
- **Bot Users** — users, languages, joined, last seen
- **Pasted Links** — every link sent to the bot
- **Downloads** — videos delivered (quality, video URL)
- **Commands** — command usage stats & history (start, fb, insta, help, about, donate, cancel)
- **Bot Logs** — `updates.log` and `errors.log`
- **Broadcast** — send an HTML message to all bot users (or test to one Chat ID)
- **DB Setup** — connection status, create/fix tables, clear command logs

### Bot Commands

| Command | Description |
|---|---|
| `/start` | Welcome message + reply keyboard / menu button |
| `/fb` | Facebook downloader — `/fb <link>` or tap the Facebook button |
| `/insta` | Instagram downloader — `/insta <link>` or tap the Instagram button |
| `/about` | Bot details + developer info (Saieed Rahman, Beanibazar, Sylhet, +974-66489944) |
| `/help` | All commands with usage |
| `/donate` | Support the developer — Telegram Stars (10 / 50 / 100) + PayPal button |
| `/cancel` | Cancel the current download / pending video |
| *(Facebook link)* | Auto-detected — extracts SD/HD links and offers download buttons |
| *(Instagram link)* | Auto-detected — extracts the video/reel and offers download buttons |

### Bot UI

- **Input-bar command menu** — the bot registers the full command list (`setMyCommands`: start, fb, insta, help, about, donate, cancel) and sets the menu button to the command list (`setChatMenuButton`, automatically once per day, or manually via `/Telegram-Bot/admin/db-setup.php` → **Register Command Menu**).
- **Reply keyboard** — 3 buttons under the message input: top row `Facebook` · `Instagram`, bottom row `How to Use` (resizable, persistent).
- **Inline keyboard** — HD / SD download buttons attached to the extracted video card; `/donate` uses inline Stars + PayPal buttons.
- **Payments** — Telegram Stars invoices are handled via `pre_checkout_query` and `successful_payment` updates.

---

## Security Notes

- Passwords are stored with `password_hash()` (bcrypt) for website admins; the bot admin uses credentials defined in `Telegram-Bot/includes/config.php`.
- All admin forms (website & bot) are protected with CSRF tokens.
- Website and bot sessions are separate (`PHPSESSID` vs `fb2mate_bot_admin`) and expire after their configured timeout (default 2 hours).
- `includes/`, `bin/` and script files inside `uploads/` are blocked by `.htaccess`.
- Uploaded images are validated by extension + MIME type and renamed to random filenames.
- Delete `setup_admin.php`, `admin/database/` and `bin/` on production after setup.
- Prefer HTTPS in production and rotate any key/token that was ever shared publicly.

---

## Troubleshooting

| Problem | Solution |
|---|---|
| "Database connection failed" (website) | Check `DB_HOST / DB_USER / DB_PASS / DB_NAME` in `includes/config.php` |
| Website admin login fails | Run `admin/database/init_db.php`, then login with `admin` / `admin123` |
| "Database not connected" (bot panel) | Check `TG_DB_HOST / TG_DB_USER / TG_DB_PASS / TG_DB_NAME` in `Telegram-Bot/includes/config.php`; open `/Telegram-Bot/admin/db-setup.php` → **Create / Fix Tables** |
| Bot admin login fails | Use `TG_ADMIN_USER` / `TG_ADMIN_PASS` from `Telegram-Bot/includes/config.php` (`tgadmin` / `tgadmin123` by default) |
| Bot doesn't reply on Telegram | Check the webhook (`broadcast.php` → Bot Status), `Telegram-Bot/includes/logs/errors.log`, and that outbound HTTPS works |
| Sitemap / Robots not saving | Make the project root writable (or generate the files manually) |
| Popup / Ads not showing | Enable them in the admin panel, and check the DB settings tables exist |
| API returns 401 | Call from the same domain or send a valid API key header |
| API returns 503 | Maintenance mode is ON — turn it off from **Admin → Maintenance** |

---

## Credits

- **Author:** Saieed Rahman
- **Company:** SidMan Labs
- **Support:** [WhatsApp — Saieed Rahman](https://wa.me/97466489944)

---

## License

This project is licensed under the **MIT License**.

> FB2Mate is not affiliated with, endorsed by or connected to Facebook or Meta Platforms Inc. Only download public content that you own or have permission to save.
