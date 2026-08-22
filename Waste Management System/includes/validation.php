<?php
// =============================================
// VALIDATION CLASS - Complete Input Validation
// =============================================

class Validator {
    private $errors = [];
    private $data = [];
    private $rules = [];

    public function __construct($data = []) {
        $this->data = $data;
    }

    /**
     * Set validation rules
     * @param array $rules [field => 'rule1|rule2|rule3']
     */
    public function setRules($rules) {
        $this->rules = $rules;
        return $this;
    }

    /**
     * Validate data against rules
     */
    public function validate() {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->getFieldValue($field);

            foreach ($rules as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }

        return empty($this->errors);
    }

    /**
     * Apply a single validation rule
     */
    private function applyRule($field, $value, $rule) {
        // Check if rule has parameters (e.g., min:6)
        $ruleParts = explode(':', $rule);
        $ruleName = $ruleParts[0];
        $ruleParam = $ruleParts[1] ?? null;

        // Skip validation if field is empty and not required
        if ($this->isEmpty($value) && $ruleName !== 'required' && $ruleName !== 'nullable') {
            return;
        }

        $method = 'validate' . ucfirst($ruleName);
        if (method_exists($this, $method)) {
            $result = $this->$method($field, $value, $ruleParam);
            if ($result !== true) {
                $this->addError($field, $result);
            }
        }
    }

    /**
     * Get field value from data
     */
    private function getFieldValue($field) {
        // Handle nested fields (e.g., user.email)
        if (strpos($field, '.') !== false) {
            $parts = explode('.', $field);
            $value = $this->data;
            foreach ($parts as $part) {
                if (isset($value[$part])) {
                    $value = $value[$part];
                } else {
                    return null;
                }
            }
            return $value;
        }

        return $this->data[$field] ?? null;
    }

    /**
     * Check if value is empty
     */
    private function isEmpty($value) {
        if ($value === null) return true;
        if (is_string($value) && trim($value) === '') return true;
        if (is_array($value) && empty($value)) return true;
        return false;
    }

    /**
     * Add error message
     */
    private function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    /**
     * Get all errors
     */
    public function getErrors() {
        return $this->errors;
    }

    /**
     * Get first error for a field
     */
    public function getFirstError($field) {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Check if a field has errors
     */
    public function hasError($field) {
        return isset($this->errors[$field]);
    }

    // =============================================
    // VALIDATION RULES
    // =============================================

    /**
     * Required field
     */
    private function validateRequired($field, $value) {
        if ($this->isEmpty($value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
        return true;
    }

    /**
     * Field can be null/empty
     */
    private function validateNullable($field, $value) {
        return true; // No validation needed
    }

    /**
     * String validation
     */
    private function validateString($field, $value) {
        if (!is_string($value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be a string';
        }
        return true;
    }

    /**
     * Numeric validation
     */
    private function validateNumeric($field, $value) {
        if (!is_numeric($value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be a number';
        }
        return true;
    }

    /**
     * Integer validation
     */
    private function validateInteger($field, $value) {
        if (!filter_var($value, FILTER_VALIDATE_INT)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be an integer';
        }
        return true;
    }

    /**
     * Float validation
     */
    private function validateFloat($field, $value) {
        if (!filter_var($value, FILTER_VALIDATE_FLOAT)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be a decimal number';
        }
        return true;
    }

    /**
     * Boolean validation
     */
    private function validateBoolean($field, $value) {
        $valid = [true, false, 0, 1, '0', '1', 'true', 'false', 'on', 'off'];
        if (!in_array($value, $valid, true)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be true or false';
        }
        return true;
    }

    /**
     * Email validation
     */
    private function validateEmail($field, $value) {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address';
        }
        return true;
    }

    /**
     * Phone number validation (Zambian format)
     */
    private function validatePhone($field, $value) {
        // Zambian phone formats: +260XXXXXXXXX, 09XXXXXXXX, 09XXXXXXXX
        $patterns = [
            '/^\+260[0-9]{9}$/',      // +260970000001
            '/^09[0-9]{8}$/',         // 0970000001
            '/^09[0-9]{8}$/'          // 0970000001 (alternative)
        ];

        $valid = false;
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value)) {
                $valid = true;
                break;
            }
        }

        if (!$valid) {
            return 'Please enter a valid Zambian phone number (e.g., +260970000001 or 0970000001)';
        }
        return true;
    }

    /**
     * Password validation
     */
    private function validatePassword($field, $value) {
        if (strlen($value) < 8) {
            return 'Password must be at least 8 characters long';
        }
        if (!preg_match('/[A-Z]/', $value)) {
            return 'Password must contain at least one uppercase letter';
        }
        if (!preg_match('/[a-z]/', $value)) {
            return 'Password must contain at least one lowercase letter';
        }
        if (!preg_match('/[0-9]/', $value)) {
            return 'Password must contain at least one number';
        }
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $value)) {
            return 'Password must contain at least one special character';
        }
        return true;
    }

    /**
     * Password confirmation
     */
    private function validateConfirmed($field, $value, $param) {
        $confirmField = $param ?? 'password_confirmation';
        $confirmValue = $this->getFieldValue($confirmField);
        
        if ($value !== $confirmValue) {
            return 'Passwords do not match';
        }
        return true;
    }

    /**
     * Minimum length
     */
    private function validateMin($field, $value, $param) {
        $min = (int) $param;
        if (strlen($value) < $min) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be at least ' . $min . ' characters';
        }
        return true;
    }

    /**
     * Maximum length
     */
    private function validateMax($field, $value, $param) {
        $max = (int) $param;
        if (strlen($value) > $max) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must not exceed ' . $max . ' characters';
        }
        return true;
    }

    /**
     * Minimum numeric value
     */
    private function validateMinNum($field, $value, $param) {
        $min = (float) $param;
        if ((float) $value < $min) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be at least ' . $min;
        }
        return true;
    }

    /**
     * Maximum numeric value
     */
    private function validateMaxNum($field, $value, $param) {
        $max = (float) $param;
        if ((float) $value > $max) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must not exceed ' . $max;
        }
        return true;
    }

    /**
     * Exactly length
     */
    private function validateSize($field, $value, $param) {
        $size = (int) $param;
        if (strlen($value) !== $size) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be exactly ' . $size . ' characters';
        }
        return true;
    }

    /**
     * In array validation
     */
    private function validateIn($field, $value, $param) {
        $allowed = explode(',', $param);
        if (!in_array($value, $allowed)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be one of: ' . implode(', ', $allowed);
        }
        return true;
    }

    /**
     * Not in array validation
     */
    private function validateNotIn($field, $value, $param) {
        $disallowed = explode(',', $param);
        if (in_array($value, $disallowed)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' contains invalid value';
        }
        return true;
    }

    /**
     * URL validation
     */
    private function validateUrl($field, $value) {
        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return 'Please enter a valid URL';
        }
        return true;
    }

    /**
     * Date validation
     */
    private function validateDate($field, $value) {
        $date = DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            return 'Please enter a valid date (YYYY-MM-DD)';
        }
        return true;
    }

    /**
     * Datetime validation
     */
    private function validateDatetime($field, $value) {
        $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);
        if (!$date || $date->format('Y-m-d H:i:s') !== $value) {
            return 'Please enter a valid date and time (YYYY-MM-DD HH:MM:SS)';
        }
        return true;
    }

    /**
     * Date after validation
     */
    private function validateAfter($field, $value, $param) {
        $compareDate = $this->getFieldValue($param);
        if (!$compareDate || strtotime($value) <= strtotime($compareDate)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be after ' . str_replace('_', ' ', $param);
        }
        return true;
    }

    /**
     * Date before validation
     */
    private function validateBefore($field, $value, $param) {
        $compareDate = $this->getFieldValue($param);
        if (!$compareDate || strtotime($value) >= strtotime($compareDate)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be before ' . str_replace('_', ' ', $param);
        }
        return true;
    }

    /**
     * Alpha only (letters only)
     */
    private function validateAlpha($field, $value) {
        if (!preg_match('/^[a-zA-Z\s]+$/', $value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must contain only letters';
        }
        return true;
    }

    /**
     * Alpha-numeric only
     */
    private function validateAlphaNum($field, $value) {
        if (!preg_match('/^[a-zA-Z0-9\s]+$/', $value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must contain only letters and numbers';
        }
        return true;
    }

    /**
     * Alpha-dash (letters, numbers, dash, underscore)
     */
    private function validateAlphaDash($field, $value) {
        if (!preg_match('/^[a-zA-Z0-9\s\-_]+$/', $value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must contain only letters, numbers, dash and underscore';
        }
        return true;
    }

    /**
     * JSON validation
     */
    private function validateJson($field, $value) {
        if (!is_string($value) || json_decode($value) === null) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be valid JSON';
        }
        return true;
    }

    /**
     * Array validation
     */
    private function validateArray($field, $value) {
        if (!is_array($value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' must be an array';
        }
        return true;
    }

    /**
     * File validation - max size in MB
     */
    private function validateFile($field, $value, $param) {
        if (!isset($value['tmp_name']) || !is_uploaded_file($value['tmp_name'])) {
            return 'Please select a file';
        }
        return true;
    }

    /**
     * File image validation
     */
    private function validateImage($field, $value) {
        if (!isset($value['tmp_name']) || !is_uploaded_file($value['tmp_name'])) {
            return 'Please select an image file';
        }
        $imageInfo = getimagesize($value['tmp_name']);
        if ($imageInfo === false) {
            return 'File must be a valid image';
        }
        return true;
    }

    /**
     * File mime type validation
     */
    private function validateMimes($field, $value, $param) {
        if (!isset($value['tmp_name']) || !is_uploaded_file($value['tmp_name'])) {
            return 'Please select a file';
        }
        
        $allowed = explode(',', $param);
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $value['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowed)) {
            return 'File type not allowed. Allowed: ' . implode(', ', $allowed);
        }
        return true;
    }

    /**
     * File max size in KB
     */
    private function validateMaxSize($field, $value, $param) {
        if (!isset($value['tmp_name']) || !is_uploaded_file($value['tmp_name'])) {
            return 'Please select a file';
        }
        
        $maxSize = (int) $param * 1024; // Convert KB to bytes
        if ($value['size'] > $maxSize) {
            return 'File size must not exceed ' . $param . ' KB';
        }
        return true;
    }

    /**
     * Unique field in database
     */
    private function validateUnique($field, $value, $param) {
        list($table, $column) = explode(',', $param);
        $db = Database::getInstance();
        $result = $db->fetch(
            "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = ?",
            [$value]
        );
        
        if ($result['count'] > 0) {
            return ucfirst(str_replace('_', ' ', $field)) . ' already exists';
        }
        return true;
    }

    /**
     * Exists in database
     */
    private function validateExists($field, $value, $param) {
        list($table, $column) = explode(',', $param);
        $db = Database::getInstance();
        $result = $db->fetch(
            "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = ?",
            [$value]
        );
        
        if ($result['count'] === 0) {
            return ucfirst(str_replace('_', ' ', $field)) . ' does not exist';
        }
        return true;
    }

    /**
     * Custom regex validation
     */
    private function validateRegex($field, $value, $param) {
        if (!preg_match($param, $value)) {
            return ucfirst(str_replace('_', ' ', $field)) . ' has invalid format';
        }
        return true;
    }

    // =============================================
    // SANITIZATION METHODS
    // =============================================

    /**
     * Sanitize a single value
     */
    public function sanitize($value, $type = 'string') {
        switch ($type) {
            case 'email':
                return filter_var($value, FILTER_SANITIZE_EMAIL);
            case 'url':
                return filter_var($value, FILTER_SANITIZE_URL);
            case 'int':
            case 'integer':
                return filter_var($value, FILTER_SANITIZE_NUMBER_INT);
            case 'float':
                return filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            case 'string':
            default:
                return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
        }
    }

    /**
     * Sanitize all data
     */
    public function sanitizeAll($data) {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeAll($value);
            } else {
                $sanitized[$key] = $this->sanitize($value);
            }
        }
        return $sanitized;
    }

    // =============================================
    // HELPER METHODS
    // =============================================

    /**
     * Get validated data
     */
    public function getValidatedData() {
        $validated = [];
        foreach ($this->rules as $field => $ruleString) {
            $value = $this->getFieldValue($field);
            if ($value !== null) {
                $validated[$field] = $value;
            }
        }
        return $validated;
    }

    /**
     * Check if validation passed
     */
    public function passes() {
        return $this->validate();
    }

    /**
     * Check if validation failed
     */
    public function fails() {
        return !$this->validate();
    }
}

// =============================================
// HELPER FUNCTIONS
// =============================================

/**
 * Quick validation function
 */
function validate($data, $rules) {
    $validator = new Validator($data);
    $validator->setRules($rules);
    return $validator;
}

/**
 * Quick validation with error response
 */
function validateOrFail($data, $rules) {
    $validator = validate($data, $rules);
    if ($validator->fails()) {
        Response::validationError($validator->getErrors());
    }
    return $validator->getValidatedData();
}

/**
 * Validate and sanitize input
 */
function validateInput($data, $rules, $sanitize = true) {
    $validator = new Validator($data);
    $validator->setRules($rules);
    
    if (!$validator->validate()) {
        return [
            'valid' => false,
            'errors' => $validator->getErrors()
        ];
    }
    
    $validated = $validator->getValidatedData();
    if ($sanitize) {
        $validated = $validator->sanitizeAll($validated);
    }
    
    return [
        'valid' => true,
        'data' => $validated
    ];
}