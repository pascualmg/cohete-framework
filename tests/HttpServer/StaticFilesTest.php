<?php

namespace Cohete\Tests\HttpServer;

use Cohete\HttpServer\ReactHttpServer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use React\Http\Message\Response;
use React\Http\Message\ServerRequest;

class StaticFilesTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        ReactHttpServer::clearFileCache();
        $this->base = sys_get_temp_dir() . '/cohete-static-' . bin2hex(random_bytes(6));
        mkdir($this->base . '/public/css', 0700, true);
        mkdir($this->base . '/public_private', 0700);
        file_put_contents($this->base . '/public/css/style.css', 'body{}');
        file_put_contents($this->base . '/public_private/a.txt', 'private');
        file_put_contents($this->base . '/b.txt', 'outside');
    }

    protected function tearDown(): void
    {
        ReactHttpServer::clearFileCache();
        array_map('unlink', [$this->base . '/public/css/style.css', $this->base . '/public_private/a.txt', $this->base . '/b.txt']);
        array_map('rmdir', [$this->base . '/public/css', $this->base . '/public', $this->base . '/public_private', $this->base]);
    }

    public function testServesAFileAndTheSameFileFromTheCache(): void
    {
        foreach ([1, 2] as $_) {
            $response = $this->get('/css/style.css');
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('body{}', (string) $response->getBody());
            self::assertStringStartsWith('text/css', $response->getHeaderLine('Content-Type'));
        }
    }

    public function testOneFileIsCachedOnceHoweverItsUrlIsWritten(): void
    {
        foreach (['/css/style.css', '/./css/style.css', '/css//style.css', '/css/../css/style.css', '/././css/./style.css'] as $path) {
            self::assertSame('body{}', (string) $this->get($path)->getBody(), $path);
        }

        self::assertCount(1, (new \ReflectionProperty(ReactHttpServer::class, 'fileCache'))->getValue());
    }

    #[DataProvider('outside')]
    public function testNothingOutsideTheRootIsServed(string $path): void
    {
        self::assertSame(404, $this->get($path)->getStatusCode());
    }

    /** @return iterable<string, array{string}> */
    public static function outside(): iterable
    {
        yield 'a sibling directory whose name starts like the root' => ['/../public_private/a.txt'];
        yield 'the parent directory' => ['/../b.txt'];
        yield 'a file that does not exist' => ['/nope.css'];
    }

    private function get(string $path): ResponseInterface
    {
        $middleware = (new \ReflectionMethod(ReactHttpServer::class, 'createStaticFileMiddleware'))->invoke(null, $this->base . '/public');
        $request = new ServerRequest('GET', 'http://127.0.0.1/');

        return $middleware($request->withUri($request->getUri()->withPath($path)), static fn (): Response => new Response(404));
    }
}
