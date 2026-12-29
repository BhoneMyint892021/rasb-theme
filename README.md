# RASB theme: rentascooterbangkok.com

A custom classic WordPress theme I built during my web development internship (Dec 2026) for Rent A Scooter Bangkok, a scooter rental shop in Bangkok. It replaced the old site with my own design and went live on 17 Dec 2026.

**Live site:** https://rentascooterbangkok.com/

## What it does
- My own design (made first as HTML boards) turned into WordPress templates for the homepage, Our Scooters, bike pages, riding lessons, About, FAQ, Policy and Contact
- Multilingual: English and Thai, plus other languages through TranslatePress, with right-to-left support and Thai typography fixes
- Booking bar and a WhatsApp booking box with a price estimate, a night-time WhatsApp bot, Google reviews and an opening hours card
- Contact form and a freelancer job form without a form plugin
- Migration tools in the admin (Preview → Apply → Undo) that keep every URL and every word of the old SEO text, with word checks, URL checks, a pages audit and SEO title checks
- Speed work: local fonts, small CSS/JS, maps and videos that load lightly, and `.htaccess` rules that keep repo files private

## Tech
- Classic theme, PHP 7.4+, WordPress 6.3+, Rank Math, TranslatePress
- No page builder and no jQuery on the front end
- Python build script (`tools/board-to-theme.py`) that turns the HTML design boards into theme templates
- Deployed with Git → Cloudways

## Structure
```
functions.php        loads everything in inc/
inc/                 features, admin tools, data
templates/           page templates
template-parts/      board sections (home, contact, FAQ…)
assets/              CSS, JS, fonts, images
tools/               build, minify and lint scripts
```

Built for BKK French Touch. Portfolio copy shared with permission: internal notes, history and settings removed.
