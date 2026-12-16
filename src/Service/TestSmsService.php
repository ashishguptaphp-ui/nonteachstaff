<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Http\Client;

class TestSmsService
{
    private array $responseArr;

    public function __construct()
    {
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

    private string $endpoint;
    private string $username;
    private string $password;
    private string $senderid;
    private string $deptSecureKey;
    private array $templateids;

    private array $debugInfo = [];

    public function getDebugInfo(): array
    {
        return $this->debugInfo;
    }

    public function sendSMS($smsType, $mobileno, $message)
    {
        try {
            $key = hash(
                'sha512',
                trim($this->username) .
                trim($this->senderid) .
                trim($message) .
                trim($this->deptSecureKey)
            );

            $encryptedPassword = sha1(trim($this->password));

            if (!isset($this->templateids[$smsType])) {
                throw new \RuntimeException('Template ID not found: ' . $smsType);
            }

            $templateid = $this->templateids[$smsType];

            $data = [
                'username' => trim($this->username),
                'password' => trim($encryptedPassword),
                'senderid' => trim($this->senderid),
                'content' => trim($message),
                'smsservicetype' => 'singlemsg',
                'mobileno' => trim($mobileno),
                'key' => trim($key),
                'templateid' => trim($templateid)
            ];

            $http = new Client(['timeout' => 30]);

            $response = $http->post($this->endpoint, $data);

            $rawResponse = $response->getStringBody();
            $parts = explode(',', trim($rawResponse));

            $responseCode = substr(trim($parts[0] ?? ''), 0, 3);

            $mappedResponse = $this->responseArr[$responseCode]
                ?? 'Unknown Error';

            $this->debugInfo = [
                'http_status' => $response->getStatusCode(),
                'raw_response' => $rawResponse,
                'parsed_response_code' => $responseCode,
                'mapped_response' => $mappedResponse,
                'template_id' => $templateid
            ];

            return $responseCode === '402' ? 'Y' : $mappedResponse;

        } catch (\Throwable $e) {
            $this->debugInfo = [
                'exception' => get_class($e),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine()
            ];

            throw $e;
        }
    }
}
