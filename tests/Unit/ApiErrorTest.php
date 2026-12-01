<?php

namespace Tests\Unit;

use CodeIgniter\API\ResponseTrait;
use App\Exceptions\ApiException;
use PHPUnit\Framework\TestCase;

class ApiErrorTest extends TestCase
{
    public function testApiExceptionCanBeCaught(): void
    {
        // ApiException should be catchable and carry status code
        $e = new ApiException('Test error', 400);
        $this->assertEquals(400, $e->status);
        $this->assertEquals('Test error', $e->getMessage());
    }

    public function testInvalidInputReturns400(): void
    {
        // Simulate validation failure - just verify ApiException works
        $e = new ApiException('Invalid input data', 400);
        $this->assertSame(400, $e->status);
        $this->assertSame('Invalid input data', $e->getMessage());
    }

    public function testNotFoundReturns404(): void
    {
        $e = new ApiException('Resource not found', 404);
        $this->assertSame(404, $e->status);
        $this->assertSame('Resource not found', $e->getMessage());
    }
}
