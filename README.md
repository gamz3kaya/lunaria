# Lunaria — travel journal, city guide and community

A website about my hobby, travelling: city guides and an interactive travel map built from my own photographs,
plus a small community where visitors can share their own trips. Term project for *Webdevelopment Technology*,
Opole University of Technology, 2026/2027.

**Live site:** https://lunaria.freehosting.dev

## Features

- Scroll-driven home page with a zoom-through hero and an animated map of my routes
- Guides for 8 cities in 8 countries: history, food, transport, landmarks and a photo archive
- Accounts, profiles and a personal world map of visited countries
- Travel stories with photo uploads
- Likes and comments on photographs and stories, follows and saved items
- CSRF protection, password hashing, comment rate limiting

## Built with

HTML5, CSS3, vanilla JavaScript (GSAP, Lenis, d3, topojson) and PHP 8 with PDO.
SQLite for local development, MySQL in production. No framework.

## Project layout

| Folder | Contents |
|---|---|
| `public/` | Web root: pages, API, CSS and JavaScript |
| `app/` | PHP logic and view templates |
| `content/` | City and country texts (`places.json`) |
| `database/` | SQL schema |
| `scripts/` | Photo optimiser, content import, release build |

## Photographs

The photographs are **not included** in this repository; see them on the live site.
To run the project with your own pictures:

1. Put them in `photos-raw/<country>/<city>/`.
2. `pip install pillow numpy`, then `python scripts/optimize_photos.py` (creates `public/media/` and `database/photos.json`).
3. Adjust `content/places.json` to your cities and photo ids.
4. `php scripts/import.php`
5. `php -S localhost:8080 -t public`

For a server with MySQL, copy `app/config.local.example.php` to `app/config.local.php` and fill in your details.

## Rights

Code and texts © Gamze Kaya. All rights reserved.
