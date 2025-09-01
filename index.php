<?php
date_default_timezone_set("Africa/Cairo");
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

// Check and send reminders
function checkAndSendReminders() {
    if (!file_exists("reminders.txt")) {
        return [];
    }
    
    $lines = file("reminders.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $now = new DateTime();
    $new_lines = [];
    $sent_reminders = [];
    
    foreach ($lines as $line) {
        $parts = explode("|", $line);
        if (count($parts) !== 3) {
            continue;
        }
        
        list($email, $message, $datetime) = $parts;
        $reminder_time = DateTime::createFromFormat("Y-m-d H:i", trim($datetime));
        
        if ($reminder_time) {
            // Check if it's time to send the reminder
            if ($now >= $reminder_time) {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'noura.elbrashy@gmail.com';
                    $mail->Password = 'looz knnn hviq rzyp';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    $mail->setFrom('noura.elbrashy@gmail.com', 'Reminder Bot');
                    $mail->addAddress($email);
                    $mail->isHTML(true);
                    $mail->Subject = "⏰ Reminder: $message";
                    $mail->Body = "
                        <html>
                        <body>
                            <h2>🔔 Important Reminder</h2>
                            <p>Time for: <strong>$message</strong></p>
                            <p>Scheduled Time: <strong>$datetime</strong></p>
                            <p>Current Time: <strong>" . $now->format("Y-m-d H:i:s") . "</strong></p>
                            <hr>
                            <p style='color: #666; font-size: 12px;'>This reminder was sent automatically by the Reminder System</p>
                        </body>
                        </html>
                    ";
                    $mail->AddCustomHeader("Date: " . $now->format("D, d M Y H:i:s O"));

                    $mail->send();
                    $sent_reminders[] = [
                        'email' => $email,
                        'message' => $message,
                        'datetime' => $datetime
                    ];
                    
                    // Log successful sending
                    $log_message = date("Y-m-d H:i:s") . " - Reminder sent to: $email - Message: $message\n";
                    file_put_contents("reminder_log.txt", $log_message, FILE_APPEND | LOCK_EX);
                    
                } catch (Exception $e) {
                    // If sending fails, keep the reminder for retry
                    $new_lines[] = $line;
                    
                    // Log sending failure
                    $error_message = date("Y-m-d H:i:s") . " - Failed to send reminder to: $email - Error: " . $e->getMessage() . "\n";
                    file_put_contents("reminder_errors.txt", $error_message, FILE_APPEND | LOCK_EX);
                }
            } else {
                // Reminder is still in the future, keep it
                $new_lines[] = $line;
            }
        }
    }
    
    // Save remaining reminders
    file_put_contents("reminders.txt", implode("\n", $new_lines) . (count($new_lines) > 0 ? "\n" : ""));
    
    return $sent_reminders;
}

// Run the reminder check
$sent_reminders = checkAndSendReminders();

// Handle messages
$success_message = "";
$error_message = "";

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'reminder_added':
            $success_message = "Reminder added successfully!";
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'missing_fields':
            $error_message = "Please fill in all required fields.";
            break;
        case 'invalid_datetime':
            $error_message = "Invalid date and time format.";
            break;
        case 'past_datetime':
            $error_message = "Cannot set a time in the past.";
            break;
        case 'save_failed':
            $error_message = "Failed to save the reminder. Please try again.";
            break;
    }
}

// Display sent reminders message
if (!empty($sent_reminders)) {
    $success_message .= "<br>Sent " . count($sent_reminders) . " reminder(s) now!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Automatic Reminder System</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 50px; 
            background-color: #f5f5f5;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-container { 
            max-width: 400px; 
            margin-bottom: 30px; 
        }
        label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: bold;
        }
        input[type="email"], input[type="text"], input[type="datetime-local"] {
            width: 100%; 
            padding: 10px; 
            margin-bottom: 15px; 
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        input[type="submit"] { 
            padding: 12px 24px; 
            background-color: #4CAF50; 
            color: white; 
            border: none; 
            cursor: pointer; 
            border-radius: 4px;
            font-size: 16px;
        }
        input[type="submit"]:hover { 
            background-color: #45a049; 
        }
        table { 
            border-collapse: collapse; 
            width: 100%; 
            margin-top: 20px;
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 12px; 
            text-align: left; 
        }
        th { 
            background-color: #f2f2f2; 
            font-weight: bold;
        }
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }
        .current-time {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
            font-size: 18px;
        }
        .auto-refresh-info {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #bee5eb;
        }
        .sent-reminders {
            background-color: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #ffeaa7;
        }
        .refresh-counter {
            position: fixed;
            top: 20px;
            right: 20px; 
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: bold;
            z-index: 1000;
        }
        .status-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 5px; 
        }
        .status-pending { background-color: #ffc107; }
        .status-sent { background-color: #28a745; }
        .status-failed { background-color: #dc3545; }
        
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .sent-reminder-animation {
            animation: fadeIn 0.5s ease-in-out;
        }
    </style>
</head>
<body>
    <div class="refresh-counter" id="refreshCounter">
        Refresh in: <span id="countdown">30</span>s
    </div>
    
    <div class="container">
        <h1>Automatic Reminder System</h1>
        
        <div class="current-time" id="currentTime">
            Current Time: <?php echo date("Y-m-d H:i:s"); ?>
        </div>
        
        <div class="auto-refresh-info">
            🔄 The page refreshes automatically every 30 seconds to check for new reminders
        </div>
        
        <?php if (!empty($sent_reminders)): ?>
            <div class="sent-reminders sent-reminder-animation">
                <h4>📧 The following reminders were sent now:</h4>
                <ul>
                    <?php foreach ($sent_reminders as $reminder): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($reminder['message']); ?></strong> 
                            to <?php echo htmlspecialchars($reminder['email']); ?>
                            (<?php echo $reminder['datetime']; ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error-message">
                <?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <h2>Add New Reminder</h2>
        <div class="form-container">
            <form method="post" action="save_reminder.php">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>

                <label for="message">Reminder Message:</label>
                <input type="text" id="message" name="message" required>

                <label for="datetime">Date and Time:</label>
                <input type="datetime-local" id="datetime" name="datetime" required>

                <input type="submit" value="Save Reminder">
            </form>
        </div>

        <h3>Scheduled Reminders</h3>
        <table>
            <tr>
                <th>Email</th>
                <th>Reminder Message</th>
                <th>Date and Time</th>
                <th>Status</th>
            </tr>
            <?php
            if (file_exists("reminders.txt")) {
                $lines = file("reminders.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $now = new DateTime();
                
                if (empty($lines)) {
                    echo "<tr><td colspan='4'>No scheduled reminders</td></tr>";
                } else {
                    foreach ($lines as $line) {
                        $parts = explode("|", $line);
                        if (count($parts) === 3) {
                            list($email, $message, $datetime) = $parts;
                            $reminder_time = DateTime::createFromFormat("Y-m-d H:i", trim($datetime));
                            
                            $status = "Pending";
                            $status_class = "status-pending";
                            $row_class = "";
                            
                            if ($reminder_time) {
                                if ($now >= $reminder_time) {
                                    $status = "Sent";
                                    $status_class = "status-sent";
                                    $row_class = "style='background-color: #d4edda;'";
                                } else {
                                    $diff = $reminder_time->getTimestamp() - $now->getTimestamp();
                                    if ($diff < 3600) { // Less than an hour
                                        $minutes = round($diff / 60);
                                        $status = "$minutes minutes remaining";
                                    } elseif ($diff < 86400) { // Less than a day
                                        $hours = round($diff / 3600);
                                        $status = "$hours hours remaining";
                                    } else {
                                        $days = round($diff / 86400);
                                        $status = "$days days remaining";
                                    }
                                }
                            }
                            
                            echo "<tr $row_class>
                                    <td>" . htmlspecialchars($email) . "</td>
                                    <td>" . htmlspecialchars($message) . "</td>
                                    <td>$datetime</td>
                                    <td>
                                        <span class='status-indicator $status_class'></span>
                                        $status
                                    </td>
                                  </tr>";
                        }
                    }
                }
            } else {
                echo "<tr><td colspan='4'>No scheduled reminders</td></tr>";
            }
            ?>
        </table>
    </div>

    <script>
        // Update current time every second
        function updateCurrentTime() {
            const now = new Date();
            const timeString = now.getFullYear() + '-' + 
                              String(now.getMonth() + 1).padStart(2, '0') + '-' + 
                              String(now.getDate()).padStart(2, '0') + ' ' + 
                              String(now.getHours()).padStart(2, '0') + ':' + 
                              String(now.getMinutes()).padStart(2, '0') + ':' + 
                              String(now.getSeconds()).padStart(2, '0');
            
            document.getElementById('currentTime').innerHTML = 'Current Time: ' + timeString;
        }

        // Update countdown timer
        let countdown = 30;
        function updateCountdown() {
            document.getElementById('countdown').textContent = countdown;
            countdown--;
            
            if (countdown < 0) {
                // Reload the page
                window.location.reload();
            }
        }

        // Run timers
        setInterval(updateCurrentTime, 1000);
        setInterval(updateCountdown, 1000);
        updateCurrentTime();

        // Auto-refresh every 30 seconds
        setTimeout(function() {
            window.location.reload();
        }, 30000);

        // Show alert when reminders are sent
        <?php if (!empty($sent_reminders)): ?>
            setTimeout(function() {
                alert('Successfully sent <?php echo count($sent_reminders); ?> reminder(s)!');
            }, 500);
        <?php endif; ?>
    </script>
</body>
</html>