<?php
require 'db_connect.php';

$journey_date = $_GET['journey_date'] ?? '';

$buses = [];
$searched = false;

$source = trim($_GET['source'] ?? '');
$destination = trim($_GET['destination'] ?? '');

if (isset($_GET['search'])) {
    $searched = true;

    $sql = "SELECT * FROM buses
            WHERE source = ? AND destination = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $source, $destination);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $buses[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search Buses</title>
</head>
<body>

<h1>Bus Search</h1>

<form method="GET">

    <label>From:</label>
    <input type="text" name="source"
           placeholder="Starting location"
           value="<?php echo htmlspecialchars($source); ?>"
           required>

    <br><br>

    <label>To:</label>
    <input type="text" name="destination"
           placeholder="Destination"
           value="<?php echo htmlspecialchars($destination); ?>"
           required>

    <br><br>

    <label>Journey Date:</label>

        <input type="date"
            name="journey_date"
            min="<?php echo date('Y-m-d'); ?>"
            value="<?php echo htmlspecialchars($journey_date); ?>"
            required>

    <br><br>

    <button type="submit" name="search" value="1">
        Search Buses
    </button>

</form>

<hr>

<?php if ($searched): ?>

    <h2>Search Results</h2>

    <?php if (count($buses) > 0): ?>

        <table border="1" cellpadding="10">
            <tr>
                <th>Bus Name</th>
                <th>Bus Type</th>
                <th>Departure</th>
                <th>Arrival</th>
                <th>Rating</th>
                <th>Fare</th>
            </tr>

            <?php foreach ($buses as $bus): ?>

                <tr>
                    <td><?php echo htmlspecialchars($bus['bus_name']); ?></td>
                    <td><?php echo htmlspecialchars($bus['bus_type']); ?></td>
                    <td><?php echo htmlspecialchars($bus['departure_time']); ?></td>
                    <td><?php echo htmlspecialchars($bus['arrival_time']); ?></td>
                    <td><?php echo htmlspecialchars($bus['rating']); ?></td>
                    <td>₹<?php echo htmlspecialchars($bus['fare']); ?></td>
                </tr>

            <?php endforeach; ?>

        </table>

    <?php else: ?>

        <p>No buses found for this route.</p>

    <?php endif; ?>

<?php endif; ?>

</body>
</html>