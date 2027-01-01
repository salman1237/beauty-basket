<?php

namespace Modules\Product\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/** Expected while selling, so it is shown to the user and not logged. */
class NotEnoughStockException extends Exception
{
    public function report(): bool
    {
        return true;
    }


    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 400);
    }
}
