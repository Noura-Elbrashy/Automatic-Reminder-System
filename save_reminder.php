<?php
date_default_timezone_set("Africa/Cairo");
// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $message = trim($_POST["message"]);
    $datetime = trim($_POST["datetime"]);
    
       // Validate input data
    if (empty($email) || empty($message) || empty($datetime)) {
        header("Location: index.php?error=missing_fields");
        exit;
    }
    
    // Convert date and time to the required format
    $datetime_obj = DateTime::createFromFormat("Y-m-d\TH:i", $datetime);
    if (!$datetime_obj) {
        header("Location: index.php?error=invalid_datetime");
        exit;
    }
    
       // Check if the time is in the future
    $now = new DateTime();
    if ($datetime_obj <= $now) {
        header("Location: index.php?error=past_datetime");
        exit;
    }
    
    $formatted_datetime = $datetime_obj->format("Y-m-d H:i");
    
    // Create a new reminder line
    $reminder_line = $email . "|" . $message . "|" . $formatted_datetime . "\n";
    
    // Save the reminder to the file
    if (file_put_contents("reminders.txt", $reminder_line, FILE_APPEND | LOCK_EX)) {
        header("Location: index.php?success=reminder_added");
    } else {
        header("Location: index.php?error=save_failed");
    }
    exit;
} else {
    header("Location: index.php");
    exit;
}
?>