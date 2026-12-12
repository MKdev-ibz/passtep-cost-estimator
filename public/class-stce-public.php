<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class STCE_Public {
    const OPTION_KEY = 'stce_settings';

    private $settings;

    public function __construct() {
        $this->settings = get_option( self::OPTION_KEY, array( 'calculator_json' => $this->get_default_json() ) );

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_shortcode( 'step-cost-estimator', array( $this, 'render_shortcode' ) );
    }

    /**
     * Registra los recursos y solo los encola donde hay simulador.
     *
     * En entradas y páginas con el shortcode se encolan aquí para que el CSS vaya en el <head>.
     * En otros sitios (widgets, plantillas) los encola render_shortcode() al pintarse.
     */
    public function enqueue_assets() {
        wp_register_style( 'stce-style', STCE_URL . 'assets/css/stce.css', array(), STCE_VERSION );
        wp_register_script( 'stce-script', STCE_URL . 'assets/js/stce.js', array(), STCE_VERSION, true );

        $post = get_post();
        if ( is_singular() && $post instanceof WP_Post && has_shortcode( $post->post_content, 'step-cost-estimator' ) ) {
            $this->enqueue_for_calculator();
        }
    }

    /**
     * Encola CSS y JS del simulador y le pasa textos, idioma y moneda (una sola vez).
     */
    private function enqueue_for_calculator() {
        wp_enqueue_style( 'stce-style' );
        wp_enqueue_script( 'stce-script' );

        if ( wp_scripts()->get_data( 'stce-script', 'data' ) ) {
            return;
        }

        $config = $this->get_calculator_config_array();
        wp_localize_script(
            'stce-script',
            'stceData',
            array(
                'locale'   => str_replace( '_', '-', determine_locale() ),
                'currency' => isset( $config['currency'] ) ? (string) $config['currency'] : 'EUR',
                'i18n'     => array(
                    'invalidConfig' => __( 'The calculator settings are not valid.', 'step-cost-estimator' ),
                    'previous'      => __( 'Previous', 'step-cost-estimator' ),
                    'next'          => __( 'Next', 'step-cost-estimator' ),
                    'finish'        => __( 'Finish', 'step-cost-estimator' ),
                    /* translators: 1: current step, 2: total steps. */
                    'stepOf'        => __( 'Step %1$d of %2$d', 'step-cost-estimator' ),
                    'totalNote'     => __( 'Total calculated from your selections.', 'step-cost-estimator' ),
                ),
            )
        );
    }

    public function render_shortcode( $atts = array() ) {
        $this->enqueue_for_calculator();
        $config = $this->get_calculator_config_array();
        $title = isset( $config['title'] ) ? $config['title'] : __( 'Cost estimator', 'step-cost-estimator' );
        $description = isset( $config['description'] ) ? $config['description'] : __( 'Choose your services and get an instant estimate.', 'step-cost-estimator' );
        $styles = isset( $config['styles'] ) && is_array( $config['styles'] ) ? $config['styles'] : array();

        $style_map = $this->build_style_map( $styles );
        $style_string = '';
        foreach ( $style_map as $prop => $value ) {
            $style_string .= $prop . ':' . $value . ';';
        }

        ob_start();
        ?>
        <div class="stce-calculator" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style_string ); ?>">
            <div class="stce-header">
                <h2><?php echo esc_html( $title ); ?></h2>
                <p class="stce-description"><?php echo esc_html( $description ); ?></p>
            </div>
            <div class="stce-form"></div>
            <div class="stce-step-actions"></div>
            <div class="stce-total">
                <?php esc_html_e( 'Estimated total:', 'step-cost-estimator' ); ?> <span class="stce-total-value">0</span>
            </div>
            <div class="stce-results"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function build_style_map( $styles ) {
        $shadow_presets = array(
            'none'   => 'none',
            'soft'   => '0 8px 24px rgba(15, 23, 42, 0.06)',
            'medium' => '0 20px 55px rgba(15, 23, 42, 0.10)',
            'strong' => '0 30px 80px rgba(15, 23, 42, 0.18)',
        );
        $shadow_key = isset( $styles['container_shadow'] ) ? $styles['container_shadow'] : 'soft';
        $shadow_value = isset( $shadow_presets[ $shadow_key ] ) ? $shadow_presets[ $shadow_key ] : $shadow_presets['soft'];

        // Detect dark/light scheme from the field background so native <select> dropdowns
        // pick a matching color palette when they open.
        $scheme = $this->scheme_for( $styles['field_background_color'] ?? '#ffffff' );

        return array(
            '--stce-title-font-family'    => $styles['title_font_family'] ?? "'Inter', sans-serif",
            '--stce-title-font-size'      => ( $styles['title_font_size'] ?? 28 ) . 'px',
            '--stce-title-font-weight'    => $styles['title_font_weight'] ?? '700',
            '--stce-title-align'          => $styles['title_align'] ?? 'left',
            '--stce-body-font-family'     => $styles['body_font_family'] ?? "'Inter', sans-serif",
            '--stce-body-font-size'       => ( $styles['body_font_size'] ?? 16 ) . 'px',
            '--stce-title-color'          => $styles['title_color'] ?? '#1a73e8',
            '--stce-body-color'           => $styles['body_color'] ?? '#374151',
            '--stce-primary-color'        => $styles['primary_color'] ?? '#1a73e8',
            '--stce-accent-color'         => $styles['accent_color'] ?? '#ff8c00',
            '--stce-background-color'     => $styles['background_color'] ?? '#ffffff',
            '--stce-button-color'         => $styles['button_color'] ?? '#1a73e8',
            '--stce-button-text-color'    => $styles['button_text_color'] ?? '#ffffff',
            '--stce-button-hover-color'   => $styles['button_hover_color'] ?? '#1557b0',
            '--stce-button-radius'        => ( $styles['button_radius'] ?? 12 ) . 'px',
            '--stce-container-radius'     => ( $styles['container_radius'] ?? 18 ) . 'px',
            '--stce-container-padding'    => ( $styles['container_padding'] ?? 32 ) . 'px',
            '--stce-container-max-width'  => ( $styles['container_max_width'] ?? 780 ) . 'px',
            '--stce-container-shadow'     => $shadow_value,
            '--stce-container-border-color' => $styles['container_border_color'] ?? '#e5e7eb',
            '--stce-container-border-width' => ( $styles['container_border_width'] ?? 0 ) . 'px',
            '--stce-container-border-style' => $styles['container_border_style'] ?? 'solid',
            '--stce-field-background-color' => $styles['field_background_color'] ?? '#ffffff',
            '--stce-field-border-color'   => $styles['field_border_color'] ?? '#d1d5db',
            '--stce-field-text-color'     => $styles['field_text_color'] ?? '#111827',
            '--stce-field-radius'         => ( $styles['field_radius'] ?? 12 ) . 'px',
            '--stce-color-scheme'         => $scheme,
        );
    }

    private function scheme_for( $hex ) {
        $hex = ltrim( (string) $hex, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( strlen( $hex ) !== 6 || ! ctype_xdigit( $hex ) ) {
            return 'light';
        }
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        $lum = ( 0.2126 * $r + 0.7152 * $g + 0.0722 * $b );
        return $lum < 128 ? 'dark' : 'light';
    }

    private function get_calculator_config_array() {
        $config = isset( $this->settings['calculator_json'] ) ? $this->settings['calculator_json'] : $this->get_default_json();
        $decoded = json_decode( $config, true );

        if ( ! is_array( $decoded ) ) {
            $decoded = json_decode( $this->get_default_json(), true );
        }

        $decoded['styles'] = wp_parse_args( isset( $decoded['styles'] ) && is_array( $decoded['styles'] ) ? $decoded['styles'] : array(), $this->get_default_styles() );

        return $decoded;
    }

    private function get_default_styles() {
        return array(
            'title_font_family'      => "'Inter', sans-serif",
            'title_font_size'        => 28,
            'title_font_weight'      => '700',
            'title_align'            => 'left',
            'body_font_family'       => "'Inter', sans-serif",
            'body_font_size'         => 16,
            'title_color'            => '#1a73e8',
            'body_color'             => '#374151',
            'primary_color'          => '#1a73e8',
            'accent_color'           => '#ff8c00',
            'background_color'       => '#ffffff',
            'button_color'           => '#1a73e8',
            'button_text_color'      => '#ffffff',
            'button_hover_color'     => '#1557b0',
            'button_radius'          => 12,
            'container_radius'       => 18,
            'container_padding'      => 32,
            'container_max_width'    => 780,
            'container_shadow'       => 'soft',
            'container_border_color' => '#e5e7eb',
            'container_border_width' => 0,
            'container_border_style' => 'solid',
            'field_background_color' => '#ffffff',
            'field_border_color'     => '#d1d5db',
            'field_text_color'       => '#111827',
            'field_radius'           => 12,
        );
    }

    private function get_default_json() {
        $default = array(
            'title'       => __( 'Cost estimator', 'step-cost-estimator' ),
            'description' => __( 'Choose the options you need and get an instant estimate.', 'step-cost-estimator' ),
            'styles'      => $this->get_default_styles(),
            'steps'       => array(
                array(
                    'title'  => __( 'Project type', 'step-cost-estimator' ),
                    'fields' => array(
                        array(
                            'id'      => 'service_type',
                            'label'   => __( 'Service type', 'step-cost-estimator' ),
                            'type'    => 'select',
                            'options' => array(
                                array( 'label' => __( 'Corporate blog', 'step-cost-estimator' ), 'price' => 380 ),
                                array( 'label' => __( 'Landing page', 'step-cost-estimator' ), 'price' => 250 ),
                                array( 'label' => __( 'Online store', 'step-cost-estimator' ), 'price' => 950 ),
                            ),
                        ),
                        array(
                            'id'      => 'page_count',
                            'label'   => __( 'Number of pages', 'step-cost-estimator' ),
                            'type'    => 'select',
                            'options' => array(
                                array( 'label' => __( '1-3 pages', 'step-cost-estimator' ), 'price' => 0 ),
                                array( 'label' => __( '4-7 pages', 'step-cost-estimator' ), 'price' => 220 ),
                                array( 'label' => __( '8+ pages', 'step-cost-estimator' ), 'price' => 420 ),
                            ),
                        ),
                    ),
                ),
                array(
                    'title'  => __( 'Extras', 'step-cost-estimator' ),
                    'fields' => array(
                        array(
                            'id'    => 'seo',
                            'label' => __( 'SEO optimization', 'step-cost-estimator' ),
                            'type'  => 'checkbox',
                            'price' => 180,
                        ),
                        array(
                            'id'    => 'support',
                            'label' => __( 'Monthly support', 'step-cost-estimator' ),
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
