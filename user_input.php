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
    // Call mock API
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
  ?>

  <body>
    <?php
      if(isset($_POST['starting_location']) && isset($_POST['drop_off_point'])) {

        $starting = trim($_POST['starting_location']);
        $dropoff  = trim($_POST['drop_off_point']);

        if (empty($starting) || empty($dropoff)) {
          echo '<p>You did not enter starting location or drop-off point correctly</p>';
        } else {
          echo '<p><b>Starting location</b>: ' . htmlspecialchars($starting) . '</p>';
          echo '<p><b>Drop-off point</b>: ' . htmlspecialchars($dropoff) . '</p>';

          
      }
    ?>
    <form method="post" action="user_input.php">
      <label>Starting location:</label>
      <input size="20" name="starting_location" type="text"/>
      <label>Drop-off point:</label>
      <input size="20" name="drop_off_point" type="text"/>
      <input type="submit" value="submit" />
    </form>

    <?php
// 1) Call Mock API (server-side)
// Replace URL with your mock endpoint
// $apiUrl = "https://example.com/mock-api/waypoints";

$waypoints = [];
// $response = @file_get_contents($apiUrl);

// if ($response !== false) {
//     $data = json_decode($response, true);
//     // Expecting something like: [{ "lat": 40.7128, "lng": -74.0060, "label": "A" }, ...]
//     if (is_array($data)) {
//         $waypoints = $data;
//     }
// }

// Pass waypoints to JS
// $waypointsJson = json_encode($waypoints);
// ?>

  <h1>Waypoints</h1>

  <div id="map"></div>

  <script>
    // Waypoints from PHP -> JS
    const waypoints = <?php echo $waypointsJson ?: '[]'; ?>;
  </script>

  <script>
    // Google Map API Key
    const GOOGLE_MAPS_API_KEY = "AIzaSyCCz9DtWkkAEu4YGi_ExrFfT2-8UHaoLEw";

    function initMap() {
      // Default center if no waypoints
      const defaultCenter = { lat: 39.8283, lng: -98.5795 }; // USA-ish

      // Create map
      const map = new google.maps.Map(document.getElementById("map"), {
        zoom: 5,
        center: defaultCenter
      });

    //   if (!waypoints || waypoints.length === 0) return;

    //   // Build bounds to fit all markers
    //   const bounds = new google.maps.LatLngBounds();

    //   waypoints.forEach((wp, i) => {
    //     const lat = Number(wp.lat ?? wp.latitude ?? 0);
    //     const lng = Number(wp.lng ?? wp.longitude ?? 0);

    //     if (!lat || !lng) return;

    //     const position = { lat, lng };
    //     bounds.extend(position);

    //     new google.maps.Marker({
    //       position,
    //       map,
    //       title: wp.label ?? wp.name ?? `Waypoint ${i+1}`
    //     });
    //   });

    //   // Fit map to markers
    //   map.fitBounds(bounds);
    }
  </script>

  <script
    src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCCz9DtWkkAEu4YGi_ExrFfT2-8UHaoLEw&callback=initMap&v=weekly"
    async
    defer
  ></script>

  </body>

</html>