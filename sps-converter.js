jQuery(document).ready(function($) {

    // URL base de tu API REST de WordPress (obtendrá el precio de BTC)
    // Nota: El plugin detecta la divisa por defecto configurada en PHP.
    const API_URL = '/wp-json/sps/v1/price';
    const SATOSHIS_PER_BTC = 100000000;
    
    // Función de formato
    function formatSatoshis(sats) {
        // Redondea y aplica el formato de miles español (punto)
        return Math.round(sats).toLocaleString('es-ES');
    }

    // Función principal para obtener el precio de BTC y luego convertir
    $.getJSON(API_URL, function(data) {
        if (data.success && data.btc_price > 0) {
            const btcPrice = data.btc_price;
            const currency = data.currency;

            // Define el símbolo de moneda basado en la divisa obtenida (para limpieza del texto)
            const currencySymbol = (currency === 'EUR') ? '€' : '$';
            
            // 2. Iterar sobre todos los placeholders del shortcode
            $('[data-sps-price-target="true"]').each(function() {
                const $satsPlaceholder = $(this);
                let priceValue = 0;
                
                // 3. Prioridad 1: Precio manual (si se especificó en el shortcode)
                const manualAmount = $satsPlaceholder.data('sps-manual-amount');
                if (manualAmount && parseFloat(manualAmount) > 0) {
                    priceValue = parseFloat(manualAmount);
                } else {
                    // 4. Prioridad 2: Leer el precio del DOM de WooCommerce (el caso del catálogo)
                    
                    // Buscamos el elemento del precio dentro del contenedor más cercano del producto (li.wc-block-product)
                    const $priceElement = $satsPlaceholder.closest('.wc-block-product, .product').find('.woocommerce-Price-amount').first();
                    
                    if ($priceElement.length) {
                        let priceText = $priceElement.text();
                        
                        // Limpiar el texto: Eliminar símbolo, espacios, y reemplazar coma por punto
                        priceText = priceText.replace(currencySymbol, '').trim();
                        priceText = priceText.replace(/\./g, ''); // Eliminar separadores de miles (puntos)
                        priceValue = parseFloat(priceText.replace(',', '.')); // Reemplazar coma decimal por punto
                    }
                }
                
                if (priceValue > 0) {
                    // 5. Calcular Satoshis
                    const satoshis = (priceValue / btcPrice) * SATOSHIS_PER_BTC;
                    
                    // 6. Mostrar el resultado
                    $satsPlaceholder.html(`<bdi>${formatSatoshis(satoshis)} sats</bdi>`);
                } else {
                    // 7. Mostrar error si no se encontró un precio válido
                    $satsPlaceholder.html('<span class="error">Precio no disponible.</span>');
                }
            });

        } else {
            console.error('Error al obtener la cotización de BTC desde la API.');
            $('[data-sps-price-target="true"]').html('<span class="error">Error de cotización.</span>');
        }
    }).fail(function() {
        console.error('Fallo en la conexión al API REST o red.');
        $('[data-sps-price-target="true"]').html('<span class="error">Fallo de red.</span>');
    });

});