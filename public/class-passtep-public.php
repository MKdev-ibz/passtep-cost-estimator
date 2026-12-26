<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Passtep_Public {
    const OPTION_KEY = 'passtep_settings';
    const SHORTCODE  = 'passtep-cost-estimator';

    private $settings;

    public function __construct() {
        $this->settings = get_option( self::OPTION_KEY, array( 'calculator_json' => $this->get_default_json() ) );

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );
    }

    /**
     * Registra los recursos y solo los encola donde hay simulador.
     *
     * En entradas y páginas con el shortcode se encolan aquí para que el CSS vaya en el <head>.
     * En otros sitios (widgets, plantillas) los encola render_shortcode() al pintarse.
     */
    public function enqueue_assets() {
        wp_register_style( 'passtep-style', PASSTEP_URL . 'assets/css/passtep.css', array(), PASSTEP_VERSION );
        wp_register_script( 'passtep-script', PASSTEP_URL . 'assets/js/passtep.js', array(), PASSTEP_VERSION, true );

        $post = get_post();
        if ( is_singular() && $post instanceof WP_Post && has_shortcode( $post->post_content, self::SHORTCODE ) ) {
            $this->enqueue_for_calculator();
        }
    }

    /**
     * Encola CSS y JS del simulador y le pasa textos, idioma y moneda (una sola vez).
     */
    private function enqueue_for_calculator() {
        wp_enqueue_style( 'passtep-style' );
        wp_enqueue_script( 'passtep-script' );

        if ( wp_scripts()->get_data( 'passtep-script', 'data' ) ) {
            return;
        }

        $config = $this->get_calculator_config_array();
        wp_localize_script(
            'passtep-script',
            'passtepData',
            array(
                'locale'   => str_replace( '_', '-', determine_locale() ),
                'currency' => isset( $config['currency'] ) ? (string) $config['currency'] : 'EUR',
                'i18n'     => array(
                    'invalidConfig' => __( 'The calculator settings are not valid.', 'passtep-cost-estimator' ),
                    'previous'      => __( 'Previous', 'passtep-cost-estimator' ),
                    'next'          => __( 'Next', 'passtep-cost-estimator' ),
                    'finish'        => __( 'Finish', 'passtep-cost-estimator' ),
                    /* translators: 1: current step, 2: total steps. */
                    'stepOf'        => __( 'Step %1$d of %2$d', 'passtep-cost-estimator' ),
                    'totalNote'     => __( 'Total calculated from your selections.', 'passtep-cost-estimator' ),
                ),
            )
        );
    }

    public function render_shortcode( $atts = array() ) {
        $this->enqueue_for_calculator();
        $config = $this->get_calculator_config_array();
        $title = isset( $config['title'] ) ? $config['title'] : __( 'Cost estimator', 'passtep-cost-estimator' );
        $description = isset( $config['description'] ) ? $config['description'] : __( 'Choose your services and get an instant estimate.', 'passtep-cost-estimator' );
        $styles = isset( $config['styles'] ) && is_array( $config['styles'] ) ? $config['styles'] : array();

        $cta_url  = isset( $config['cta_url'] ) ? (string) $config['cta_url'] : '';
        $cta_text = ! empty( $config['cta_text'] ) ? $config['cta_text'] : __( 'Request a quote', 'passtep-cost-estimator' );

        $style_map = $this->build_style_map( $styles );
        $style_string = '';
        foreach ( $style_map as $prop => $value ) {
            $style_string .= $prop . ':' . $value . ';';
        }

        ob_start();
        ?>
        <div class="passtep-calculator" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style_string ); ?>">
            <div class="passtep-header">
                <h2><?php echo esc_html( $title ); ?></h2>
                <p class="passtep-description"><?php echo esc_html( $description ); ?></p>
            </div>
            <div class="passtep-form"></div>
            <div class="passtep-step-actions"></div>
            <?php if ( ! empty( $config['show_breakdown'] ) ) : ?>
                <div class="passtep-breakdown" hidden>
                    <p class="passtep-breakdown-title"><?php esc_html_e( 'Your selection', 'passtep-cost-estimator' ); ?></p>
                    <ul class="passtep-breakdown-list"></ul>
                </div>
            <?php endif; ?>
            <div class="passtep-total" aria-live="polite">
                <?php esc_html_e( 'Estimated total:', 'passtep-cost-estimator' ); ?> <span class="passtep-total-value">0</span>
            </div>
            <div class="passtep-results"></div>
            <?php if ( '' !== $cta_url ) : ?>
                <div class="passtep-cta" hidden>
                    <a class="passtep-step-button button-primary" href="<?php echo esc_url( $cta_url, array( 'http', 'https', 'mailto', 'tel' ) ); ?>"><?php echo esc_html( $cta_text ); ?></a>
                </div>
            <?php endif; ?>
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
            '--passtep-title-font-family'    => $styles['title_font_family'] ?? "'Inter', sans-serif",
            '--passtep-title-font-size'      => ( $styles['title_font_size'] ?? 28 ) . 'px',
            '--passtep-title-font-weight'    => $styles['title_font_weight'] ?? '700',
            '--passtep-title-align'          => $styles['title_align'] ?? 'left',
            '--passtep-body-font-family'     => $styles['body_font_family'] ?? "'Inter', sans-serif",
            '--passtep-body-font-size'       => ( $styles['body_font_size'] ?? 16 ) . 'px',
            '--passtep-title-color'          => $styles['title_color'] ?? '#1a73e8',
            '--passtep-body-color'           => $styles['body_color'] ?? '#374151',
            '--passtep-primary-color'        => $styles['primary_color'] ?? '#1a73e8',
            '--passtep-accent-color'         => $styles['accent_color'] ?? '#ff8c00',
            '--passtep-background-color'     => $styles['background_color'] ?? '#ffffff',
            '--passtep-button-color'         => $styles['button_color'] ?? '#1a73e8',
            '--passtep-button-text-color'    => $styles['button_text_color'] ?? '#ffffff',
            '--passtep-button-hover-color'   => $styles['button_hover_color'] ?? '#1557b0',
            '--passtep-button-radius'        => ( $styles['button_radius'] ?? 12 ) . 'px',
            '--passtep-container-radius'     => ( $styles['container_radius'] ?? 18 ) . 'px',
            '--passtep-container-padding'    => ( $styles['container_padding'] ?? 32 ) . 'px',
            '--passtep-container-max-width'  => ( $styles['container_max_width'] ?? 780 ) . 'px',
            '--passtep-container-shadow'     => $shadow_value,
            '--passtep-container-border-color' => $styles['container_border_color'] ?? '#e5e7eb',
            '--passtep-container-border-width' => ( $styles['container_border_width'] ?? 0 ) . 'px',
            '--passtep-container-border-style' => $styles['container_border_style'] ?? 'solid',
            '--passtep-field-background-color' => $styles['field_background_color'] ?? '#ffffff',
            '--passtep-field-border-color'   => $styles['field_border_color'] ?? '#d1d5db',
            '--passtep-field-text-color'     => $styles['field_text_color'] ?? '#111827',
            '--passtep-field-radius'         => ( $styles['field_radius'] ?? 12 ) . 'px',
            '--passtep-color-scheme'         => $scheme,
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
            'title'       => __( 'Cost estimator', 'passtep-cost-estimator' ),
            'description' => __( 'Choose the options you need and get an instant estimate.', 'passtep-cost-estimator' ),
            'show_breakdown' => true,
            'styles'      => $this->get_default_styles(),
            'steps'       => array(
                array(
                    'title'  => __( 'Project type', 'passtep-cost-estimator' ),
                    'fields' => array(
                        array(
                            'id'      => 'service_type',
                            'label'   => __( 'Service type', 'passtep-cost-estimator' ),
                            'type'    => 'select',
                            'options' => array(
                                array( 'label' => __( 'Corporate blog', 'passtep-cost-estimator' ), 'price' => 380 ),
                                array( 'label' => __( 'Landing page', 'passtep-cost-estimator' ), 'price' => 250 ),
                                array( 'label' => __( 'Online store', 'passtep-cost-estimator' ), 'price' => 950 ),
                            ),
                        ),
                        array(
                            'id'      => 'page_count',
                            'label'   => __( 'Number of pages', 'passtep-cost-estimator' ),
                            'type'    => 'select',
                            'options' => array(
                                array( 'label' => __( '1-3 pages', 'passtep-cost-estimator' ), 'price' => 0 ),
                                array( 'label' => __( '4-7 pages', 'passtep-cost-estimator' ), 'price' => 220 ),
                                array( 'label' => __( '8+ pages', 'passtep-cost-estimator' ), 'price' => 420 ),
                            ),
                        ),
                    ),
                ),
                array(
                    'title'  => __( 'Extras', 'passtep-cost-estimator' ),
                    'fields' => array(
                        array(
                            'id'    => 'seo',
                            'label' => __( 'SEO optimization', 'passtep-cost-estimator' ),
                            'type'  => 'checkbox',
                            'price' => 180,
                        ),
                        array(
                            'id'    => 'support',
                            'label' => __( 'Monthly support', 'passtep-cost-estimator' ),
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
