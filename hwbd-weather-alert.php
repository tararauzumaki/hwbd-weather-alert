<?php
/**
 * Plugin Name: HWBD Weather Alert
 * Plugin URI: https://hwbd.org
 * Description: Real-time weather monitoring for hamster safety with "Feels Like" temperature alerts. Prevents heatstroke and hibernation risks.
 * Version: 1.0.0
 * Author: Tanvir Rana Rabbi
 * Author URI: https://hwbd.org
 * Text Domain: hwbd-weather
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('HWBD_WEATHER_VERSION', '1.0.0');
define('HWBD_WEATHER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HWBD_WEATHER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('HWBD_WEATHER_PLUGIN_FILE', __FILE__);

/**
 * Main Plugin Class
 */
class HWBD_Weather_Alert {
    
    /**
     * Singleton instance
     */
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('elementor/widgets/register', [$this, 'register_elementor_widgets']);
        
        // Include REST API handler
        require_once HWBD_WEATHER_PLUGIN_DIR . 'includes/api-handler.php';
    }
    
    /**
     * Load plugin text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain('hwbd-weather', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Register settings page in WordPress admin
     */
    public function register_settings_page() {
        add_options_page(
            __('HWBD Weather Settings', 'hwbd-weather'),
            __('HWBD Weather', 'hwbd-weather'),
            'manage_options',
            'hwbd-weather-settings',
            [$this, 'render_settings_page']
        );
    }
    
    /**
     * Register plugin settings using Settings API
     */
    public function register_settings() {
        // Register settings
        register_setting('hwbd_weather_settings', 'hwbd_owm_api_key', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ]);
        
        register_setting('hwbd_weather_settings', 'hwbd_msg_hot', [
            'type' => 'string',
            'sanitize_callback' => 'wp_kses_post',
            'default' => '⚠️ Heatstroke Risk! Humidity is high. Provide ice bottles & tiles immediately.'
        ]);
        
        register_setting('hwbd_weather_settings', 'hwbd_msg_cold', [
            'type' => 'string',
            'sanitize_callback' => 'wp_kses_post',
            'default' => '⚠️ Hibernation Risk! Check room temp & add extra bedding.'
        ]);
        
        register_setting('hwbd_weather_settings', 'hwbd_msg_safe', [
            'type' => 'string',
            'sanitize_callback' => 'wp_kses_post',
            'default' => '✅ Safe Range. Your hamster is comfortable.'
        ]);
        
        // Add settings section
        add_settings_section(
            'hwbd_weather_main_section',
            __('Weather Alert Configuration', 'hwbd-weather'),
            [$this, 'render_section_description'],
            'hwbd-weather-settings'
        );
        
        // Add fields
        add_settings_field(
            'hwbd_owm_api_key',
            __('OpenWeatherMap API Key', 'hwbd-weather'),
            [$this, 'render_api_key_field'],
            'hwbd-weather-settings',
            'hwbd_weather_main_section'
        );
        
        add_settings_field(
            'hwbd_msg_hot',
            __('Hot Weather Message (>28°C)', 'hwbd-weather'),
            [$this, 'render_hot_message_field'],
            'hwbd-weather-settings',
            'hwbd_weather_main_section'
        );
        
        add_settings_field(
            'hwbd_msg_cold',
            __('Cold Weather Message (<18°C)', 'hwbd-weather'),
            [$this, 'render_cold_message_field'],
            'hwbd-weather-settings',
            'hwbd_weather_main_section'
        );
        
        add_settings_field(
            'hwbd_msg_safe',
            __('Safe Range Message (18-28°C)', 'hwbd-weather'),
            [$this, 'render_safe_message_field'],
            'hwbd-weather-settings',
            'hwbd_weather_main_section'
        );
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <p><?php esc_html_e('Configure weather monitoring for hamster safety. Get your free API key from', 'hwbd-weather'); ?> <a href="https://openweathermap.org/api" target="_blank">OpenWeatherMap.org</a></p>
            
            <?php settings_errors('hwbd_weather_settings'); ?>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('hwbd_weather_settings');
                do_settings_sections('hwbd-weather-settings');
                submit_button(__('Save Settings', 'hwbd-weather'));
                ?>
            </form>
            
            <hr>
            <h2><?php esc_html_e('Temperature Thresholds', 'hwbd-weather'); ?></h2>
            <ul>
                <li><strong><?php esc_html_e('Hot:', 'hwbd-weather'); ?></strong> <?php esc_html_e('Feels Like > 28°C (Heatstroke risk)', 'hwbd-weather'); ?></li>
                <li><strong><?php esc_html_e('Safe:', 'hwbd-weather'); ?></strong> <?php esc_html_e('Feels Like 18-28°C (Comfortable)', 'hwbd-weather'); ?></li>
                <li><strong><?php esc_html_e('Cold:', 'hwbd-weather'); ?></strong> <?php esc_html_e('Feels Like < 18°C (Hibernation risk)', 'hwbd-weather'); ?></li>
            </ul>
        </div>
        <?php
    }
    
    /**
     * Render section description
     */
    public function render_section_description() {
        echo '<p>' . esc_html__('Weather data is cached for 1 hour to optimize API usage (1,000 calls/day limit).', 'hwbd-weather') . '</p>';
    }
    
    /**
     * Render API key field
     */
    public function render_api_key_field() {
        $value = get_option('hwbd_owm_api_key', '');
        ?>
        <input 
            type="password" 
            name="hwbd_owm_api_key" 
            value="<?php echo esc_attr($value); ?>" 
            class="regular-text"
            placeholder="<?php esc_attr_e('Enter your API key', 'hwbd-weather'); ?>"
        >
        <p class="description">
            <?php esc_html_e('Required for fetching weather data. Never exposed to frontend.', 'hwbd-weather'); ?>
        </p>
        <?php
    }
    
    /**
     * Render hot message field
     */
    public function render_hot_message_field() {
        $value = get_option('hwbd_msg_hot', '⚠️ Heatstroke Risk! Humidity is high. Provide ice bottles & tiles immediately.');
        ?>
        <textarea 
            name="hwbd_msg_hot" 
            rows="3" 
            class="large-text"
        ><?php echo esc_textarea($value); ?></textarea>
        <p class="description">
            <?php esc_html_e('Displayed when feels like temperature exceeds 28°C', 'hwbd-weather'); ?>
        </p>
        <?php
    }
    
    /**
     * Render cold message field
     */
    public function render_cold_message_field() {
        $value = get_option('hwbd_msg_cold', '⚠️ Hibernation Risk! Check room temp & add extra bedding.');
        ?>
        <textarea 
            name="hwbd_msg_cold" 
            rows="3" 
            class="large-text"
        ><?php echo esc_textarea($value); ?></textarea>
        <p class="description">
            <?php esc_html_e('Displayed when feels like temperature drops below 18°C', 'hwbd-weather'); ?>
        </p>
        <?php
    }
    
    /**
     * Render safe message field
     */
    public function render_safe_message_field() {
        $value = get_option('hwbd_msg_safe', '✅ Safe Range. Your hamster is comfortable.');
        ?>
        <textarea 
            name="hwbd_msg_safe" 
            rows="3" 
            class="large-text"
        ><?php echo esc_textarea($value); ?></textarea>
        <p class="description">
            <?php esc_html_e('Displayed when temperature is in the safe range (18-28°C)', 'hwbd-weather'); ?>
        </p>
        <?php
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_assets() {
        // Enqueue CSS
        wp_enqueue_style(
            'hwbd-weather-style',
            HWBD_WEATHER_PLUGIN_URL . 'assets/css/style.css',
            [],
            HWBD_WEATHER_VERSION
        );
        
        // Enqueue JS
        wp_enqueue_script(
            'hwbd-weather-script',
            HWBD_WEATHER_PLUGIN_URL . 'assets/js/script.js',
            ['jquery'],
            HWBD_WEATHER_VERSION,
            true
        );
        
        // Localize script with data bridge
        wp_localize_script('hwbd-weather-script', 'hwbdWeather', [
            'restUrl' => esc_url_raw(rest_url('hwbd/v1/weather')),
            'nonce' => wp_create_nonce('wp_rest'),
            'messages' => [
                'hot' => wp_kses_post(get_option('hwbd_msg_hot', '⚠️ Heatstroke Risk! Humidity is high. Provide ice bottles & tiles immediately.')),
                'cold' => wp_kses_post(get_option('hwbd_msg_cold', '⚠️ Hibernation Risk! Check room temp & add extra bedding.')),
                'safe' => wp_kses_post(get_option('hwbd_msg_safe', '✅ Safe Range. Your hamster is comfortable.'))
            ],
            'loading' => esc_html__('Loading weather data...', 'hwbd-weather'),
            'error' => esc_html__('Unable to load weather data. Please try again later.', 'hwbd-weather')
        ]);
    }
    
    /**
     * Register Elementor widgets
     */
    public function register_elementor_widgets($widgets_manager) {
        require_once HWBD_WEATHER_PLUGIN_DIR . 'widgets/weather-widget.php';
        $widgets_manager->register(new \HWBD_Weather_Widget());
    }
}

// Initialize plugin
HWBD_Weather_Alert::get_instance();
