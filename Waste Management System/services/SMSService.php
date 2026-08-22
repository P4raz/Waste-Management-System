<?php
// =============================================
// SMS SERVICE - Africa's Talking Integration
// =============================================

class SMSService {
    private $apiKey;
    private $username;
    private $senderId;
    
    public function __construct() {
        $this->apiKey = SMS_API_KEY;
        $this->username = SMS_USERNAME;
        $this->senderId = SMS_SENDER_ID;
    }
    
    public function send($phoneNumber, $message) {
        // Format phone number
        $phoneNumber = $this->formatPhoneNumber($phoneNumber);
        
        // Build request data
        $postData = [
            'username' => $this->username,
            'to' => $phoneNumber,
            'message' => $message,
            'from' => $this->senderId,
            'enqueue' => 1
        ];
        
        // If using Africa's Talking API
        if (APP_ENV === 'production') {
            return $this->sendViaAfricasTalking($postData);
        } else {
            // Development mode - log instead of sending
            return $this->logSMS($phoneNumber, $message);
        }
    }
    
    private function sendViaAfricasTalking($data) {
        $url = 'https://api.africastalking.com/version1/messaging';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
            'apiKey: ' . $this->apiKey
        ]);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            error_log("SMS Error: " . $error);
            return ['success' => false, 'error' => $error];
        }
        
        $result = json_decode($response, true);
        return ['success' => true, 'response' => $result];
    }
    
    private function logSMS($phone, $message) {
        $logEntry = sprintf(
            "[%s] SMS to %s: %s\n",
            date('Y-m-d H:i:s'),
            $phone,
            $message
        );
        
        file_put_contents(LOG_DIR . 'sms_log.txt', $logEntry, FILE_APPEND);
        return ['success' => true, 'message' => 'Logged (development mode)'];
    }
    
    private function formatPhoneNumber($phone) {
        // Remove any non-numeric characters
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // If it starts with 0, replace with +260
        if (substr($phone, 0, 1) === '0' && strlen($phone) === 10) {
            $phone = '+260' . substr($phone, 1);
        }
        
        // If it doesn't have +, add it
        if (substr($phone, 0, 1) !== '+') {
            // Assume it's a local number, add +260
            if (strlen($phone) === 9) {
                $phone = '+260' . $phone;
            }
        }
        
        return $phone;
    }
    
    public function sendBulk($phoneNumbers, $message) {
        $results = [];
        foreach ($phoneNumbers as $phone) {
            $results[] = $this->send($phone, $message);
        }
        return $results;
    }
}