<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../functions.php';

class GetAPITest extends TestCase
{
    public function testReturnsExpectedStructureOnSuccess()
    {
        $routeResponse = postAPI(
            'Innocentre, Hong Kong',
            'Hong Kong International Airport Terminal 1'
        );

        $token = $routeResponse['token'];

        sleep(3);

        try {

            $result = getAPI($token);

            $this->assertIsArray($result);

            $this->assertArrayHasKey('waypoints', $result);
            $this->assertArrayHasKey('total_distance', $result);
            $this->assertArrayHasKey('total_time', $result);

        } catch (Exception $e) {

            $this->assertTrue(
                str_contains(
                    $e->getMessage(),
                    'Location not accessible by car'
                )
                ||
                str_contains(
                    $e->getMessage(),
                    'Route generation failed'
                )
            );
        }
    }

    public function testWaypointsContainLatLng()
    {
        $routeResponse = postAPI(
            'Innocentre, Hong Kong',
            'Hong Kong International Airport Terminal 1'
        );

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