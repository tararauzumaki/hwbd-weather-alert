/**
 * HWBD Weather Alert - Frontend Logic
 * 
 * @package HWBD_Weather_Alert
 * @author Tanvir Rana Rabbi
 */

(function($) {
    'use strict';
    
    /**
     * Temperature thresholds for hamster safety
     */
    const THRESHOLDS = {
        HOT: 28,  // Heatstroke risk above this
        COLD: 18  // Hibernation risk below this
    };
    
    /**
     * Weather App Class
     */
    class HWBDWeatherApp {
        constructor(container) {
            this.container = $(container);
            this.selector = this.container.find('.hwbd-district-select');
            this.district = this.container.data('district') || 'Dhaka';
            this.init();
        }
        
        /**
         * Initialize the app
         */
        init() {
            this.bindEvents();
            this.fetchWeatherData();
        }
        
        /**
         * Bind event listeners
         */
        bindEvents() {
            // Use event delegation to handle dynamically updated selectors
            this.container.off('change.hwbdWeather').on('change.hwbdWeather', '.hwbd-district-select', (e) => {
                this.district = $(e.target).val();
                this.container.data('district', this.district);
                this.fetchWeatherData();
            });
        }
        
        /**
         * Fetch weather data from local REST API
         */
        fetchWeatherData() {
            const url = `${hwbdWeather.restUrl}?district=${encodeURIComponent(this.district)}`;
            
            $.ajax({
                url: url,
                method: 'GET',
                beforeSend: (xhr) => {
                    xhr.setRequestHeader('X-WP-Nonce', hwbdWeather.nonce);
                },
                success: (response) => {
                    if (response.success && response.data) {
                        this.displayWeatherData(response.data);
                    } else {
                        this.displayError();
                    }
                },
                error: (xhr) => {
                    console.error('HWBD Weather: API Error', xhr);
                    this.displayError();
                }
            });
        }
        
        /**
         * Display weather data
         */
        displayWeatherData(data) {
            const feelsLike = parseFloat(data.feels_like);
            const temp = parseFloat(data.temp);
            const humidity = parseInt(data.humidity);
            const description = data.description || '';
            
            // Determine status
            let status, message, statusClass;
            
            if (feelsLike > THRESHOLDS.HOT) {
                status = 'Hot';
                statusClass = 'hwbd-hot';
                message = hwbdWeather.messages.hot;
            } else if (feelsLike < THRESHOLDS.COLD) {
                status = 'Cold';
                statusClass = 'hwbd-cold';
                message = hwbdWeather.messages.cold;
            } else {
                status = 'Safe';
                statusClass = 'hwbd-safe';
                message = hwbdWeather.messages.safe;
            }
            
            // Build selector HTML with correct selection
            const currentDistrict = data.district;
            const districts = {
                'Dhaka': 'Dhaka',
                'Chittagong': 'Chittagong',
                'Sylhet': 'Sylhet',
                'Khulna': 'Khulna',
                'Rajshahi': 'Rajshahi',
                'Barishal': 'Barishal',
                'Rangpur': 'Rangpur',
                'Mymensingh': 'Mymensingh'
            };
            
            let selectorOptions = '';
            for (const [key, label] of Object.entries(districts)) {
                const selected = key === currentDistrict ? ' selected' : '';
                selectorOptions += `<option value="${this.escapeHtml(key)}"${selected}>${this.escapeHtml(label)}</option>`;
            }
            
            // Build HTML
            const html = `
                <div class="hwbd-weather-content ${statusClass}">
                    <div class="hwbd-weather-header">
                        <div class="hwbd-header-title">
                            <h3 class="hwbd-district">${this.escapeHtml(data.district)}</h3>
                            <div class="hwbd-division-selector">
                                <span class="hwbd-location-icon">📍</span>
                                <select id="hwbd-district-select" class="hwbd-district-select" aria-label="Choose Division">
                                    ${selectorOptions}
                                </select>
                            </div>
                        </div>
                        <span class="hwbd-status-badge hwbd-status-${status.toLowerCase()}">${this.escapeHtml(status)}</span>
                    </div>
                    
                    <div class="hwbd-weather-body">
                        <div class="hwbd-temp-display">
                            <div class="hwbd-feels-like">
                                <span class="hwbd-label">Feels Like</span>
                                <span class="hwbd-value">${feelsLike.toFixed(1)}°C</span>
                            </div>
                            <div class="hwbd-actual-temp">
                                <span class="hwbd-label">Actual</span>
                                <span class="hwbd-value">${temp.toFixed(1)}°C</span>
                            </div>
                        </div>
                        
                        <div class="hwbd-weather-details">
                            <div class="hwbd-detail-item">
                                <span class="hwbd-icon">💧</span>
                                <span class="hwbd-text">Humidity: ${humidity}%</span>
                            </div>
                            <div class="hwbd-detail-item">
                                <span class="hwbd-icon">🌤️</span>
                                <span class="hwbd-text">${this.escapeHtml(this.capitalizeFirst(description))}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="hwbd-alert-message">
                        ${message}
                    </div>
                </div>
            `;
            
            // Update container
            this.container
                .removeClass('hwbd-hot hwbd-cold hwbd-safe')
                .addClass(statusClass)
                .html(html)
                .attr('aria-live', 'polite');
                
            // Update data attribute to match current district
            this.container.data('district', currentDistrict);
        }
        
        /**
         * Display error message
         */
        displayError() {
            // Preserve selector with current district
            const currentDistrict = this.district;
            const districts = {
                'Dhaka': 'Dhaka',
                'Chittagong': 'Chittagong',
                'Sylhet': 'Sylhet',
                'Khulna': 'Khulna',
                'Rajshahi': 'Rajshahi',
                'Barishal': 'Barishal',
                'Rangpur': 'Rangpur',
                'Mymensingh': 'Mymensingh'
            };
            
            let selectorOptions = '';
            for (const [key, label] of Object.entries(districts)) {
                const selected = key === currentDistrict ? ' selected' : '';
                selectorOptions += `<option value="${this.escapeHtml(key)}"${selected}>${this.escapeHtml(label)}</option>`;
            }
            
            const html = `
                <div class="hwbd-weather-error">
                    <div class="hwbd-division-selector" style="margin-bottom: 12px;">
                        <span class="hwbd-location-icon">📍</span>
                        <select id="hwbd-district-select" class="hwbd-district-select" aria-label="Choose Division">
                            ${selectorOptions}
                        </select>
                    </div>
                    <span class="hwbd-error-icon">⚠️</span>
                    <p>${hwbdWeather.error}</p>
                </div>
            `;
            
            this.container
                .removeClass('hwbd-hot hwbd-cold hwbd-safe')
                .html(html)
                .attr('aria-live', 'assertive');
        }
        
        /**
         * Escape HTML to prevent XSS
         */
        escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, (m) => map[m]);
        }
        
        /**
         * Capitalize first letter
         */
        capitalizeFirst(text) {
            if (!text) return '';
            return text.charAt(0).toUpperCase() + text.slice(1);
        }
    }
    
    /**
     * Initialize on DOM ready
     */
    $(document).ready(function() {
        // Initialize all weather widgets
        $('#hwbd-weather-app').each(function() {
            new HWBDWeatherApp(this);
        });
        
        // Re-initialize on Elementor preview load
        if (typeof elementorFrontend !== 'undefined') {
            elementorFrontend.hooks.addAction('frontend/element_ready/hwbd_weather_alert.default', function($scope) {
                const $container = $scope.find('#hwbd-weather-app');
                if ($container.length) {
                    new HWBDWeatherApp($container[0]);
                }
            });
        }
    });
    
})(jQuery);
