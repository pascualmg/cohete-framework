<?php

namespace Cohete\Helper;

use Throwable;

class ExceptionTo
{
    /**
     * @return array{name: string, code: int|string, message: string, file?: string, line?: int, trace?: array<mixed>}
     */
    public static function array(Throwable $throwable, bool $isDevelopment = false): array
    {
        $base = [
            'name' => $throwable::class,
            'code' => $throwable->getCode(),
            'message' => $throwable->getMessage(),
        ];

        if ($isDevelopment) {
            $base['file'] = $throwable->getFile();
            $base['line'] = $throwable->getLine();
            $base['trace'] = array_map(
                fn (mixed $item) => json_decode((string) json_encode($item), true),
                $throwable->getTrace()
            );
        }

        return $base;
    }

    /**
     * @return array{name: string, code: int|string, message: string, file?: string, line?: int, shortTrace?: mixed}
     */
    public static function arrayWithShortTrace(Throwable $throwable, bool $isDevelopment = false): array
    {
        $base = [
            'name' => $throwable::class,
            'code' => $throwable->getCode(),
            'message' => $throwable->getMessage(),
        ];

        if ($isDevelopment) {
            $base['file'] = $throwable->getFile();
            $base['line'] = $throwable->getLine();
            $base['shortTrace'] = $throwable->getTrace()[0] ?? [];
        }

        return $base;
    }
}
