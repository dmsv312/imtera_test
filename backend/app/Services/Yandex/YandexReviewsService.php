<?php

namespace App\Services\Yandex;

use App\Services\Yandex\DTO\YandexReviewDTO;
use App\Services\Yandex\DTO\YandexSummaryDTO;
use App\Services\Yandex\Exceptions\YandexParserException;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DOMDocument;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class YandexReviewsService
{
    private const CACHE_TTL_MINUTES = 5;

    public function fetchSummary(string $url): YandexSummaryDTO
    {
        $cacheKey = $this->buildCacheKey('summary', $url);

        return Cache::remember($cacheKey, now()->addMinutes(self::CACHE_TTL_MINUTES), function () use ($url) {
            $xpath = $this->loadDom($url);
            $rating = $this->extractRating($xpath);
            $ratingsCount = $this->extractRatingsCount($xpath);

            if ($rating === null || $ratingsCount === null) {
                throw new YandexParserException('Не удалось распарсить данные с Яндекс.Карт.');
            }

            return new YandexSummaryDTO($rating, $ratingsCount, $url);
        });
    }

    /**
     * @return YandexReviewDTO[]
     */
    public function fetchReviews(string $url, int $limit = 10): array
    {
        $limit = max(1, min(20, $limit));
        $cacheKey = $this->buildCacheKey("reviews:{$limit}", $url);

        return Cache::remember($cacheKey, now()->addMinutes(self::CACHE_TTL_MINUTES), function () use ($url, $limit) {
            $xpath = $this->loadDom($url);
            $reviews = $this->extractReviews($xpath);

            return array_slice($reviews, 0, $limit);
        });
    }

    private function buildCacheKey(string $prefix, string $url): string
    {
        return sprintf('yandex_%s:%s', $prefix, md5($url));
    }

    private function loadDom(string $url): DOMXPath
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
                'Accept-Language' => 'ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
            ])->timeout(15)->get($url);
        } catch (ConnectionException $exception) {
            throw new YandexParserException('Не удалось загрузить страницу Яндекс.Карт.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new YandexParserException('Сервис Яндекс.Карт вернул ошибку.');
        }

        $html = $response->body();
        $dom = new DOMDocument();
        $internalErrors = libxml_use_internal_errors(true);
        $loaded = @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();
        libxml_use_internal_errors($internalErrors);

        if (! $loaded) {
            throw new YandexParserException('Не удалось обработать ответ Яндекс.Карт.');
        }

        return new DOMXPath($dom);
    }

    private function extractRating(DOMXPath $xpath): ?float
    {
        $badgeNodes = $xpath->query(
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' business-summary-rating-badge-view__rating ')
            or contains(concat(' ', normalize-space(@class), ' '), ' business-rating-badge-view__rating ')]"
        );

        foreach ($badgeNodes as $node) {
            $value = $this->parseRatingFloatFromText($node->textContent ?? '');
            if ($value !== null) {
                return $value;
            }
        }

        $pieces = $xpath->query(
            "//span[
                contains(concat(' ', normalize-space(@class), ' '), ' business-summary-rating-badge-view__rating-text ')
                or contains(concat(' ', normalize-space(@class), ' '), ' business-rating-badge-view__rating-text ')
            ]"
        );

        if ($pieces->length > 0) {
            $buffer = '';
            foreach ($pieces as $piece) {
                $buffer .= $piece->textContent;
            }

            $value = $this->parseRatingFloatFromText($buffer);
            if ($value !== null) {
                return $value;
            }
        }

        $nodes = $xpath->query(
            "//*[contains(text(), 'Рейтинг') 
                or contains(text(), 'рейтинг') 
                or contains(text(), 'Rating')]"
        );

        foreach ($nodes as $node) {
            $value = $this->parseRatingFloatFromText($node->textContent ?? '');
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }



    private function extractRatingsCount(DOMXPath $xpath): ?int
    {
        $meta = $xpath->query("//meta[@itemprop='ratingCount']");
        if ($meta->length > 0) {
            $value = $meta->item(0)?->attributes?->getNamedItem('content')?->nodeValue;
            if ($value !== null && is_numeric($value)) {
                return (int) $value;
            }
        }

        $nodes = $xpath->query(
            "//*[contains(concat(' ', normalize-space(@class), ' '), ' business-rating-badge-view')
                or contains(concat(' ', normalize-space(@class), ' '), ' reviews-view__review-count ')
                or contains(text(), 'оцен')
                or contains(text(), 'отзыв')
                or contains(text(), 'rating')
                or contains(text(), 'ratings')
                or contains(text(), 'review')
                or contains(text(), 'reviews')]"
        );

        foreach ($nodes as $node) {
            $text = $this->normalizeWhitespace($node->textContent);

            if (preg_match('/(\d+[\s\d]*)\s*(?:оцен|отзыв|rating|ratings|review|reviews)/iu', $text, $matches)) {
                return (int) preg_replace('/\D/', '', $matches[1]);
            }
        }

        return null;
    }

    /**
     * @return YandexReviewDTO[]
     */
    private function extractReviews(DOMXPath $xpath): array
    {
        $nodes = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' business-review-view ')]");
        if ($nodes->length === 0) {
            $nodes = $xpath->query("//*[contains(@class, 'review') and contains(@class, 'view')]");
        }

        $reviews = [];
        foreach ($nodes as $node) {
            $author = $this->extractAuthor($xpath, $node);
            $date   = $this->extractReviewDate($xpath, $node);
            $rating = $this->extractReviewRating($xpath, $node);
            $text   = $this->extractReviewBody($xpath, $node) ?: 'Отзыв без текста';

            $reviews[] = new YandexReviewDTO($author, $date, $rating, $text);
        }

        return $reviews;
    }

    private function extractAuthor(DOMXPath $xpath, DOMNode $context): ?string
    {
        $nodes = $xpath->query(
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' business-review-view__author ')]//span",
            $context
        );
        if ($nodes->length > 0) {
            $text = trim($this->normalizeWhitespace($nodes->item(0)?->textContent ?? ''));
            if ($text !== '') {
                return $text;
            }
        }

        $nodes = $xpath->query(
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' business-review-view__user-name ')]",
            $context
        );
        if ($nodes->length > 0) {
            $text = trim($this->normalizeWhitespace($nodes->item(0)?->textContent ?? ''));
            if ($text !== '') {
                return $text;
            }
        }

        $candidates = $xpath->query(".//a | .//span", $context);

        foreach ($candidates as $node) {
            $text = trim($this->normalizeWhitespace($node->textContent ?? ''));

            if ($text === '') {
                continue;
            }

            if (mb_strlen($text) > 60) {
                continue;
            }

            if (! preg_match('/\p{L}/u', $text)) {
                continue;
            }

            if (preg_match('/\b(Level\s+\d+|Local Expert|Subscribe|Подписаться|уровень\s+\d+|местный эксперт)\b/iu', $text)) {
                continue;
            }

            if (preg_match('/\b(отзыв|отзыва|отзывов|review|reviews|rating|ratings)\b/iu', $text)) {
                continue;
            }

            return $text;
        }

        $nodes = $xpath->query(
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' business-review-view__author ')]",
            $context
        );
        if ($nodes->length > 0) {
            $node = $nodes->item(0);
            if ($node->attributes !== null) {
                foreach (['aria-label', 'title', 'alt'] as $attrName) {
                    $attr = $node->attributes->getNamedItem($attrName);
                    if ($attr !== null) {
                        $value = trim($this->normalizeWhitespace($attr->nodeValue ?? ''));
                        if ($value !== '') {
                            return $value;
                        }
                    }
                }
            }
        }

        return null;
    }


    private function extractReviewDate(DOMXPath $xpath, DOMNode $context): ?CarbonInterface
    {
        $value = null;

        $meta = $xpath->query(".//meta[@itemprop='datePublished']", $context);
        if ($meta->length > 0) {
            $value = $meta->item(0)?->attributes?->getNamedItem('content')?->nodeValue
                ?? $meta->item(0)?->attributes?->getNamedItem('datetime')?->nodeValue;
        }

        if (! $value) {
            $dateNodes = $xpath->query(
                ".//*[contains(concat(' ', normalize-space(@class), ' '), ' business-review-view__date ')]",
                $context
            );

            if ($dateNodes->length > 0) {
                $innerMeta = $xpath->query(".//meta", $dateNodes->item(0));
                if ($innerMeta->length > 0) {
                    $value = $innerMeta->item(0)?->attributes?->getNamedItem('content')?->nodeValue
                        ?? $innerMeta->item(0)?->attributes?->getNamedItem('datetime')?->nodeValue;
                }

                if (! $value) {
                    $value = $this->normalizeWhitespace($dateNodes->item(0)?->textContent ?? '');
                }
            }
        }

        if (! $value) {
            $nodes = $xpath->query(".//*[@datetime or @data-date or @data-time]", $context);
            if ($nodes->length > 0) {
                $node = $nodes->item(0);
                foreach (['datetime', 'data-date', 'data-time'] as $attrName) {
                    $attr = $node->attributes?->getNamedItem($attrName);
                    if ($attr !== null && $attr->nodeValue) {
                        $value = $attr->nodeValue;
                        break;
                    }
                }
            }
        }

        return $this->parseDate($value);
    }

    private function extractReviewRating(DOMXPath $xpath, DOMNode $context): ?int
    {
        $candidates = $xpath->query(".//*[contains(@class, 'rating') or contains(@class, 'star')]", $context);
        foreach ($candidates as $candidate) {
            $value = $candidate->attributes?->getNamedItem('aria-label')?->nodeValue;
            $parsed = $this->parseRatingValue($value);
            if ($parsed !== null) {
                return $parsed;
            }

            $text = $this->normalizeWhitespace($candidate->textContent ?? '');
            $parsed = $this->parseRatingValue($text);
            if ($parsed !== null) {
                return $parsed;
            }

            if ($candidate->attributes !== null) {
                foreach ($candidate->attributes as $attribute) {
                    $parsed = $this->parseRatingValue($attribute->nodeValue);
                    if ($parsed !== null) {
                        return $parsed;
                    }
                }
            }
        }

        return null;
    }

    private function extractReviewBody(DOMXPath $xpath, DOMNode $context): string
    {
        $nodes = $xpath->query(
            ".//*[contains(concat(' ', normalize-space(@class), ' '), ' business-review-view__body-text ')
                or contains(concat(' ', normalize-space(@class), ' '), ' business-review-view__text ')
                or contains(concat(' ', normalize-space(@class), ' '), ' comment ')]",
            $context
        );

        $parts = [];
        foreach ($nodes as $node) {
            $text = trim($this->normalizeWhitespace($node->textContent ?? ''));
            if ($text !== '') {
                $parts[] = $text;
            }
        }

        if (! empty($parts)) {
            return trim(implode("\n\n", array_unique($parts)));
        }

        $nodes = $xpath->query(".//*[not(self::script or self::style)]", $context);

        $bestText = '';
        $bestLen  = 0;

        foreach ($nodes as $node) {
            $text = trim($this->normalizeWhitespace($node->textContent ?? ''));

            if ($text === '') {
                continue;
            }

            if (preg_match('/\b(Level\s+\d+|Local Expert|Subscribe|Подписаться)\b/iu', $text)) {
                continue;
            }
            if (preg_match('/\b(Show business\'s response|Ответ организации|Image)\b/iu', $text)) {
                continue;
            }

            $len = mb_strlen($text);
            if ($len < 20) {
                continue;
            }

            if ($len > $bestLen) {
                $bestLen  = $len;
                $bestText = $text;
            }
        }

        if ($bestText !== '') {
            return $bestText;
        }

        $nodes = $xpath->query(
            ".//*[@data-review-text or @data-full-text or @data-text]",
            $context
        );

        foreach ($nodes as $node) {
            foreach (['data-review-text', 'data-full-text', 'data-text'] as $attrName) {
                $attr = $node->attributes?->getNamedItem($attrName);
                if ($attr !== null) {
                    $value = trim($this->normalizeWhitespace($attr->nodeValue ?? ''));
                    if ($value !== '') {
                        return $value;
                    }
                }
            }
        }

        return '';
    }


    private function extractText(DOMXPath $xpath, array $expressions, DOMNode $context): ?string
    {
        foreach ($expressions as $expression) {
            $nodes = $xpath->query($expression, $context);
            if ($nodes instanceof DOMNodeList && $nodes->length > 0) {
                $text = trim($this->normalizeWhitespace($nodes->item(0)?->textContent ?? ''));
                if ($text !== '') {
                    return $text;
                }
            }
        }

        return null;
    }

    private function normalizeWhitespace(?string $text): string
    {
        $text ??= '';
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    private function normalizeNumber(string $text): string
    {
        $text = str_replace([' ', ','], ['', '.'], $text);
        return trim($text);
    }

    private function parseDate(?string $value): ?CarbonInterface
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseRatingValue(?string $value): ?int
    {
        if (! $value) {
            return null;
        }

        if (preg_match('/([1-5])(?:\s*\/\s*5)?/', $value, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private function parseRatingFloatFromText(?string $text): ?float
    {
        if ($text === null) {
            return null;
        }

        $normalized = $this->normalizeWhitespace($text);

        if (preg_match('/(?:^|\s)([0-5](?:[.,]\d+)?)(?=\s|$)/u', $normalized, $matches)) {
            $number = str_replace(',', '.', $matches[1]);

            if (is_numeric($number)) {
                return (float) $number;
            }
        }

        return null;
    }

}
