<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Passtep_Admin {
    const OPTION_KEY = 'passtep_settings';

    private $options;

    public function __construct() {
        $this->options = get_option( self::OPTION_KEY, array( 'calculator_json' => $this->get_default_json() ) );

        add_action( 'admin_menu', array( $this, 'add_plugin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function add_plugin_menu() {
        add_menu_page(
            __( 'Passtep', 'passtep-cost-estimator' ),
            __( 'Passtep', 'passtep-cost-estimator' ),
            'manage_options',
            'passtep-cost-estimator',
            array( $this, 'render_admin_page' ),
            'dashicons-calculator',
            65
        );
    }

    public function register_settings() {
        register_setting(
            'passtep_options',
            self::OPTION_KEY,
            array( $this, 'sanitize_settings' )
        );
    }

    public function sanitize_settings( $input ) {
        $output = array();
        $raw_json = isset( $input['calculator_json'] ) ? $input['calculator_json'] : $this->get_default_json();
        $decoded = json_decode( $raw_json, true );

        if ( is_array( $decoded ) ) {
            $decoded = $this->sanitize_config_array( $decoded );
            $output['calculator_json'] = wp_json_encode( $decoded, JSON_PRETTY_PRINT );
        } else {
            add_settings_error(
                self::OPTION_KEY,
                'passtep_invalid_json',
                __( 'The calculator settings are not valid. The last valid settings will be kept.', 'passtep-cost-estimator' ),
                'error'
            );
            $output['calculator_json'] = $this->options['calculator_json'];
        }

        return $output;
    }

    private function sanitize_config_array( $config ) {
        $defaults_styles = $this->get_default_styles();
        $styles_in = isset( $config['styles'] ) && is_array( $config['styles'] ) ? $config['styles'] : array();

        $shadow_allowed = array( 'none', 'soft', 'medium', 'strong' );
        $align_allowed  = array( 'left', 'center', 'right' );
        $weight_allowed = array( '300', '400', '500', '600', '700', '800' );
        $border_allowed = array( 'none', 'solid', 'dashed', 'dotted' );

        $sanitized = array(
            'title'       => isset( $config['title'] ) ? sanitize_text_field( $config['title'] ) : '',
            'description' => isset( $config['description'] ) ? sanitize_textarea_field( $config['description'] ) : '',
            'currency'    => ( isset( $config['currency'] ) && array_key_exists( strtoupper( (string) $config['currency'] ), $this->currency_options() ) ) ? strtoupper( (string) $config['currency'] ) : 'EUR',
            'show_breakdown' => ! empty( $config['show_breakdown'] ),
            'cta_text'    => isset( $config['cta_text'] ) ? sanitize_text_field( $config['cta_text'] ) : '',
            'cta_url'     => isset( $config['cta_url'] ) ? esc_url_raw( trim( (string) $config['cta_url'] ), array( 'http', 'https', 'mailto', 'tel' ) ) : '',
            'styles'      => array(
                'title_font_family'    => $this->sanitize_font_family( $styles_in['title_font_family'] ?? '', $defaults_styles['title_font_family'] ),
                'title_font_size'      => isset( $styles_in['title_font_size'] ) ? intval( $styles_in['title_font_size'] ) : $defaults_styles['title_font_size'],
                'title_font_weight'    => in_array( (string) ( $styles_in['title_font_weight'] ?? '' ), $weight_allowed, true ) ? (string) $styles_in['title_font_weight'] : $defaults_styles['title_font_weight'],
                'title_align'          => in_array( (string) ( $styles_in['title_align'] ?? '' ), $align_allowed, true ) ? (string) $styles_in['title_align'] : $defaults_styles['title_align'],
                'body_font_family'     => $this->sanitize_font_family( $styles_in['body_font_family'] ?? '', $defaults_styles['body_font_family'] ),
                'body_font_size'       => isset( $styles_in['body_font_size'] ) ? intval( $styles_in['body_font_size'] ) : $defaults_styles['body_font_size'],
                'title_color'          => sanitize_hex_color( $styles_in['title_color'] ?? '' ) ?: $defaults_styles['title_color'],
                'body_color'           => sanitize_hex_color( $styles_in['body_color'] ?? '' ) ?: $defaults_styles['body_color'],
                'primary_color'        => sanitize_hex_color( $styles_in['primary_color'] ?? '' ) ?: $defaults_styles['primary_color'],
                'accent_color'         => sanitize_hex_color( $styles_in['accent_color'] ?? '' ) ?: $defaults_styles['accent_color'],
                'background_color'     => sanitize_hex_color( $styles_in['background_color'] ?? '' ) ?: $defaults_styles['background_color'],
                'button_color'         => sanitize_hex_color( $styles_in['button_color'] ?? '' ) ?: $defaults_styles['button_color'],
                'button_text_color'    => sanitize_hex_color( $styles_in['button_text_color'] ?? '' ) ?: $defaults_styles['button_text_color'],
                'button_hover_color'   => sanitize_hex_color( $styles_in['button_hover_color'] ?? '' ) ?: $defaults_styles['button_hover_color'],
                'button_radius'        => isset( $styles_in['button_radius'] ) ? max( 0, intval( $styles_in['button_radius'] ) ) : $defaults_styles['button_radius'],
                'container_radius'     => isset( $styles_in['container_radius'] ) ? max( 0, intval( $styles_in['container_radius'] ) ) : $defaults_styles['container_radius'],
                'container_padding'    => isset( $styles_in['container_padding'] ) ? max( 0, intval( $styles_in['container_padding'] ) ) : $defaults_styles['container_padding'],
                'container_max_width'  => isset( $styles_in['container_max_width'] ) ? max( 320, intval( $styles_in['container_max_width'] ) ) : $defaults_styles['container_max_width'],
                'container_shadow'     => in_array( (string) ( $styles_in['container_shadow'] ?? '' ), $shadow_allowed, true ) ? (string) $styles_in['container_shadow'] : $defaults_styles['container_shadow'],
                'container_border_color' => sanitize_hex_color( $styles_in['container_border_color'] ?? '' ) ?: $defaults_styles['container_border_color'],
                'container_border_width' => isset( $styles_in['container_border_width'] ) ? max( 0, min( 12, intval( $styles_in['container_border_width'] ) ) ) : $defaults_styles['container_border_width'],
                'container_border_style' => in_array( (string) ( $styles_in['container_border_style'] ?? '' ), $border_allowed, true ) ? (string) $styles_in['container_border_style'] : $defaults_styles['container_border_style'],
                'field_background_color' => sanitize_hex_color( $styles_in['field_background_color'] ?? '' ) ?: $defaults_styles['field_background_color'],
                'field_border_color'   => sanitize_hex_color( $styles_in['field_border_color'] ?? '' ) ?: $defaults_styles['field_border_color'],
                'field_text_color'     => sanitize_hex_color( $styles_in['field_text_color'] ?? '' ) ?: $defaults_styles['field_text_color'],
                'field_radius'         => isset( $styles_in['field_radius'] ) ? max( 0, intval( $styles_in['field_radius'] ) ) : $defaults_styles['field_radius'],
            ),
            'steps'       => array(),
        );

        $existing_ids = array();

        if ( isset( $config['steps'] ) && is_array( $config['steps'] ) ) {
            foreach ( $config['steps'] as $step_index => $step ) {
                if ( ! is_array( $step ) ) {
                    continue;
                }

                /* translators: %d is the step number (fallback label when the user leaves the title empty). */
                $step_title = isset( $step['title'] ) ? sanitize_text_field( $step['title'] ) : sprintf( __( 'Step %d', 'passtep-cost-estimator' ), $step_index + 1 );
                $step_fields = array();

                if ( isset( $step['fields'] ) && is_array( $step['fields'] ) ) {
                    foreach ( $step['fields'] as $field ) {
                        if ( ! is_array( $field ) ) {
                            continue;
                        }

                        $field_id = isset( $field['id'] ) ? sanitize_key( $field['id'] ) : '';
                        if ( '' === $field_id ) {
                            $field_id = 'field_' . uniqid();
                        }

                        $base_id = $field_id;
                        $suffix = 1;
                        while ( in_array( $field_id, $existing_ids, true ) ) {
                            $field_id = $base_id . '_' . $suffix++;
                        }
                        $existing_ids[] = $field_id;

                        $field_label = isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : $field_id;
                        $field_type = isset( $field['type'] ) ? sanitize_text_field( $field['type'] ) : 'select';
                        $field_type = in_array( $field_type, array( 'select', 'checkbox', 'number' ), true ) ? $field_type : 'select';

                        $field_data = array(
                            'id'    => $field_id,
                            'label' => $field_label,
                            'type'  => $field_type,
                        );

                        if ( 'select' === $field_type ) {
                            $field_data['options'] = array();
                            if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
                                foreach ( $field['options'] as $option ) {
                                    if ( ! is_array( $option ) ) {
                                        continue;
                                    }
                                    $field_data['options'][] = array(
                                        'label' => isset( $option['label'] ) ? sanitize_text_field( $option['label'] ) : '',
                                        'price' => isset( $option['price'] ) ? floatval( $option['price'] ) : 0,
                                    );
                                }
                            }

                            if ( empty( $field_data['options'] ) ) {
                                $field_data['options'][] = array(
                                    'label' => __( 'Option 1', 'passtep-cost-estimator' ),
                                    'price' => 0,
                                );
                            }
                        } else {
                            $field_data['price'] = isset( $field['price'] ) ? floatval( $field['price'] ) : 0;

                            if ( 'number' === $field_type ) {
                                $field_data['min']     = isset( $field['min'] ) ? intval( $field['min'] ) : 0;
                                $field_data['default'] = isset( $field['default'] ) ? intval( $field['default'] ) : 1;
                            }
                        }

                        $step_fields[] = $field_data;
                    }
                }

                $sanitized['steps'][] = array(
                    'title'  => $step_title,
                    'fields' => $step_fields,
                );
            }
        }

        if ( empty( $sanitized['steps'] ) ) {
            $decoded_default = json_decode( $this->get_default_json(), true );
            $sanitized['steps'] = $decoded_default['steps'];
        }

        return $sanitized;
    }

    public function render_admin_page() {
        ?>
        <div class="wrap passtep-admin">
            <h1><?php esc_html_e( 'Passtep – Cost Estimator', 'passtep-cost-estimator' ); ?></h1>
            <p><?php esc_html_e( 'Set up the cost calculator and customize the options your visitors can choose.', 'passtep-cost-estimator' ); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields( 'passtep_options' ); ?>
                <?php $this->render_json_field(); ?>
                <?php submit_button(); ?>
            </form>
            <h2><?php esc_html_e( 'Shortcode quick start', 'passtep-cost-estimator' ); ?></h2>
            <p><?php esc_html_e( 'Add this shortcode to any page or post:', 'passtep-cost-estimator' ); ?></p>
            <pre><code>[passtep-cost-estimator]</code></pre>
        </div>
        <?php
    }

    /**
     * Monedas disponibles (código ISO 4217 => nombre).
     *
     * @return array
     */
    private function currency_options() {
        $currencies = array(
            'EUR' => __( 'Euro (€)', 'passtep-cost-estimator' ),
            'USD' => __( 'US dollar ($)', 'passtep-cost-estimator' ),
            'GBP' => __( 'Pound sterling (£)', 'passtep-cost-estimator' ),
            'MXN' => __( 'Mexican peso ($)', 'passtep-cost-estimator' ),
            'ARS' => __( 'Argentine peso ($)', 'passtep-cost-estimator' ),
            'COP' => __( 'Colombian peso ($)', 'passtep-cost-estimator' ),
            'CLP' => __( 'Chilean peso ($)', 'passtep-cost-estimator' ),
            'CHF' => __( 'Swiss franc (CHF)', 'passtep-cost-estimator' ),
        );

        /**
         * Filtra las monedas que se pueden elegir en el simulador.
         *
         * @param array $currencies Código ISO 4217 => nombre.
         */
        return (array) apply_filters( 'passtep_currency_options', $currencies );
    }

    /**
     * Devuelve la fuente si está en la lista permitida; si no, la de por defecto.
     *
     * @param mixed  $value   Valor recibido.
     * @param string $default Valor por defecto.
     * @return string
     */
    private function sanitize_font_family( $value, $default ) {
        $value = is_string( $value ) ? $value : '';
        return array_key_exists( $value, $this->font_options() ) ? $value : $default;
    }

    private function font_options() {
        return array(
            'Arial, sans-serif'          => 'Arial',
            'Helvetica, sans-serif'      => 'Helvetica',
            "'Inter', sans-serif"        => 'Inter',
            "'Open Sans', sans-serif"    => 'Open Sans',
            "'Roboto', sans-serif"       => 'Roboto',
            "'Poppins', sans-serif"      => 'Poppins',
            "'Montserrat', sans-serif"   => 'Montserrat',
            "'Lato', sans-serif"         => 'Lato',
            'Georgia, serif'             => 'Georgia',
            "'Playfair Display', serif"  => 'Playfair Display',
            "'Merriweather', serif"      => 'Merriweather',
            "'Courier New', monospace"   => 'Courier New',
        );
    }

    private function render_font_select( $id, $label, $selected ) {
        ?>
        <div class="passtep-admin-field-row">
            <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
            <select id="<?php echo esc_attr( $id ); ?>" class="passtep-admin-control">
                <?php foreach ( $this->font_options() as $value => $name ) : ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $selected, $value ); ?>><?php echo esc_html( $name ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php
    }

    public function render_json_field() {
        $config = $this->get_settings_config();
        $json   = wp_json_encode( $config, JSON_PRETTY_PRINT );
        $styles = $config['styles'];
        ?>
        <div id="passtep-config-editor" class="passtep-admin-editor">
            <h2 class="nav-tab-wrapper">
                <a href="#" class="nav-tab passtep-admin-tab passtep-admin-tab-active" data-panel="content"><?php esc_html_e( 'Content', 'passtep-cost-estimator' ); ?></a>
                <a href="#" class="nav-tab passtep-admin-tab" data-panel="appearance"><?php esc_html_e( 'Styles', 'passtep-cost-estimator' ); ?></a>
            </h2>
            <div class="passtep-admin-panel passtep-admin-panel-active" data-panel="content">
                <p><?php esc_html_e( 'Set up the options your visitors will see in each step of the calculator.', 'passtep-cost-estimator' ); ?></p>
                <div class="passtep-admin-header">
                    <div class="passtep-admin-field-row">
                        <label for="passtep-title"><?php esc_html_e( 'Calculator title', 'passtep-cost-estimator' ); ?></label>
                        <input type="text" id="passtep-title" class="passtep-admin-control" />
                    </div>
                    <div class="passtep-admin-field-row">
                        <label for="passtep-description"><?php esc_html_e( 'Description', 'passtep-cost-estimator' ); ?></label>
                        <textarea id="passtep-description" class="passtep-admin-control passtep-admin-textarea"></textarea>
                    </div>
                    <div class="passtep-admin-field-row">
                        <label for="passtep-currency"><?php esc_html_e( 'Currency', 'passtep-cost-estimator' ); ?></label>
                        <select id="passtep-currency" class="passtep-admin-control">
                            <?php foreach ( $this->currency_options() as $code => $name ) : ?>
                                <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="passtep-admin-field-row">
                        <span class="passtep-admin-row-label"><?php esc_html_e( 'Breakdown', 'passtep-cost-estimator' ); ?></span>
                        <label for="passtep-show-breakdown" class="passtep-admin-check">
                            <input type="checkbox" id="passtep-show-breakdown" />
                            <?php esc_html_e( 'Show the price of each selected option above the total', 'passtep-cost-estimator' ); ?>
                        </label>
                    </div>
                    <div class="passtep-admin-field-row">
                        <label for="passtep-cta-url"><?php esc_html_e( 'Final button link', 'passtep-cost-estimator' ); ?></label>
                        <div>
                        <input type="text" id="passtep-cta-url" class="passtep-admin-control" placeholder="/contact/" aria-describedby="passtep-cta-help" />
                        <p class="description" id="passtep-cta-help"><?php esc_html_e( 'Optional button shown with the total, for example to your contact page. It accepts a page address, mailto: or tel:. Leave it empty to hide the button. The selections are not sent.', 'passtep-cost-estimator' ); ?></p>
                        </div>
                    </div>
                    <div class="passtep-admin-field-row">
                        <label for="passtep-cta-text"><?php esc_html_e( 'Final button text', 'passtep-cost-estimator' ); ?></label>
                        <input type="text" id="passtep-cta-text" class="passtep-admin-control" placeholder="<?php esc_attr_e( 'Request a quote', 'passtep-cost-estimator' ); ?>" />
                    </div>
                </div>
                <div class="passtep-admin-steps" id="passtep-steps"></div>
                <button type="button" class="button button-primary" id="passtep-add-step"><?php esc_html_e( 'Add step', 'passtep-cost-estimator' ); ?></button>
            </div>
            <div class="passtep-admin-panel" data-panel="appearance">
                <div class="passtep-admin-appearance-grid">
                    <div class="passtep-admin-appearance-main">
                        <p><?php esc_html_e( 'Customize the calculator styles to match your site.', 'passtep-cost-estimator' ); ?></p>

                        <div class="passtep-admin-card">
                            <h3><?php esc_html_e( 'Presets', 'passtep-cost-estimator' ); ?></h3>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-style-preset"><?php esc_html_e( 'Choose a preset', 'passtep-cost-estimator' ); ?></label>
                                <div class="passtep-admin-inline">
                                    <select id="passtep-style-preset" class="passtep-admin-control">
                                        <option value=""><?php esc_html_e( '— Choose one —', 'passtep-cost-estimator' ); ?></option>
                                        <option value="default"><?php esc_html_e( 'Default', 'passtep-cost-estimator' ); ?></option>
                                        <option value="modern"><?php esc_html_e( 'Modern', 'passtep-cost-estimator' ); ?></option>
                                        <option value="minimal"><?php esc_html_e( 'Minimal', 'passtep-cost-estimator' ); ?></option>
                                        <option value="corporate"><?php esc_html_e( 'Corporate', 'passtep-cost-estimator' ); ?></option>
                                        <option value="vibrant"><?php esc_html_e( 'Vibrant', 'passtep-cost-estimator' ); ?></option>
                                        <option value="dark"><?php esc_html_e( 'Dark', 'passtep-cost-estimator' ); ?></option>
                                    </select>
                                    <button type="button" class="button" id="passtep-apply-preset"><?php esc_html_e( 'Apply', 'passtep-cost-estimator' ); ?></button>
                                </div>
                            </div>
                        </div>

                        <div class="passtep-admin-card">
                            <h3><?php esc_html_e( 'Typography', 'passtep-cost-estimator' ); ?></h3>
                            <?php $this->render_font_select( 'passtep-title-font-family', __( 'Title font', 'passtep-cost-estimator' ), $styles['title_font_family'] ); ?>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-title-font-size"><?php esc_html_e( 'Title size (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-title-font-size" class="passtep-admin-control" min="14" max="60" step="1" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-title-font-weight"><?php esc_html_e( 'Title weight', 'passtep-cost-estimator' ); ?></label>
                                <select id="passtep-title-font-weight" class="passtep-admin-control">
                                    <option value="300"><?php esc_html_e( 'Light (300)', 'passtep-cost-estimator' ); ?></option>
                                    <option value="400"><?php esc_html_e( 'Regular (400)', 'passtep-cost-estimator' ); ?></option>
                                    <option value="500"><?php esc_html_e( 'Medium (500)', 'passtep-cost-estimator' ); ?></option>
                                    <option value="600"><?php esc_html_e( 'Semibold (600)', 'passtep-cost-estimator' ); ?></option>
                                    <option value="700"><?php esc_html_e( 'Bold (700)', 'passtep-cost-estimator' ); ?></option>
                                    <option value="800"><?php esc_html_e( 'Extra bold (800)', 'passtep-cost-estimator' ); ?></option>
                                </select>
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-title-align"><?php esc_html_e( 'Title alignment', 'passtep-cost-estimator' ); ?></label>
                                <select id="passtep-title-align" class="passtep-admin-control">
                                    <option value="left"><?php esc_html_e( 'Left', 'passtep-cost-estimator' ); ?></option>
                                    <option value="center"><?php esc_html_e( 'Center', 'passtep-cost-estimator' ); ?></option>
                                    <option value="right"><?php esc_html_e( 'Right', 'passtep-cost-estimator' ); ?></option>
                                </select>
                            </div>
                            <?php $this->render_font_select( 'passtep-font-family', __( 'Text font', 'passtep-cost-estimator' ), $styles['body_font_family'] ); ?>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-font-size"><?php esc_html_e( 'Text size (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-font-size" class="passtep-admin-control" min="12" max="24" step="1" />
                            </div>
                        </div>

                        <div class="passtep-admin-card">
                            <h3><?php esc_html_e( 'Colors', 'passtep-cost-estimator' ); ?></h3>
                            <?php
                            $color_fields = array(
                                'passtep-title-color'            => array( 'label' => __( 'Title color', 'passtep-cost-estimator' ), 'value' => $styles['title_color'] ),
                                'passtep-body-color'             => array( 'label' => __( 'Text color', 'passtep-cost-estimator' ), 'value' => $styles['body_color'] ),
                                'passtep-primary-color'          => array( 'label' => __( 'Primary color', 'passtep-cost-estimator' ), 'value' => $styles['primary_color'] ),
                                'passtep-accent-color'           => array( 'label' => __( 'Accent color', 'passtep-cost-estimator' ), 'value' => $styles['accent_color'] ),
                                'passtep-background-color'       => array( 'label' => __( 'Background color', 'passtep-cost-estimator' ), 'value' => $styles['background_color'] ),
                            );
                            foreach ( $color_fields as $id => $data ) : ?>
                                <div class="passtep-admin-field-row">
                                    <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $data['label'] ); ?></label>
                                    <input type="text" id="<?php echo esc_attr( $id ); ?>" class="passtep-color-field" value="<?php echo esc_attr( $data['value'] ); ?>" data-default-color="<?php echo esc_attr( $data['value'] ); ?>" />
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="passtep-admin-card">
                            <h3><?php esc_html_e( 'Buttons', 'passtep-cost-estimator' ); ?></h3>
                            <?php
                            $button_color_fields = array(
                                'passtep-button-color'       => array( 'label' => __( 'Button color', 'passtep-cost-estimator' ), 'value' => $styles['button_color'] ),
                                'passtep-button-text-color'  => array( 'label' => __( 'Button text color', 'passtep-cost-estimator' ), 'value' => $styles['button_text_color'] ),
                                'passtep-button-hover-color' => array( 'label' => __( 'Button hover color', 'passtep-cost-estimator' ), 'value' => $styles['button_hover_color'] ),
                            );
                            foreach ( $button_color_fields as $id => $data ) : ?>
                                <div class="passtep-admin-field-row">
                                    <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $data['label'] ); ?></label>
                                    <input type="text" id="<?php echo esc_attr( $id ); ?>" class="passtep-color-field" value="<?php echo esc_attr( $data['value'] ); ?>" data-default-color="<?php echo esc_attr( $data['value'] ); ?>" />
                                </div>
                            <?php endforeach; ?>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-button-radius"><?php esc_html_e( 'Button radius (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-button-radius" class="passtep-admin-control" min="0" max="40" step="1" />
                            </div>
                        </div>

                        <div class="passtep-admin-card">
                            <h3><?php esc_html_e( 'Container', 'passtep-cost-estimator' ); ?></h3>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-container-radius"><?php esc_html_e( 'Container radius (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-container-radius" class="passtep-admin-control" min="0" max="40" step="1" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-container-padding"><?php esc_html_e( 'Padding (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-container-padding" class="passtep-admin-control" min="0" max="80" step="1" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-container-max-width"><?php esc_html_e( 'Max width (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-container-max-width" class="passtep-admin-control" min="320" max="1400" step="10" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-container-shadow"><?php esc_html_e( 'Shadow', 'passtep-cost-estimator' ); ?></label>
                                <select id="passtep-container-shadow" class="passtep-admin-control">
                                    <option value="none"><?php esc_html_e( 'No shadow', 'passtep-cost-estimator' ); ?></option>
                                    <option value="soft"><?php esc_html_e( 'Soft', 'passtep-cost-estimator' ); ?></option>
                                    <option value="medium"><?php esc_html_e( 'Medium', 'passtep-cost-estimator' ); ?></option>
                                    <option value="strong"><?php esc_html_e( 'Strong', 'passtep-cost-estimator' ); ?></option>
                                </select>
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-container-border-color"><?php esc_html_e( 'Border color', 'passtep-cost-estimator' ); ?></label>
                                <input type="text" id="passtep-container-border-color" class="passtep-color-field" value="<?php echo esc_attr( $styles['container_border_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['container_border_color'] ); ?>" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-container-border-width"><?php esc_html_e( 'Border width (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-container-border-width" class="passtep-admin-control" min="0" max="12" step="1" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-container-border-style"><?php esc_html_e( 'Border style', 'passtep-cost-estimator' ); ?></label>
                                <select id="passtep-container-border-style" class="passtep-admin-control">
                                    <option value="solid"><?php esc_html_e( 'Solid', 'passtep-cost-estimator' ); ?></option>
                                    <option value="dashed"><?php esc_html_e( 'Dashed', 'passtep-cost-estimator' ); ?></option>
                                    <option value="dotted"><?php esc_html_e( 'Dotted', 'passtep-cost-estimator' ); ?></option>
                                    <option value="none"><?php esc_html_e( 'No border', 'passtep-cost-estimator' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="passtep-admin-card">
                            <h3><?php esc_html_e( 'Form fields', 'passtep-cost-estimator' ); ?></h3>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-field-background-color"><?php esc_html_e( 'Field background color', 'passtep-cost-estimator' ); ?></label>
                                <input type="text" id="passtep-field-background-color" class="passtep-color-field" value="<?php echo esc_attr( $styles['field_background_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['field_background_color'] ); ?>" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-field-text-color"><?php esc_html_e( 'Field text color', 'passtep-cost-estimator' ); ?></label>
                                <input type="text" id="passtep-field-text-color" class="passtep-color-field" value="<?php echo esc_attr( $styles['field_text_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['field_text_color'] ); ?>" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-field-border-color"><?php esc_html_e( 'Field border color', 'passtep-cost-estimator' ); ?></label>
                                <input type="text" id="passtep-field-border-color" class="passtep-color-field" value="<?php echo esc_attr( $styles['field_border_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['field_border_color'] ); ?>" />
                            </div>
                            <div class="passtep-admin-field-row">
                                <label for="passtep-field-radius"><?php esc_html_e( 'Field radius (px)', 'passtep-cost-estimator' ); ?></label>
                                <input type="number" id="passtep-field-radius" class="passtep-admin-control" min="0" max="40" step="1" />
                            </div>
                        </div>

                    </div>
                    <div class="passtep-admin-appearance-preview">
                        <h3><?php esc_html_e( 'Preview', 'passtep-cost-estimator' ); ?></h3>
                        <div class="passtep-admin-preview-box">
                            <strong class="passtep-preview-title"><?php esc_html_e( 'Cost estimator', 'passtep-cost-estimator' ); ?></strong>
                            <p class="passtep-preview-text"><?php esc_html_e( 'Preview with the selected styles.', 'passtep-cost-estimator' ); ?></p>
                            <label class="passtep-preview-field-label"><?php esc_html_e( 'Select an option', 'passtep-cost-estimator' ); ?></label>
                            <div class="passtep-preview-field">Landing page — 250 €</div>
                            <button type="button" class="passtep-preview-button"><?php esc_html_e( 'Calculate', 'passtep-cost-estimator' ); ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <textarea id="passtep_calculator_json" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[calculator_json]" class="passtep-config-json" style="display:none;"><?php echo esc_textarea( $json ); ?></textarea>
        <p class="description"><?php esc_html_e( 'Use the controls to edit the calculator visually. The hidden JSON is updated automatically before saving.', 'passtep-cost-estimator' ); ?></p>
        <?php
    }

    public function enqueue_assets( $hook ) {
        if ( 'toplevel_page_passtep-cost-estimator' !== $hook ) {
            return;
        }

        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_style( 'passtep-admin-style', PASSTEP_URL . 'assets/css/passtep-admin.css', array( 'wp-color-picker' ), PASSTEP_VERSION );
        wp_enqueue_script(
            'passtep-admin-script',
            PASSTEP_URL . 'assets/js/passtep-admin.js',
            array( 'jquery', 'wp-color-picker', 'wp-i18n' ),
            PASSTEP_VERSION,
            true
        );
        wp_set_script_translations( 'passtep-admin-script', 'passtep-cost-estimator', PASSTEP_DIR . 'languages' );
    }

    private function get_settings_config() {
        $json = isset( $this->options['calculator_json'] ) ? $this->options['calculator_json'] : $this->get_default_json();
        $config = json_decode( $json, true );

        if ( ! is_array( $config ) ) {
            $config = json_decode( $this->get_default_json(), true );
        }

        // Backfill any missing styles keys so the editor always has defaults to bind.
        $config['styles'] = wp_parse_args( isset( $config['styles'] ) && is_array( $config['styles'] ) ? $config['styles'] : array(), $this->get_default_styles() );

        return $config;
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
