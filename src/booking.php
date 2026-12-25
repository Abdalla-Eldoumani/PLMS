<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$errors = [];
$success = false;

// Get slot_id and times from URL
$slotId = filter_input(INPUT_GET, 'slot_id', FILTER_VALIDATE_INT);
$start = strtotime((string) filter_input(INPUT_GET, 'start_time'));
$end = strtotime((string) filter_input(INPUT_GET, 'end_time'));

// Validate inputs
if (!$slotId || !$start || !$end || $end <= $start || $end <= time()) {
    header("Location: find-parking.php");
    exit();
}

$startTime = date('Y-m-d H:i:s', $start);
$endTime = date('Y-m-d H:i:s', $end);

// Get slot details
$slot = $db->query("SELECT ps.*, pl.name as lot_name, pl.location 
                    FROM parking_slots ps 
                    JOIN parking_lots pl ON ps.lot_id = pl.lot_id 
                    WHERE ps.slot_id = ?", [$slotId])->fetch();

if (!$slot) {
    header("Location: find-parking.php");
    exit();
}

// Get user's vehicles
$vehicles = $db->query("SELECT * FROM vehicles WHERE owner_id = ?", [$_SESSION['user_id']])->fetchAll();

$hours = billedHours($startTime, $endTime);
$totalCost = $hours * $slot['hourly_rate'];

// Process booking form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);
    
    // Validation
    if (!verifyCSRFToken($_POST['csrf_token'] ?? null)) {
        $errors[] = "Invalid form submission";
    }
    if (!in_array($vehicleId, array_column($vehicles, 'vehicle_id'))) {
        $errors[] = "Please select one of your vehicles";
    }
    
    if (!slotIsFree($slotId, $startTime, $endTime, $db)) {
        $errors[] = "Sorry, this slot is no longer available";
    }
    
    if (empty($errors)) {
        $_SESSION['pending_booking'] = [
            'slot_id'     => $slotId,
            'vehicle_id'  => $vehicleId,
            'start_time'  => $startTime,
            'end_time'    => $endTime,
            'total_cost'  => $totalCost
        ];
        
        header("Location: payment.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Parking - UCalgary Parking</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="bg-gray-100 font-sans">
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Confirm Your Booking</h1>
            
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <ul class="list-disc pl-4">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Booking Summary -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Booking Summary</h2>
                <div class="space-y-4">
                    <div>
                        <p class="text-gray-600">Location</p>
                        <p class="font-medium"><?php echo htmlspecialchars($slot['lot_name']); ?> - <?php echo htmlspecialchars($slot['location']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600">Slot Number</p>
                        <p class="font-medium"><?php echo htmlspecialchars($slot['slot_number']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600">Start Time</p>
                        <p class="font-medium"><?php echo date('F j, Y g:i A', strtotime($startTime)); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600">End Time</p>
                        <p class="font-medium"><?php echo date('F j, Y g:i A', strtotime($endTime)); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600">Rate</p>
                        <p class="font-medium">$<?php echo number_format($slot['hourly_rate'], 2); ?>/hour</p>
                    </div>
                    <div>
                        <p class="text-gray-600">Duration</p>
                        <p class="font-medium"><?php echo $hours; ?> hours</p>
                    </div>
                    <div>
                        <p class="text-gray-600">Total Cost</p>
                        <p class="font-medium">$<?php echo number_format($totalCost, 2); ?></p>
                    </div>
                </div>
            </div>

            <!-- Booking Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Select Vehicle</h2>
                <form method="POST" action="booking.php?slot_id=<?php echo $slotId; ?>&start_time=<?php echo urlencode($startTime); ?>&end_time=<?php echo urlencode($endTime); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <div class="mb-6">
                        <label for="vehicle_id" class="block text-gray-700 font-medium mb-2">Vehicle</label>
                        <select id="vehicle_id" name="vehicle_id" required
                                class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                            <option value="">Select your vehicle</option>
                            <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?php echo $vehicle['vehicle_id']; ?>">
                                    <?php echo htmlspecialchars($vehicle['license_plate']); ?> - 
                                    <?php echo htmlspecialchars($vehicle['vehicle_type']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex justify-end space-x-4">
                        <a href="find-parking.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition">
                            Cancel
                        </a>
                        <button type="submit" class="bg-red-700 text-white px-6 py-2 rounded-lg hover:bg-red-800 transition">
                            Proceed to Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html> 