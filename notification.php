<?php
require_once "connection.php";

class Notification {
    private $pdo;
    private $sms_enabled = false;
    private $email_enabled = true;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function createNotification($user_id, $type, $message, $link = null) {
        $sql = "INSERT INTO notifications (user_id, type, message, reference_id, is_read) 
                VALUES (:user_id, :type, :message, :link, 0)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':user_id' => $user_id,
            ':type' => $type,
            ':message' => $message,
            ':link' => $link
        ]);
    }
    
    public function getUnreadNotifications($user_id) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :user_id 
                AND is_read = 0 
                ORDER BY created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAllNotifications($user_id, $limit = 50) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :user_id 
                ORDER BY created_at DESC 
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function markAsRead($notification_id, $user_id) {
        $sql = "UPDATE notifications 
                SET is_read = 1 
                WHERE id = :id AND user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $notification_id,
            ':user_id' => $user_id
        ]);
    }
    
    public function markAllAsRead($user_id) {
        $sql = "UPDATE notifications 
                SET is_read = 1 
                WHERE user_id = :user_id AND is_read = 0";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':user_id' => $user_id]);
    }
    
    public function sendEmail($to, $subject, $message) {
        if(!$this->email_enabled) return false;
        
        // Basic email headers
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: ClearTrack <noreply@cleartrack.com>' . "\r\n";
        
        return mail($to, $subject, $message, $headers);
    }
    
    public function sendSMS($phone, $message) {
        if(!$this->sms_enabled) return false;
        
        // Implement SMS sending logic here using a service like Twilio
        // This is a placeholder for actual SMS implementation
        return true;
    }
    
    // Project specific notifications
    public function notifyOrderApproval($order_id) {
        $sql = "SELECT u.id, u.email, u.phone, u.full_name, p.title 
                FROM orders o 
                JOIN projects p ON o.project_id = p.id 
                JOIN users u ON o.client_id = u.id 
                WHERE o.id = :order_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':order_id' => $order_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($data) {
            $message = "Your order for project '{$data['title']}' has been approved.";
            $link = "project_status.php?id=" . $order_id;
            
            $this->createNotification($data['id'], 'order_approval', $message, $link);
            
            // Send email
            $email_body = "
                <h2>Order Approved</h2>
                <p>Dear {$data['full_name']},</p>
                <p>{$message}</p>
                <p>You can view the details by clicking <a href='http://yourdomain.com/{$link}'>here</a>.</p>
                <p>Best regards,<br>ClearTrack Team</p>
            ";
            $this->sendEmail($data['email'], "Order Approved - ClearTrack", $email_body);
            
            // Send SMS
            if($data['phone']) {
                $this->sendSMS($data['phone'], $message);
            }
        }
    }
    
    public function notifyInstallationScheduled($appointment_id) {
        $sql = "SELECT u.id, u.email, u.phone, u.full_name, p.title, 
                       a.appointment_date, a.appointment_time 
                FROM appointments a 
                JOIN projects p ON a.project_id = p.id 
                JOIN users u ON a.client_id = u.id 
                WHERE a.id = :appointment_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':appointment_id' => $appointment_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($data) {
            $datetime = date('F j, Y \a\t g:i A', strtotime($data['appointment_date'] . ' ' . $data['appointment_time']));
            $message = "Installation for project '{$data['title']}' is scheduled for {$datetime}.";
            $link = "project_status.php?id=" . $data['id'];
            
            $this->createNotification($data['id'], 'installation_scheduled', $message, $link);
            
            // Send email
            $email_body = "
                <h2>Installation Scheduled</h2>
                <p>Dear {$data['full_name']},</p>
                <p>{$message}</p>
                <p>Please ensure someone is available at the installation location during this time.</p>
                <p>You can view the details by clicking <a href='http://yourdomain.com/{$link}'>here</a>.</p>
                <p>Best regards,<br>ClearTrack Team</p>
            ";
            $this->sendEmail($data['email'], "Installation Scheduled - ClearTrack", $email_body);
            
            // Send SMS
            if($data['phone']) {
                $this->sendSMS($data['phone'], $message);
            }
        }
    }
    
    public function notifyProjectCompletion($project_id) {
        $sql = "SELECT u.id, u.email, u.phone, u.full_name, p.title 
                FROM projects p 
                JOIN users u ON p.client_id = u.id 
                WHERE p.id = :project_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':project_id' => $project_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($data) {
            $message = "Your project '{$data['title']}' has been completed. Please provide your feedback.";
            $link = "project_status.php?id=" . $project_id;
            
            $this->createNotification($data['id'], 'project_completion', $message, $link);
            
            // Send email
            $email_body = "
                <h2>Project Completed</h2>
                <p>Dear {$data['full_name']},</p>
                <p>{$message}</p>
                <p>Your feedback is important to us. Please take a moment to rate your experience.</p>
                <p>You can provide feedback by clicking <a href='http://yourdomain.com/{$link}'>here</a>.</p>
                <p>Best regards,<br>ClearTrack Team</p>
            ";
            $this->sendEmail($data['email'], "Project Completed - ClearTrack", $email_body);
            
            // Send SMS
            if($data['phone']) {
                $this->sendSMS($data['phone'], "Project '{$data['title']}' is complete. Please check your email to provide feedback.");
            }
        }
    }
}

// Create notifications table if it doesn't exist
function createNotificationsTable($pdo) {
    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(50) NOT NULL,
        message TEXT NOT NULL,
        reference_id INT DEFAULT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY user_id (user_id)
    )";
    $pdo->exec($sql);
}

// Initialize notifications table
createNotificationsTable($pdo);

// Usage example:
// $notification = new Notification($pdo);
// $notification->notifyOrderApproval($order_id);
?> 