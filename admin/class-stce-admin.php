<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class STCE_Admin {
    const OPTION_KEY = 'stce_settings';

    private $options;

    public function __construct() {
        $this->options = get_option( self::OPTION_KEY, array( 'calculator_json' => $this->get_default_json() ) );

        add_action( 'admin_menu', array( $this, 'add_plugin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function add_plugin_menu() {
        add_menu_page(
            __( 'Step Cost Estimator', 'step-cost-estimator' ),
            __( 'Step Cost Estimator', 'step-cost-estimator' ),
            'manage_options',
            'step-cost-estimator',
            array( $this, 'render_admin_page' ),
            'dashicons-calculator',
            65
        );
    }

    public function register_settings() {
        register_setting(
            'stce_options',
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
                'stce_invalid_json',
                __( 'The calculator settings are not valid. The last valid settings will be kept.', 'step-cost-estimator' ),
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
                $step_title = isset( $step['title'] ) ? sanitize_text_field( $step['title'] ) : sprintf( __( 'Step %d', 'step-cost-estimator' ), $step_index + 1 );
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
                                    'label' => __( 'Option 1', 'step-cost-estimator' ),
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
        <div class="wrap stce-admin">
            <h1><?php esc_html_e( 'Step Cost Estimator', 'step-cost-estimator' ); ?></h1>
            <p><?php esc_html_e( 'Set up the cost calculator and customize the options your visitors can choose.', 'step-cost-estimator' ); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields( 'stce_options' ); ?>
                <?php $this->render_json_field(); ?>
                <?php submit_button(); ?>
            </form>
            <h2><?php esc_html_e( 'Shortcode quick start', 'step-cost-estimator' ); ?></h2>
            <p><?php esc_html_e( 'Add this shortcode to any page or post:', 'step-cost-estimator' ); ?></p>
            <pre><code>[step-cost-estimator]</code></pre>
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
            'EUR' => __( 'Euro (€)', 'step-cost-estimator' ),
            'USD' => __( 'US dollar ($)', 'step-cost-estimator' ),
            'GBP' => __( 'Pound sterling (£)', 'step-cost-estimator' ),
            'MXN' => __( 'Mexican peso ($)', 'step-cost-estimator' ),
            'ARS' => __( 'Argentine peso ($)', 'step-cost-estimator' ),
            'COP' => __( 'Colombian peso ($)', 'step-cost-estimator' ),
            'CLP' => __( 'Chilean peso ($)', 'step-cost-estimator' ),
            'CHF' => __( 'Swiss franc (CHF)', 'step-cost-estimator' ),
        );

        /**
         * Filtra las monedas que se pueden elegir en el simulador.
         *
         * @param array $currencies Código ISO 4217 => nombre.
         */
        return (array) apply_filters( 'stce_currency_options', $currencies );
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
        <div class="stce-admin-field-row">
            <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
            <select id="<?php echo esc_attr( $id ); ?>" class="stce-admin-control">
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
        <div id="stce-config-editor" class="stce-admin-editor">
            <h2 class="nav-tab-wrapper">
                <a href="#" class="nav-tab stce-admin-tab stce-admin-tab-active" data-panel="content"><?php esc_html_e( 'Content', 'step-cost-estimator' ); ?></a>
                <a href="#" class="nav-tab stce-admin-tab" data-panel="appearance"><?php esc_html_e( 'Styles', 'step-cost-estimator' ); ?></a>
            </h2>
            <div class="stce-admin-panel stce-admin-panel-active" data-panel="content">
                <p><?php esc_html_e( 'Set up the options your visitors will see in each step of the calculator.', 'step-cost-estimator' ); ?></p>
                <div class="stce-admin-header">
                    <div class="stce-admin-field-row">
                        <label for="stce-title"><?php esc_html_e( 'Calculator title', 'step-cost-estimator' ); ?></label>
                        <input type="text" id="stce-title" class="stce-admin-control" />
                    </div>
                    <div class="stce-admin-field-row">
                        <label for="stce-description"><?php esc_html_e( 'Description', 'step-cost-estimator' ); ?></label>
                        <textarea id="stce-description" class="stce-admin-control stce-admin-textarea"></textarea>
                    </div>
                    <div class="stce-admin-field-row">
                        <label for="stce-currency"><?php esc_html_e( 'Currency', 'step-cost-estimator' ); ?></label>
                        <select id="stce-currency" class="stce-admin-control">
                            <?php foreach ( $this->currency_options() as $code => $name ) : ?>
                                <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="stce-admin-steps" id="stce-steps"></div>
                <button type="button" class="button button-primary" id="stce-add-step"><?php esc_html_e( 'Add step', 'step-cost-estimator' ); ?></button>
            </div>
            <div class="stce-admin-panel" data-panel="appearance">
                <div class="stce-admin-appearance-grid">
                    <div class="stce-admin-appearance-main">
                        <p><?php esc_html_e( 'Customize the calculator styles to match your site.', 'step-cost-estimator' ); ?></p>

                        <div class="stce-admin-card">
                            <h3><?php esc_html_e( 'Presets', 'step-cost-estimator' ); ?></h3>
                            <div class="stce-admin-field-row">
                                <label for="stce-style-preset"><?php esc_html_e( 'Choose a preset', 'step-cost-estimator' ); ?></label>
                                <div class="stce-admin-inline">
                                    <select id="stce-style-preset" class="stce-admin-control">
                                        <option value=""><?php esc_html_e( '— Choose one —', 'step-cost-estimator' ); ?></option>
                                        <option value="default"><?php esc_html_e( 'Default', 'step-cost-estimator' ); ?></option>
                                        <option value="modern"><?php esc_html_e( 'Modern', 'step-cost-estimator' ); ?></option>
                                        <option value="minimal"><?php esc_html_e( 'Minimal', 'step-cost-estimator' ); ?></option>
                                        <option value="corporate"><?php esc_html_e( 'Corporate', 'step-cost-estimator' ); ?></option>
                                        <option value="vibrant"><?php esc_html_e( 'Vibrant', 'step-cost-estimator' ); ?></option>
                                        <option value="dark"><?php esc_html_e( 'Dark', 'step-cost-estimator' ); ?></option>
                                    </select>
                                    <button type="button" class="button" id="stce-apply-preset"><?php esc_html_e( 'Apply', 'step-cost-estimator' ); ?></button>
                                </div>
                            </div>
                        </div>

                        <div class="stce-admin-card">
                            <h3><?php esc_html_e( 'Typography', 'step-cost-estimator' ); ?></h3>
                            <?php $this->render_font_select( 'stce-title-font-family', __( 'Title font', 'step-cost-estimator' ), $styles['title_font_family'] ); ?>
                            <div class="stce-admin-field-row">
                                <label for="stce-title-font-size"><?php esc_html_e( 'Title size (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-title-font-size" class="stce-admin-control" min="14" max="60" step="1" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-title-font-weight"><?php esc_html_e( 'Title weight', 'step-cost-estimator' ); ?></label>
                                <select id="stce-title-font-weight" class="stce-admin-control">
                                    <option value="300"><?php esc_html_e( 'Light (300)', 'step-cost-estimator' ); ?></option>
                                    <option value="400"><?php esc_html_e( 'Regular (400)', 'step-cost-estimator' ); ?></option>
                                    <option value="500"><?php esc_html_e( 'Medium (500)', 'step-cost-estimator' ); ?></option>
                                    <option value="600"><?php esc_html_e( 'Semibold (600)', 'step-cost-estimator' ); ?></option>
                                    <option value="700"><?php esc_html_e( 'Bold (700)', 'step-cost-estimator' ); ?></option>
                                    <option value="800"><?php esc_html_e( 'Extra bold (800)', 'step-cost-estimator' ); ?></option>
                                </select>
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-title-align"><?php esc_html_e( 'Title alignment', 'step-cost-estimator' ); ?></label>
                                <select id="stce-title-align" class="stce-admin-control">
                                    <option value="left"><?php esc_html_e( 'Left', 'step-cost-estimator' ); ?></option>
                                    <option value="center"><?php esc_html_e( 'Center', 'step-cost-estimator' ); ?></option>
                                    <option value="right"><?php esc_html_e( 'Right', 'step-cost-estimator' ); ?></option>
                                </select>
                            </div>
                            <?php $this->render_font_select( 'stce-font-family', __( 'Text font', 'step-cost-estimator' ), $styles['body_font_family'] ); ?>
                            <div class="stce-admin-field-row">
                                <label for="stce-font-size"><?php esc_html_e( 'Text size (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-font-size" class="stce-admin-control" min="12" max="24" step="1" />
                            </div>
                        </div>

                        <div class="stce-admin-card">
                            <h3><?php esc_html_e( 'Colors', 'step-cost-estimator' ); ?></h3>
                            <?php
                            $color_fields = array(
                                'stce-title-color'            => array( 'label' => __( 'Title color', 'step-cost-estimator' ), 'value' => $styles['title_color'] ),
                                'stce-body-color'             => array( 'label' => __( 'Text color', 'step-cost-estimator' ), 'value' => $styles['body_color'] ),
                                'stce-primary-color'          => array( 'label' => __( 'Primary color', 'step-cost-estimator' ), 'value' => $styles['primary_color'] ),
                                'stce-accent-color'           => array( 'label' => __( 'Accent color', 'step-cost-estimator' ), 'value' => $styles['accent_color'] ),
                                'stce-background-color'       => array( 'label' => __( 'Background color', 'step-cost-estimator' ), 'value' => $styles['background_color'] ),
                            );
                            foreach ( $color_fields as $id => $data ) : ?>
                                <div class="stce-admin-field-row">
                                    <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $data['label'] ); ?></label>
                                    <input type="text" id="<?php echo esc_attr( $id ); ?>" class="stce-color-field" value="<?php echo esc_attr( $data['value'] ); ?>" data-default-color="<?php echo esc_attr( $data['value'] ); ?>" />
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="stce-admin-card">
                            <h3><?php esc_html_e( 'Buttons', 'step-cost-estimator' ); ?></h3>
                            <?php
                            $button_color_fields = array(
                                'stce-button-color'       => array( 'label' => __( 'Button color', 'step-cost-estimator' ), 'value' => $styles['button_color'] ),
                                'stce-button-text-color'  => array( 'label' => __( 'Button text color', 'step-cost-estimator' ), 'value' => $styles['button_text_color'] ),
                                'stce-button-hover-color' => array( 'label' => __( 'Button hover color', 'step-cost-estimator' ), 'value' => $styles['button_hover_color'] ),
                            );
                            foreach ( $button_color_fields as $id => $data ) : ?>
                                <div class="stce-admin-field-row">
                                    <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $data['label'] ); ?></label>
                                    <input type="text" id="<?php echo esc_attr( $id ); ?>" class="stce-color-field" value="<?php echo esc_attr( $data['value'] ); ?>" data-default-color="<?php echo esc_attr( $data['value'] ); ?>" />
                                </div>
                            <?php endforeach; ?>
                            <div class="stce-admin-field-row">
                                <label for="stce-button-radius"><?php esc_html_e( 'Button radius (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-button-radius" class="stce-admin-control" min="0" max="40" step="1" />
                            </div>
                        </div>

                        <div class="stce-admin-card">
                            <h3><?php esc_html_e( 'Container', 'step-cost-estimator' ); ?></h3>
                            <div class="stce-admin-field-row">
                                <label for="stce-container-radius"><?php esc_html_e( 'Container radius (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-container-radius" class="stce-admin-control" min="0" max="40" step="1" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-container-padding"><?php esc_html_e( 'Padding (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-container-padding" class="stce-admin-control" min="0" max="80" step="1" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-container-max-width"><?php esc_html_e( 'Max width (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-container-max-width" class="stce-admin-control" min="320" max="1400" step="10" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-container-shadow"><?php esc_html_e( 'Shadow', 'step-cost-estimator' ); ?></label>
                                <select id="stce-container-shadow" class="stce-admin-control">
                                    <option value="none"><?php esc_html_e( 'No shadow', 'step-cost-estimator' ); ?></option>
                                    <option value="soft"><?php esc_html_e( 'Soft', 'step-cost-estimator' ); ?></option>
                                    <option value="medium"><?php esc_html_e( 'Medium', 'step-cost-estimator' ); ?></option>
                                    <option value="strong"><?php esc_html_e( 'Strong', 'step-cost-estimator' ); ?></option>
                                </select>
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-container-border-color"><?php esc_html_e( 'Border color', 'step-cost-estimator' ); ?></label>
                                <input type="text" id="stce-container-border-color" class="stce-color-field" value="<?php echo esc_attr( $styles['container_border_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['container_border_color'] ); ?>" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-container-border-width"><?php esc_html_e( 'Border width (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-container-border-width" class="stce-admin-control" min="0" max="12" step="1" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-container-border-style"><?php esc_html_e( 'Border style', 'step-cost-estimator' ); ?></label>
                                <select id="stce-container-border-style" class="stce-admin-control">
                                    <option value="solid"><?php esc_html_e( 'Solid', 'step-cost-estimator' ); ?></option>
                                    <option value="dashed"><?php esc_html_e( 'Dashed', 'step-cost-estimator' ); ?></option>
                                    <option value="dotted"><?php esc_html_e( 'Dotted', 'step-cost-estimator' ); ?></option>
                                    <option value="none"><?php esc_html_e( 'No border', 'step-cost-estimator' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="stce-admin-card">
                            <h3><?php esc_html_e( 'Form fields', 'step-cost-estimator' ); ?></h3>
                            <div class="stce-admin-field-row">
                                <label for="stce-field-background-color"><?php esc_html_e( 'Field background color', 'step-cost-estimator' ); ?></label>
                                <input type="text" id="stce-field-background-color" class="stce-color-field" value="<?php echo esc_attr( $styles['field_background_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['field_background_color'] ); ?>" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-field-text-color"><?php esc_html_e( 'Field text color', 'step-cost-estimator' ); ?></label>
                                <input type="text" id="stce-field-text-color" class="stce-color-field" value="<?php echo esc_attr( $styles['field_text_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['field_text_color'] ); ?>" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-field-border-color"><?php esc_html_e( 'Field border color', 'step-cost-estimator' ); ?></label>
                                <input type="text" id="stce-field-border-color" class="stce-color-field" value="<?php echo esc_attr( $styles['field_border_color'] ); ?>" data-default-color="<?php echo esc_attr( $styles['field_border_color'] ); ?>" />
                            </div>
                            <div class="stce-admin-field-row">
                                <label for="stce-field-radius"><?php esc_html_e( 'Field radius (px)', 'step-cost-estimator' ); ?></label>
                                <input type="number" id="stce-field-radius" class="stce-admin-control" min="0" max="40" step="1" />
                            </div>
                        </div>

                    </div>
                    <div class="stce-admin-appearance-preview">
                        <h3><?php esc_html_e( 'Preview', 'step-cost-estimator' ); ?></h3>
                        <div class="stce-admin-preview-box">
                            <strong class="stce-preview-title"><?php esc_html_e( 'Cost estimator', 'step-cost-estimator' ); ?></strong>
                            <p class="stce-preview-text"><?php esc_html_e( 'Preview with the selected styles.', 'step-cost-estimator' ); ?></p>
                            <label class="stce-preview-field-label"><?php esc_html_e( 'Select an option', 'step-cost-estimator' ); ?></label>
                            <div class="stce-preview-field">Landing page — 250 €</div>
                            <button type="button" class="stce-preview-button"><?php esc_html_e( 'Calculate', 'step-cost-estimator' ); ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <textarea id="stce_calculator_json" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[calculator_json]" class="stce-config-json" style="display:none;"><?php echo esc_textarea( $json ); ?></textarea>
        <p class="description"><?php esc_html_e( 'Use the controls to edit the calculator visually. The hidden JSON is updated automatically before saving.', 'step-cost-estimator' ); ?></p>
        <?php
    }

    public function enqueue_assets( $hook ) {
        if ( 'toplevel_page_step-cost-estimator' !== $hook ) {
            return;
        }

        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_style( 'stce-admin-style', STCE_URL . 'assets/css/stce-admin.css', array( 'wp-color-picker' ), STCE_VERSION );
        wp_enqueue_script(
            'stce-admin-script',
            STCE_URL . 'assets/js/stce-admin.js',
            array( 'jquery', 'wp-color-picker', 'wp-i18n' ),
            STCE_VERSION,
            true
        );
        wp_set_script_translations( 'stce-admin-script', 'step-cost-estimator', STCE_DIR . 'languages' );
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
