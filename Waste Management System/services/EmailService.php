<?php
// =============================================
// EMAIL SERVICE
// =============================================

class EmailService {
    private $smtpHost;
    private $smtpPort;
    private $smtpUser;
    private $smtpPass;
    private $from;
    private $fromName;
    
    public function __construct() {
        $this->smtpHost = SMTP_HOST;
        $this->smtpPort = SMTP_PORT;
        $this->smtpUser = SMTP_USER;
        $this->smtpPass = SMTP_PASS;
        $this->from = SMTP_FROM;
        $this->fromName = SMTP_FROM_NAME;
    }
    
    public function send($to, $subject, $message, $isHtml = false) {
        // Using PHPMailer (assuming it's installed via composer)
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            return $this->sendViaPHPMailer($to, $subject, $message, $isHtml);
        } else {
            // Fallback to mail() function
            return $this->sendViaMail($to, $subject, $message, $isHtml);
        }
    }
    
    private function sendViaPHPMailer($to, $subject, $message, $isHtml) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = $this->smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $this->smtpUser;
            $mail->Password = $this->smtpPass;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $this->smtpPort;
            
            // Recipients
            $mail->setFrom($this->from, $this->fromName);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML($isHtml);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            if (!$isHtml) {
                $mail->AltBody = $message;
            }
            
            $mail->send();
            return ['success' => true];
            
        } catch (Exception $e) {
            error_log("Email Error: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function sendViaMail($to, $subject, $message, $isHtml) {
        $headers = "From: " . $this->fromName . " <" . $this->from . ">\r\n";
        $headers .= "Reply-To: " . $this->from . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        if ($isHtml) {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        }
        
        $result = mail($to, $subject, $message, $headers);
        
        if ($result) {
            return ['success' => true];
        } else {
            error_log("Email failed to send to $to");
            return ['success' => false, 'error' => 'Mail function failed'];
        }
    }
    
    public function sendTemplate($to, $template, $data) {
        $templatePath = __DIR__ . '/../templates/email/' . $template . '.php';
        
        if (!file_exists($templatePath)) {
            return ['success' => false, 'error' => 'Template not found'];
        }
        
        // Extract data for template
        extract($data);
        ob_start();
        include $templatePath;
        $message = ob_get_clean();
        
        // Get subject from template
        $subject = $data['subject'] ?? 'Notification from Lusaka Waste Management';
        
        return $this->send($to, $subject, $message, true);
    }
    
    public function sendBulk($recipients, $subject, $message) {
        $results = [];
        foreach ($recipients as $recipient) {
            $results[] = $this->send($recipient, $subject, $message);
        }
        return $results;
    }
}