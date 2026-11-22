<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown when a request is valid but breaks a business rule, for example
 * "not enough Coffee Beans in stock" or "payment exceeds the balance due".
 * Laravel calls render() and the client receives HTTP 422 with a clear message.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, private array $errors = [], private int $status = 422)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        $body = ['message' => $this->getMessage()];
        if ($this->errors) {
            $body['errors'] = $this->errors;
        }

        return response()->json($body, $this->status);
    }
}
