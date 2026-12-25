<?php

// Timezone match
date_default_timezone_set('America/Edmonton');

// Security functions

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function calculateDuration($start, $end) {
    $startTime = new DateTime($start);
    $endTime = new DateTime($end);
    $interval = $startTime->diff($endTime);
    
    $hours = $interval->h + ($interval->days * 24);
    $minutes = $interval->i;
    
    return [
        'hours' => $hours,
        'minutes' => $minutes,
        'total_minutes' => ($hours * 60) + $minutes
    ];
}

// Every started hour is charged
function billedHours($startTime, $endTime) {
    return (int) ceil((strtotime($endTime) - strtotime($startTime)) / 3600);
}

// Locks the slot, so inside a transaction two drivers can't both get it
function slotIsFree($slotId, $startTime, $endTime, $db, $exceptBookingId = 0) {
    $slot = $db->query("SELECT status FROM parking_slots WHERE slot_id = ? FOR UPDATE", [$slotId])->fetch();
    if (!$slot || $slot['status'] === 'Reserved') {
        return false;
    }
    return !$db->query(
        "SELECT 1 FROM bookings
         WHERE slot_id = ? AND booking_id != ? AND status = 'Active'
         AND start_time <= ? AND end_time >= ?",
        [$slotId, $exceptBookingId, $endTime, $startTime]
    )->fetch();
}

function formatDate($date, $format = 'M d, Y h:i A') {
    return date($format, strtotime($date));
}

function isBookingActive($endTime) {
    $now = new DateTime();
    $end = new DateTime($endTime);
    return $now < $end;
}

function getUserRole($userId, $db) {
    // Check if admin
    $admin = $db->query("SELECT role FROM admins WHERE user_id = ?", [$userId])->fetch();
    if ($admin) {
        return $admin['role'];
    }
    
    // Check if customer
    $customer = $db->query("SELECT user_id FROM customers WHERE user_id = ?", [$userId])->fetch();
    if ($customer) {
        return 'customer';
    }
    
    return 'unknown';
}

function managesLot($adminId, $lotId, $db) {
    return (bool) $db->query(
        "SELECT 1 FROM admin_parking_lots WHERE admin_id = ? AND lot_id = ?",
        [$adminId, $lotId]
    )->fetch();
}

function logActivity($userId, $action, $details, $db) {
    $db->query(
        "INSERT INTO system_logs (user_id, action, details, log_time) VALUES (?, ?, ?, NOW())",
        [$userId, $action, $details]
    );
}
?>