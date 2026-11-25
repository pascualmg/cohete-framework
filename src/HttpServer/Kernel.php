<?php

namespace Cohete\HttpServer;

use FastRoute\Dispatcher;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use React\Http\Message\Response;
use React\Promise\PromiseInterface;
use Throwable;

use function React\Promise\reject;
use function React\Promise\resolve;

class Kernel
{
    private readonly Dispatcher $dispatcher;

    public function __construct(
        private readonly ContainerInterface $container,
        string $routesPath,
        private readonly bool $debug = false,
    ) {
        $this->dispatcher = Router::fromJson($routesPath);
    }

    /**
     * @return PromiseInterface<ResponseInterface>
     */
    public function __invoke(ServerRequestInterface $request): PromiseInterface
    {
        return self::AsyncHandleRequest(
            request: $request,
            container: $this->container,
            dispatcher: $this->dispatcher
        )->then(
            onFulfilled: null,
            onRejected: fn (Throwable $exception): ResponseInterface => $this->unhandled($exception)
        );
    }

    /**
     * An exception nobody handled: 500. With debug, the full detail (class, message, file, line,
     * trace); without it, a generic message, so production never leaks internals. It is always
     * logged if the container has a logger.
     */
    private function unhandled(Throwable $exception): ResponseInterface
    {
        if ($this->container->has(LoggerInterface::class)) {
            /** @var LoggerInterface $logger */
            $logger = $this->container->get(LoggerInterface::class);
            $logger->error('Unhandled exception: ' . $exception->getMessage(), ['exception' => $exception]);
        }

        return $this->debug
            ? JsonResponse::withError($exception, JsonResponse::STATUS_INTERNAL_SERVER_ERROR, true)
            : JsonResponse::create(JsonResponse::STATUS_INTERNAL_SERVER_ERROR, ['error' => 'Internal Server Error']);
    }

    /**
     * @return PromiseInterface<ResponseInterface>
     */
    public static function AsyncHandleRequest(
        ServerRequestInterface $request,
        ContainerInterface $container,
        Dispatcher $dispatcher
    ): PromiseInterface {
        $routeInfo = $dispatcher->dispatch(
            strtoupper($request->getMethod()),
            $request->getUri()->getPath()
        );

        if ($routeInfo[0] === Dispatcher::NOT_FOUND) {
            return resolve(
                new Response(404, ['Content-Type' => 'text/plain'], 'Route not found')
            );
        }

        if ($routeInfo[0] === Dispatcher::METHOD_NOT_ALLOWED) {
            $allowedMethods = json_encode($routeInfo[1], JSON_THROW_ON_ERROR);
            return resolve(
                new Response(405, ['Content-Type' => 'text/plain'], "Method not allowed, use $allowedMethods")
            );
        }

        // Dispatcher::FOUND
        /** @var string $httpRequestHandlerName */
        $httpRequestHandlerName = $routeInfo[1];
        /** @var array<string, string> $params */
        $params = $routeInfo[2];

        try {
            /** @var HttpRequestHandler $handler */
            $handler = $container->get($httpRequestHandlerName);
            $response = $handler($request, $params);
        } catch (Throwable $throwable) {
            return reject($throwable);
        }

        return $response instanceof PromiseInterface
            ? $response
            : resolve($response);
    }
}
