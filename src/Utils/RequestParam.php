<?php

namespace OroMediaLab\NxCoreBundle\Utils;

use Symfony\Component\HttpFoundation\Request;

/**
 * Replacement for Request::get() (deprecated in Symfony 7.4, removed in 8):
 * the same lookup order, route attributes, then query string, then body.
 */
final class RequestParam
{
    public static function get(Request $request, string $key, mixed $default = null): mixed
    {
        foreach ([$request->attributes, $request->query, $request->request] as $bag) {
            if ($bag->has($key)) {
                return $bag->all()[$key];
            }
        }

        return $default;
    }
}
