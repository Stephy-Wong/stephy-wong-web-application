<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../functions.php';

class PostAPITest extends TestCase
{
    public function testReturnsTokenForValidAddresses()
    {
        $result = postAPI(
            'Innocentre, Hong Kong',
            'Hong Kong International Airport Terminal 1'
        );

        $this->assertIsArray($result);
        $this->assertArrayHasKey('token', $result);
        $this->assertNotEmpty($result['token']);
    }

    public function testTokenIsString()
    {
        $result = postAPI(
            'Innocentre, Hong Kong',
            'Hong Kong International Airport Terminal 1'
        );

        $this->assertIsString($result['token']);
    }
}
?>