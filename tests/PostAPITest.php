<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../functions.php';

class PostAPITest extends TestCase
{
    public function testReturnsTokenForValidAddresses()
    {
        try {
            $result = postAPI(
                'Innocentre, Hong Kong',
                'Hong Kong International Airport Terminal 1'
            );
        } catch (Exception $e) {
            $this->fail("postAPI threw: " . $e->getMessage());
        }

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