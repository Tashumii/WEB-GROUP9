<?php

namespace Tests\Unit;

use App\Controllers\Api\Auth;
use App\Exceptions\ApiException;
use PHPUnit\Framework\TestCase;

class ErrorHandlingTest extends TestCase
{
    public function testApiExceptionStatusCodes(): void
    {
        // Verify ApiException can be constructed with various status codes
        $e400 = new ApiException('Bad request', 400);
        $this->assertSame(400, $e400->status);

        $e403 = new ApiException('Forbidden', 403);
        $this->assertSame(403, $e403->status);

        $e404 = new ApiException('Not found', 404);
        $this->assertSame(404, $e404->status);

        $e409 = new ApiException('Conflict', 409);
        $this->assertSame(409, $e409->status);
    }

    public function testApiExceptionMessage(): void
    {
        $e = new ApiException('Test error message', 400);
        $this->assertSame('Test error message', $e->getMessage());
    }
}
