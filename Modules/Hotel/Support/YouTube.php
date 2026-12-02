<?php

namespace Modules\Hotel\Support;

/**
 * Reads YouTube links. Only the 11-character video id is stored; the watch
 * and embed addresses are built from it.
 */
final class YouTube
{
    private const ID_PATTERN = '[A-Za-z0-9_-]{11}';

    private const HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com', 'youtu.be', 'www.youtu.be'];

    /**
     * The video id of a YouTube link, or null when the text is not one.
     * Accepts watch?v=, youtu.be/, /embed/, /shorts/ and /live/ links, or a bare id.
     */
    public static function idFrom(?string $url): ?string
    {
        $url = trim((string) $url);

        if (preg_match('/^'.self::ID_PATTERN.'$/', $url) === 1) {
            return $url;
        }

        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($host, self::HOSTS, true)) {
            return null;
        }

        $path = $parts['path'] ?? '';

        if (str_ends_with($host, 'youtu.be')) {
            return self::match('#^/('.self::ID_PATTERN.')/?$#', $path);
        }

        if ($path === '/watch') {
            parse_str($parts['query'] ?? '', $query);

            return self::match('/^('.self::ID_PATTERN.')$/', is_string($query['v'] ?? null) ? $query['v'] : '');
        }

        return self::match('#^/(?:embed|shorts|live|v)/('.self::ID_PATTERN.')/?$#', $path);
    }

    public static function watchUrl(string $id): string
    {
        return 'https://www.youtube.com/watch?v='.$id;
    }

    /** Privacy-enhanced player address (no cookies until the visitor presses play). */
    public static function embedUrl(string $id): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$id;
    }

    public static function thumbnailUrl(string $id): string
    {
        return 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg';
    }

    private static function match(string $pattern, string $subject): ?string
    {
        return preg_match($pattern, $subject, $matches) === 1 ? $matches[1] : null;
    }
}
