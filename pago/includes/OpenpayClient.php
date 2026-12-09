<?php
/**
 * ============================================================================
 * CLIENTE REST NATIVO DE OPENPAY (PHP PURO)
 * ============================================================================
 * Gestiona la comunicación segura con la API de Openpay mediante cURL.
 * Sin dependencias externas ni Composer.
 */

class OpenpayException extends Exception
{
    protected $error_code;
    protected $category;
    protected $http_code;
    protected $user_message;
    protected $raw_data;

    public function __construct($message, $error_code = 0, $http_code = 0, $category = '', $raw_data = null)
    {
        $this->error_code = $error_code;
        $this->http_code = $http_code;
        $this->category = $category;
        $this->raw_data = $raw_data;
        $this->user_message = openpay_translate_error($error_code, $message);

        parent::__construct($this->user_message, (int)$error_code);
    }

    public function getErrorCode() { return $this->error_code; }
    public function getCategory() { return $this->category; }
    public function getHttpCode() { return $this->http_code; }
    public function getUserMessage() { return $this->user_message; }
    public function getRawData() { return $this->raw_data; }
}

class OpenpayClient
{
    private $merchant_id;
    private $private_key;
    private $public_key;
    private $is_production;
    private $api_base_url;
    private $timeout = 30;

    public function __construct(
        $merchant_id = OPENPAY_MERCHANT_ID,
        $private_key = OPENPAY_PRIVATE_KEY,
        $public_key = OPENPAY_PUBLIC_KEY,
        $is_production = OPENPAY_IS_PRODUCTION
    ) {
        $this->merchant_id = trim($merchant_id);
        $this->private_key = trim($private_key);
        $this->public_key = trim($public_key);
        $this->is_production = (bool)$is_production;

        $host = $this->is_production ? 'https://api.openpay.mx' : 'https://sandbox-api.openpay.mx';
        $this->api_base_url = "{$host}/v1/{$this->merchant_id}";
    }

    public function isProduction() {
        return $this->is_production;
    }

    public function getMerchantId() {
        return $this->merchant_id;
    }

    public function getPublicKey() {
        return $this->public_key;
    }

    /**
     * Realiza una petición HTTP a la API de Openpay
     */
    private function request($endpoint, $method = 'GET', $data = null)
    {
        $url = $this->api_base_url . '/' . ltrim($endpoint, '/');

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_USERAGENT, 'AI-TI Openpay PHP Client/1.0');
        
        // Autenticación HTTP Basic: username = Llave Privada, password = vacío
        curl_setopt($ch, CURLOPT_USERPWD, $this->private_key . ':');
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);

        // Desactivar verificación estricta de SSL en entornos locales si no hay CA bundle
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json; charset=utf-8'
        ];

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $json_payload = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_payload);
        } elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            $json_payload = is_string($data) ? $data : json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_payload);
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $raw_response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        $curl_errno = curl_errno($ch);
        curl_close($ch);

        if ($curl_errno) {
            throw new OpenpayException(
                "Error de conexión con Openpay ({$curl_error})",
                1000,
                0,
                'connection_error'
            );
        }

        $decoded = json_decode($raw_response, true);

        // Si la respuesta HTTP no es exitosa (200 o 201)
        if ($http_code < 200 || $http_code >= 300) {
            $error_code = $decoded['error_code'] ?? $http_code;
            $description = $decoded['description'] ?? 'Error desconocido reportado por la pasarela.';
            $category = $decoded['category'] ?? 'api_error';

            throw new OpenpayException($description, $error_code, $http_code, $category, $decoded);
        }

        return $decoded;
    }

    /**
     * Prueba de conexión con la cuenta de Openpay
     */
    public function testConnection()
    {
        try {
            // Consultar datos básicos del comercio en la API
            $response = $this->request('charges?limit=1', 'GET');
            return [
                'success' => true,
                'message' => 'Conexión exitosa con Openpay API.',
                'merchant_id' => $this->merchant_id,
                'mode' => $this->is_production ? 'Producción' : 'Sandbox (Pruebas)'
            ];
        } catch (OpenpayException $e) {
            return [
                'success' => false,
                'message' => $e->getUserMessage(),
                'error_code' => $e->getErrorCode(),
                'http_code' => $e->getHttpCode()
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Crear un cargo con Tarjeta (Crédito o Débito)
     * Soporta 3D Secure
     */
    public function createCardCharge(array $params)
    {
        $payload = [
            'source_id'         => $params['token_id'], // Token generado en frontend
            'method'            => 'card',
            'amount'            => round((float)$params['amount'], 2),
            'currency'          => $params['currency'] ?? OPENPAY_CURRENCY,
            'description'       => mb_substr($params['description'] ?? 'Pago de Servicios AI-TI', 0, 250),
            'order_id'          => $params['order_id'],
            'device_session_id' => $params['device_session_id'] ?? null,
            'customer'          => [
                'name'         => $params['customer_name'] ?? 'Cliente',
                'last_name'    => $params['customer_last_name'] ?? '',
                'email'        => $params['customer_email'],
                'phone_number' => $params['customer_phone'] ?? '5500000000'
            ]
        ];

        // Configuración de 3D Secure si está activo
        $use_3ds = $params['use_3d_secure'] ?? OPENPAY_USE_3D_SECURE;
        if ($use_3ds) {
            $payload['use_3d_secure'] = true;
            $payload['redirect_url'] = $params['redirect_url'] ?? (PAGO_MODULE_URL . '3dsecure_return.php');
        }

        return $this->request('charges', 'POST', $payload);
    }

    /**
     * Crear un cargo por Transferencia SPEI (con generación de CLABE STP única)
     */
    public function createSpeiCharge(array $params)
    {
        // Calcular fecha y hora límite de pago (due_date en formato ISO 8601)
        $due_hours = (int)($params['due_hours'] ?? OPENPAY_SPEI_DUE_HOURS);
        $due_timestamp = time() + ($due_hours * 3600);
        $due_date = date('Y-m-d\TH:i:sP', $due_timestamp);

        $payload = [
            'method'      => 'bank_account',
            'amount'      => round((float)$params['amount'], 2),
            'currency'    => $params['currency'] ?? OPENPAY_CURRENCY,
            'description' => mb_substr($params['description'] ?? 'Pago de Servicios AI-TI (SPEI)', 0, 250),
            'order_id'    => $params['order_id'],
            'due_date'    => $due_date,
            'customer'    => [
                'name'         => $params['customer_name'] ?? 'Cliente',
                'last_name'    => $params['customer_last_name'] ?? '',
                'email'        => $params['customer_email'],
                'phone_number' => $params['customer_phone'] ?? '5500000000'
            ]
        ];

        return $this->request('charges', 'POST', $payload);
    }

    /**
     * Consultar el estado de un cargo por su ID de Openpay (tr...)
     */
    public function getCharge($charge_id)
    {
        return $this->request("charges/{$charge_id}", 'GET');
    }

    /**
     * Buscar cargos por Order ID
     */
    public function getChargesByOrderId($order_id)
    {
        $order_id_enc = urlencode($order_id);
        return $this->request("charges?order_id={$order_id_enc}", 'GET');
    }
}

