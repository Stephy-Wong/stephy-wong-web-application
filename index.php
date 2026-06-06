<html>
  <head>
      <meta charset="utf-8" />
      <meta name="viewport" content="width=device-width, initial-scale=1" />
      <title>Map Route Web Application</title>
      <link href="css/main.css" rel="stylesheet" />
      <link href="css/grid.css" rel="stylesheet" />
      <style>
        #map { height: 100%; width: 100%; }
      </style>
  </head>

  <?php
    // Include functions
    require_once 'functions.php';
  ?>

  <body>

    <!-- USER INPUT SECTION -->
    <section class="side-bar">

      <h1>The Ultimate Route Planner</h1>

      <!-- Form for user input of starting location and drop-off point -->
      <div id="input-section">
        <form method="post" action="index.php">
          <label>Starting location:</label>
          <input id="starting_location" name="starting_location" type="text" value="<?= htmlspecialchars($starting ?? '') ?>">
          <label>Drop-off point:</label>
          <input id="drop_off_point" name="drop_off_point" type="text" value="<?= htmlspecialchars($dropoff ?? '') ?>">
          <input class="default-button" type="submit" value="submit" />
          <button class="default-button" type="submit" name="clear" value="1">reset</button>
        </form>
      </div>

      <?php 
        // Initialize variables
        $waypoints = [];
        $routeToken = null;
        $error = null;
        $waypointsJson = '[]';

        // If reset button clicked, clear form, and variables
        if (isset($_POST['clear'])) {

          $starting = '';
          $dropoff = '';
          $waypoints = [];
          $routeToken = null;
          $error = null;
          $waypointsJson = '[]';

          // If form submitted, validate and call APIs
        } else if (isset($_POST['starting_location']) && isset($_POST['drop_off_point'])) {

          // Trim inputs and validate
          $starting = trim($_POST['starting_location']);
          $dropoff  = trim($_POST['drop_off_point']);

          if (empty($starting) || empty($dropoff)) {

            $error = "Please enter both locations.";

          } else {

            try {
              // Call and POST to Mock API
              $routeData = postAPI($starting, $dropoff);

              // Extract token from response
              $routeToken = $routeData['token'] ?? null;

              // Throw error if token not found
              if (!$routeToken) {
                  throw new Exception("Token not found in API response.");
              }

              // polling delay before GET, to allow backend to process route
              for ($i = 0; $i < 5; $i++) {
                  $route = getAPI($routeToken);
                  if (!empty($route['waypoints'])) {
                      break;
                  }
                  sleep(1);
              }

              // Call GET API to retrieve waypoints using token
              $route = getAPI($routeToken);

              // Extract total distance and time in route response
              $totalDistance = $route['total_distance'] ?? 0;
              $totalTime = $route['total_time'] ?? 0;

              // Display total distance and time
              if ($totalDistance > 0 && $totalTime > 0) {
                echo '<p><b>Total Distance</b>: ' . htmlspecialchars($totalDistance) . '</p>';
                echo '<p><b>Total Time</b>: ' . htmlspecialchars($totalTime) . '</p>';
              }

              // Extract waypoints in route response
              $waypoints = $route['waypoints'] ?? [];

              // Pass waypoints to JS
              $waypointsJson = json_encode($waypoints, JSON_UNESCAPED_SLASHES);

            } catch (Exception $e) {
                $error = $e->getMessage();
            }
          }
        }
      ?>

      <!-- Display error message if exists -->
      <?php if ($error): ?>
        <p class="error-message" id="error_message"> <?php echo htmlspecialchars($error); ?></p>
      <?php endif; ?>

    </section>

    <!-- MAP SECTION -->
    <section id="map-section">

      <div id="map">

        <script>
          // Initialize Google Places Autocomplete globally for input fields
          let startAutocomplete;
          let endAutocomplete;

          // Waypoints from PHP -> JS
          const waypoints = <?php echo $waypointsJson ?: '[]'; ?>;

          // Initialize and add the map
          function initMap() {

            // Set up autocomplete for input fields
            startAutocomplete = new google.maps.places.Autocomplete(document.getElementById("starting_location"));
            endAutocomplete = new google.maps.places.Autocomplete(document.getElementById("drop_off_point"));

            // Default center
            const defaultCenter = { lat: 22.3027, lng: 114.1772 }; // Hong Kong center

            // Create map
            const map = new google.maps.Map(document.getElementById("map"), {
              zoom: 12,
              center: defaultCenter
            });

            // If no waypoints, just show default map
            if (!waypoints || waypoints.length === 0) return;

            // Create bounds to fit all waypoints
            const bounds = new google.maps.LatLngBounds();

            // Render markers in correct order
            waypoints
              .slice() // copy
              // .sort((a,b) => a.seq - b.seq)
              .sort((a, b) => (a.seq ?? 0) - (b.seq ?? 0))
              .forEach((wp) => {
                const lat = Number(wp.lat);
                const lng = Number(wp.lng);

                const position = { lat, lng };
                bounds.extend(position);

                // Create marker with label showing sequence number
                new google.maps.Marker({
                  position,
                  map,
                  label: {
                    text: String(wp.seq ?? ''), //show sequence number
                    color: "#1A1A1A",
                    fontSize: "12px",
                    fontWeight: "700"
                  },
                  title: `Waypoint ${wp.seq ?? ''}`
                });
              });

            map.fitBounds(bounds);

            // Draw the route using polyline
            // Build ordered path
            const ordered = waypoints
              .slice()
              .sort((a, b) => (a.seq ?? 0) - (b.seq ?? 0));

            const path = ordered
              .map(wp => ({ lat: Number(wp.lat), lng: Number(wp.lng) }))
              .filter(p => isFinite(p.lat) && isFinite(p.lng));

            // Draw route
            if (path.length >= 2) {
              const routeLine = new google.maps.Polyline({
                path,
                geodesic: true,
                strokeColor: "#1A1A1A",
                strokeOpacity: 0.85,
                strokeWeight: 4
              });

              routeLine.setMap(map);
            }
          }
        </script>
      </div>
      
      <!-- Load the Google Maps and Places API -->
      <!-- Replace YOUR_API_KEY with your own API key -->
      <script
        src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDr2jlndTZrOERoCn3gfvOssLrjjvb4DLo&libraries=places&callback=initMap"
        async
        defer
      ></script>

    </section>

  </body>

</html>