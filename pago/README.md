# Módulo de Pasarela de Pagos Openpay (AI-TI)

Integración completa para recepción de pagos en línea con **Tarjeta de Crédito / Débito (con autenticación 3D Secure)** y **Transferencia Interbancaria SPEI (con CLABE STP única)** para el portal **AI-TI (Aplicaciones Integrales en TI)**.

---

## 1. Arquitectura y Archivos del Módulo

```text
pago/
├── config.php                  # Configuración de credenciales Openpay, cabeceras y sanitización
├── schema_pagos.sql            # Script SQL de la tabla 'pagos_openpay'
├── instalar_db.php             # Instalador y verificador web de la tabla en MySQL
├── index.php                   # Portal principal de cobro corporativo (Tarjeta + SPEI)
├── procesar_tarjeta.php        # Controlador backend para cobros con tarjeta y 3D Secure
├── procesar_spei.php           # Controlador backend para generar órdenes y CLABEs SPEI
├── ficha_spei.php              # Ficha de pago SPEI imprimible con verificador en tiempo real
├── 3dsecure_return.php         # Retorno y verificación del desafío bancario 3D Secure
├── confirmacion.php            # Comprobante y recibo oficial de pago exitoso
├── error.php                   # Pantalla de rechazo bancario con asistencia y reintento
├── consultar_estado.php        # Endpoint AJAX para sondeo en vivo de pagos SPEI
├── webhook.php                 # Receptor de notificaciones asíncronas de Openpay
├── test_conexion.php           # Herramienta web de diagnóstico de credenciales y API
├── assets/
│   ├── css/
│   │   └── pago.css            # Estilos corporativos AI-TI (#073E63, #289CC7, Montserrat)
│   └── js/
│       └── pago.js             # Tokenización OpenPay, antifraude, bloqueo de letras y máscaras
└── README.md                   # Documentación técnica y de seguridad
```

---

## 2. Configuración de Credenciales Openpay

Abre el archivo `pago/config.php` y coloca las credenciales obtenidas de tu panel de Openpay (**Dashboard -> Ajustes de Negocio -> Credenciales de API**):

```php
// Cambiar a true cuando vayas a recibir pagos reales
define('OPENPAY_IS_PRODUCTION', false); 

// Credenciales de Openpay
define('OPENPAY_MERCHANT_ID', 'tu_merchant_id');
define('OPENPAY_PRIVATE_KEY', 'sk_tu_llave_privada');
define('OPENPAY_PUBLIC_KEY',  'pk_tu_llave_publica');
```

---

## 3. Tarjetas de Prueba en Sandbox

En modo de pruebas (**Sandbox**), utiliza cualquiera de las siguientes tarjetas con cualquier fecha de expiración futura y cualquier código CVV (3 dígitos, o 4 para AMEX):

| Tipo / Escenario | Número de Tarjeta | CVV | Resultado Esperado |
| :--- | :--- | :--- | :--- |
| **Visa (Aprobada)** | `4152 3130 0000 0000` | 123 | Pago Aprobado Inmediato |
| **Mastercard (Aprobada)** | `5100 0000 0000 0000` | 123 | Pago Aprobado Inmediato |
| **American Express (Aprobada)** | `3700 000000 00004` | 1234 | Pago Aprobado Inmediato |
| **3D Secure (Desafío Bancario)** | `4152 3130 0000 0000` | 123 | Redirige al simulador bancario 3DS |
| **Fondos Insuficientes** | `4152 3130 0000 0005` | 123 | Rechazo (Código 3003) |
| **Tarjeta Declinada** | `4152 3130 0000 0001` | 123 | Rechazo (Código 3001) |
| **Tarjeta Expirada** | `4152 3130 0000 0002` | 123 | Rechazo (Código 3002) |

---

## 4. Flujo de Transferencia SPEI

1. El usuario selecciona la pestaña **Transferencia SPEI**.
2. Al dar clic en **Generar Ficha**, el backend llama a la API de Openpay solicitando un cargo con `method: "bank_account"`.
3. Openpay genera dinámicamente una **CLABE interbancaria STP de 18 dígitos** asignada exclusivamente a esa orden.
4. El usuario ve la **Ficha de Pago SPEI** con:
   - Banco Receptor: **STP (Sistema de Transferencias y Pagos)**
   - CLABE de 18 dígitos con botón de 1-clic para copiar.
   - Monto exacto en MXN.
   - Fecha límite de vigencia.
5. La página cuenta con **verificación en tiempo real (Polling)**: cada 5 segundos consulta si la transferencia ya fue acreditada por STP. En cuanto el pago se detecta, la pantalla se actualiza automáticamente a "¡Pago Acreditado!".

---

## 5. Configuración de Webhook en Openpay

Para que Openpay notifique automáticamente al sistema cuando un cliente termine una transferencia SPEI:

1. Entra a tu panel de **Openpay -> Ajustes de Negocio -> Webhooks**.
2. Da clic en **Crear Webhook**.
3. Ingresa la URL pública de tu webhook:
   ```text
   http://ai-ti.com.mx/pago/webhook.php
   ```
4. Selecciona los eventos:
   - `charge.succeeded`
   - `charge.failed`
   - `charge.cancelled`
5. Da clic en **Guardar**. Openpay enviará un evento de `verification` que nuestro archivo `pago/webhook.php` responderá automáticamente con código `200 OK`.

---

## 6. Base de Datos (`pagos_openpay`)

La tabla se crea automáticamente al acceder por primera vez a cualquier script del módulo de pagos, o visitando en el navegador:
```text
http://localhost:8000/pago/instalar_db.php
```

Campos principales:
- `order_id`: Folio interno único generado por AI-TI (`AITI-CC-...` o `AITI-SPEI-...`).
- `openpay_charge_id`: Identificador del cargo en los servidores de Openpay (`tr...`).
- `metodo`: `tarjeta` o `spei`.
- `monto` y `moneda`: Monto total de la transacción en MXN.
- `estado`: `pendiente`, `completado`, `fallido`, `cancelado`.
- `auth_code`: Código de autorización emitido por el banco.
- `spei_clabe`: CLABE STP única para el pago SPEI.

---

## 7. Blindaje de Seguridad y Mitigación de Vulnerabilidades

El módulo implementa un esquema de seguridad multicapa para garantizar la integridad de las transacciones y la confidencialidad de la información:

1. **Prevención de SQL Injection**:
   - Todas las consultas a la base de datos MySQL utilizan **Prepared Statements** (`$conecction->prepare()` con `$stmt->bind_param()`), aislando por completo los parámetros del código SQL ejecutable.
   - Los identificadores de orden (`order_id`) y cargos se validan mediante expresiones regulares estrictas (`/^[a-zA-Z0-9_\-]+$/`).

2. **Prevención de XSS y SSR (Server-Side Rendering / Scripting Injection)**:
   - Toda la información recibida vía `$_GET` y `$_POST` se procesa mediante funciones de sanitización (`openpay_clean_string`, `openpay_clean_email`, `openpay_clean_phone`, etc.) que eliminan etiquetas HTML, atributos sospechosos y secuencias de control.
   - En el renderizado de vistas (`index.php`, `confirmacion.php`, `ficha_spei.php`, `error.php`, `test_conexion.php`), todas las variables dinámicas se escapan con `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')`.
   - En el frontend (`pago.js`), los campos de texto eliminan caracteres especiales como `<`, `>`, `"`, `'` y `\` en tiempo real.

3. **Protección contra CSRF (Cross-Site Request Forgery)**:
   - Generación de token criptográficamente seguro por sesión (`openpay_generate_csrf_token()`).
   - Validación estricta con comparación en tiempo constante (`hash_equals()`) en `procesar_tarjeta.php` y `procesar_spei.php`.

4. **Protección contra SSRF (Server-Side Request Forgery) y Open Redirects**:
   - Validación de URLs de redirección de 3D Secure con lista blanca (`openpay_is_safe_redirect_url()`), asegurando que las redirecciones solo apunten a los servidores oficiales de Openpay (`*.openpay.mx`) o al propio dominio local.

5. **Cabeceras de Seguridad HTTP**:
   - `X-Frame-Options: SAMEORIGIN` (Mitiga Clickjacking).
   - `X-Content-Type-Options: nosniff` (Previene ataques de confusión MIME).
   - `X-XSS-Protection: 1; mode=block` (Filtro XSS en navegadores legados).
   - `Referrer-Policy: strict-origin-when-cross-origin` (Protege información sensible en cabeceras Referer).

---

## 8. Deshabilitación de Letras en Campos Numéricos

En el frontend (`pago/assets/js/pago.js`):
- Los campos **Número de Tarjeta**, **CVV**, **Fecha de Expiración**, **Teléfonos** y **Monto**:
  - Interceptan el evento `keydown` y bloquean inmediatamente cualquier pulsación de teclas correspondientes a letras (`a-z`, `A-Z`, acentos), caracteres especiales y símbolos, permitiendo únicamente números y teclas de navegación/edición (Backspace, Tab, Flechas, Enter).
  - Utilizan `beforeinput` para bloquear entradas no numéricas originadas por teclados virtuales de dispositivos móviles o dictado por voz.
  - Escuchan el evento `input` para depurar en milisegundos cualquier carácter no permitido insertado por autocompletado o extensiones de navegador.
  - Bloquean y filtran eventos de `paste` (copiar y pegar) y `drop` (arrastrar y soltar), garantizando que solo los dígitos numéricos sean admitidos.
  - Cuentan con los atributos HTML5 correspondientes: `inputmode="numeric"`, `pattern="[0-9]*"`, y `autocomplete` optimizado.
