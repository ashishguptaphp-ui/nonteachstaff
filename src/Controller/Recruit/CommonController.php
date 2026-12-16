<?php
declare(strict_types=1);

namespace App\Controller\Recruit;

use App\Controller\AppController;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\ORM\TableRegistry;
use App\Service\EsdlStorageService;
use Cake\Http\Client;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;
use App\Service\SmsService;
use Cake\I18n\FrozenTime;
/**
 * Users Controller
 *
 * @property \App\Model\Table\UsersTable $Users
 * @property \Authorization\Controller\Component\AuthorizationComponent $Authorization
 */
class CommonController extends AppController
{
    
    
    public function initialize(): void
    {
        parent::initialize();

     
        
    }

   public function smssend()
    {
        $this->request->allowMethod(['post']);

        $smsService = new SmsService();

        $loggedInMobile = '9891824962';
        $message = 'Hello, I am test SMS';

        try {

            $result = $smsService->sendSMS(
                'otp',
                $loggedInMobile,
                $message
            );

            \Cake\Log\Log::write(
                'debug',
                'SMS Response: ' . print_r($result, true)
            );

            if ($result === 'Y') {

                $this->request->getSession()->write(
                    'loggedInMobile',
                    $loggedInMobile
                );

                $response = [
                    'status' => true,
                    'message' => 'SMS sent successfully',
                    'mobile' => $loggedInMobile,
                    'data' => $result
                ];

                $httpStatus = 200;

            } else {

                \Cake\Log\Log::error(
                    'SMS Sending Failed: ' . print_r($result, true)
                );

                $response = [
                    'status' => false,
                    'message' => 'Unable to send SMS',
                    'error' => $result
                ];

                $httpStatus = 502;
            }

        } catch (\Throwable $e) {

            \Cake\Log\Log::error(
                'SMS Exception: ' . $e->getMessage()
            );

            $response = [
                'status' => false,
                'message' => 'SMS service error',
                'error' => $e->getMessage()
            ];

            $httpStatus = 500;
        }

        return $this->response
            ->withStatus($httpStatus)
            ->withType('application/json')
            ->withStringBody(json_encode($response));
    }
    
}