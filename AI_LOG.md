# AI Log

AI tool used: Claude. Prompts were written in Gujarati and are summarised in English.

| # | What I asked | What happened |
|---|---|---|
| 1 | Check the assignment and suggest how to build it with phpMyAdmin | Got a design with PHP, MySQL, unique box codes and fraud checks |
| 2 | Give the database | Got `schema.sql`, which I imported in phpMyAdmin |
| 3 | Next step | Got registration, login and dashboard |
| 4 | Fix "Not Found" error | See mistake 1 |
| 5 | Fix "Access denied" error | See mistake 2 |
| 6 | Next step | Got admin panel, code redemption and rewards |
| 7 | Is everything in the definition done? | AI said monitoring was incomplete and added `monitor.php` |

## Mistake 1: wrong XAMPP folder

- **What the AI did:** told me to copy the project to `C:\xampp\htdocs`.
- **How I noticed:** the browser showed "Not Found".
- **Fix:** checked `DocumentRoot` in `httpd.conf`. My XAMPP runs from the Desktop, so I moved the folder there.

## Mistake 2: wrong database settings

- **What the AI did:** assumed MySQL used the default port and `root` with no password.
- **How I noticed:** "Access denied" errors on the register page.
- **Fix:** ran `SELECT @@port` in phpMyAdmin, found port 3307, created a separate database user and set the port in `.env`.
