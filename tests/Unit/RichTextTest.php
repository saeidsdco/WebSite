<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\TestCase;

/** متن قالب‌دار پاسخ سوالات متداول: php artisan test --filter=RichTextTest */
class RichTextTest extends TestCase
{
    public function test_bold_and_text_color_are_kept(): void
    {
        $this->assertSame(
            'پورت <strong>۱۴۳۳</strong> را <span style="color:#b83e00">باز</span> کنید.',
            RichText::sanitize('پورت <b>۱۴۳۳</b> را <font color="#B83E00">باز</font> کنید.')
        );
        $this->assertSame('<span style="color:#dc2626">خطا</span>', RichText::sanitize('<span style="font-size:40px; color: rgb(220, 38, 38)">خطا</span>'));
        $this->assertSame('<span style="color:#ff0000">خطا</span>', RichText::sanitize('<span style="color:#f00">خطا</span>'));
    }

    public function test_scripts_attributes_and_other_tags_are_removed(): void
    {
        $this->assertSame('سلام', RichText::sanitize('<script>alert(1)</script>سلام'));
        $this->assertSame('<strong>متن</strong>', RichText::sanitize('<b onclick="alert(1)" style="position:fixed">متن</b>'));
        $this->assertSame('لینک تصویر', RichText::sanitize('<a href="javascript:alert(1)">لینک</a> <img src=x onerror=alert(1)>تصویر'));
        $this->assertSame('متن', RichText::sanitize('<span style="color:red;background:url(javascript:alert(1))">متن</span>'));
        $this->assertSame('متن', RichText::sanitize('<span style="color:expression(alert(1))">متن</span>'));
        $this->assertSame('&lt;script&gt;alert(1)', RichText::sanitize('&lt;script&gt;alert(1)'));
    }

    public function test_unclosed_and_stray_tags_are_balanced(): void
    {
        $this->assertSame('<strong>الف <span style="color:#1d4ed8">ب</span></strong>', RichText::sanitize('<b>الف <span style="color:#1d4ed8">ب'));
        $this->assertSame('الف ب', RichText::sanitize('الف</b> ب</span>'));
    }

    public function test_lines_are_kept_as_line_breaks(): void
    {
        $this->assertSame('خط یک<br>خط دو<br><br>خط چهار', RichText::sanitize('<div>خط یک</div><div>خط دو</div><div><br></div><div>خط چهار</div>'));
        $this->assertSame('خط یک<br>خط دو', RichText::sanitize('<br><br>خط یک<br>خط دو<br>'));
    }

    public function test_old_plain_text_answers_still_work(): void
    {
        $this->assertSame('اگر a &lt; b و c &gt; d &amp; e', RichText::sanitize('اگر a < b و c > d & e'));
        $this->assertSame('خط یک<br>خط دو', RichText::sanitize("خط یک\r\nخط دو"));
    }

    public function test_empty_content_becomes_an_empty_string(): void
    {
        $this->assertSame('', RichText::sanitize('<div><br></div> <b> </b>&nbsp;'));
        $this->assertSame('', RichText::sanitize(null));
    }

    public function test_plain_text_is_extracted_for_search(): void
    {
        $this->assertSame('پورت ۱۴۳۳ را باز کنید a < b', RichText::plain('پورت <strong>۱۴۳۳</strong><br>را <span style="color:#b83e00">باز</span> کنید a &lt; b'));
    }
}
