<?php

namespace Tests\Unit;

use App\Libraries\PromptText;
use PHPUnit\Framework\TestCase;

class PromptTextTest extends TestCase
{
    public function testCleanStripsControlCharsAndTruncates(): void
    {
        $raw = "Hello\x00 World \n\n extra";
        $this->assertSame('Hello World extra', PromptText::clean($raw, 100));
    }

    public function testCleanRespectsLength(): void
    {
        $this->assertSame('12345...', PromptText::clean('123456789', 5));
    }

    public function testCleanReturnsEmptyForEmpty(): void
    {
        $this->assertSame('', PromptText::clean('', 10));
    }
}