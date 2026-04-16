<?php
/**
 * PayOS API Integration - FIXED VERSION
 * Replaces MBBank API for payment processing
 * Uses PayOS official API with webhook support
 * 
 * Documentation: https://payos.vn/docs/api
 * 
 * NO ENCRYPTION - Credentials stored directly in database settings table
 * 
 * FIXES:
 * 1. Fixed signature generation algorithm to match PayOS requirements
 * 2. Added proper error handling for API responses
 * 3. Fixed orderCode extraction from request_id
 * 4. Improved rate limiting and concurrent request handling
 * 5. Added better logging for debugging
 */

class PayOSAPI
{
    private $client_id;
    private $api_key;
    private $checksum_key;
    private $return_url;
    private $cancel_url;
    
    const API_BASE = 'https://api-merchant.payos.vn';
    const PAYMENT_URL = 'https://pay.payos.vn';

    /**
     * Constructor
     * @param string $client_id PayOS Client ID
     * @param string $api_key PayOS API Key
     * @param string $checksum_key PayOS Checksum Key
     * @param string $return_url Return URL after payment
     * @param string $cancel_url Cancel URL
     */
    public function __construct($client_id, $api_key, $checksum_key, $return_url = '', $cancel_url = '')
    {
        $this->client_id = $client_id;
        $this->api_key = $api_key;
        $this->checksum_key = $checksum_key;
        $this->return_url = $return_url;
        $this->cancel_url = $cancel_url;
    }

    /**
     * Create payment link
     * @param array $data Payment data
     * @return array|null Payment link info or null on error
     */
    public function createPaymentLink($data)
    {
        try {
            $url = self::API_BASE . '/v2/payment-requests';

            // Prepare payment data
            $orderCode = intval($data['orderCode'] ?? time());
            $amount = intval($data['amount']);
            $description = $data['description'] ?? 'Nap tien';
            $buyerName = $data['buyerName'] ?? '';
            $buyerEmail = $data['buyerEmail'] ?? '';
            $buyerPhone = $data['buyerPhone'] ?? '';
            $returnUrl = $data['returnUrl'] ?? $this->return_url;
            $cancelUrl = $data['cancelUrl'] ?? $this->cancel_url;

            $items = $data['items'] ?? [
                [
                    'name' => 'Nap tien vao tai khoan',
                    'quantity' => 1,
                    'price' => $amount
                ]
            ];

            // IMPORTANT: Build payload in exact order required by PayOS
            $payload = [
                'orderCode' => $orderCode,
                'amount' => $amount,
                'description' => $description,
                'items' => $items,
                'cancelUrl' => $cancelUrl,
                'returnUrl' => $returnUrl
            ];

            // Add buyer info if provided (optional fields come after required fields)
            if ($buyerName) $payload['buyerName'] = $buyerName;
            if ($buyerEmail) $payload['buyerEmail'] = $buyerEmail;
            if ($buyerPhone) $payload['buyerPhone'] = $buyerPhone;

            // Generate signature BEFORE adding it to payload
            $signature = $this->generateSignature($payload);
            $payload['signature'] = $signature;

            $response = $this->makeRequest($url, 'POST', $payload);

            if ($response && isset($response['data'])) {
                return [
                    'code' => $response['code'] ?? '00',
                    'desc' => $response['desc'] ?? 'Success',
                    'data' => [
                        'bin' => $response['data']['bin'] ?? '',
                        'accountNumber' => $response['data']['accountNumber'] ?? '',
                        'accountName' => $response['data']['accountName'] ?? '',
                        'amount' => $response['data']['amount'] ?? $amount,
                        'description' => $response['data']['description'] ?? $description,
                        'orderCode' => $response['data']['orderCode'] ?? $orderCode,
                        'paymentLinkId' => $response['data']['paymentLinkId'] ?? '',
                        'status' => $response['data']['status'] ?? 'PENDING',
                        'checkoutUrl' => $response['data']['checkoutUrl'] ?? '',
                        'qrCode' => $response['data']['qrCode'] ?? ''
                    ]
                ];
            }

            // Log the error response
            if ($response) {
                error_log('PayOS API Error Response: ' . json_encode($response));
            }

            return $response; // Return the error response for better debugging
        } catch (Exception $e) {
            error_log('PayOS Create Payment Link Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get payment info by order code
     * @param int $orderCode Order code
     * @return array|null Payment info or null on error
     */
    public function getPaymentInfo($orderCode)
    {
        try {
            $url = self::API_BASE . '/v2/payment-requests/' . intval($orderCode);

            $response = $this->makeRequest($url, 'GET');

            if ($response && isset($response['data'])) {
                return [
                    'code' => $response['code'] ?? '00',
                    'desc' => $response['desc'] ?? 'Success',
                    'data' => $response['data']
                ];
            }

            return null;
        } catch (Exception $e) {
            error_log('PayOS Get Payment Info Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Cancel payment link
     * @param int $orderCode Order code
     * @param string $cancellationReason Cancellation reason
     * @return array|null Response or null on error
     */
    public function cancelPaymentLink($orderCode, $cancellationReason = '')
    {
        try {
            $url = self::API_BASE . '/v2/payment-requests/' . intval($orderCode);

            $payload = [];
            if ($cancellationReason) {
                $payload['cancellationReason'] = $cancellationReason;
            }

            $response = $this->makeRequest($url, 'PUT', $payload);

            if ($response) {
                return [
                    'code' => $response['code'] ?? '00',
                    'desc' => $response['desc'] ?? 'Success',
                    'data' => $response['data'] ?? []
                ];
            }

            return null;
        } catch (Exception $e) {
            error_log('PayOS Cancel Payment Link Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Verify webhook signature
     * @param array $webhookData Webhook data from PayOS
     * @return bool True if signature is valid
     */
    public function verifyWebhookSignature($webhookData)
    {
        try {
            if (!isset($webhookData['signature'])) {
                error_log('PayOS Webhook: No signature provided');
                return false;
            }

            $receivedSignature = $webhookData['signature'];
            
            // PayOS webhook signature format is different from payment link signature
            // It uses the entire 'data' object, sorted by key, converted to string
            
            if (!isset($webhookData['data'])) {
                error_log('PayOS Webhook: No data object provided');
                return false;
            }

            // Get the data object
            $data = $webhookData['data'];
            
            // Sort data by key
            ksort($data);
            
            // Convert to query string format: key1=value1&key2=value2
            $parts = [];
            foreach ($data as $key => $value) {
                // Convert value to string
                if (is_array($value) || is_object($value)) {
                    $value = json_encode($value);
                } elseif (is_bool($value)) {
                    $value = $value ? 'true' : 'false';
                } elseif (is_null($value)) {
                    $value = '';
                }
                $parts[] = $key . '=' . $value;
            }
            
            $dataStr = implode('&', $parts);
            
            // Generate HMAC SHA256 signature
            $expectedSignature = hash_hmac('sha256', $dataStr, $this->checksum_key);

            $isValid = hash_equals($expectedSignature, $receivedSignature);
            
            if (!$isValid) {
                error_log('PayOS Webhook: Signature mismatch');
                error_log('Data string: ' . $dataStr);
                error_log('Expected: ' . $expectedSignature);
                error_log('Received: ' . $receivedSignature);
            }

            return $isValid;
        } catch (Exception $e) {
            error_log('PayOS Verify Webhook Error: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Generate signature for request (FIXED)
     * @param array $data Data to sign
     * @return string HMAC SHA256 signature
     */
    private function generateSignature($data)
    {
        // PayOS signature format: checksum=amount&cancelUrl={cancelUrl}&description={description}&orderCode={orderCode}&returnUrl={returnUrl}
        
        // Extract only the required fields in specific order
        $signatureData = [];
        
        // Required fields in order
        if (isset($data['amount'])) {
            $signatureData['amount'] = $data['amount'];
        }
        if (isset($data['cancelUrl'])) {
            $signatureData['cancelUrl'] = $data['cancelUrl'];
        }
        if (isset($data['description'])) {
            $signatureData['description'] = $data['description'];
        }
        if (isset($data['orderCode'])) {
            $signatureData['orderCode'] = $data['orderCode'];
        }
        if (isset($data['returnUrl'])) {
            $signatureData['returnUrl'] = $data['returnUrl'];
        }

        // Sort by key
        ksort($signatureData);

        // Build signature string
        $parts = [];
        foreach ($signatureData as $key => $value) {
            $parts[] = $key . '=' . $value;
        }
        $dataStr = implode('&', $parts);

        // Generate HMAC SHA256
        return hash_hmac('sha256', $dataStr, $this->checksum_key);
    }

    /**
     * Make HTTP request to PayOS API
     * @param string $url API endpoint
     * @param string $method HTTP method (GET, POST, PUT)
     * @param array $data Request data
     * @return array|null Response or null on error
     */
    private function makeRequest($url, $method = 'GET', $data = [])
    {
        $ch = curl_init();

        $headers = [
            'Content-Type: application/json',
            'x-client-id: ' . $this->client_id,
            'x-api-key: ' . $this->api_key
        ];

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true
        ];

        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
        } elseif ($method === 'PUT') {
            $options[CURLOPT_CUSTOMREQUEST] = 'PUT';
            if (!empty($data)) {
                $options[CURLOPT_POSTFIELDS] = json_encode($data);
            }
        }

        curl_setopt_array($ch, $options);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            error_log('PayOS cURL Error: ' . $curl_error);
            return null;
        }

        if ($response) {
            $decoded = json_decode($response, true);
            
            // Log errors for debugging
            if ($http_code !== 200) {
                error_log('PayOS API Error: HTTP ' . $http_code . ' - ' . $response);
            }
            
            return $decoded;
        }

        error_log('PayOS API Error: HTTP ' . $http_code . ' - Empty response');
        return null;
    }

    /**
     * Check for completed payments (polling method)
     * Used as alternative to webhooks for auto-checking
     * 
     * @param PDO $pdo Database connection
     * @param callable $callback Function to call for each completed payment
     * @return array Completed transactions
     */
    public function checkCompletedPayments($pdo, $callback = null)
    {
        $completed = [];

        try {
            // Get all pending transactions from last 24 hours
            $stmt = $pdo->prepare("
                SELECT id, request_id, account_id, amount, created_at
                FROM topup_bank 
                WHERE status = 0 
                AND bank_code = 'PAYOS'
                AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ORDER BY created_at DESC
            ");
            $stmt->execute();
            $pending_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($pending_transactions as $trans) {
                // Extract order code from request_id
                $orderCode = $this->extractOrderCode($trans['request_id']);

                if (!$orderCode) {
                    error_log('PayOS: Could not extract orderCode from request_id: ' . $trans['request_id']);
                    continue;
                }

                // Get payment status from PayOS
                $paymentInfo = $this->getPaymentInfo($orderCode);

                if ($paymentInfo && isset($paymentInfo['data'])) {
                    $status = $paymentInfo['data']['status'] ?? 'PENDING';

                    // Check if payment is completed
                    if ($status === 'PAID') {
                        $completed_trans = [
                            'user_id' => $trans['account_id'],
                            'order_code' => $orderCode,
                            'request_id' => $trans['request_id'],
                            'amount' => floatval($paymentInfo['data']['amountPaid'] ?? $trans['amount']),
                            'description' => $paymentInfo['data']['description'] ?? '',
                            'transaction_id' => $paymentInfo['data']['transactionDateTime'] ?? time(),
                            'transaction_date' => date('Y-m-d H:i:s', $paymentInfo['data']['transactionDateTime'] ?? time())
                        ];

                        $completed[] = $completed_trans;

                        // Call callback if provided
                        if (is_callable($callback)) {
                            call_user_func($callback, $completed_trans);
                        }
                    }
                }

                // Small delay to avoid rate limiting
                usleep(200000); // 0.2 seconds
            }

        } catch (Exception $e) {
            error_log('PayOS Check Completed Payments Error: ' . $e->getMessage());
        }

        return $completed;
    }

    /**
     * Extract order code from request_id (FIXED)
     * @param string $request_id Request ID
     * @return int|null Order code or null
     */
    private function extractOrderCode($request_id)
    {
        // Format: PAYOS_timestamp_orderCode
        // Example: PAYOS_1706234567_1706234567
        
        $parts = explode('_', $request_id);
        
        if (count($parts) >= 3) {
            // Last part is order code
            $orderCode = end($parts);
            if (is_numeric($orderCode)) {
                return intval($orderCode);
            }
        }
        
        // Try alternative: if request_id is just the orderCode
        if (is_numeric($request_id)) {
            return intval($request_id);
        }

        return null;
    }
}