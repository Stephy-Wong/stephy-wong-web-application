<html>
  <head>
    <title>Map Route Web Application</title>
  </head>

  <body>
    <?php
      if(isset($_POST['starting_location']) && isset($_POST['drop_off_point'])) {

        if(empty($_POST['starting_location']) || empty($_POST['drop_off_point'])) {
          echo '<p>You did not enter starting location or drop-off point correctly</p>';
        } else {
          echo '<p>Your starting location is <b>' . $_POST['starting_location'] . '</b> and drop-off point is <b>' . $_POST['drop_off_point'] . '</b></p>';
        }
      }
    ?>
    <form method="post" action="user_input.php">
      <label>Starting location:</label>
      <input size="20" name="starting_location" type="text"/>
      <label>Drop-off point:</label>
      <input size="20" name="drop_off_point" type="text"/>
      <input type="submit" value="submit" />
      <label>Starting location:</label>
    </form>
  </body>

</html>