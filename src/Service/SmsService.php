<?php
namespace App\Service;
use Cake\Core\Configure;
use Cake\Http\Client;

class SmsService
{
    private string $endpoint,$username,$password,$senderid,$deptSecureKey;
    private array $templateids,$responseArr;


    public function __construct()
    {
        //$config = config('ESDL');
        $config = Configure::read('SMS');

        if (empty($config)) {
            throw new \RuntimeException('SMS configuration not found');
        }

        $this->endpoint = $config['endpoint'];
        $this->username = $config['username'];
        $this->password = $config['password'];
        $this->senderid = $config['senderid'];
        $this->deptSecureKey = $config['deptSecureKey'];
        $this->templateids = $config['templateids'];
        $this->responseArr = $config['responseArr'];

        
    }

    public function sendSMS($smsType,$mobileno, $message)
    {
        $key = hash(
            'sha512',
            trim($this->username) .
            trim($this->senderid) .
            trim($message) .
            trim($this->deptSecureKey)
        );

        $encryp_password = sha1(trim($this->password));
        //echo $smsType;
        $templateid = $this->templateids[$smsType];
       
        $data = [
            "username" => trim($this->username),
            "password" => trim($encryp_password),
            "senderid" => trim($this->senderid),
            "content" => trim($message),
            "smsservicetype" => "singlemsg",
            "mobileno" => trim($mobileno),
            "key" => trim($key),
            "templateid" => trim($templateid)
        ];

        $http = new Client([
            'timeout' => 30
        ]);

        $response = $http->post(
            $this->endpoint,
            $data
        );

        $result = $response->getStringBody();
        $response = explode(',', trim($result));
        $res_no = substr(trim($response[0]), 0, 3);
        if ($res_no === '402') {
            return 'Y';
        }

        return $this->responseArr[$res_no] ?? 'Unknown Error';
       // return $response->getStringBody();
    }
    
    public function testSendUnicodeSms($smsType, $mobileno, $message): string
    {
        try {
            // Validate template ID.
            if (!isset($this->templateids[$smsType]) || empty($this->templateids[$smsType])) {
                \Cake\Log\Log::error(
                    'C-DAC SMS: Template ID not configured: ' . $smsType
                );

                return 'Template ID not configured';
            }

            $templateid = trim($this->templateids[$smsType]);
            $message = trim($message);

            // Validate UTF-8 message.
            if (!mb_check_encoding($message, 'UTF-8')) {
                \Cake\Log\Log::error(
                    'C-DAC SMS: Invalid UTF-8 message encoding.'
                );

                return 'Invalid UTF-8 message encoding';
            }

            // Convert each Unicode character into decimal HTML entity.
            // Example: Marathi character अ becomes &#2309;
            $characters = preg_split('//u', $message, -1, PREG_SPLIT_NO_EMPTY);

            if ($characters === false) {
                return 'Unable to process Unicode message';
            }

            $finalMessage = '';

            foreach ($characters as $character) {
                $unicodeValue = mb_ord($character, 'UTF-8');
                $finalMessage .= '&#' . $unicodeValue . ';';
            }

            // Generate SHA-512 hash using converted Unicode message.
            $hashInput =
                trim($this->username) .
                trim($this->senderid) .
                trim($finalMessage) .
                trim($this->deptSecureKey);

            $key = hash('sha512', $hashInput);

            // Encrypt password (same as existing working function).
            $encryp_password = sha1(trim($this->password));

            // Prepare Unicode SMS request.
            $data = [
                'username'       => trim($this->username),
                'password'       => $encryp_password,
                'senderid'       => trim($this->senderid),
                'content'        => $finalMessage,
                'smsservicetype' => 'unicodemsg',
                'mobileno'       => trim($mobileno),
                'key'            => $key,
                'templateid'     => $templateid
            ];

            // Log request details without exposing credentials.
            \Cake\Log\Log::debug(
                'C-DAC Unicode SMS Request: ' . json_encode([
                    'sms_type' => $smsType,
                    'mobile' => $mobileno,
                    'template_id' => $templateid,
                    'original_message' => $message,
                    'converted_message' => $finalMessage,
                    'original_message_bytes' => strlen($message),
                    'converted_message_bytes' => strlen($finalMessage),
                    'service_type' => 'unicodemsg'
                ], JSON_UNESCAPED_UNICODE)
            );

            // Initialize HTTP client.
            $http = new \Cake\Http\Client([
                'timeout' => 30
            ]);

            // Send request to C-DAC.
            $httpResponse = $http->post(
                $this->endpoint,
                $data
            );

            $httpStatus = $httpResponse->getStatusCode();
            $rawResponse = trim($httpResponse->getStringBody());

            // Log actual response.
            \Cake\Log\Log::debug(
                'C-DAC Unicode SMS HTTP Status: ' . $httpStatus
            );

            \Cake\Log\Log::debug(
                'C-DAC Unicode SMS Raw Response: ' . $rawResponse
            );

            if ($rawResponse === '') {
                \Cake\Log\Log::error(
                    'C-DAC Unicode SMS: Empty response. HTTP Status: ' .
                    $httpStatus
                );

                return 'Empty response from C-DAC';
            }

            // Handle hash mismatch.
            if (stripos($rawResponse, 'Error 416') !== false) {
                \Cake\Log\Log::error(
                    'C-DAC Unicode SMS Hash Mismatch: ' . $rawResponse
                );

                return $rawResponse;
            }

            // Extract response code.
            if (preg_match('/^\s*(\d{3})/', $rawResponse, $matches)) {
                $res_no = $matches[1];

                if ($res_no === '402') {
                    \Cake\Log\Log::info(
                        'C-DAC Unicode SMS submitted successfully: ' .
                        $rawResponse
                    );

                    return 'Y';
                }

                $errorMessage = $this->responseArr[$res_no] ?? 'Unknown Error';

                \Cake\Log\Log::error(
                    'C-DAC Unicode SMS Failed. Code: ' .
                    $res_no . ' | Message: ' . $errorMessage .
                    ' | Raw Response: ' . $rawResponse
                );

                return $errorMessage;
            }

            \Cake\Log\Log::error(
                'C-DAC Unicode SMS: Unrecognized response: ' . $rawResponse
            );

            return 'Invalid response from C-DAC: ' . $rawResponse;

        } catch (\Throwable $e) {
            \Cake\Log\Log::error(
                'C-DAC Unicode SMS Exception: ' .
                $e->getMessage() .
                ' | File: ' . $e->getFile() .
                ' | Line: ' . $e->getLine()
            );

            return 'SMS API Error: ' . $e->getMessage();
        }
    }

    public function sendUnicodeSms(
        string $mobileno,
        string $message,
        string $templateId
    ): array {

        $result = [
            'status'       => false,
            'httpCode'     => null,
            'responseCode' => '',
            'response'     => '',
            'message'      => ''
        ];

        try {
            // Validate required parameters.
            $mobileno = trim($mobileno);
            $templateId = trim($templateId);
            $message = trim($message);

            if ($mobileno === '') {
                $result['message'] = 'Mobile number is empty.';
                return $result;
            }

            if ($templateId === '') {
                $result['message'] = 'SMS template ID is missing.';
                return $result;
            }

            if ($message === '') {
                $result['message'] = 'SMS message is empty.';
                return $result;
            }

            // Validate UTF-8 message.
            if (!mb_check_encoding($message, 'UTF-8')) {
                $result['message'] = 'Invalid UTF-8 message encoding.';

                \Cake\Log\Log::error(
                    'C-DAC Unicode SMS: Invalid UTF-8 message encoding.'
                );

                return $result;
            }

            // Convert Unicode characters into decimal HTML entities.
            $characters = preg_split(
                '//u',
                $message,
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            if ($characters === false) {
                $result['message'] = 'Unable to process Unicode message.';
                return $result;
            }

            $finalMessage = '';

            foreach ($characters as $character) {
                $unicodeValue = mb_ord($character, 'UTF-8');
                $finalMessage .= '&#' . $unicodeValue . ';';
            }

            // Generate SHA-512 hash using converted message.
            $hashInput =
                trim($this->username) .
                trim($this->senderid) .
                $finalMessage .
                trim($this->deptSecureKey);

            $key = hash('sha512', $hashInput);

            // Encrypt password.
            $encryp_password = sha1(trim($this->password));

            // Prepare Unicode SMS request.
            $data = [
                'username'       => trim($this->username),
                'password'       => $encryp_password,
                'senderid'       => trim($this->senderid),
                'content'        => $finalMessage,
                'smsservicetype' => 'unicodemsg',
                'mobileno'       => $mobileno,
                'key'            => $key,
                'templateid'     => $templateId
            ];

            // Log request details without credentials.
            \Cake\Log\Log::debug(
                'C-DAC Unicode SMS Request: ' . json_encode([
                    'mobile'             => $mobileno,
                    'template_id'        => $templateId,
                    'original_message'   => $message,
                    'converted_message'  => $finalMessage,
                    'service_type'       => 'unicodemsg'
                ], JSON_UNESCAPED_UNICODE)
            );

            // Initialize HTTP client.
            $http = new \Cake\Http\Client([
                'timeout' => 30
            ]);

            // Send SMS request.
            $httpResponse = $http->post(
                $this->endpoint,
                $data
            );

            $httpStatus = $httpResponse->getStatusCode();
            $rawResponse = trim($httpResponse->getStringBody());

            $result['httpCode'] = $httpStatus;
            $result['response'] = $rawResponse;

            // Log actual API response.
            \Cake\Log\Log::debug(
                'C-DAC Unicode SMS HTTP Status: ' . $httpStatus .
                ' | Response: ' . $rawResponse
            );

            if ($rawResponse === '') {
                $result['message'] = 'Empty response received from C-DAC.';

                \Cake\Log\Log::error(
                    'C-DAC Unicode SMS: Empty response. HTTP Status: ' .
                    $httpStatus
                );

                return $result;
            }

            // Extract response code, including Error 416 format.
            if (preg_match('/(?:Error\s*)?(\d{3})/', $rawResponse, $matches)) {
                $responseCode = $matches[1];
                $result['responseCode'] = $responseCode;

                // SMS successfully submitted.
                if ($responseCode === '402') {
                    $result['status'] = true;
                    $result['message'] = 'SMS submitted successfully.';

                    \Cake\Log\Log::info(
                        'C-DAC Unicode SMS SUCCESS | Mobile: ' .
                        $mobileno . ' | Response: ' . $rawResponse
                    );

                    return $result;
                }

                // Get mapped error message.
                $errorMessage = $this->responseArr[$responseCode]
                    ?? 'C-DAC returned an unknown error.';

                // Preserve actual C-DAC error.
                $result['message'] = $rawResponse;

                \Cake\Log\Log::error(
                    'C-DAC Unicode SMS FAILED | Code: ' .
                    $responseCode .
                    ' | Error: ' . $errorMessage .
                    ' | Raw Response: ' . $rawResponse
                );

                return $result;
            }

            // Unrecognized response.
            $result['message'] = 'Unrecognized C-DAC response: ' . $rawResponse;

            \Cake\Log\Log::error(
                'C-DAC Unicode SMS: Unrecognized response: ' . $rawResponse
            );

            return $result;

        } catch (\Throwable $e) {

            $result['message'] = 'SMS API Exception: ' . $e->getMessage();

            \Cake\Log\Log::error(
                'C-DAC Unicode SMS Exception: ' .
                $e->getMessage() .
                ' | File: ' . $e->getFile() .
                ' | Line: ' . $e->getLine()
            );

            return $result;
        }
    }
    
}

