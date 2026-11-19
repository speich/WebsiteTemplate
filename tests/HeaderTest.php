<?php


use WebsiteTemplate\Header;
use PHPUnit\Framework\TestCase;

final class HeaderTest extends TestCase
{

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_RANGE']);
    }

    public function testCreateRangeWithTotal(): void
    {
        $header = new Header();
        $this->assertSame(['Content-Range', 'items 0-24/100'], $header->createRange(['start' => 0, 'end' => 24], 100));
    }

    public function testCreateRangeWithoutTotal(): void
    {
        $header = new Header();
        $this->assertSame(['Content-Range', 'items 0-24/*'], $header->createRange(['start' => 0, 'end' => 24]));
        $this->assertSame(['Content-Range', 'items 0-24/*'], $header->createRange(['start' => 0, 'end' => 24], null));
    }

    /**
     * End is inclusive and zero-based, so it is capped to the last item.
     * @return void
     */
    public function testCreateRangeCapsEnd(): void
    {
        $header = new Header();
        $this->assertSame(['Content-Range', 'items 0-9/10'], $header->createRange(['start' => 0, 'end' => 24], 10));
        $this->assertSame(['Content-Range', 'items 0-9/10'], $header->createRange(['start' => 0, 'end' => 10], 10));
        $this->assertSame(['Content-Range', 'items 0-9/10'], $header->createRange(['start' => 0, 'end' => 9], 10));
    }

    public function testCreateRangeUnsatisfied(): void
    {
        $header = new Header();
        $this->assertSame(['Content-Range', 'items */0'], $header->createRange(['start' => 0, 'end' => 24], 0));
        $this->assertSame(['Content-Range', 'items */10'], $header->createRange(['start' => 10, 'end' => 24], 10));
    }

    public function testCreateRangeCustomUnit(): void
    {
        $header = new Header();
        $this->assertSame(['Content-Range', 'rows 5-9/*'], $header->createRange(['start' => 5, 'end' => 9], null, 'rows'));
        $this->assertSame(['Content-Range', 'rows 5-9/50'], $header->createRange(['start' => 5, 'end' => 9], 50, 'rows'));
    }

    /**
     * The total can be read by clients with the regex /\/(.*)/ (e.g. PagedNav.js and OrderedRangeStore.js).
     * @return void
     */
    public function testCreateRangeTotalParsableByClients(): void
    {
        $header = new Header();
        [, $value] = $header->createRange(['start' => 0, 'end' => 24], 100);
        $this->assertSame(1, preg_match('/\/(.*)/', $value, $matches));
        $this->assertSame('100', $matches[1]);
    }

    public function testGetRange(): void
    {
        $_SERVER['HTTP_RANGE'] = 'items=0-24';
        $header = new Header();
        $this->assertSame(['start' => 0, 'end' => 24], $header->getRange());
    }

    public function testGetRangeCustomUnit(): void
    {
        $_SERVER['HTTP_RANGE'] = 'rows=10-19';
        $header = new Header();
        $this->assertSame(['start' => 10, 'end' => 19], $header->getRange('rows'));
        $this->assertNull($header->getRange());
    }

    public function testGetRangeMissing(): void
    {
        $header = new Header();
        $this->assertNull($header->getRange());
    }

    public function testGetRangeInvalid(): void
    {
        $header = new Header();
        foreach (['items=abc', 'items=5', 'items=-5', 'bytes=0-10', 'items 0-10', ''] as $value) {
            $_SERVER['HTTP_RANGE'] = $value;
            $this->assertNull($header->getRange(), $value);
        }
    }
}
