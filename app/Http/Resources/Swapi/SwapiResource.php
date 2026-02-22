<?php

namespace App\Http\Resources\Swapi;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class SwapiResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    abstract public function toArray(Request $request): array;
}
