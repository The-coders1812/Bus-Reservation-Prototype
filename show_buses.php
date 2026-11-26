<?php

require 'db_connect.php';

$sql = "SELECT * FROM buses";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Available Buses</title>
</head>
<body>

<h1>Available Buses</h1>

<table border="1" cellpadding="10">
    <tr>
        <th>ID</th>
        <th>Bus Name</th>
        <th>Bus Type</th>
        <th>Source</th>
        <th>Destination</th>
        <th>Departure</th>
        <th>Arrival</th>
        <th>Rating</th>
        <th>Fare</th>
    </tr>

    <?php
    while ($row = $result->fetch_assoc()) {
    ?>

    <tr>
        <td><?php echo $row['id']; ?></td>
        <td><?php echo htmlspecialchars($row['bus_name']); ?></td>
        <td><?php echo htmlspecialchars($row['bus_type']); ?></td>
        <td><?php echo htmlspecialchars($row['source']); ?></td>
        <td><?php echo htmlspecialchars($row['destination']); ?></td>
        <td><?php echo $row['departure_time']; ?></td>
        <td><?php echo $row['arrival_time']; ?></td>
        <td><?php echo $row['rating']; ?></td>
        <td>₹<?php echo $row['fare']; ?></td>
    </tr>

    <?php
    }
    ?>

</table>

</body>
</html>