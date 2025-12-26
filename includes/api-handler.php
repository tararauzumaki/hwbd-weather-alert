<?php
/**
 * REST API Handler for HWBD Weather Alert
 * Handles OpenWeatherMap API calls with transient caching
 * 
 * @package HWBD_Weather_Alert
 * @author Tanvir Rana Rabbi
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST API Handler Class
 */
class HWBD_Weather_API_Handler {
    
    /**
     * API endpoint namespace
     */
    const NAMESPACE = 'hwbd/v1';
    
    /**
     * API endpoint route
     */
    const ROUTE = '/weather';
    
    /**
     * OpenWeatherMap API base URL
     */
    const OWM_API_URL = 'https://api.openweathermap.org/data/2.5/weather';
    
    /**
     * Transient expiration time (1 hour in seconds)
     */
    const CACHE_DURATION = 3600;
    
    /**
     * District coordinates (Major Divisions of Bangladesh)
     */
    private static $districts = [
        'Dhaka' => ['lat' => 23.8103, 'lon' => 90.4125],
        'Chittagong' => ['lat' => 22.3569, 'lon' => 91.7832],
        'Sylhet' => ['lat' => 24.8949, 'lon' => 91.8687],
        'Khulna' => ['lat' => 22.8456, 'lon' => 89.5403],
        'Rajshahi' => ['lat' => 24.3745, 'lon' => 88.6042],
        'Barishal' => ['lat' => 22.7010, 'lon' => 90.3535],
        'Rangpur' => ['lat' => 25.7439, 'lon' => 89.2752],
        'Mymensingh' => ['lat' => 24.75, 'lon' => 90.4]
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        register_rest_route(self::NAMESPACE, self::ROUTE, [
            'methods' => 'GET',
            'callback' => [$this, 'get_weather_data'],
            'permission_callback' => '__return_true',
            'args' => [
                'district' => [
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => [$this, 'validate_district']
                ]
            ]
        ]);
    }
    
    /**
     * Validate district parameter
     */
    public function validate_district($param, $request, $key) {
        return array_key_exists($param, self::$districts);
    }
    
    /**
     * Get weather data (cached or fresh)
     */
    public function get_weather_data($request) {
        $district = $request->get_param('district');
        
        // Validate district
        if (!array_key_exists($district, self::$districts)) {
            return new WP_Error(
                'invalid_district',
                __('Invalid district name', 'hwbd-weather'),
                ['status' => 400]
            );
        }
        
        // Check transient cache
        $transient_key = $this->get_transient_key($district);
        $cached_data = get_transient($transient_key);
        
        if ($cached_data !== false) {
            return rest_ensure_response([
                'success' => true,
                'cached' => true,
                'data' => $cached_data
            ]);
        }
        
        // Fetch fresh data from OpenWeatherMap
        $weather_data = $this->fetch_from_owm($district);
        
        if (is_wp_error($weather_data)) {
            return $weather_data;
        }
        
        // Cache the data
        set_transient($transient_key, $weather_data, self::CACHE_DURATION);
        
        return rest_ensure_response([
            'success' => true,
            'cached' => false,
            'data' => $weather_data
        ]);
    }
    
    /**
     * Fetch weather data from OpenWeatherMap API
     */
    private function fetch_from_owm($district) {
        // Get API key from settings
        $api_key = get_option('hwbd_owm_api_key', '');
        
        if (empty($api_key)) {
            return new WP_Error(
                'missing_api_key',
                __('OpenWeatherMap API key is not configured. Please configure it in Settings > HWBD Weather.', 'hwbd-weather'),
                ['status' => 500]
            );
        }
        
        // Get coordinates
        $coords = self::$districts[$district];
        
        // Build API URL
        $api_url = add_query_arg([
            'lat' => $coords['lat'],
            'lon' => $coords['lon'],
            'appid' => $api_key,
            'units' => 'metric' // Celsius
        ], self::OWM_API_URL);
        
        // Make API request
        $response = wp_remote_get($api_url, [
            'timeout' => 15,
            'sslverify' => true
        ]);
        
        // Check for errors
        if (is_wp_error($response)) {
            return new WP_Error(
                'api_request_failed',
                sprintf(
                    __('Failed to fetch weather data: %s', 'hwbd-weather'),
                    $response->get_error_message()
                ),
                ['status' => 500]
            );
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        if ($status_code !== 200) {
            return new WP_Error(
                'api_error',
                sprintf(
                    __('OpenWeatherMap API returned error (Code: %d)', 'hwbd-weather'),
                    $status_code
                ),
                ['status' => $status_code]
            );
        }
        
        // Parse response
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error(
                'json_parse_error',
                __('Failed to parse weather data', 'hwbd-weather'),
                ['status' => 500]
            );
        }
        
        // Extract required data
        $feels_like = isset($data['main']['feels_like']) ? floatval($data['main']['feels_like']) : null;
        $temp = isset($data['main']['temp']) ? floatval($data['main']['temp']) : null;
        $humidity = isset($data['main']['humidity']) ? intval($data['main']['humidity']) : null;
        $description = isset($data['weather'][0]['description']) ? sanitize_text_field($data['weather'][0]['description']) : '';
        
        if ($feels_like === null) {
            return new WP_Error(
                'invalid_data',
                __('Invalid weather data received', 'hwbd-weather'),
                ['status' => 500]
            );
        }
        
        // Prepare clean response
        return [
            'district' => $district,
            'feels_like' => round($feels_like, 1),
            'temp' => round($temp, 1),
            'humidity' => $humidity,
            'description' => $description,
            'timestamp' => current_time('mysql')
        ];
    }
    
    /**
     * Generate transient key for district
     */
    private function get_transient_key($district) {
        return 'hwbd_weather_' . sanitize_key($district);
    }
}

// Initialize API handler
new HWBD_Weather_API_Handler();
