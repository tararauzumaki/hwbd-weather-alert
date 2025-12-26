<?php
/**
 * Elementor Weather Widget
 * 
 * @package HWBD_Weather_Alert
 * @author Tanvir Rana Rabbi
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * HWBD Weather Widget Class
 */
class HWBD_Weather_Widget extends \Elementor\Widget_Base {
    
    /**
     * Get widget name
     */
    public function get_name() {
        return 'hwbd_weather_alert';
    }
    
    /**
     * Get widget title
     */
    public function get_title() {
        return esc_html__('HWBD Weather Alert', 'hwbd-weather');
    }
    
    /**
     * Get widget icon
     */
    public function get_icon() {
        return 'eicon-weather';
    }
    
    /**
     * Get widget categories
     */
    public function get_categories() {
        return ['general'];
    }
    
    /**
     * Get widget keywords
     */
    public function get_keywords() {
        return ['weather', 'temperature', 'hamster', 'alert', 'hwbd'];
    }
    
    /**
     * Register widget controls
     */
    protected function register_controls() {
        
        // Content Section
        $this->start_controls_section(
            'content_section',
            [
                'label' => esc_html__('Weather Settings', 'hwbd-weather'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );
        
        $this->add_control(
            'default_district',
            [
                'label' => esc_html__('Default District', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'Dhaka',
                'options' => [
                    'Dhaka' => esc_html__('Dhaka', 'hwbd-weather'),
                    'Chittagong' => esc_html__('Chittagong', 'hwbd-weather'),
                    'Sylhet' => esc_html__('Sylhet', 'hwbd-weather'),
                    'Khulna' => esc_html__('Khulna', 'hwbd-weather'),
                    'Rajshahi' => esc_html__('Rajshahi', 'hwbd-weather'),
                    'Barishal' => esc_html__('Barishal', 'hwbd-weather'),
                    'Rangpur' => esc_html__('Rangpur', 'hwbd-weather'),
                    'Mymensingh' => esc_html__('Mymensingh', 'hwbd-weather'),
                ],
                'description' => esc_html__('Select the division to monitor', 'hwbd-weather'),
            ]
        );
        
        $this->end_controls_section();
        
        // Style Section
        $this->start_controls_section(
            'style_section',
            [
                'label' => esc_html__('Style', 'hwbd-weather'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );
        
        $this->add_control(
            'heading_colors',
            [
                'label' => esc_html__('Text Colors', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        
        $this->add_control(
            'district_color',
            [
                'label' => esc_html__('District Name Color', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1a1a1a',
                'selectors' => [
                    '{{WRAPPER}} .hwbd-district' => 'color: {{VALUE}}',
                ],
            ]
        );
        
        $this->add_control(
            'temperature_color',
            [
                'label' => esc_html__('Temperature Color', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1a1a1a',
                'selectors' => [
                    '{{WRAPPER}} .hwbd-feels-like .hwbd-value' => 'color: {{VALUE}}',
                    '{{WRAPPER}} .hwbd-actual-temp .hwbd-value' => 'color: {{VALUE}}',
                ],
            ]
        );
        
        $this->add_control(
            'label_color',
            [
                'label' => esc_html__('Label Color', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#666666',
                'selectors' => [
                    '{{WRAPPER}} .hwbd-feels-like .hwbd-label' => 'color: {{VALUE}}',
                    '{{WRAPPER}} .hwbd-actual-temp .hwbd-label' => 'color: {{VALUE}}',
                ],
            ]
        );
        
        $this->add_control(
            'details_color',
            [
                'label' => esc_html__('Weather Details Color', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4a4a4a',
                'selectors' => [
                    '{{WRAPPER}} .hwbd-detail-item .hwbd-text' => 'color: {{VALUE}}',
                ],
            ]
        );
        
        $this->add_control(
            'alert_text_color',
            [
                'label' => esc_html__('Alert Message Color', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '',
                'selectors' => [
                    '{{WRAPPER}} .hwbd-alert-message' => 'color: {{VALUE}} !important',
                ],
            ]
        );
        
        $this->add_control(
            'selector_color',
            [
                'label' => esc_html__('Division Selector Color', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1a1a1a',
                'selectors' => [
                    '{{WRAPPER}} .hwbd-district-select' => 'color: {{VALUE}}',
                ],
            ]
        );
        
        $this->add_control(
            'heading_background',
            [
                'label' => esc_html__('Background', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        
        $this->add_control(
            'background_color',
            [
                'label' => esc_html__('Background Color', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => 'transparent',
                'selectors' => [
                    '{{WRAPPER}} .hwbd-weather-container' => 'background-color: {{VALUE}}',
                ],
            ]
        );
        
        $this->add_control(
            'heading_spacing',
            [
                'label' => esc_html__('Spacing', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );
        
        $this->add_responsive_control(
            'padding',
            [
                'label' => esc_html__('Padding', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default' => [
                    'top' => '20',
                    'right' => '30',
                    'bottom' => '20',
                    'left' => '30',
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .hwbd-weather-container' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );
        
        $this->add_control(
            'border_radius',
            [
                'label' => esc_html__('Border Radius', 'hwbd-weather'),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 12,
                ],
                'selectors' => [
                    '{{WRAPPER}} .hwbd-weather-container' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );
        
        $this->end_controls_section();
    }
    
    /**
     * Render widget output on the frontend
     */
    protected function render() {
        $settings = $this->get_settings_for_display();
        $district = sanitize_text_field($settings['default_district']);
        
        $districts = [
            'Dhaka' => __('Dhaka', 'hwbd-weather'),
            'Chittagong' => __('Chittagong', 'hwbd-weather'),
            'Sylhet' => __('Sylhet', 'hwbd-weather'),
            'Khulna' => __('Khulna', 'hwbd-weather'),
            'Rajshahi' => __('Rajshahi', 'hwbd-weather'),
            'Barishal' => __('Barishal', 'hwbd-weather'),
            'Rangpur' => __('Rangpur', 'hwbd-weather'),
            'Mymensingh' => __('Mymensingh', 'hwbd-weather'),
        ];
        ?>
        <div class="hwbd-weather-wrapper">
            <div 
                id="hwbd-weather-app" 
                class="hwbd-weather-container"
                data-district="<?php echo esc_attr($district); ?>"
                role="region"
                aria-label="<?php esc_attr_e('Weather Alert', 'hwbd-weather'); ?>"
            >
                <div class="hwbd-weather-loading">
                    <div class="hwbd-division-selector">
                        <span class="hwbd-location-icon">📍</span>
                        <select id="hwbd-district-select" class="hwbd-district-select" aria-label="<?php esc_attr_e('Choose Division', 'hwbd-weather'); ?>">
                            <?php foreach ($districts as $key => $label) : ?>
                                <option value="<?php echo esc_attr($key); ?>" <?php selected($district, $key); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <span class="hwbd-spinner"></span>
                    <span><?php esc_html_e('Loading weather data...', 'hwbd-weather'); ?></span>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render widget as plain content (for editor preview)
     */
    protected function content_template() {
        ?>
        <#
        var district = settings.default_district || 'Dhaka';
        var districts = {
            'Dhaka': '<?php esc_html_e('Dhaka', 'hwbd-weather'); ?>',
            'Chittagong': '<?php esc_html_e('Chittagong', 'hwbd-weather'); ?>',
            'Sylhet': '<?php esc_html_e('Sylhet', 'hwbd-weather'); ?>',
            'Khulna': '<?php esc_html_e('Khulna', 'hwbd-weather'); ?>',
            'Rajshahi': '<?php esc_html_e('Rajshahi', 'hwbd-weather'); ?>',
            'Barishal': '<?php esc_html_e('Barishal', 'hwbd-weather'); ?>',
            'Rangpur': '<?php esc_html_e('Rangpur', 'hwbd-weather'); ?>',
            'Mymensingh': '<?php esc_html_e('Mymensingh', 'hwbd-weather'); ?>'
        };
        #>
        <div class="hwbd-weather-wrapper">
            <div 
                id="hwbd-weather-app" 
                class="hwbd-weather-container"
                data-district="{{{ district }}}"
                role="region"
            >
                <div class="hwbd-weather-loading">
                    <div class="hwbd-division-selector">
                        <span class="hwbd-location-icon">📍</span>
                        <select id="hwbd-district-select" class="hwbd-district-select">
                            <# _.each(districts, function(label, key) { #>
                                <option value="{{{ key }}}" <# if (district === key) { #>selected<# } #>>
                                    {{{ label }}}
                                </option>
                            <# }); #>
                        </select>
                    </div>
                    <span class="hwbd-spinner"></span>
                    <span><?php esc_html_e('Loading weather data...', 'hwbd-weather'); ?></span>
                </div>
            </div>
        </div>
        <?php
    }
}
