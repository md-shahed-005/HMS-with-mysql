<?php

namespace Tests\Unit\Hotel;

use Modules\Hotel\Support\YouTube;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class YouTubeTest extends TestCase
{
    public static function youTubeLinks(): array
    {
        return [
            'watch link' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'watch link with extra query' => ['https://youtube.com/watch?list=PL1&v=dQw4w9WgXcQ&t=42s', 'dQw4w9WgXcQ'],
            'mobile link' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'short link' => ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ'],
            'shorts' => ['https://www.youtube.com/shorts/aqz-KE-bpKQ', 'aqz-KE-bpKQ'],
            'embed' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'live' => ['https://www.youtube.com/live/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'without scheme' => ['youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'bare id' => ['dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
        ];
    }

    #[DataProvider('youTubeLinks')]
    public function test_reads_the_video_id(string $url, string $expectedId): void
    {
        $this->assertSame($expectedId, YouTube::idFrom($url));
    }

    public static function notYouTubeLinks(): array
    {
        return [
            'other site' => ['https://vimeo.com/123456'],
            'look-alike host' => ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ'],
            'channel page' => ['https://www.youtube.com/@somechannel'],
            'id too short' => ['https://youtu.be/abc'],
            'empty' => [''],
        ];
    }

    #[DataProvider('notYouTubeLinks')]
    public function test_rejects_links_that_are_not_youtube_videos(string $url): void
    {
        $this->assertNull(YouTube::idFrom($url));
    }
}
