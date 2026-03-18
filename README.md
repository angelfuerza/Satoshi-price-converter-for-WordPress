# ₿ Satoshi Price Shortcode (v3.0)

![WordPress Version](https://img.shields.io/badge/WordPress-5.0+-blue.svg)
![WooCommerce Compatible](https://img.shields.io/badge/WooCommerce-Compatible-orange.svg)
![PHP-JS Hybrid](https://img.shields.io/badge/Architecture-PHP%20%2B%20JS%20Hybrid-yellow.svg)
![License](https://img.shields.io/badge/license-GPLv2-green.svg)

**Satoshi Price Shortcode** es un plugin avanzado para WooCommerce que permite mostrar el precio de tus productos en **Satoshis (sats)** en tiempo real. 

La versión 3.0 introduce una arquitectura híbrida diseñada específicamente para ser compatible con el **Full Site Editing (FSE)** de WordPress y los nuevos **Bloques de WooCommerce**, solucionando los problemas de detección de ID de producto en entornos modernos.

---

## 🚀 ¿Cómo funciona la Versión 3.0?

A diferencia de las versiones anteriores, la v3.0 separa la lógica para maximizar la compatibilidad:

1.  **Backend (PHP):** Gestiona la conexión segura con la API de CoinGecko, almacena la cotización de Bitcoin en caché (WP Transients) para no ralentizar tu web y expone los datos mediante un **REST API Endpoint** propio (`sps/v1/price`).
2.  **Frontend (JavaScript):** Detecta dinámicamente el precio en EUR/USD visible en el navegador, consulta nuestra API interna y realiza la conversión instantánea sin recargar la página.

---

## ✨ Características Clave

-   **Compatibilidad Total:** Funciona en Temas Clásicos, Elementor, Divi y el nuevo Editor de Bloques (Gutenberg).
-   **Alto Rendimiento:** La cotización de BTC está cacheada para evitar llamadas excesivas a APIs externas.
-   **Panel de Ajustes:** Configura la divisa base (EUR/USD) y personaliza las clases CSS desde `Ajustes > Precio Satoshis`.
-   **Detección Dinámica:** Capaz de leer precios en catálogos y fichas de producto individuales automáticamente.

---

## 🛠️ Instalación

1.  Descarga el repositorio y asegúrate de tener los archivos: `satoshi-price-shortcode.php`, `sps-converter.js` y `readme.txt`.
2.  Colócalos dentro de una carpeta llamada `satoshi-price-shortcode`.
3.  Comprime la carpeta en un archivo `.zip`.
4.  Sube y activa el plugin desde el panel de **WordPress > Plugins > Añadir nuevo**.

---

## 📖 Uso y Shortcodes

### 1. Modo Automático (Recomendado)
Ideal para plantillas de producto o catálogos. El script buscará el precio de WooCommerce más cercano y lo convertirá a sats.
```bbcode
[precio_sats]