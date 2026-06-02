<html>
  <head>
      <meta charset="utf-8" />
      <meta name="viewport" content="width=device-width, initial-scale=1" />
      <title>Map Route Web Application</title>
      <style>
        #map { height: 520px; width: 100%; }
      </style>
  </head>

  <?php
    // Function to call mock API
    function callRouteMockApi($origin, $destination) {
      $url = "https://sg-mock-api.lalamove.com/route";

      $payload = json_encode([
          "origin" => $origin,
          "destination" => $destination
      ]);

      $ch = curl_init($url);
      curl_setopt_array($ch, [
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_POST => true,
          CURLOPT_HTTPHEADER => [
              "Content-Type: application/json"
          ],
          CURLOPT_POSTFIELDS => $payload,
          CURLOPT_TIMEOUT => 20
      ]);

      $result = curl_exec($ch);

      if ($result === false) {
          $err = curl_error($ch);
          curl_close($ch);
          throw new Exception("cURL error: " . $err);
      }

      $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);

      $data = json_decode($result, true);

      if ($httpCode >= 400) {
          $msg = $data["message"] ?? $result ?? "Unknown error";
          throw new Exception("API error (HTTP $httpCode): " . $msg);
      }

      return $data; // expected: { "token": "..." }
    }

    // Token -> Waypoints
    function fetchWaypointsByToken(string $token): array {
      $url = "https://sg-mock-api.lalamove.com/route/" . urlencode($token);

      $ch = curl_init($url);

      curl_setopt_array($ch, [
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_TIMEOUT => 25,
      ]);

      $result = curl_exec($ch);

      if ($result === false) {
          $err = curl_error($ch);
          curl_close($ch);
          throw new Exception("cURL error: " . $err);
      }

      $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);

      if ($httpCode >= 400) {
          throw new Exception("API error (HTTP $httpCode): " . $result);
      }

      $data = json_decode($result, true);

      if (!$data) {
          throw new Exception("Invalid JSON response.");
      }

      // Route still being processed
      if (($data['status'] ?? '') === 'in progress') {
          return [];
      }

      // Backend failed
      if (($data['status'] ?? '') === 'failure') {
          throw new Exception(
              $data['error'] ?? 'Route generation failed.'
          );
      }

      // Success
      if (($data['status'] ?? '') !== 'success') {
          throw new Exception(
              "Unexpected status: " . ($data['status'] ?? 'unknown')
          );
      }

      $path = $data['path'] ?? [];

      $normalized = [];

      foreach ($path as $i => $point) {

          if (!is_array($point) || count($point) < 2) {
              continue;
          }

          $normalized[] = [
              'seq'   => $i + 1,
              'lat'   => (float)$point[0],
              'lng'   => (float)$point[1],
              'label' => (string)($i + 1)
          ];
      }

      return $normalized;
    }

    $waypoints = [];
    $routeToken = null;
    $error = null;

    if(isset($_POST['starting_location']) && isset($_POST['drop_off_point'])) {

        $starting = trim($_POST['starting_location']);
        $dropoff  = trim($_POST['drop_off_point']);

        if (empty($starting) || empty($dropoff)) {
          echo '<p>You did not enter starting location or drop-off point correctly</p>';
        } else {
          echo '<p><b>Starting location</b>: ' . htmlspecialchars($starting) . '</p>';
          echo '<p><b>Drop-off point</b>: ' . htmlspecialchars($dropoff) . '</p>';

          // Call Mock API
          try {
            $apiResponse = callRouteMockApi($starting, $dropoff);

            if (!isset($apiResponse['token'])) {
              echo "<p>API response did not include a token.</p>";
              echo "<pre>" . htmlspecialchars(print_r($apiResponse, true)) . "</pre>";
            } else {
              try {
                // Call /route -> token
                $routeData = callRouteMockApi(
                    "https://sg-mock-api.lalamove.com/route",
                    ["origin" => $starting, "destination" => $dropoff]
                );

                $routeToken = $routeData['token'] ?? null;
                if (!$routeToken) {
                    throw new Exception("Token not found in /route response.");
                }

                // Call waypoints endpoint using token
                $waypoints = fetchWaypointsByToken($routeToken);

              } catch (Exception $e) {
                  $error = $e->getMessage();
              }
            }

              // Pass waypoints to JS
              $waypointsJson = json_encode($waypoints, JSON_UNESCAPED_SLASHES);
          }
          catch (Exception $e) {
              echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
          }
        }
    }
  ?>

  <body>
    <form method="post" action="user_input.php">
      <label>Starting location:</label>
      <input size="20" name="starting_location" type="text"/>
      <label>Drop-off point:</label>
      <input size="20" name="drop_off_point" type="text"/>
      <input type="submit" value="submit" />
    </form>

  <h1>Waypoints</h1>

  <div id="map"></div>

  <script>
    // Waypoints from PHP -> JS
    const waypoints = <?php echo $waypointsJson ?: '[]'; ?>;
  </script>

  <script>
    // Google Map API Key
    const GOOGLE_MAPS_API_KEY = "AIzaSyCCz9DtWkkAEu4YGi_ExrFfT2-8UHaoLEw";

    // Initialize and add the map
    function initMap() {
      // Default center if no waypoints
      const defaultCenter = { lat: 39.8283, lng: -98.5795 }; // USA

      // Create map
      const map = new google.maps.Map(document.getElementById("map"), {
        zoom: 5,
        center: defaultCenter
      });

      // If no waypoints, just show default map
      if (!waypoints || waypoints.length === 0) return;

      // Fit map to waypoints
      waypoints
        .slice() // copy
        .sort((a,b) => a.seq - b.seq)
        .forEach((wp) => {
          const position = { lat: wp.lat, lng: wp.lng };
          bounds.extend(position);

          // Create marker with label showing sequence number
          new google.maps.Marker({
            position,
            map,
            label: {
              text: String(wp.seq), //show sequence number
              color: "#ffffff",
              fontSize: "12px",
              fontWeight: "700"
            },
            title: `Waypoint ${wp.seq}`
          });
        });

      map.fitBounds(bounds);
    }
  </script>

  <script
    src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCCz9DtWkkAEu4YGi_ExrFfT2-8UHaoLEw&callback=initMap&v=weekly"
    async
    defer
  ></script>

  </body>

</html>