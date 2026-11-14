<?php
// config/settings.php
// System settings management - Load, cache, and manage settings

// Include database connection
require_once __DIR__ . '/database.php';

/**
 * Settings Manager Class
 */
class SettingsManager {
    private static $instance = null;
    private $settings = [];
    private $loaded = false;
    private $cache_file = null;
    
    /**
     * Private constructor (Singleton pattern)
     */
    private function __construct() {
        $this->cache_file = __DIR__ . '/../cache/settings_cache.php';
        $this->loadSettings();
    }
    
    /**
     * Get singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Load settings from database or cache
     */
    private function loadSettings() {
        global $pdo;
        
        // Try to load from cache first
        if ($this->loadFromCache()) {
            $this->loaded = true;
            return;
        }
        
        // Load from database
        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value, setting_group FROM settings");
            while ($row = $stmt->fetch()) {
                $this->settings[$row['setting_key']] = [
                    'value' => $row['setting_value'],
                    'group' => $row['setting_group'] ?? 'general'
                ];
            }
            $this->loaded = true;
            
            // Save to cache
            $this->saveToCache();
            
        } catch (PDOException $e) {
            // Settings table might not exist yet - use defaults
            $this->loadDefaults();
        }
    }
    
    /**
     * Load settings from cache file
     */
    private function loadFromCache() {
        if (file_exists($this->cache_file)) {
            $data = include $this->cache_file;
            if (is_array($data) && isset($data['settings']) && isset($data['timestamp'])) {
                // Check if cache is still valid (24 hours)
                if (time() - $data['timestamp'] < 86400) {
                    $this->settings = $data['settings'];
                    return true;
                }
            }
        }
        return false;
    }
    
    /**
     * Save settings to cache
     */
    private function saveToCache() {
        // Create cache directory if it doesn't exist
        $cache_dir = dirname($this->cache_file);
        if (!is_dir($cache_dir)) {
            mkdir($cache_dir, 0777, true);
        }
        
        $data = [
            'settings' => $this->settings,
            'timestamp' => time()
        ];
        
        file_put_contents(
            $this->cache_file,
            '<?php return ' . var_export($data, true) . ';'
        );
    }
    
    /**
     * Load default settings
     */
    private function loadDefaults() {
        $this->settings = [
            'site_name' => ['value' => 'MSWNH Records Filing System', 'group' => 'general'],
            'site_logo' => ['value' => 'assets/images/logo.png', 'group' => 'general'],
            'retention_period' => ['value' => '60', 'group' => 'archiving'],
            'file_number_prefix' => ['value' => 'MSWNH-', 'group' => 'files'],
            'timezone' => ['value' => 'Africa/Kampala', 'group' => 'general'],
            'backup_path' => ['value' => '../backups/sql/', 'group' => 'backup'],
            'backup_frequency' => ['value' => 'daily', 'group' => 'backup'],
            'max_login_attempts' => ['value' => '5', 'group' => 'security'],
            'session_timeout' => ['value' => '30', 'group' => 'security'],
            'date_format' => ['value' => 'Y-m-d', 'group' => 'general'],
            'notification_enabled' => ['value' => '1', 'group' => 'notifications']
        ];
    }
    
    /**
     * Get a setting value
     */
    public function get($key, $default = null) {
        return isset($this->settings[$key]) ? $this->settings[$key]['value'] : $default;
    }
    
    /**
     * Get all settings
     */
    public function getAll() {
        $result = [];
        foreach ($this->settings as $key => $data) {
            $result[$key] = $data['value'];
        }
        return $result;
    }
    
    /**
     * Get settings by group
     */
    public function getByGroup($group) {
        $result = [];
        foreach ($this->settings as $key => $data) {
            if ($data['group'] === $group) {
                $result[$key] = $data['value'];
            }
        }
        return $result;
    }
    
    /**
     * Update a setting
     */
    public function set($key, $value, $group = null) {
        global $pdo;
        
        try {
            if ($group !== null) {
                $stmt = $pdo->prepare("
                    UPDATE settings 
                    SET setting_value = ?, setting_group = ?, updated_at = NOW()
                    WHERE setting_key = ?
                ");
                $stmt->execute([$value, $group, $key]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE settings 
                    SET setting_value = ?, updated_at = NOW()
                    WHERE setting_key = ?
                ");
                $stmt->execute([$value, $key]);
            }
            
            // Update cache
            $this->settings[$key] = [
                'value' => $value,
                'group' => $group ?? ($this->settings[$key]['group'] ?? 'general')
            ];
            $this->saveToCache();
            
            return true;
            
        } catch (PDOException $e) {
            error_log("Failed to update setting '$key': " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get setting as boolean
     */
    public function getBoolean($key, $default = false) {
        $value = $this->get($key, $default);
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
    
    /**
     * Get setting as integer
     */
    public function getInt($key, $default = 0) {
        return (int)$this->get($key, $default);
    }
    
    /**
     * Get setting as float
     */
    public function getFloat($key, $default = 0.0) {
        return (float)$this->get($key, $default);
    }
    
    /**
     * Check if setting exists
     */
    public function has($key) {
        return isset($this->settings[$key]);
    }
    
    /**
     * Reload settings from database
     */
    public function reload() {
        $this->settings = [];
        $this->loaded = false;
        $this->loadSettings();
    }
    
    /**
     * Clear settings cache
     */
    public function clearCache() {
        if (file_exists($this->cache_file)) {
            unlink($this->cache_file);
        }
        $this->reload();
    }
}

// Initialize settings manager
$settings = SettingsManager::getInstance();

// Helper function to get a setting value
function getSetting($key, $default = null) {
    global $settings;
    return $settings->get($key, $default);
}

// Helper function to update a setting
function setSetting($key, $value, $group = null) {
    global $settings;
    return $settings->set($key, $value, $group);
}

// Helper function to get all settings
function getAllSettings() {
    global $settings;
    return $settings->getAll();
}

// Helper function to get settings by group
function getSettingsByGroup($group) {
    global $settings;
    return $settings->getByGroup($group);
}

// Load and define constants for frequently used settings
define('SITE_NAME', getSetting('site_name', 'MSWNH Records System'));
define('RETENTION_PERIOD', getSetting('retention_period', 60));
define('FILE_PREFIX', getSetting('file_number_prefix', 'MSWNH-'));
define('TIMEZONE', getSetting('timezone', 'Africa/Kampala'));
define('BACKUP_PATH', getSetting('backup_path', '../backups/sql/'));
define('MAX_LOGIN_ATTEMPTS', getSetting('max_login_attempts', 5));
define('SESSION_TIMEOUT', getSetting('session_timeout', 30));
define('DATE_FORMAT', getSetting('date_format', 'Y-m-d'));
define('NOTIFICATION_ENABLED', getSetting('notification_enabled', 1));

// Set timezone
date_default_timezone_set(TIMEZONE);

// Return settings instance
return $settings;
?>