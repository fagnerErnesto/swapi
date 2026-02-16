<?php

namespace App\Http\Responses\Swapi;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;

abstract class SwapiResponse implements Responsable
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function toResponse($request): JsonResponse
    {
        return response()->json($this->toArray());
    }

    /**
     * Convert the response to an array.
     *
     * @return array
     */
    abstract public function toArray(): array;
}
