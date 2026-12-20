# Contributing to FB2Mate

Thanks for your interest in improving FB2Mate! Bug reports, extractor fixes, documentation improvements, translations, and new features are all welcome.

FB2Mate has three parts in one codebase — the website, the REST API (`api/v1.php`), and the standalone Telegram Bot (`Telegram-Bot/`) — each with its own admin panel and database. Please mention which part your change touches.

## Ways to contribute

- **Report bugs:** extraction stopped working, wrong links, install problems, admin panel errors.
- **Fix extraction:** Facebook and Instagram change their page structure often. Updating the extractor patterns is the most valuable contribution.
- **Improve docs:** clearer install steps (XAMPP / cPanel), screenshots, FAQs, translations.
- **Suggest or add features:** open an issue first for anything large, so we can agree on the approach.

## Reporting issues

Before opening an issue, search existing issues to avoid duplicates. Please include:

1. Which part is affected (website, API, Telegram bot, website admin, or bot admin).
2. Your PHP version, MySQL/MariaDB version, and hosting type (XAMPP, cPanel shared hosting, VPS).
3. Steps to reproduce, and what you expected vs. what happened.
4. The type of public link you tested (`/watch?v=`, `/reel/`, `fb.watch`, Instagram reel, etc.) — never share private or login-walled links.
5. Relevant error messages or log lines, with secrets removed.

**Never paste real API keys, bot tokens, database passwords, or cookies in an issue or pull request.**

For security vulnerabilities, please contact the maintainer privately instead of opening a public issue.

## Development setup

1. Fork the repository and clone your fork.
2. Run it locally with XAMPP (Apache + MySQL) or any PHP 8.x + MySQL/MariaDB stack — see the Installation section in `README.md`.
3. Use your own local database credentials and, for the bot, your own test bot token from @BotFather.
4. Change the default admin passwords on your local install, just like production.

## Pull request workflow

1. Create a branch from `main`: `git checkout -b fix/short-description`
2. Make one focused change per pull request.
3. Test it: at minimum, load the homepage, run one public Facebook link through the downloader/API, and check the affected admin page. For bot changes, test with your own test bot.
4. Commit with a clear message, e.g. `Fix: update HD extraction pattern`, `Docs: clarify cPanel install`, `Add: ...`.
5. Push and open a pull request describing what changed, why, and how you tested it.

## Project rules

- **PHP 8.x + MySQL/MariaDB**, no heavy frameworks — keep it runnable on cheap shared hosting.
- **No secrets in git.** Config files in commits must contain placeholders only.
- **Public content only.** Do not add features designed to access private content, bypass logins, or circumvent platform security measures. FB2Mate is not affiliated with Facebook, Meta, or Instagram; users may only download content they own or have permission to save.
- **Keep the parts independent.** The Telegram Bot must keep working standalone, without the website's database or API.
- **Security first.** Prepared statements for SQL, CSRF tokens on admin forms, escaped output, validated uploads.
- **Docs.** If you change behavior, setup, or config, update `README.md` in the same pull request.

## Questions?

Open a GitHub issue, or reach the maintainer: Saieed Rahman, SidMan Labs (see the Credits section in `README.md`).

Thank you for contributing! If FB2Mate saves you time, a ⭐ on the repository helps others find it.
