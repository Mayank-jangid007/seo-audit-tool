<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\TransferStats;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Runs a set of basic on-page SEO checks against a URL.
 *
 * The page is fetched once, parsed with DOMDocument, and every check
 * returns a small result array: label, status (pass / warning / fail),
 * the points earned out of the check's maximum, a human readable detail
 * line and a fix suggestion for anything that is not a clean pass.
 */
class SeoAuditor
{
    /** @var array<int, array<string, mixed>> */
    private array $checks = [];

    private int $maxScore = 0;

    /**
     * Audit the given URL and return the full report.
     *
     * @return array{url: string, final_url: string, score: int, max_score: int, checks: array<int, array<string, mixed>>, stats: array<string, mixed>}
     */
    public function audit(string $url): array
    {
        $url = $this->normaliseUrl($url);

        $transfer = [];
        $response = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (compatible; SeoAuditTool/1.0)',
            'Accept' => 'text/html,application/xhtml+xml',
        ])
            ->withOptions([
                'on_stats' => function (TransferStats $stats) use (&$transfer) {
                    $transfer = [
                        'time' => $stats->getTransferTime(),
                        'uri' => (string) $stats->getEffectiveUri(),
                    ];
                },
            ])
            ->timeout(20)
            ->get($url);

        $finalUrl = $transfer['uri'] ?? $url;
        $responseMs = (int) round(($transfer['time'] ?? 0) * 1000);
        $html = $response->body();
        $sizeKb = (int) round(strlen($html) / 1024);

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xpath = new DOMXPath($doc);

        $this->checkHttps($finalUrl);
        $this->checkStatusCode($response->status());
        $this->checkResponseTime($responseMs);
        $this->checkPageSize($sizeKb);
        $this->checkTitle($xpath);
        $this->checkMetaDescription($xpath);
        $this->checkSingleH1($xpath);
        $this->checkHeadingOrder($xpath);
        $this->checkViewport($xpath);
        $this->checkCanonical($xpath);
        $this->checkOpenGraph($xpath);
        $this->checkImageAltText($xpath);
        $this->checkLanguage($xpath);
        $this->checkRobotsMeta($xpath);
        $this->checkFavicon($xpath);
        $this->checkRobotsTxt($finalUrl);
        $this->checkSitemap($finalUrl);

        $score = array_sum(array_column($this->checks, 'score'));

        return [
            'url' => $url,
            'final_url' => $finalUrl,
            'score' => $score,
            'max_score' => $this->maxScore,
            'checks' => $this->checks,
            'stats' => [
                'response_ms' => $responseMs,
                'size_kb' => $sizeKb,
                'status' => $response->status(),
            ],
        ];
    }

    private function normaliseUrl(string $url): string
    {
        $url = trim($url);

        if (! Str::startsWith($url, ['http://', 'https://'])) {
            $url = 'https://' . $url;
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('That does not look like a valid URL.');
        }

        return $url;
    }

    private function addCheck(string $label, string $status, int $score, int $max, string $detail, ?string $tip = null): void
    {
        $this->checks[] = [
            'label' => $label,
            'status' => $status,
            'score' => $score,
            'max' => $max,
            'detail' => $detail,
            'tip' => $status === 'pass' ? null : $tip,
        ];
        $this->maxScore += $max;
    }

    private function checkHttps(string $finalUrl): void
    {
        $secure = Str::startsWith($finalUrl, 'https://');

        $this->addCheck(
            'HTTPS',
            $secure ? 'pass' : 'fail',
            $secure ? 5 : 0,
            5,
            $secure ? 'The page is served over a secure HTTPS connection.' : 'The page is not served over HTTPS.',
            'Install an SSL certificate and redirect all HTTP traffic to HTTPS.'
        );
    }

    private function checkStatusCode(int $status): void
    {
        $ok = $status === 200;

        $this->addCheck(
            'HTTP status',
            $ok ? 'pass' : 'fail',
            $ok ? 5 : 0,
            5,
            "The server responded with status {$status}.",
            'The audited URL should return a 200 response. Fix redirects or server errors.'
        );
    }

    private function checkResponseTime(int $ms): void
    {
        [$status, $score] = match (true) {
            $ms <= 800 => ['pass', 5],
            $ms <= 2000 => ['warning', 3],
            default => ['fail', 0],
        };

        $this->addCheck(
            'Response time',
            $status,
            $score,
            5,
            "The server responded in {$ms} ms.",
            'Slow responses hurt rankings and users. Look at caching, hosting and heavy server-side work.'
        );
    }

    private function checkPageSize(int $sizeKb): void
    {
        [$status, $score] = match (true) {
            $sizeKb <= 500 => ['pass', 5],
            $sizeKb <= 1500 => ['warning', 3],
            default => ['fail', 0],
        };

        $this->addCheck(
            'HTML page size',
            $status,
            $score,
            5,
            "The HTML document is {$sizeKb} KB.",
            'Large documents load slowly. Reduce inline markup and defer non-critical content.'
        );
    }

    private function checkTitle(DOMXPath $xpath): void
    {
        $node = $xpath->query('//title')->item(0);
        $title = $node ? trim($node->textContent) : '';
        $length = Str::length($title);

        if ($title === '') {
            $this->addCheck('Title tag', 'fail', 0, 10, 'No title tag found.', 'Add a unique, descriptive title tag to the page.');
            return;
        }

        $inRange = $length >= 30 && $length <= 60;

        $this->addCheck(
            'Title tag',
            $inRange ? 'pass' : 'warning',
            $inRange ? 10 : 6,
            10,
            "Title is {$length} characters: \"{$title}\"",
            'Aim for 30-60 characters so the full title can show in search results.'
        );
    }

    private function checkMetaDescription(DOMXPath $xpath): void
    {
        $node = $xpath->query('//meta[translate(@name, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz") = "description"]/@content')->item(0);
        $description = $node ? trim($node->value) : '';
        $length = Str::length($description);

        if ($description === '') {
            $this->addCheck('Meta description', 'fail', 0, 10, 'No meta description found.', 'Add a meta description that summarises the page and invites the click.');
            return;
        }

        $inRange = $length >= 120 && $length <= 160;

        $this->addCheck(
            'Meta description',
            $inRange ? 'pass' : 'warning',
            $inRange ? 10 : 6,
            10,
            "Meta description is {$length} characters.",
            'Aim for 120-160 characters. Shorter ones under-sell the page, longer ones get cut off.'
        );
    }

    private function checkSingleH1(DOMXPath $xpath): void
    {
        $count = $xpath->query('//h1')->length;

        [$status, $score, $detail] = match (true) {
            $count === 1 => ['pass', 10, 'Exactly one H1 heading found.'],
            $count === 0 => ['fail', 0, 'No H1 heading found on the page.'],
            default => ['warning', 5, "{$count} H1 headings found. A page should have one clear main heading."],
        };

        $this->addCheck('Single H1 heading', $status, $score, 10, $detail, 'Use one H1 for the page topic and H2-H6 for sub-topics.');
    }

    private function checkHeadingOrder(DOMXPath $xpath): void
    {
        $headings = $xpath->query('//h1|//h2|//h3|//h4|//h5|//h6');
        $previous = 0;
        $skips = 0;

        foreach ($headings as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            if ($previous > 0 && $level > $previous + 1) {
                $skips++;
            }
            $previous = $level;
        }

        $this->addCheck(
            'Heading order',
            $skips === 0 ? 'pass' : 'warning',
            $skips === 0 ? 5 : 2,
            5,
            $skips === 0 ? 'Headings follow a logical order with no skipped levels.' : "{$skips} skipped heading level(s) found (for example H2 followed directly by H4).",
            'Keep headings in order (H1, then H2, then H3) so screen readers and search engines can follow the structure.'
        );
    }

    private function checkViewport(DOMXPath $xpath): void
    {
        $found = $xpath->query('//meta[translate(@name, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz") = "viewport"]')->length > 0;

        $this->addCheck(
            'Mobile viewport',
            $found ? 'pass' : 'fail',
            $found ? 5 : 0,
            5,
            $found ? 'A viewport meta tag is present, so the page can adapt to mobile screens.' : 'No viewport meta tag found.',
            'Add a viewport meta tag with width=device-width, initial-scale=1 for mobile-friendly rendering.'
        );
    }

    private function checkCanonical(DOMXPath $xpath): void
    {
        $node = $xpath->query('//link[translate(@rel, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz") = "canonical"]/@href')->item(0);
        $href = $node ? trim($node->value) : '';

        $this->addCheck(
            'Canonical tag',
            $href !== '' ? 'pass' : 'warning',
            $href !== '' ? 5 : 0,
            5,
            $href !== '' ? "Canonical URL: {$href}" : 'No canonical tag found.',
            'Add a canonical tag so search engines know the preferred version of the page.'
        );
    }

    private function checkOpenGraph(DOMXPath $xpath): void
    {
        $tags = [];
        foreach (['og:title', 'og:description', 'og:image'] as $property) {
            if ($xpath->query("//meta[@property = '{$property}']")->length > 0) {
                $tags[] = $property;
            }
        }

        [$status, $score] = match (count($tags)) {
            3 => ['pass', 5],
            0 => ['fail', 0],
            default => ['warning', 3],
        };

        $this->addCheck(
            'Open Graph tags',
            $status,
            $score,
            5,
            count($tags) === 3 ? 'og:title, og:description and og:image are all present.' : 'Found ' . (count($tags) ? implode(', ', $tags) : 'no Open Graph tags') . '.',
            'Add Open Graph tags so shared links show a proper title, description and image on social media.'
        );
    }

    private function checkImageAltText(DOMXPath $xpath): void
    {
        $images = $xpath->query('//img');
        $total = $images->length;

        if ($total === 0) {
            $this->addCheck('Image alt text', 'pass', 10, 10, 'No images found on the page.', null);
            return;
        }

        $missing = 0;
        foreach ($images as $image) {
            $alt = $image->attributes?->getNamedItem('alt');
            if ($alt === null || trim($alt->value) === '') {
                $missing++;
            }
        }

        $withAlt = $total - $missing;
        $percent = (int) round(($withAlt / $total) * 100);

        [$status, $score] = match (true) {
            $missing === 0 => ['pass', 10],
            $percent >= 70 => ['warning', 6],
            $percent >= 40 => ['warning', 3],
            default => ['fail', 0],
        };

        $this->addCheck(
            'Image alt text',
            $status,
            $score,
            10,
            "{$withAlt} of {$total} images have alt text ({$percent}%).",
            'Add short, descriptive alt text to every meaningful image. It helps SEO and accessibility.'
        );
    }

    private function checkLanguage(DOMXPath $xpath): void
    {
        $node = $xpath->query('//html/@lang')->item(0);
        $lang = $node ? trim($node->value) : '';

        $this->addCheck(
            'Page language',
            $lang !== '' ? 'pass' : 'warning',
            $lang !== '' ? 4 : 0,
            4,
            $lang !== '' ? "The html tag declares lang=\"{$lang}\"." : 'The html tag does not declare a language.',
            'Add a lang attribute to the html tag, for example lang="en".'
        );
    }

    private function checkRobotsMeta(DOMXPath $xpath): void
    {
        $node = $xpath->query('//meta[translate(@name, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz") = "robots"]/@content')->item(0);
        $content = $node ? strtolower($node->value) : '';
        $blocked = Str::contains($content, 'noindex');

        $this->addCheck(
            'Indexable',
            $blocked ? 'fail' : 'pass',
            $blocked ? 0 : 4,
            4,
            $blocked ? 'A robots meta tag with "noindex" is blocking this page from search results.' : 'Nothing in the robots meta tag blocks indexing.',
            'Remove "noindex" unless this page is deliberately kept out of search results.'
        );
    }

    private function checkFavicon(DOMXPath $xpath): void
    {
        $found = $xpath->query('//link[contains(translate(@rel, "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz"), "icon")]')->length > 0;

        $this->addCheck(
            'Favicon',
            $found ? 'pass' : 'warning',
            $found ? 4 : 0,
            4,
            $found ? 'A favicon is linked.' : 'No favicon link found.',
            'Add a favicon. It appears in browser tabs and next to your result in Google search.'
        );
    }

    private function checkRobotsTxt(string $finalUrl): void
    {
        $found = $this->fetchFromOrigin($finalUrl, '/robots.txt') !== null;

        $this->addCheck(
            'robots.txt',
            $found ? 'pass' : 'warning',
            $found ? 4 : 0,
            4,
            $found ? 'A robots.txt file exists.' : 'No robots.txt file found.',
            'Add a robots.txt file to guide crawlers and point them to your sitemap.'
        );
    }

    private function checkSitemap(string $finalUrl): void
    {
        $body = $this->fetchFromOrigin($finalUrl, '/sitemap.xml');
        $found = $body !== null && (Str::contains($body, '<urlset') || Str::contains($body, '<sitemapindex'));

        $this->addCheck(
            'XML sitemap',
            $found ? 'pass' : 'warning',
            $found ? 4 : 0,
            4,
            $found ? 'An XML sitemap exists at /sitemap.xml.' : 'No valid XML sitemap found at /sitemap.xml.',
            'Generate an XML sitemap, keep it updated, and submit it in Google Search Console.'
        );
    }

    /**
     * Fetch a small file from the same origin as the audited page.
     * Returns the body, or null when it does not look like a real file
     * (many sites answer every path with their HTML 404 page).
     */
    private function fetchFromOrigin(string $finalUrl, string $path): ?string
    {
        $parts = parse_url($finalUrl);
        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        try {
            $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SeoAuditTool/1.0)'])
                ->timeout(8)
                ->get($origin . $path);
        } catch (\Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();

        // Soft 404: the server returned an HTML page instead of the file.
        if (Str::contains(Str::lower(Str::substr($body, 0, 200)), '<html')) {
            return null;
        }

        return $body;
    }
}
