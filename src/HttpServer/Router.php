<?php

namespace Cohete\HttpServer;

use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use JsonException;
use RuntimeException;

use function FastRoute\simpleDispatcher;

class Router
{
    public static function fromJson(string $path): Dispatcher
    {
        self::assertNotEmpty($path);

        $routes = self::parseJsonToArray($path);

        return simpleDispatcher(
            static function (RouteCollector $r) use ($routes) {
                /** @var array<string, string> $route */
                foreach ($routes as $route) {
                    $r->addRoute(
                        self::toUpperWords($route['method']),
                        $route['path'],
                        $route['handler']
                    );
                }
            }
        );
    }

    /**
     * @return array<int, string>
     */
    public static function toUpperWords(string $text): array
    {
        $split = preg_split('/[ ,]/', strtoupper($text), -1, PREG_SPLIT_NO_EMPTY);

        return $split === false ? [] : $split;
    }

    public static function assertNotEmpty(string $path): void
    {
        if (empty($path)) {
            throw new RuntimeException(
                'The path of the json File to load the routes is empty, maybe you have no .env or this variable is undefined?'
            );
        }
    }

    public static function assertFileExists(string $path): void
    {
        if (!file_exists($path)) {
            throw new RuntimeException(
                'The path of the json File to load dont exists'
            );
        }
    }

    /**
     * @return array<mixed>
     */
    public static function parseJsonToArray(string $path): array
    {
        self::assertFileExists($path);

        $file = file_get_contents($path);
        if ($file === false) {
            throw new RuntimeException("Could not read file $path");
        }

        try {
            /** @var array<mixed> $routes */
            $routes = json_decode($file, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException(
                sprintf(
                    "Invalid JSON format while loading routes from file %s \n Error: %s",
                    $path,
                    $e->getMessage()
                )
            );
        }

        return $routes;
    }
}
