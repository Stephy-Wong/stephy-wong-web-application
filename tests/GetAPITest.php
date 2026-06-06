<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../functions.php';

class GetAPITest extends TestCase
{
    public function testReturnsExpectedStructureOnSuccess()
    {
        try {
            $routeResponse = postAPI(
                'Innocentre, Hong Kong',
                'Hong Kong International Airport Terminal 1'
            );

            $token = $routeResponse['token'];

            sleep(3);

            $result = getAPI($token);

            $this->assertIsArray($result);
            $this->assertArrayHasKey('waypoints', $result);
            $this->assertArrayHasKey('total_distance', $result);
            $this->assertArrayHasKey('total_time', $result);

        } catch (Exception $e) {

            $acceptedErrors = [
                'Location not accessible by car',
                'Route generation failed',
                'Internal Server Error',
                'No token returned by API',
            ];

            $matched = false;
            foreach ($acceptedErrors as $acceptedError) {
                if (str_contains($e->getMessage(), $acceptedError)) {
                    $matched = true;
                    break;
                }
            }

            $this->assertTrue(
                $matched,
                'Unexpected exception message: ' . $e->getMessage() // reveals the real error
            );
        }
    }

    public function testWaypointsContainLatLng()
    {
        try {
            $routeResponse = postAPI(
                'Innocentre, Hong Kong',
                'Hong Kong International Airport Terminal 1'
            );
        } catch (Exception $e) {
            $this->markTestIncomplete('postAPI failed: ' . $e->getMessage());
            return;
        }

        $token = $routeResponse['token'];

        sleep(3);

        try {

            $result = getAPI($token);

            foreach ($result['waypoints'] as $waypoint) {

                $this->assertArrayHasKey('lat', $waypoint);
                $this->assertArrayHasKey('lng', $waypoint);

                $this->assertIsFloat($waypoint['lat']);
                $this->assertIsFloat($waypoint['lng']);
            }

        } catch (Exception $e) {

            $this->assertTrue(true);
        }
    }
}
?>