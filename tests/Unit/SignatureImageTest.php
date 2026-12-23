<?php

namespace Tests\Unit;

use App\Support\SignatureImage;
use PHPUnit\Framework\TestCase;
use Tests\Support\SignatureFixture;

class SignatureImageTest extends TestCase
{
    public function test_a_real_png_data_url_is_valid()
    {
        $this->assertTrue(SignatureImage::isValid(SignatureFixture::png()));
    }

    public function test_anything_else_is_refused()
    {
        $this->assertFalse(SignatureImage::isValid(null));
        $this->assertFalse(SignatureImage::isValid(''));
        $this->assertFalse(SignatureImage::isValid('data:image/jpeg;base64,/9j/4AAQ'));
        $this->assertFalse(SignatureImage::isValid('data:image/png;base64,AAAA'));
        $this->assertFalse(SignatureImage::isValid('data:image/png;base64,' . base64_encode('<svg onload=alert(1)>')));
        $this->assertFalse(SignatureImage::isValid(SignatureFixture::png() . '"><script>'));
    }
}
