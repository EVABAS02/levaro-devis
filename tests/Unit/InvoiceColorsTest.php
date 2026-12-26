<?php

namespace Tests\Unit;

use App\Support\InvoiceColors;
use PHPUnit\Framework\TestCase;

class InvoiceColorsTest extends TestCase
{
    public function test_text_on_the_chosen_color_is_readable_for_every_palette_color()
    {
        foreach (InvoiceColors::PALETTE as $color) {
            $shades = InvoiceColors::shades($color);

            $this->assertGreaterThanOrEqual(
                4.5,
                InvoiceColors::contrast($shades['onMain'], $shades['main']),
                "Texte illisible sur {$color}"
            );
        }
    }

    public function test_the_ink_color_is_readable_on_white_and_on_the_tint_for_every_palette_color()
    {
        foreach (InvoiceColors::PALETTE as $color) {
            $shades = InvoiceColors::shades($color);

            $this->assertGreaterThanOrEqual(4.5, InvoiceColors::contrast($shades['ink'], '#FFFFFF'), "Encre sur blanc, {$color}");
            $this->assertGreaterThanOrEqual(4.5, InvoiceColors::contrast($shades['ink'], $shades['tint']), "Encre sur teinte, {$color}");
        }
    }

    public function test_the_palette_holds_twenty_distinct_valid_colors_and_the_default()
    {
        $this->assertCount(20, InvoiceColors::PALETTE);
        $this->assertCount(20, array_unique(InvoiceColors::PALETTE));
        $this->assertContains(InvoiceColors::DEFAULT, InvoiceColors::PALETTE);

        foreach (InvoiceColors::PALETTE as $color) {
            $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $color);
        }
    }

    public function test_the_light_green_gets_dark_text_instead_of_white()
    {
        $this->assertSame('#0D1B2A', InvoiceColors::shades('#059669')['onMain']);
        $this->assertSame('#FFFFFF', InvoiceColors::shades('#0F5257')['onMain']);
    }

    public function test_an_unknown_color_falls_back_to_the_default()
    {
        $this->assertSame(InvoiceColors::DEFAULT, InvoiceColors::shades('#123456')['main']);
        $this->assertSame(InvoiceColors::DEFAULT, InvoiceColors::shades(null)['main']);
    }
}
