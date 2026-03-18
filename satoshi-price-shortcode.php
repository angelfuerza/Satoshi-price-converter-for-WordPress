<?php
/**
 * Plugin Name: Satoshis Price Shortcode
 * Plugin URI: https://tuweb.com/
 * Description: Shortcode avanzado para mostrar el precio en Satoshis (sats) en tiempo real, utilizando un enfoque híbrido PHP/JavaScript para máxima compatibilidad con el sistema de Bloques de WooCommerce.
 * Version: 3.0
 * Author: Tu Nombre
 * Author URI: https://tuweb.com/
 * License: GPL2
 */

// Evitar el acceso directo al archivo
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =======================================================
//  1. CONFIGURACIÓN DEL PLUGIN EN EL PANEL DE AJUSTES
// =======================================================

/**
 * Añade la página de ajustes del plugin al menú de 'Ajustes'.
 */
function sps_add_admin_menu() {
    add_options_page(
        'Ajustes de Precio Satoshis', 
        'Precio Satoshis',           
        'manage_options',            
        'sps-settings',              
        'sps_settings_page'          
    );
}
add_action( 'admin_menu', 'sps_add_admin_menu' );

/**
 * Inicializa y registra los campos de configuración.
 */
function sps_settings_init() {
    register_setting( 'sps_settings_group', 'sps_default_currency' );
    register_setting( 'sps_settings_group', 'sps_default_css_class' );

    add_settings_section(
        'sps_main_section',
        'Ajustes Globales del Conversor',
        null,
        'sps-settings'
    );

    add_settings_field(
        'sps_default_currency_field',
        'Divisa Base por Defecto',
        'sps_currency_field_callback',
        'sps-settings',
        'sps_main_section'
    );

    add_settings_field(
        'sps_default_css_class_field',
        'Clase CSS Adicional',
        'sps_css_class_field_callback',
        'sps-settings',
        'sps_main_section'
    );
}
add_action( 'admin_init', 'sps_settings_init' );

/**
 * Renderiza la página de ajustes (Formulario HTML).
 */
function sps_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <form action="options.php" method="post">
            <?php
            settings_fields( 'sps_settings_group' );
            do_settings_sections( 'sps-settings' );
            submit_button( 'Guardar Ajustes' );
            ?>
        </form>
        <hr>
        <h2>Instrucciones de Uso (Shortcode)</h2>
        <p>Usa el Shortcode <code>[precio_sats]</code>. El plugin insertará un placeholder que será rellenado por JavaScript.</p>
        
        <h3>Modos de Uso:</h3>
        
        <h4>1. Detección Automática (Recomendado)</h4>
        <p><code>[precio_sats]</code></p>
        <p class="description">El JavaScript leerá el precio en EUR/USD que esté visible en el mismo contenedor de producto.</p>
        
        <h4>2. Precio Manual (Solo si no estás en un bucle)</h4>
        <p><code>[precio_sats monto="35.99"]</code></p>
        <p class="description">**Nota:** El modo JS está optimizado para leer precios de WooCommerce. Si pasas 'monto', el JS intentará usarlo como fallback, pero la detección automática es más robusta en plantillas de producto.</p>
    </div>
    <?php
}

// HTML del campo para seleccionar la divisa
function sps_currency_field_callback() {
    $selected = get_option( 'sps_default_currency', 'EUR' );
    ?>
    <select name="sps_default_currency">
        <option value="EUR" <?php selected( $selected, 'EUR' ); ?>>Euro (EUR)</option>
        <option value="USD" <?php selected( $selected, 'USD' ); ?>>Dólar Americano (USD)</option>
    </select>
    <p class="description">Moneda usada por defecto y para obtener la cotización de BTC.</p>
    <?php
}

// HTML del campo para la clase CSS
function sps_css_class_field_callback() {
    $value = get_option( 'sps_default_css_class', 'precio-sats-destacado' );
    ?>
    <input type="text" name="sps_default_css_class" value="<?php echo esc_attr( $value ); ?>" class="regular-text">
    <p class="description">Clase CSS que se añadirá al contenedor del resultado. Útil para estilizar.</p>
    <?php
}

// =======================================================
//  2. LÓGICA DE CACHÉ DE BTC Y ENDPOINT REST
// =======================================================

/**
 * Función central de obtención de BTC con manejo de caché (Transients).
 */
function sps_get_btc_price_cached( $moneda = 'EUR' ) {
    $moneda = strtolower( $moneda );
    if ( ! in_array( $moneda, array('eur', 'usd') ) ) {
        $moneda = strtolower( get_option( 'sps_default_currency', 'eur' ) );
    }

    $transient_key = 'btc_price_' . $moneda;
    $btc_price     = get_transient( $transient_key );

    if ( false === $btc_price ) {
        $api_url = "https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies={$moneda}";
        $response = wp_remote_get( $api_url, array( 'timeout' => 5 ) );

        if ( is_wp_error( $response ) ) {
             // Usar fallback cache si falla la nueva llamada
             $btc_price = get_transient( 'btc_price_fallback_' . $moneda ); 
        } else {
            $body = wp_remote_retrieve_body( $response );
            $data = json_decode( $body, true );

            if ( isset( $data['bitcoin'][$moneda] ) ) {
                $btc_price = floatval( $data['bitcoin'][$moneda] );
                // Cache principal (5 minutos)
                set_transient( $transient_key, $btc_price, 5 * MINUTE_IN_SECONDS );
                // Cache de fallback más larga (1 hora)
                set_transient( 'btc_price_fallback_' . $moneda, $btc_price, HOUR_IN_SECONDS );
            }
        }
    }

    // Devuelve 0 si sigue siendo falso o no válido
    return ( $btc_price > 0 ) ? $btc_price : 0;
}


/**
 * Callback para el endpoint REST.
 */
function sps_get_btc_price_rest( $request ) {
    $moneda = $request->get_param( 'currency' ) ? strtoupper( $request->get_param( 'currency' ) ) : get_option( 'sps_default_currency', 'EUR' );
    
    $btc_price = sps_get_btc_price_cached( $moneda );

    if ( $btc_price > 0 ) {
        return new WP_REST_Response( 
            array(
                'success' => true,
                'btc_price' => $btc_price,
                'currency' => $moneda
            ), 200 );
    }

    return new WP_REST_Response( 
        array(
            'success' => false,
            'message' => 'No se pudo obtener la cotización de BTC.'
        ), 500 );
}

/**
 * Registrar Endpoint REST.
 */
function sps_register_rest_endpoint() {
    register_rest_route( 'sps/v1', '/price', array(
        'methods' => 'GET',
        'callback' => 'sps_get_btc_price_rest',
        'permission_callback' => '__return_true' // Público
    ));
}
add_action( 'rest_api_init', 'sps_register_rest_endpoint' );


// =======================================================
// 3. SHORTCODE Y ENCOLAR SCRIPTS
// =======================================================

/**
 * Encolar el script JavaScript.
 */
function sps_enqueue_converter_script() {
    // Solo encolamos si estamos en el frontend.
    if ( is_admin() ) {
        return;
    }

    wp_enqueue_script( 
        'sps-converter-script', 
        plugins_url( 'sps-converter.js', __FILE__ ), 
        array('jquery'), 
        '3.0', 
        true // Cargar en el footer
    );
}
add_action( 'wp_enqueue_scripts', 'sps_enqueue_converter_script' );


/**
 * Manejador del Shortcode [precio_sats]. Solo actúa como contenedor.
 */
function sps_shortcode_handler( $atts ) {
    $default_class = get_option( 'sps_default_css_class', 'precio-sats-destacado' );
    
    $atts = shortcode_atts(
        array(
            'monto' => null, // Opcional, solo si se quiere forzar un monto fijo.
        ),
        $atts,
        'precio_sats'
    );

    // Creamos el contenedor (placeholder) que será rellenado por JS.
    $output = sprintf(
        '<p class="precio-en-satoshis %s" data-sps-price-target="true" data-sps-manual-amount="%s">Calculando Satoshis...</p>',
        esc_attr( $default_class ),
        esc_attr( $atts['monto'] )
    );
    
    return $output;
}
add_shortcode( 'precio_sats', 'sps_shortcode_handler' );