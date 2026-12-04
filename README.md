# SEO Audit Tool

A free on-page SEO checker built with **Laravel, Tailwind CSS and Alpine.js** — the same stack used by [xcalibur.digital](https://xcalibur.digital).

Enter any URL and the tool fetches the page, parses its HTML and runs 17 checks covering the on-page basics that decide whether search engines can read and rank a page. Every check earns points towards a score out of 100, and anything that is not a clean pass comes with a plain-English fix.

## What it checks

| Area | Checks |
| --- | --- |
| Server | HTTPS, HTTP status, response time, HTML page size |
| Search essentials | Title tag (presence + length), meta description (presence + length), single H1, heading order |
| Mobile & indexing | Viewport meta tag, canonical tag, robots meta (noindex), page language |
| Sharing & discovery | Open Graph tags, image alt text, favicon, robots.txt, XML sitemap |

## How it works

- `app/Services/SeoAuditor.php` — the audit engine. Fetches the page once through Laravel's HTTP client (Guzzle `on_stats` gives the real transfer time and final URL after redirects), parses it with `DOMDocument`/`DOMXPath`, and scores each check.
- `app/Http/Controllers/AuditController.php` — a thin controller: validates the URL, runs the audit, renders the report.
- Views are server-rendered Blade with Tailwind CSS; Alpine.js handles the loading state on the form. Assets are built with Vite.

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan serve
```

Open http://127.0.0.1:8000 and audit any site — try `https://xcalibur.digital`.

## Live demo

Try it here: **https://seo-audit-tool-zwvh.onrender.com**

> **Note:** the demo runs on Render's free tier, which sleeps when idle — the first load can take about a minute while the server wakes up. After that, it is fast.

## Deploy

A `Dockerfile` is included, so the app runs on any Docker host (Render, Railway, Fly.io, a VPS):

```bash
docker build -t seo-audit-tool .
docker run -p 8080:8080 seo-audit-tool
```

On Render: create a **New Web Service**, point it at this repository, choose the **Docker** runtime, and it deploys as-is.

## Example finding

Auditing `https://xcalibur.digital` (4 Dec 2026) scored **62/100**, including:

- Title tag is only "Home" (4 characters)
- No meta description
- 3 H1 headings instead of one, with skipped heading levels
- No canonical tag and no Open Graph tags
