<?php

namespace Tests\Unit;

use App\Support\ImportedText;
use PHPUnit\Framework\TestCase;

class ImportedTextTest extends TestCase
{
    public function test_it_collapses_spaces_and_keeps_paragraphs(): void
    {
        $this->assertSame('Гранд Тур', ImportedText::line("  Гранд   Тур  "));
        $this->assertSame("Первый абзац\n\nВторой абзац", ImportedText::block("Первый   абзац\n\n\nВторой абзац"));
    }
}
