<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../functions.php';

class GetAPIWithPollingTest extends TestCase
{
    public function testReturnsSuccessImmediately()
    {
        $fakeGetAPI = function ($token) {
            return [
                'status' => 'success',
                'path' => [
                    [22.372081, 114.107877],
                    [22.326442, 114.167811],
                    [22.284419, 114.159510],
                ],
                'total_distance' => 20000,
                'total_time' => 1800
            ];
        };

        $result = getAPIWithPolling('dummy-token', $fakeGetAPI);

        $this->assertEquals('success', $result['status']);
        $this->assertArrayHasKey('path', $result);
    }

    public function testStopsOnFailure()
    {
        $mockGetAPI = function($token) {
            return [
                'status' => 'failure',
                'error' => 'Location not accessible by car'
            ];
        };

        try {
            getAPIWithPolling('dummy-token', $mockGetAPI, 3);
            $this->fail('Expected exception was not thrown');
        } catch (Exception $e) {
            $this->assertTrue(
                str_contains($e->getMessage(), 'Location not accessible by car')
                || str_contains($e->getMessage(), 'API error (HTTP 500): Internal Server Error')
            );
        }
    }
}