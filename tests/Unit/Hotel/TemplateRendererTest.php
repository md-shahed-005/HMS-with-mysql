<?php

namespace Tests\Unit\Hotel;

use Modules\Hotel\Services\Sms\TemplateRenderer;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class TemplateRendererTest extends TestCase
{
    public function test_fills_known_placeholders_and_leaves_unknown_ones(): void
    {
        $text = (new TemplateRenderer)->render('Hi {name}, room {room}. {unknown}', ['name' => 'Karim', 'room' => '101']);

        $this->assertSame('Hi Karim, room 101. {unknown}', $text);
    }

    #[TestWith([160, false, 1])] // English: 160 fits one SMS
    #[TestWith([161, false, 2])] // then 153 per part
    #[TestWith([306, false, 2])]
    #[TestWith([307, false, 3])]
    public function test_counts_parts_for_plain_text(int $length, bool $unicode, int $parts): void
    {
        $size = (new TemplateRenderer)->measure(str_repeat('a', $length));

        $this->assertSame(['characters' => $length, 'parts' => $parts, 'unicode' => $unicode], $size);
    }

    #[TestWith([70, 1])] // Bangla: 70 fits one SMS
    #[TestWith([71, 2])] // then 67 per part
    #[TestWith([135, 3])]
    public function test_counts_parts_for_bangla_text(int $length, int $parts): void
    {
        $size = (new TemplateRenderer)->measure(str_repeat('ক', $length));

        $this->assertSame(['characters' => $length, 'parts' => $parts, 'unicode' => true], $size);
    }
}
