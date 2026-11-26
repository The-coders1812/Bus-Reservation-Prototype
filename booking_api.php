
<?php
header("Content-Type: application/json; charset=UTF-8");

$conn = new mysqli("localhost", "root", "", "bus_reservation");

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed."
    ]);
    exit;
}

$conn->set_charset("utf8mb4");

// Simple API test
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    echo json_encode([
        "success" => true,
        "message" => "RouteMate Booking API is working."
    ]);
    exit;
}

// Only POST requests are allowed for saving
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Method not allowed."
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !in_array(($data["action"] ?? ""), ["saveBooking", "saveWaitingList", "cancelBooking", "updateWaitingList"], true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);
    exit;
}

// SAVE WAITING LIST
if (($data["action"] ?? "") === "saveWaitingList") {

    $requiredWL = [
        "wlRef", "busId", "passengerName",
        "journeyDate", "unitFare"
    ];

    foreach ($requiredWL as $field) {
        if (!isset($data[$field]) || $data[$field] === "") {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Missing field: " . $field
            ]);
            exit;
        }
    }

    $stmtWL = $conn->prepare("
        INSERT INTO waiting_list (
            wl_ref, bus_code, passenger_name,
            passenger_age, passenger_gender,
            passenger_mobile, passenger_email,
            journey_date, unit_fare, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $age = $data["passengerAge"] ?? null;
    $gender = $data["passengerGender"] ?? null;
    $mobile = $data["passengerMobile"] ?? null;
    $email = $data["passengerEmail"] ?? null;
    $status = $data["status"] ?? "Waiting List";

    $stmtWL->bind_param(
        "sssissssds",
        $data["wlRef"],
        $data["busId"],
        $data["passengerName"],
        $age,
        $gender,
        $mobile,
        $email,
        $data["journeyDate"],
        $data["unitFare"],
        $status
    );

    if ($stmtWL->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Waiting list saved successfully",
            "wlRef" => $data["wlRef"]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => $stmtWL->error
        ]);
    }

    $stmtWL->close();
    $conn->close();
    exit;
}

// CANCEL BOOKING & SAVE REFUND
if (($data["action"] ?? "") === "cancelBooking") {

    if (
        empty($data["refId"]) ||
        !isset($data["refundAmount"]) ||
        !isset($data["refundNote"])
    ) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Missing cancellation details."
        ]);
        exit;
    }

    $status = "Cancelled";
    $refundAmount = (float)$data["refundAmount"];
    $refundNote = $data["refundNote"];
    $refId = $data["refId"];

    $stmtCancel = $conn->prepare("
        UPDATE bookings_v2
        SET booking_status = ?,
            refund_amount = ?,
            refund_note = ?
        WHERE ref_id = ?
          AND booking_status = 'Confirmed'
    ");

    $stmtCancel->bind_param(
        "sdss",
        $status,
        $refundAmount,
        $refundNote,
        $refId
    );

    if ($stmtCancel->execute() && $stmtCancel->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Cancellation saved successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Booking not updated. Check reference or status."
        ]);
    }

    $stmtCancel->close();
    exit;
}

// UPDATE WAITING LIST SEAT ALLOCATION
if (($data["action"] ?? "") === "updateWaitingList") {

    $wlRef = $data["wlRef"] ?? "";
    $status = $data["status"] ?? "";
    $allocatedSeat = $data["allocatedSeat"] ?? "";
    $bookingRef = $data["confirmedBookingRef"] ?? "";

    if ($wlRef === "" || $status === "" || $allocatedSeat === "") {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Missing waiting-list allocation details."
        ]);
        exit;
    }

    $stmtWLUpdate = $conn->prepare("
        UPDATE waiting_list
        SET status = ?,
            allocated_seat = ?,
            confirmed_booking_ref = ?
        WHERE wl_ref = ?
    ");

    $stmtWLUpdate->bind_param(
        "ssss",
        $status,
        $allocatedSeat,
        $bookingRef,
        $wlRef
    );

    if ($stmtWLUpdate->execute() && $stmtWLUpdate->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Waiting-list seat allocation updated."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Waiting-list record not updated."
        ]);
    }

    $stmtWLUpdate->close();
    exit;
}

// Required field validation
$required = [
    "refId", "busId", "journeyDate", "seats",
    "passengerName", "passengerMobile", "baseFare", "totalPaid"
];

foreach ($required as $field) {
    if (!isset($data[$field]) || $data[$field] === "") {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Missing field: " . $field
        ]);
        exit;
    }
}

// Verify bus exists
$checkBus = $conn->prepare(
    "SELECT bus_code FROM buses WHERE bus_code = ? LIMIT 1"
);
$checkBus->bind_param("s", $data["busId"]);
$checkBus->execute();
$busResult = $checkBus->get_result();

if ($busResult->num_rows === 0) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Bus not found."
    ]);
    exit;
}

// Seats must be an array
if (!is_array($data["seats"]) || count($data["seats"]) === 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid seat selection."
    ]);
    exit;
}

$seatsJson = json_encode($data["seats"]);

$sql = "INSERT INTO bookings_v2 (
    ref_id, bus_code, operator, bus_name, bus_type,
    source, destination, departure_time, arrival_time,
    journey_date, seats,
    passenger_name, passenger_age, passenger_gender,
    passenger_mobile, passenger_email,
    base_fare, has_protection, protection_fee,
    total_paid, payment_method, booking_status,
    is_past_history, created_at
) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
    ?, ?, ?, ?, ?, ?, ?, ?
)";

$stmt = $conn->prepare($sql);

$createdAt = date("Y-m-d H:i:s");

$params = [
    $data["refId"],
    $data["busId"],
    $data["operator"] ?? "",
    $data["busName"] ?? "",
    $data["busType"] ?? "",
    $data["from"] ?? "",
    $data["to"] ?? "",
    $data["depTime"] ?? null,
    $data["arrTime"] ?? null,
    $data["journeyDate"],
    $seatsJson,
    $data["passengerName"],
    $data["passengerAge"] ?? 0,
    $data["passengerGender"] ?? "",
    $data["passengerMobile"],
    $data["passengerEmail"] ?? "",
    $data["baseFare"],
    !empty($data["hasProtection"]) ? 1 : 0,
    $data["protectionFee"] ?? 0,
    $data["totalPaid"],
    $data["paymentMethod"] ?? "Demo Payment",
    $data["status"] ?? "Confirmed",
    !empty($data["isPastHistory"]) ? 1 : 0,
    $createdAt
];

try {
    $stmt->execute($params);

    echo json_encode([
        "success" => true,
        "message" => "Booking saved successfully.",
        "bookingRef" => $data["refId"]
    ]);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to save booking."
    ]);
}

$stmt->close();
$checkBus->close();
$conn->close();
?>
