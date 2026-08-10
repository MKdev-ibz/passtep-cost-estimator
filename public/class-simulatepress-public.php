<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SimulatePress_Public {
    const OPTION_KEY = 'simulatepress_settings';

    private $settings;

    public function __construct() {
        $this->settings = get_option( self::OPTION_KEY, array( 'calculator_json' => $this->get_default_json() ) );

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_shortcode( 'simulatepress', array( $this, 'render_shortcode' ) );
    }

    public function enqueue_assets() {
        wp_enqueue_style( 'simulatepress-style', SIMULATEPRESS_URL . 'assets/css/simulatepress.css', array(), SIMULATEPRESS_VERSION );
        wp_enqueue_script( 'simulatepress-script', SIMULATEPRESS_URL . 'assets/js/simulatepress.js', array( 'jquery' ), SIMULATEPRESS_VERSION, true );
    }

    public function render_shortcode( $atts = array() ) {
        $config = $this->get_calculator_config_array();
        $title = isset( $config['title'] ) ? $config['title'] : __( 'Simulador de costos', 'simulatepress' );
        $description = isset( $config['description'] ) ? $config['description'] : __( 'Elige tus servicios y recibe una estimación instantánea.', 'simulatepress' );
        $styles = isset( $config['styles'] ) && is_array( $config['styles'] ) ? $config['styles'] : array();
        $style_attr = sprintf(
            'style="--sp-title-font-family:%s;--sp-title-font-size:%spx;--sp-body-font-family:%s;--sp-body-font-size:%spx;--sp-title-color:%s;--sp-body-color:%s;--sp-primary-color:%s;--sp-accent-color:%s;--sp-button-color:%s;--sp-background-color:%s;"',
            esc_attr( $styles['title_font_family'] ?? 'Arial, sans-serif' ),
            esc_attr( $styles['title_font_size'] ?? 24 ),
            esc_attr( $styles['body_font_family'] ?? 'Arial, sans-serif' ),
            esc_attr( $styles['body_font_size'] ?? 16 ),
            esc_attr( $styles['title_color'] ?? '#1a73e8' ),
            esc_attr( $styles['body_color'] ?? '#374151' ),
            esc_attr( $styles['primary_color'] ?? '#1a73e8' ),
            esc_attr( $styles['accent_color'] ?? '#ff8c00' ),
            esc_attr( $styles['button_color'] ?? '#1a73e8' ),
            esc_attr( $styles['background_color'] ?? '#ffffff' )
        );
        ob_start();
        ?>
        <div class="simulatepress-calculator" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" <?php echo $style_attr; ?>>
            <div class="simulatepress-header">
                <h2><?php echo esc_html( $title ); ?></h2>
                <p class="simulatepress-description"><?php echo esc_html( $description ); ?></p>
            </div>
            <div class="simulatepress-form"></div>
            <div class="simulatepress-step-actions"></div>
            <div class="simulatepress-total">
                <?php esc_html_e( 'Total estimado:', 'simulatepress' ); ?> <span class="simulatepress-total-value">0</span>
            </div>
            <div class="simulatepress-results"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function get_calculator_config_array() {
        $config = isset( $this->settings['calculator_json'] ) ? $this->settings['calculator_json'] : $this->get_default_json();
        $decoded = json_decode( $config, true );

        if ( ! is_array( $decoded ) ) {
            $decoded = json_decode( $this->get_default_json(), true );
        }

        if ( ! isset( $decoded['styles'] ) || ! is_array( $decoded['styles'] ) ) {
            $decoded['styles'] = array(
                'title_font_family' => 'Arial, sans-serif',
                'title_font_size'   => 24,
                'body_font_family'  => 'Arial, sans-serif',
                'body_font_size'    => 16,
                'title_color'       => '#1a73e8',
                'body_color'        => '#374151',
                'primary_color'     => '#1a73e8',
                'accent_color'      => '#ff8c00',
                'button_color'      => '#1a73e8',
                'background_color'  => '#ffffff',
            );
        }

        return $decoded;
    }

    private function get_default_json() {
        $default = array(
            'title'       => 'Simulador de costos',
            'description' => 'Elige las opciones que necesitas y obtén una estimación automática.',
            'steps'       => array(
                array(
                    'title'  => 'Tipo de proyecto',
                    'fields' => array(
                        array(
                            'id'      => 'service_type',
                            'label'   => 'Tipo de servicio',
                            'type'    => 'select',
                            'options' => array(
                                array( 'label' => 'Blog corporativo', 'price' => 380 ),
                                array( 'label' => 'Landing page', 'price' => 250 ),
                                array( 'label' => 'Tienda en línea', 'price' => 950 ),
                            ),
                        ),
                        array(
                            'id'      => 'page_count',
                            'label'   => 'Número de páginas',
                            'type'    => 'select',
                            'options' => array(
                                array( 'label' => '1-3 páginas', 'price' => 0 ),
                                array( 'label' => '4-7 páginas', 'price' => 220 ),
                                array( 'label' => '8+ páginas', 'price' => 420 ),
                            ),
                        ),
                    ),
                ),
                array(
                    'title'  => 'Extras',
                    'fields' => array(
                        array(
                            'id'    => 'seo',
                            'label' => 'Optimización SEO',
                            'type'  => 'checkbox',
                            'price' => 180,
                        ),
                        array(
                            'id'    => 'support',
                            'label' => 'Soporte mensual',
                            'type'  => 'checkbox',
                            'price' => 120,
                        ),
                    ),
                ),
            ),
        );

        return wp_json_encode( $default, JSON_PRETTY_PRINT );
    }
}
