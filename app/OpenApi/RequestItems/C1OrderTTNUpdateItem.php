<?php
namespace App\OpenApi\RequestItems;

use App\Enums\OrderStatus;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "C1OrderTTNUpdateItem",
    required: ['public_token', 'np_ttn'],
    properties: [
        new OA\Property(property: "public_token", type: "string", example: "TOKEN"),
        new OA\Property(property: "np_ttn", type: "string", example: "TTN"),
    ],
    type: "object",
)]
class C1OrderTTNUpdateItem {}
