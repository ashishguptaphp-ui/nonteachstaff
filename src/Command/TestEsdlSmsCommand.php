<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\TestSmsService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Throwable;

class TestEsdlSmsCommand extends Command
{
    private const TEST_MOBILE = '919039243544';

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $recipientMobile = self::TEST_MOBILE;

        $message = 'श्री समर्थ शिक्षण संस्था यांचा जाहिरात परवानगी प्रस्ताव अद्याप कार्यालयात प्रलंबित आहे. कृपया पुढील ५ दिवसांत निर्णय घ्यावा.';

        $io->out('========== SMS GATEWAY DEBUG START ==========');

        try {
            $service = new TestSmsService();

            $io->out('[1] SMS Service initialized successfully');
            $io->out('[2] Gateway: ' . \Cake\Core\Configure::read('SMS.endpoint'));
            $io->out('[3] Mobile: ' . $recipientMobile);
            $io->out('[4] SMS Type: otp');
            $io->out('[5] Message: ' . $message);

            $io->out('[6] Sending SMS request...');

            $response = $service->sendSMS(
                'otp',
                $recipientMobile,
                $message
            );

            $io->out('');
            $io->out('========== GATEWAY DEBUG DETAILS ==========');

            foreach ($service->getDebugInfo() as $key => $value) {
                $io->out(strtoupper($key) . ': ' . print_r($value, true));
            }

            $io->out('');
            $io->out('FINAL RESPONSE: ' . print_r($response, true));

            if ($response !== 'Y') {
                $io->err('SMS SENDING FAILED');
                return self::CODE_ERROR;
            }

            $io->success('SMS request successfully accepted by gateway.');

            return self::CODE_SUCCESS;

        } catch (Throwable $e) {
            $io->err('========== EXCEPTION DETAILS ==========');
            $io->err('Exception: ' . get_class($e));
            $io->err('Message: ' . $e->getMessage());
            $io->err('File: ' . $e->getFile());
            $io->err('Line: ' . $e->getLine());

            return self::CODE_ERROR;
        }
    }
}
