<?php

use PHPUnit\Framework\TestCase;
use WebsiteTemplate\Controller;
use WebsiteTemplate\Error;
use WebsiteTemplate\Header;

final class ControllerTest extends TestCase
{
    private Error $error;

    protected function tearDown(): void
    {
        restore_error_handler();
        unset($_SERVER['HTTP_RANGE']);
    }

    public function testRangeResponseIsPartialContent(): void
    {
        $_SERVER['HTTP_RANGE'] = 'items=0-24';
        $controller = $this->createController(['Content-Range' => 'items 0-24/100']);
        $this->assertSame('206 Partial Content', $controller->getStatus());

        $header = $this->createHeader(['Content-Range' => 'items 0-24/*']);
        $controller = new Controller($header, $this->error);
        $this->assertSame('206 Partial Content', $controller->getStatus());
    }

    public function testUnsatisfiedRangeIsRangeNotSatisfiable(): void
    {
        $_SERVER['HTTP_RANGE'] = 'items=10-20';
        $controller = $this->createController(['Content-Range' => 'items */10']);
        $this->assertSame('416 Range Not Satisfiable', $controller->getStatus());
    }

    public function testEmptyUnsatisfiedRangeIsOk(): void
    {
        $_SERVER['HTTP_RANGE'] = 'items=0-10';
        $controller = $this->createController(['Content-Range' => 'items */0']);
        $this->assertSame('200 OK', $controller->getStatus());
    }

    public function testContentRangeWithoutRangeRequestIsOk(): void
    {
        unset($_SERVER['HTTP_RANGE']);
        $controller = $this->createController(['Content-Range' => 'items 0-24/100']);
        $this->assertSame('200 OK', $controller->getStatus());
    }

    public function testServerErrorStatusPrecedesRangeStatus(): void
    {
        $_SERVER['HTTP_RANGE'] = 'items=0-10';
        $controller = $this->createController(['Content-Range' => 'items 0-10/100']);
        $this->error->set(E_ERROR, 'test error');
        $this->assertSame('500 Internal Server Error', $controller->getStatus());
    }

    public function testNotFoundStatusPrecedesRangeStatus(): void
    {
        $_SERVER['HTTP_RANGE'] = 'items=0-10';
        $controller = $this->createController(['Content-Range' => 'items 0-10/100']);
        $controller->notFound = true;
        $this->assertSame('404 Not Found', $controller->getStatus());
    }

    public function testPostStatusPrecedesRangeStatus(): void
    {
        $_SERVER['HTTP_RANGE'] = 'items=0-10';
        $controller = $this->createController(['Content-Range' => 'items 0-10/100'], 'POST');
        $this->assertSame('201 Created', $controller->getStatus());
    }

    /**
     * @param array<string, string> $headers
     * @param string $method
     */
    private function createController(array $headers = [], string $method = 'GET'): Controller
    {
        $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
        $_SERVER['REQUEST_METHOD'] = $method;
        $this->error = new Error();

        return new Controller($this->createHeader($headers), $this->error);
    }

    /**
     * @param array<string, string> $headers
     */
    private function createHeader(array $headers): Header
    {
        $header = new Header();
        foreach ($headers as $name => $value) {
            $header->add($name, $value);
        }

        return $header;
    }
}