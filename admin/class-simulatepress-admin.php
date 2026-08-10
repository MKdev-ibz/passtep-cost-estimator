<?php

if (! defined( 'ABSPATH' ) ) {
    exit;
}

class SimulatePress_Admin {
    const OPTION_KEY = 'simulatepress_settings';

    private $options;

    public function __construct() {
        $this->options = get_option( self::OPTION_KEY, array( 'calculator_json' => $this->get_default_json() ) );

        add_action( 'admin_menu', array( $this, 'add_plugin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function add_plugin_menu() {
        add_menu_page(
            __( 'Simulatepress', 'simulatepress' ),
            __( 'Simulatepress', 'simulatepress' ),
            'manage_options',
            'simulatepress',
            array( $this, 'render_admin_page' ),
            'dashicons-calculator',
            65
        );
    }

    public function register_settings() {
        register_setting(
            'simulatepress_options',
            self::OPTION_KEY,
            array( $this, 'sanitize_settings' )
        );

        add_settings_section(
            'simulatepress_main_section',
            '',
            array( $this, 'render_settings_section' ),
            'simulatepress'
        );

        add_settings_field(
            'simulatepress_calculator_json',
            '',
            array( $this, 'render_json_field' ),
            'simulatepress',
            'simulatepress_main_section'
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
                'simulatepress_invalid_json',
                __( 'La configuración del simulador no es válida. Se conservará la última configuración válida.', 'simulatepress' ),
                'error'
            );
            $output['calculator_json'] = $this->options['calculator_json'];
        }

        return $output;
    }

    private function sanitize_config_array( $config ) {
        $sanitized = array(
            'title'       => isset( $config['title'] ) ? sanitize_text_field( $config['title'] ) : '',
            'description' => isset( $config['description'] ) ? sanitize_textarea_field( $config['description'] ) : '',
            'styles'      => array(
                'title_font_family' => isset( $config['styles']['title_font_family'] ) ? sanitize_text_field( $config['styles']['title_font_family'] ) : 'Arial, sans-serif',
                'title_font_size'   => isset( $config['styles']['title_font_size'] ) ? intval( $config['styles']['title_font_size'] ) : 24,
                'body_font_family'  => isset( $config['styles']['body_font_family'] ) ? sanitize_text_field( $config['styles']['body_font_family'] ) : 'Arial, sans-serif',
                'body_font_size'    => isset( $config['styles']['body_font_size'] ) ? intval( $config['styles']['body_font_size'] ) : 16,
                'title_color'       => isset( $config['styles']['title_color'] ) ? sanitize_hex_color( $config['styles']['title_color'] ) : '#1a73e8',
                'body_color'        => isset( $config['styles']['body_color'] ) ? sanitize_hex_color( $config['styles']['body_color'] ) : '#374151',
                'primary_color'     => isset( $config['styles']['primary_color'] ) ? sanitize_hex_color( $config['styles']['primary_color'] ) : '#1a73e8',
                'accent_color'      => isset( $config['styles']['accent_color'] ) ? sanitize_hex_color( $config['styles']['accent_color'] ) : '#ff8c00',
                'button_color'      => isset( $config['styles']['button_color'] ) ? sanitize_hex_color( $config['styles']['button_color'] ) : '#1a73e8',
                'background_color'  => isset( $config['styles']['background_color'] ) ? sanitize_hex_color( $config['styles']['background_color'] ) : '#ffffff',
            ),
            'steps'       => array(),
        );

        $existing_ids = array();

        if ( isset( $config['steps'] ) && is_array( $config['steps'] ) ) {
            foreach ( $config['steps'] as $step_index => $step ) {
                if ( ! is_array( $step ) ) {
                    continue;
                }

                $step_title = isset( $step['title'] ) ? sanitize_text_field( $step['title'] ) : sprintf( __( 'Paso %d', 'simulatepress' ), $step_index + 1 );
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
                                    'label' => __( 'Opción 1', 'simulatepress' ),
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
            $sanitized = json_decode( $this->get_default_json(), true );
        }

        if ( ! isset( $config['styles'] ) || ! is_array( $config['styles'] ) ) {
            $sanitized['styles'] = array(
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

        return $sanitized;
    }

    public function render_admin_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Simulatepress', 'simulatepress' ); ?></h1>
            <p><?php esc_html_e( 'Configura el simulador de costos y personaliza los elementos que los usuarios podrán seleccionar.', 'simulatepress' ); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields( 'simulatepress_options' ); ?>
                <div class="simulatepress-admin-intro">
                    <p><?php esc_html_e( 'Usa el editor visual para configurar pasos, campos y precios. El plugin guarda internamente la configuración con formato JSON, pero tú solo verás opciones y controles sencillos.', 'simulatepress' ); ?></p>
                </div>
                <?php $this->render_json_field(); ?>
                <?php submit_button(); ?>
            </form>
            <h2><?php esc_html_e( 'Uso rápido del shortcode', 'simulatepress' ); ?></h2>
            <p><?php esc_html_e( 'Agrega el siguiente shortcode en cualquier página o entrada:', 'simulatepress' ); ?></p>
            <pre><code>[simulatepress]</code></pre>
        </div>
        <?php
    }

    public function render_settings_section() {
        esc_html_e( 'Usa el editor visual para configurar pasos, campos y precios. El plugin guarda internamente la configuración con formato JSON, pero tú solo verás opciones y controles sencillos.', 'simulatepress' );
    }

    public function render_json_field() {
        $config = $this->get_settings_config();
        $json = wp_json_encode( $config, JSON_PRETTY_PRINT );
        ?>
        <div id="simulatepress-config-editor" class="simulatepress-admin-editor">
            <h2 class="nav-tab-wrapper">
                <a href="#" class="nav-tab simulatepress-admin-tab simulatepress-admin-tab-active" data-panel="content"><?php esc_html_e( 'Contenido', 'simulatepress' ); ?></a>
                <a href="#" class="nav-tab simulatepress-admin-tab" data-panel="appearance"><?php esc_html_e( 'Estilos', 'simulatepress' ); ?></a>
            </h2>
            <div class="simulatepress-admin-panel simulatepress-admin-panel-active" data-panel="content">
                <p><?php esc_html_e( 'Configura las opciones que mostrarán los usuarios en cada paso del simulador.', 'simulatepress' ); ?></p>
                <div class="simulatepress-admin-header">
                    <div class="simulatepress-admin-field-row">
                        <label for="simulatepress-title"><?php esc_html_e( 'Título del simulador', 'simulatepress' ); ?></label>
                        <input type="text" id="simulatepress-title" class="simulatepress-admin-text" />
                    </div>
                    <div class="simulatepress-admin-field-row">
                        <label for="simulatepress-description"><?php esc_html_e( 'Descripción', 'simulatepress' ); ?></label>
                        <textarea id="simulatepress-description" class="simulatepress-admin-textarea"></textarea>
                    </div>
                </div>
                <div class="simulatepress-admin-steps" id="simulatepress-steps"></div>
                <button type="button" class="button button-primary" id="simulatepress-add-step"><?php esc_html_e( 'Agregar paso', 'simulatepress' ); ?></button>
            </div>
            <div class="simulatepress-admin-panel" data-panel="appearance">
                <div class="simulatepress-admin-appearance-grid">
                    <div class="simulatepress-admin-appearance-main">
                        <p><?php esc_html_e( 'Personaliza los estilos del simulador para que encaje con tu web.', 'simulatepress' ); ?></p>
                        <div class="simulatepress-admin-card">
                            <h3><?php esc_html_e( 'Presets', 'simulatepress' ); ?></h3>
                            <div class="simulatepress-admin-field-row">
                                <select id="simulatepress-style-preset" class="simulatepress-admin-control">
                                    <option value=""><?php esc_html_e( '— Elige uno —', 'simulatepress' ); ?></option>
                                    <option value="default"><?php esc_html_e( 'Predeterminado', 'simulatepress' ); ?></option>
                                    <option value="modern"><?php esc_html_e( 'Moderno', 'simulatepress' ); ?></option>
                                    <option value="minimal"><?php esc_html_e( 'Minimal', 'simulatepress' ); ?></option>
                                </select>
                                <button type="button" class="button" id="simulatepress-apply-preset"><?php esc_html_e( 'Aplicar', 'simulatepress' ); ?></button>
                            </div>
                        </div>
                        <div class="simulatepress-admin-card">
                            <h3><?php esc_html_e( 'Tipografías', 'simulatepress' ); ?></h3>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-title-font-family"><?php esc_html_e( 'Fuente del título', 'simulatepress' ); ?></label>
                                <select id="simulatepress-title-font-family" class="simulatepress-admin-control">
                                    <option value="Arial, sans-serif"><?php esc_html_e( 'Arial', 'simulatepress' ); ?></option>
                                    <option value="Helvetica, sans-serif"><?php esc_html_e( 'Helvetica', 'simulatepress' ); ?></option>
                                    <option value="'Open Sans', sans-serif"><?php esc_html_e( 'Open Sans', 'simulatepress' ); ?></option>
                                    <option value="'Roboto', sans-serif"><?php esc_html_e( 'Roboto', 'simulatepress' ); ?></option>
                                    <option value="Georgia, serif"><?php esc_html_e( 'Georgia', 'simulatepress' ); ?></option>
                                </select>
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-title-font-size"><?php esc_html_e( 'Tamaño del título', 'simulatepress' ); ?></label>
                                <input type="number" id="simulatepress-title-font-size" class="simulatepress-admin-control" min="16" max="36" step="1" />
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-font-family"><?php esc_html_e( 'Fuente del texto', 'simulatepress' ); ?></label>
                                <select id="simulatepress-font-family" class="simulatepress-admin-control">
                                    <option value="Arial, sans-serif"><?php esc_html_e( 'Arial', 'simulatepress' ); ?></option>
                                    <option value="Helvetica, sans-serif"><?php esc_html_e( 'Helvetica', 'simulatepress' ); ?></option>
                                    <option value="'Open Sans', sans-serif"><?php esc_html_e( 'Open Sans', 'simulatepress' ); ?></option>
                                    <option value="'Roboto', sans-serif"><?php esc_html_e( 'Roboto', 'simulatepress' ); ?></option>
                                    <option value="Georgia, serif"><?php esc_html_e( 'Georgia', 'simulatepress' ); ?></option>
                                </select>
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-font-size"><?php esc_html_e( 'Tamaño del texto', 'simulatepress' ); ?></label>
                                <input type="number" id="simulatepress-font-size" class="simulatepress-admin-control" min="12" max="24" step="1" />
                            </div>
                        </div>
                        <div class="simulatepress-admin-card">
                            <h3><?php esc_html_e( 'Colores', 'simulatepress' ); ?></h3>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-title-color"><?php esc_html_e( 'Color del título', 'simulatepress' ); ?></label>
                                <input type="color" id="simulatepress-title-color" class="simulatepress-admin-control" />
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-body-color"><?php esc_html_e( 'Color del texto', 'simulatepress' ); ?></label>
                                <input type="color" id="simulatepress-body-color" class="simulatepress-admin-control" />
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-primary-color"><?php esc_html_e( 'Color principal', 'simulatepress' ); ?></label>
                                <input type="color" id="simulatepress-primary-color" class="simulatepress-admin-control" />
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-accent-color"><?php esc_html_e( 'Color de acento', 'simulatepress' ); ?></label>
                                <input type="color" id="simulatepress-accent-color" class="simulatepress-admin-control" />
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-button-color"><?php esc_html_e( 'Color del botón', 'simulatepress' ); ?></label>
                                <input type="color" id="simulatepress-button-color" class="simulatepress-admin-control" />
                            </div>
                            <div class="simulatepress-admin-field-row">
                                <label for="simulatepress-background-color"><?php esc_html_e( 'Color de fondo', 'simulatepress' ); ?></label>
                                <input type="color" id="simulatepress-background-color" class="simulatepress-admin-control" />
                            </div>
                        </div>
                    </div>
                    <div class="simulatepress-admin-appearance-preview">
                        <h3><?php esc_html_e( 'Previsualización', 'simulatepress' ); ?></h3>
                        <div class="simulatepress-admin-preview-box">
                            <strong class="simulatepress-preview-title"><?php esc_html_e( 'Simulador de costos', 'simulatepress' ); ?></strong>
                            <p class="simulatepress-preview-text"><?php esc_html_e( 'Ejemplo de vista previa con los estilos seleccionados.', 'simulatepress' ); ?></p>
                            <button type="button" class="simulatepress-preview-button button"><?php esc_html_e( 'Simular', 'simulatepress' ); ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <textarea id="simulatepress_calculator_json" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[calculator_json]" class="simulatepress-config-json" style="display:none;"><?php echo esc_textarea( $json ); ?></textarea>
        <p class="description"><?php esc_html_e( 'Utiliza los controles para editar el simulador de forma visual. El JSON oculto se actualiza automáticamente antes de guardar.', 'simulatepress' ); ?></p>
        <?php
    }

    public function enqueue_assets( $hook ) {
        if ( 'toplevel_page_simulatepress' !== $hook ) {
            return;
        }

        wp_enqueue_style( 'simulatepress-admin-style', SIMULATEPRESS_URL . 'assets/css/simulatepress-admin.css', array(), SIMULATEPRESS_VERSION );
        wp_enqueue_script( 'simulatepress-admin-script', SIMULATEPRESS_URL . 'assets/js/simulatepress-admin.js', array(), SIMULATEPRESS_VERSION, true );
    }

    private function is_valid_json( $json ) {
        json_decode( $json );
        return JSON_ERROR_NONE === json_last_error();
    }

    private function get_settings_config() {
        $json = isset( $this->options['calculator_json'] ) ? $this->options['calculator_json'] : $this->get_default_json();
        $config = json_decode( $json, true );

        if ( ! is_array( $config ) ) {
            $config = json_decode( $this->get_default_json(), true );
        }

        return $config;
    }

    private function get_default_json() {
        $default = array(
            'title'       => 'Simulador de costos',
            'description' => 'Elige las opciones que necesitas y obtén una estimación automática.',
            'styles'      => array(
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
            ),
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
