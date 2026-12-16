<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\SmsService;
use Cake\Console\Arguments;
use Cake\Command\Command;
use Cake\Console\ConsoleIo;
use Cake\Datasource\ConnectionManager;
use Cake\Mailer\Mailer;
use Throwable;
use Cake\Core\Configure;
use Cake\Http\Client;

// Capture PHP timezone and time before setting IST.
$GLOBALS['sms_timezone_before'] = date_default_timezone_get();
$GLOBALS['sms_time_before'] = date('Y-m-d H:i:s');

// Set PHP timezone to IST for the entire PHP process.
date_default_timezone_set('Asia/Kolkata');

// Capture PHP timezone and time after setting IST.
$GLOBALS['sms_timezone_after'] = date_default_timezone_get();
$GLOBALS['sms_time_after'] = date('Y-m-d H:i:s');

class SendSmsRemindersCommand extends Command
{
    private const BATCH_SIZE = 20;
    private const MAX_ATTEMPTS = 1;

    // Keep true for testing. Change to false for live sending.
    // private const TEST_MODE = true;
    private const TEST_MODE = false;
    private const TEST_EMAIL = 'shuklasatendra7@gmail.com';
    private const TEST_MOBILE = '919039243544';
    private const DSC_ENABLED = false;

    private function writeLog(string $fileName, string $message): void
    {
        $logDirectory = LOGS;

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0775, true);
        }

        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        file_put_contents($logDirectory . $fileName, $line, FILE_APPEND | LOCK_EX);
    }

    private function logDebug(string $message): void
    {
        $this->writeLog('sms_reminders_debug.log', $message);
    }

    private function logError(string $message): void
    {
        $this->writeLog('sms_reminders_error.log', $message);
    }

    private function logOutput(ConsoleIo $io, string $message): void
    {
        $this->logDebug($message);
        $io->out($message);
    }

    private function logConsoleError(ConsoleIo $io, string $message): void
    {
        $this->logDebug($message);
        $this->logError($message);
        $io->err($message);
    }

    private function logConsoleFailure(ConsoleIo $io, string $message): void
    {
        $this->logDebug($message);
        $this->logError($message);
        $io->error($message);
    }

    private function logConsoleSuccess(ConsoleIo $io, string $message): void
    {
        $this->logDebug($message);
        $io->success($message);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        // // Run only PDF generation test without executing reminder processing.
        // if ($args->getArgumentAt(0) === 'test-pdf') {
        //     return $this->testGenerateReminderLetterPdf($args, $io);
        // }

        // Run only wkhtmltopdf PDF test without executing reminder processing.
        // if ($args->getArgumentAt(0) === 'test-pdf-wkhtmltopdf') {
        //     return $this->testGenerateReminderLetterPdfWkhtmltopdf($args, $io);
        // }

        $cronStartedAt = microtime(true);
        $cronStatus = 'FAILED';
        $db = null;
        $runId = null;
        $this->logDebug('=====================================================================');
        $this->logDebug('CRON START');

        $this->logDebug('PHP TIME BEFORE TIMEZONE SET: ' .
            ($GLOBALS['sms_time_before'] ?? 'N/A') .
            ' | TIMEZONE: ' .
            ($GLOBALS['sms_timezone_before'] ?? 'N/A')
        );

        $this->logDebug('PHP TIME AFTER TIMEZONE SET: ' .
            ($GLOBALS['sms_time_after'] ?? 'N/A') .
            ' | TIMEZONE: ' .
            ($GLOBALS['sms_timezone_after'] ?? 'N/A')
        );

        $this->logDebug('PHP CURRENT TIMEZONE: ' . date_default_timezone_get());
        $this->logDebug('PHP CURRENT TIME: ' . date('Y-m-d H:i:s'));

        $this->logDebug('PHP TIME : ' . date('Y-m-d H:i:s') . ' | Timezone: ' . date_default_timezone_get());
        $this->logDebug('Mode: ' . (self::TEST_MODE ? 'TEST' : 'LIVE'));

        $counts = [
            'queued' => 0,
            'processed' => 0,
            'sent' => 0,
            'failed' => 0,
            'batches' => 0,
        ];

        try {
            $db = ConnectionManager::get('default');

            $db->execute("SET TIME ZONE 'Asia/Kolkata'");

            $dbTime = $db->execute("
                SELECT
                    current_setting('TimeZone') AS timezone,
                    CURRENT_TIMESTAMP AS current_timestamp,
                    CURRENT_DATE AS current_date
            ")->fetch('assoc');

            $this->logDebug('DATABASE TIMEZONE: ' . $dbTime['timezone']);
            $this->logDebug('DATABASE CURRENT TIMESTAMP: ' . $dbTime['current_timestamp']);
            $this->logDebug('DATABASE CURRENT DATE: ' . $dbTime['current_date']);

            $runId = (int)$db->execute(
                'INSERT INTO sms_notification_cron_logs (test_mode)
                VALUES (:test_mode)
                RETURNING id',
                ['test_mode' => self::TEST_MODE],
                ['test_mode' => 'boolean']
            )->fetch('assoc')['id'];

            $this->logDebug("Cron run ID: {$runId}");
            $this->logOutput($io, "Cron run ID: {$runId}");
            $this->logOutput($io, 'Mode: ' . (self::TEST_MODE ? 'TEST' : 'LIVE'));

            // Recover abandoned processing records from an old run.
            $db->execute(
                "UPDATE sms_notification_history
                SET delivery_status = 'pending',
                    next_attempt_at = CURRENT_TIMESTAMP
                WHERE delivery_status = 'processing'
                AND attempted_at < CURRENT_TIMESTAMP - INTERVAL '30 minutes'"
            );

            // Queue any newly due reminders.
            $counts['queued'] = $this->queueDueReminders($db, $runId, $io);

            // Assign existing pending/retry records to this cron run.
            $db->execute(
                "UPDATE sms_notification_history
                SET cron_run_id = :run_id,
                    test_mode = :test_mode
                WHERE delivery_status IN ('pending', 'failed')
                AND attempt_count < :max_attempts
                AND (next_attempt_at IS NULL
                        OR next_attempt_at <= CURRENT_TIMESTAMP)",
                [
                    'run_id' => $runId,
                    'test_mode' => self::TEST_MODE,
                    'max_attempts' => self::MAX_ATTEMPTS,
                ],
                [
                    'run_id' => 'integer',
                    'test_mode' => 'boolean',
                    'max_attempts' => 'integer',
                ]
            );

            // Process records in batches until no eligible records remain.
            while (true) {
                $batch = $this->claimBatch($db, $runId);

                if (count($batch) === 0) {
                    break;
                }

                $counts['batches']++;

                foreach ($batch as $message) {
                    $counts['processed']++;

                    try {
                        $responseMessage = '';

                        if ($message['channel'] === 'sms') {

                            if (self::TEST_MODE) {

                                // Test SMS will go to the configured test mobile number.
                                $recipientMobile = self::TEST_MOBILE;

                            } else {

                                // Live SMS will go to the actual recipient.
                                $recipientMobile = (string)$message['recipient_address'];
                            }

                            $templateId = trim((string)($message['template_id'] ?? ''));

                            // Print dynamically fetched template ID.
                            $this->logOutput($io, 
                                '[SMS TEMPLATE] Application ID: '
                                . $message['application_id']
                                . ' | Recipient: ' . $recipientMobile
                                . ' | Reminder Day: ' . $message['reminder_day']
                                . ' | Template ID: ' . ($templateId !== '' ? $templateId : 'NOT FOUND')
                            );

                            $smsResponse = $this->sendSmsReminder(
                                $recipientMobile,
                                (string)$message['message'],
                                $templateId
                            );

                            $this->logOutput($io, 
                                (self::TEST_MODE ? '[TEST SMS - C-DAC]' : '[LIVE SMS - C-DAC]')
                                . ' Application ID: ' . $message['application_id']
                                . ' | Recipient: ' . $recipientMobile
                                . ' | Template ID: ' . $templateId
                                . ' | HTTP Code: ' . ($smsResponse['httpCode'] ?? 'N/A')
                                . ' | Response Code: ' . ($smsResponse['responseCode'] ?? '')
                                . ' | Status: ' . ($smsResponse['message'] ?? 'SMS Sending Failed')
                            );

                            if (empty($smsResponse['status'])) {
                                throw new \RuntimeException(
                                    'SMS failed. '
                                    . ($smsResponse['message'] ?? 'Unknown SMS error')
                                    . ' | HTTP Code: '
                                    . ($smsResponse['httpCode'] ?? 'N/A')
                                    . ' | Response Code: '
                                    . ($smsResponse['responseCode'] ?? '')
                                    . ' | API Response: '
                                    . ($smsResponse['response'] ?? '')
                                );
                            }

                            $responseMessage = 
                                ($smsResponse['message'] ?? 'SMS Sent')
                                . ' | HTTP Code: ' . ($smsResponse['httpCode'] ?? 'N/A')
                                . ' | Response Code: ' . ($smsResponse['responseCode'] ?? '')
                                . ' | API Response: ' . ($smsResponse['response'] ?? '');

                            $this->logOutput($io, 
                                'Final Response Message: ' . $smsResponse['message']
                            );

                        } elseif ($message['channel'] === 'email') {

                            $responseMessage = $this->sendEmailReminder(
                                (string)$message['message'],
                                (string)$message['application_id']
                            );

                            $this->logOutput($io, 
                                '[EMAIL] Application ID: '
                                . $message['application_id']
                                . ' | Recipient: '
                                . (self::TEST_MODE ? self::TEST_EMAIL : 'Configured To/CC recipients')
                            );

                        } else {
                            throw new \RuntimeException(
                                'Unsupported notification channel: '
                                . $message['channel']
                            );
                        }

                        // Save the sender response in notification history.
                        $this->markResult(
                            $db,
                            (int)$message['id'],
                            'sent',
                            $responseMessage,
                            self::TEST_MODE
                        );

                        $counts['sent']++;

                    } catch (Throwable $e) {

                        // Save the actual error response in notification history.
                        $this->markResult(
                            $db,
                            (int)$message['id'],
                            'failed',
                            $e->getMessage(),
                            self::TEST_MODE
                        );

                        $counts['failed']++;

                        $this->logConsoleError($io, 
                            'Message ID ' . $message['id']
                            . ' failed: ' . $e->getMessage()
                        );
                    }
                }

                // Update cron totals after each completed batch.
                $this->updateCronCounts($db, $runId, $counts, false);

                $this->logOutput($io, 
                    'Batch ' . $counts['batches']
                    . ' completed. Processed: ' . $counts['processed']
                    . ', sent: ' . $counts['sent']
                    . ', failed: ' . $counts['failed']
                );
            }

            $this->updateCronCounts($db, $runId, $counts, true);

            $this->logOutput($io, "Cron run {$runId} completed.");
            $cronStatus = $counts['failed'] > 0 ? 'PARTIAL' : 'COMPLETED';

            return self::CODE_SUCCESS;

        } catch (Throwable $e) {

            $cronStatus = 'FAILED';
            $this->logError('CRON FAILED: ' . $e->getMessage());

            if ($runId !== null && $db !== null) {
                $db->execute(
                    "UPDATE sms_notification_cron_logs
                    SET run_status = 'failed',
                        finished_at = CURRENT_TIMESTAMP,
                        error_message = :error
                    WHERE id = :run_id",
                    [
                        'error' => $e->getMessage(),
                        'run_id' => $runId,
                    ],
                    ['run_id' => 'integer']
                );
            }

            $this->logConsoleError($io, $e->getMessage());

            return self::CODE_ERROR;
        } finally {
            $durationSeconds = round(microtime(true) - $cronStartedAt, 2);
            $this->logDebug('CRON END');
            $this->logDebug('Total Duration: ' . $durationSeconds . ' seconds');
            $this->logDebug('Final Status: ' . $cronStatus);
            $this->logDebug('=====================================================================');
        }
    }

    private function testGenerateReminderLetterPdfWkhtmltopdf(
        Arguments $args,
        ConsoleIo $io
    ): int {
        $moduleName = (string)($args->getArgumentAt(1) ?? 'advertisement');
        $appId = (int)($args->getArgumentAt(2) ?? 999999);
        $reminderDay = (int)($args->getArgumentAt(3) ?? 16);

        if (!in_array($moduleName, ['advertisement', 'application'], true)) {
            $this->logConsoleFailure($io, 'Module must be advertisement or application.');
            return self::CODE_ERROR;
        }

        if ($appId <= 0 || $reminderDay <= 0) {
            $this->logConsoleFailure($io, 'Application ID and reminder day must be valid.');
            return self::CODE_ERROR;
        }

        $row = [
            'application_id' => $appId,
            'module_name' => $moduleName,
            'reminder_day' => $reminderDay,
            'institution_name' => 'Test Institution',
        ];

        try {
            $this->logOutput($io, 'Starting wkhtmltopdf test...');
            $this->logOutput($io, 'Module: ' . $moduleName);
            $this->logOutput($io, 'Application ID: ' . $appId);
            $this->logOutput($io, 'Reminder Day: ' . $reminderDay);

            $pdfFile = $this->generateReminderLetterPdfUsingWkhtmltopdf($row);

            $absolutePath = ROOT . DS . 'webroot' . DS
                . str_replace('/', DS, $pdfFile);

            $this->logConsoleSuccess($io, 'wkhtmltopdf PDF generated successfully!');
            $this->logOutput($io, 'Generated file: ' . $pdfFile);
            $this->logOutput($io, 'Absolute path: ' . $absolutePath);

            return self::CODE_SUCCESS;

        } catch (Throwable $e) {
            $this->logConsoleFailure($io, 'wkhtmltopdf PDF generation failed: ' . $e->getMessage());
            return self::CODE_ERROR;
        }
    }

    private function generateReminderLetterPdfUsingWkhtmltopdf(array $row): string
    {
        $appId = (int)$row['application_id'];
        $moduleName = (string)$row['module_name'];
        $reminderDay = (int)$row['reminder_day'];

        $uploadDir = ROOT . DS . 'webroot' . DS . 'uploads' . DS
            . 'staffonboarding' . DS . 'reminder_letters' . DS;

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new \RuntimeException('Unable to create reminder letter upload directory.');
        }

        // Use a separate filename so existing PDFs are never overwritten.
        $generatedAt = date('Ymd_His');

        $fileName = 'wkhtmltopdf_test_' . $moduleName . '_'
            . $appId . '_' . $reminderDay . '_' . $generatedAt . '.pdf';

        $relativePath = 'uploads/staffonboarding/reminder_letters/' . $fileName;
        $outputPath = $uploadDir . $fileName;

        // Reuse the existing Marathi HTML template without changing its content.
        $html = $this->renderReminderLetterHtml($row);

        $tempHtmlPath = $uploadDir . 'temp_wkhtmltopdf_'
            . $appId . '_' . uniqid() . '.html';

        if (file_put_contents($tempHtmlPath, $html) === false) {
            throw new \RuntimeException('Unable to write temporary HTML file.');
        }

        try {
            $wkhtmltopdfBinary = $this->findWkhtmltopdfBinary();

            $cmd = sprintf(
                '%s --encoding UTF-8 --enable-local-file-access %s %s',
                escapeshellarg($wkhtmltopdfBinary),
                escapeshellarg($tempHtmlPath),
                escapeshellarg($outputPath)
            );

            exec($cmd . ' 2>&1', $output, $statusCode);

            if (
                $statusCode !== 0
                || !is_file($outputPath)
                || filesize($outputPath) === 0
            ) {
                throw new \RuntimeException(
                    'wkhtmltopdf failed: ' . implode("\n", $output)
                );
            }

            return $relativePath;

        } finally {
            if (is_file($tempHtmlPath)) {
                unlink($tempHtmlPath);
            }
        }
    }

    private function testGenerateReminderLetterPdf(
        Arguments $args,
        ConsoleIo $io
    ): int {
        $moduleName = (string)($args->getArgumentAt(1) ?? 'advertisement');
        $appId = (int)($args->getArgumentAt(2) ?? 999999);
        $reminderDay = (int)($args->getArgumentAt(3) ?? 16);

        if (!in_array($moduleName, ['advertisement', 'application'], true)) {
            $this->logConsoleFailure($io, 'Module must be advertisement or application.');
            return self::CODE_ERROR;
        }

        if ($appId <= 0 || $reminderDay <= 0) {
            $this->logConsoleFailure($io, 'Application ID and reminder day must be valid.');
            return self::CODE_ERROR;
        }

        $row = [
            'application_id' => $appId,
            'module_name' => $moduleName,
            'reminder_day' => $reminderDay,
            'institution_name' => 'Test Institution',
        ];

        try {
            $this->logOutput($io, 'Starting reminder PDF generation...');
            $this->logOutput($io, 'Module: ' . $moduleName);
            $this->logOutput($io, 'Application ID: ' . $appId);
            $this->logOutput($io, 'Reminder Day: ' . $reminderDay);

            $pdfFile = $this->generateReminderLetterPdf($row);

            $this->logConsoleSuccess($io, 'PDF generated successfully!');
            $this->logOutput($io, 'Generated file: ' . $pdfFile);

            $absolutePath = ROOT . DS . 'webroot' . DS
                . str_replace('/', DS, $pdfFile);

            $this->logOutput($io, 'Absolute path: ' . $absolutePath);

            return self::CODE_SUCCESS;

        } catch (Throwable $e) {
            $this->logConsoleFailure($io, 'PDF generation failed: ' . $e->getMessage());
            return self::CODE_ERROR;
        }
    }

    private function queueDueReminders($db, int $runId, ConsoleIo $io): int
    {
        // Capture PHP and PostgreSQL time before fetching reminder records.
        $this->logDebug('========== BEFORE DUE REMINDER QUERY ==========');
        $this->logDebug('PHP TIME BEFORE QUERY: ' . date('Y-m-d H:i:s'));
        $this->logDebug('PHP TIMEZONE BEFORE QUERY: ' . date_default_timezone_get());

        $dbTimeBefore = $db->execute("
            SELECT
                current_setting('TimeZone') AS timezone,
                clock_timestamp() AS db_timestamp,
                CURRENT_DATE AS db_date
        ")->fetch('assoc');

        $this->logDebug('DATABASE TIME BEFORE QUERY: ' . $dbTimeBefore['db_timestamp']);
        $this->logDebug('DATABASE DATE BEFORE QUERY: ' . $dbTimeBefore['db_date']);
        $this->logDebug('DATABASE TIMEZONE BEFORE QUERY: ' . $dbTimeBefore['timezone']);

        // Actual reminder selection query.
        $sql = "SELECT
            l.id AS log_id,
            l.application_id,
            l.module_name,
            l.application_date,
            l.institution_name,
            r.reminder_day,
            r.role_type,
            r.send_sms,
            r.send_email,
            r.sms_message,
            r.email_subject,
            r.template_id
        FROM sms_notification_log l
        INNER JOIN sms_reminder_rules r
            ON r.module_name = l.module_name
            AND r.is_active = TRUE
        WHERE l.status = 0
            AND l.application_status = 0
            AND l.module_name IN ('advertisement', 'application')
            AND l.application_date IS NOT NULL
            AND CURRENT_DATE =
                (l.application_date::date + r.reminder_day)
        ORDER BY
            l.application_date ASC,
            l.id ASC,
            r.reminder_day ASC";
        
        $this->logDebug('========== SQL QUERY TO BE EXECUTED ==========');
        $this->logDebug($sql);
        
        $rows = $db->execute($sql)->fetchAll('assoc');

        // Capture PHP and PostgreSQL time after fetching reminder records.
        $this->logDebug('========== AFTER DUE REMINDER QUERY ==========');
        $this->logDebug('PHP TIME AFTER QUERY: ' . date('Y-m-d H:i:s'));
        $this->logDebug('PHP TIMEZONE AFTER QUERY: ' . date_default_timezone_get());

        $dbTimeAfter = $db->execute("
            SELECT
                current_setting('TimeZone') AS timezone,
                clock_timestamp() AS db_timestamp,
                CURRENT_DATE AS db_date
        ")->fetch('assoc');

        $this->logDebug('DATABASE TIME AFTER QUERY: ' . $dbTimeAfter['db_timestamp']);
        $this->logDebug('DATABASE DATE AFTER QUERY: ' . $dbTimeAfter['db_date']);
        $this->logDebug('DATABASE TIMEZONE AFTER QUERY: ' . $dbTimeAfter['timezone']);

        $this->logDebug('========== FETCHED ROWS ==========');
        $this->logDebug('Total Rows: ' . count($rows));
        $this->logDebug('Rows: ' . json_encode($rows, JSON_PRETTY_PRINT));

        if (empty($rows)) {
            $this->logOutput($io, 'No due reminder found.');
            return 0;
        }

        $created = 0;

        foreach ($rows as $row) {

            $reminderDate = date(
                'Y-m-d',
                strtotime(
                    $row['application_date'] . ' +' . $row['reminder_day'] . ' days'
                )
            );

            $institutionName = (string)($row['institution_name'] ?? '');
            $pendingDays = (int)$row['reminder_day'];
            
            /*
            * SMS QUEUE
            * Select all recipients matching the current reminder rule role_type.
            * Each matching recipient gets a separate SMS queue record.
            */
            if ($row['send_sms']) {

                $smsRecipients = $db->execute(
                    "SELECT
                        id AS recipient_role_id,
                        mobile_number,
                        role_type
                    FROM sms_notification_recipients
                    WHERE app_id = :app_id
                    AND sms_notify_id = :log_id
                    AND role_type = :role_type
                    -- AND mobile_number IS NOT NULL
                    -- AND mobile_number <> ''
                    ORDER BY id",
                    [
                        'app_id' => $row['application_id'],
                        'log_id' => $row['log_id'],
                        'role_type' => $row['role_type'],
                    ]
                )->fetchAll('assoc');

                if (!empty($smsRecipients)) {

                    $smsMessage = str_replace(
                        '{institution_name}',
                        $institutionName,
                        (string)$row['sms_message']
                    );

                    foreach ($smsRecipients as $smsRecipient) {

                        $smsRow = array_merge($row, $smsRecipient);

                        if (trim((string)$smsRecipient['mobile_number']) === '') {

                            $created += $this->insertSkippedRecord(
                                $db,
                                $runId,
                                $smsRow,
                                'sms',
                                'Mobile number not found.',
                                $reminderDate
                            );

                            $this->logOutput($io, 
                                'SMS skipped: Mobile number not found for Application ID '
                                . $row['application_id']
                                . ', Module: '
                                . $row['module_name']
                                . ', Role Type: '
                                . $smsRecipient['role_type']
                            );

                            continue;
                        }

                        $created += $this->insertQueueRecord(
                            $db,
                            $runId,
                            $smsRow,
                            'sms',
                            (string)$smsRecipient['mobile_number'],
                            $smsMessage,
                            null,
                            $reminderDate
                        );
                    }

                } else {

                    // Save a skipped SMS record when no valid matching mobile number is found.
                    $skippedRow = array_merge(
                        $row,
                        [
                            'recipient_role_id' => null,
                            'role_type' => (int)$row['role_type'],
                            'mobile_number' => '',
                            'email' => null,
                        ]
                    );

                    $created += $this->insertSkippedRecord(
                        $db,
                        $runId,
                        $skippedRow,
                        'sms',
                        'No valid SMS recipient or mobile number found.',
                        $reminderDate
                    );

                    $this->logOutput($io, 
                        'SMS skipped: No valid mobile number found for Application ID '
                        . $row['application_id']
                        . ', Module: '
                        . $row['module_name']
                        . ', Role Type: '
                        . $row['role_type']
                    );
                }
            }

            /*
            * EMAIL QUEUE
            * Collect all recipients for the selected application and notification.
            * role_type 1, 2, 3 = TO
            * role_type 4       = CC
            */
            if ($row['send_email']) {

                $recipientRows = $db->execute(
                    "SELECT
                        id AS recipient_role_id,
                        role,
                        role_type,
                        email
                    FROM sms_notification_recipients
                    WHERE app_id = :app_id
                    AND sms_notify_id = :log_id
                    AND role_type IN (1, 2, 3, 4)
                    -- AND email IS NOT NULL
                    -- AND TRIM(email) <> ''
                    ORDER BY role_type, id",
                    [
                        'app_id' => $row['application_id'],
                        'log_id' => $row['log_id'],
                    ]
                )->fetchAll('assoc');

                $toRecipients = [];
                $ccRecipients = [];
                $hasToRecipientRows = false;

                foreach ($recipientRows as $recipient) {

                    if (in_array((int)$recipient['role_type'], [1, 2, 3], true)) {
                        $hasToRecipientRows = true;
                    }

                    $email = trim((string)$recipient['email']);

                    if ($email === '') {

                        $created += $this->insertSkippedRecord(
                            $db,
                            $runId,
                            array_merge($row, $recipient),
                            'email',
                            'Email address not found.',
                            $reminderDate
                        );

                        continue;
                    }

                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

                        $created += $this->insertSkippedRecord(
                            $db,
                            $runId,
                            array_merge($row, $recipient),
                            'email',
                            'Invalid email address found.',
                            $reminderDate
                        );

                        continue;
                    }

                    if (in_array((int)$recipient['role_type'], [1, 2, 3], true)) {
                        $toRecipients[] = $email;
                    } elseif ((int)$recipient['role_type'] === 4) {
                        $ccRecipients[] = $email;
                    }
                }

                // Remove duplicate email addresses.
                $toRecipients = array_values(array_unique($toRecipients));
                $ccRecipients = array_values(
                    array_diff(array_unique($ccRecipients), $toRecipients)
                );

                if (!empty($toRecipients)) {

                    $subject = str_replace(
                        ['{#institution_name#}', '{#pending_days#}'],
                        [$institutionName, $pendingDays],
                        (string)$row['email_subject']
                    );

                    // Generate Marathi reminder letter PDF.
                    $pdfFile = $this->generateReminderLetterPdf($row);

                    // Store email metadata and generated PDF filename.
                    $emailMessage = json_encode(
                        [
                            'subject' => $subject,
                            'to' => $toRecipients,
                            'cc' => $ccRecipients,
                            'application_id' => (string)$row['application_id'],
                            'institution_name' => $institutionName,
                            'pending_days' => $pendingDays,
                            'pdf_file' => $pdfFile,
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    );

                    $created += $this->insertEmailQueueRecord(
                        $db,
                        $runId,
                        $row,
                        $emailMessage,
                        $reminderDate
                    );

                } else {

                    if (!$hasToRecipientRows) {

                        $created += $this->insertSkippedEmailRecord(
                            $db,
                            $runId,
                            $row,
                            'No valid To email recipients found.',
                            $reminderDate
                        );
                    }
                }
            }
        }

        $this->logOutput($io, 'New queue records created: ' . $created);
        return $created;
    }

    private function insertQueueRecord(
        $db,
        int $runId,
        array $row,
        string $channel,
        string $address,
        string $message,
        ?string $subject,
        string $reminderDate
    ): int {
        $result = $db->execute(
            "INSERT INTO sms_notification_history
            (
                sms_notification_log_id,
                mobile_number,
                email,
                message,
                reminder_day,
                delivery_status,
                attempted_at,
                created_at,
                cron_run_id,
                created_cron_run_id,
                application_id,
                module_name,
                recipient_role_id,
                role_type,
                channel,
                recipient_address,
                reminder_date,
                next_attempt_at,
                test_mode
            )
            VALUES
            (
                :log_id,
                :mobile,
                :email,
                :message,
                :reminder_day,
                'pending',
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP,
                :run_id,
                :run_id,
                :application_id,
                :module_name,
                :recipient_role_id,
                :role_type,
                :channel,
                :address,
                :reminder_date,
                CURRENT_TIMESTAMP,
                :test_mode
            )
            ON CONFLICT
            (sms_notification_log_id, reminder_day, recipient_role_id, channel)
            DO NOTHING",
            [
                'log_id' => $row['log_id'],
                'mobile' => $channel === 'sms' ? $address : '',
                'email' => $channel === 'email' ? $address : '',
                'message' => $message,
                'reminder_day' => $row['reminder_day'],
                'run_id' => $runId,
                'application_id' => $row['application_id'],
                'module_name' => $row['module_name'],
                'recipient_role_id' => $row['recipient_role_id'],
                'role_type' => $row['role_type'],
                'channel' => $channel,
                'address' => $address,
                'reminder_date' => $reminderDate,
                'test_mode' => self::TEST_MODE,
            ],
            [
                'test_mode' => 'boolean',
            ]
        );

        return $result->rowCount();
    }

    private function insertEmailQueueRecord(
        $db,
        int $runId,
        array $row,
        string $message,
        string $reminderDate
    ): int {
        $result = $db->execute(
            "INSERT INTO sms_notification_history
            (
                sms_notification_log_id,
                mobile_number,
                email,
                message,
                reminder_day,
                delivery_status,
                attempted_at,
                created_at,
                cron_run_id,
                created_cron_run_id,
                application_id,
                module_name,
                recipient_role_id,
                role_type,
                channel,
                recipient_address,
                reminder_date,
                next_attempt_at,
                test_mode
            )
            VALUES
            (
                :log_id,
                '',
                NULL,
                :message,
                :reminder_day,
                'pending',
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP,
                :run_id,
                :run_id,
                :application_id,
                :module_name,
                NULL,
                NULL,
                'email',
                '',
                :reminder_date,
                CURRENT_TIMESTAMP,
                :test_mode
            )
            ON CONFLICT DO NOTHING",
            [
                'log_id' => $row['log_id'],
                'message' => $message,
                'reminder_day' => $row['reminder_day'],
                'run_id' => $runId,
                'application_id' => $row['application_id'],
                'module_name' => $row['module_name'],
                'reminder_date' => $reminderDate,
                'test_mode' => self::TEST_MODE,
            ],
            [
                'log_id' => 'integer',
                'reminder_day' => 'integer',
                'run_id' => 'integer',
                'application_id' => 'integer',
                'test_mode' => 'boolean',
            ]
        );

        return $result->rowCount();
    }

    private function insertSkippedEmailRecord(
        $db,
        int $runId,
        array $row,
        string $reason,
        string $reminderDate
    ): int {
        $this->logDebug(
            'Email notification skipped | Application ID: '
            . ($row['application_id'] ?? 'N/A')
            . ' | Reason: ' . $reason
        );

        $message = json_encode(
            [
                'subject' => '',
                'to' => [],
                'cc' => [],
                'application_id' => (string)$row['application_id'],
            ],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $result = $db->execute(
            "INSERT INTO sms_notification_history
            (
                sms_notification_log_id,
                mobile_number,
                email,
                message,
                reminder_day,
                delivery_status,
                response_message,
                attempted_at,
                created_at,
                cron_run_id,
                created_cron_run_id,
                application_id,
                module_name,
                recipient_role_id,
                role_type,
                channel,
                recipient_address,
                reminder_date,
                attempt_count,
                test_mode
            )
            VALUES
            (
                :log_id,
                '',
                NULL,
                :message,
                :reminder_day,
                'skipped',
                :reason,
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP,
                :run_id,
                :run_id,
                :application_id,
                :module_name,
                NULL,
                NULL,
                'email',
                '',
                :reminder_date,
                0,
                :test_mode
            )
            ON CONFLICT DO NOTHING",
            [
                'log_id' => $row['log_id'],
                'message' => $message,
                'reminder_day' => $row['reminder_day'],
                'reason' => $reason,
                'run_id' => $runId,
                'application_id' => $row['application_id'],
                'module_name' => $row['module_name'],
                'reminder_date' => $reminderDate,
                'test_mode' => self::TEST_MODE,
            ],
            [
                'log_id' => 'integer',
                'reminder_day' => 'integer',
                'run_id' => 'integer',
                'application_id' => 'integer',
                'test_mode' => 'boolean',
            ]
        );

        return $result->rowCount();
    }

    private function insertSkippedRecord(
        $db,
        int $runId,
        array $row,
        string $channel,
        string $reason,
        string $reminderDate
    ): int {
        $this->logDebug(
            'Notification skipped | Channel: ' . $channel
            . ' | Application ID: ' . ($row['application_id'] ?? 'N/A')
            . ' | Reason: ' . $reason
        );

        $mobileNumber = $channel === 'sms'
            ? (string)($row['mobile_number'] ?? '')
            : '';

        $email = $channel === 'email'
            ? (string)($row['email'] ?? '')
            : '';

        $result = $db->execute(
            "INSERT INTO sms_notification_history
            (
                sms_notification_log_id,
                mobile_number,
                email,
                message,
                reminder_day,
                delivery_status,
                response_message,
                attempted_at,
                created_at,
                cron_run_id,
                created_cron_run_id,
                application_id,
                module_name,
                recipient_role_id,
                role_type,
                channel,
                recipient_address,
                reminder_date,
                attempt_count,
                test_mode
            )
            SELECT
                :log_id,
                :mobile_number,
                :email,
                '',
                :reminder_day,
                'skipped',
                :reason,
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP,
                :run_id,
                :run_id,
                :application_id,
                :module_name,
                :recipient_role_id,
                :role_type,
                :channel,
                '',
                :reminder_date,
                0,
                :test_mode
            WHERE NOT EXISTS (
                SELECT 1
                FROM sms_notification_history
                WHERE sms_notification_log_id = :check_log_id
                AND reminder_day = :check_reminder_day
                AND recipient_role_id IS NOT DISTINCT FROM :check_recipient_role_id
                AND channel = :check_channel
            )
            ON CONFLICT
            (sms_notification_log_id, reminder_day, recipient_role_id, channel)
            DO NOTHING",
            [
                'log_id' => $row['log_id'],
                'mobile_number' => $mobileNumber,
                'email' => $email,
                'reason' => $reason,
                'reminder_day' => $row['reminder_day'],
                'run_id' => $runId,
                'application_id' => $row['application_id'],
                'module_name' => $row['module_name'],
                'recipient_role_id' => $row['recipient_role_id'] ?? null,
                'role_type' => $row['role_type'],
                'channel' => $channel,
                'reminder_date' => $reminderDate,
                'test_mode' => self::TEST_MODE,

                // Duplicate check parameters.
                'check_log_id' => $row['log_id'],
                'check_reminder_day' => $row['reminder_day'],
                'check_recipient_role_id' => $row['recipient_role_id'] ?? null,
                'check_channel' => $channel,
            ],
            [
                'log_id' => 'integer',
                'reminder_day' => 'integer',
                'run_id' => 'integer',
                'application_id' => 'integer',
                'role_type' => 'integer',
                'check_log_id' => 'integer',
                'check_reminder_day' => 'integer',
                'test_mode' => 'boolean',
            ]
        );

        return $result->rowCount();
    }

    private function claimBatch($db, int $runId): array
    {
        // Lock and claim no more than 100 records per batch.
        $db->begin();

        try {
            $rows = $db->execute(
                "SELECT id
                 FROM sms_notification_history
                 WHERE delivery_status = 'pending'
                   AND cron_run_id = :run_id
                   AND (next_attempt_at IS NULL
                        OR next_attempt_at <= CURRENT_TIMESTAMP)
                 ORDER BY id
                 LIMIT :batch
                 FOR UPDATE SKIP LOCKED",
                [
                    'run_id' => $runId,
                    'batch' => self::BATCH_SIZE,
                ],
                ['run_id' => 'integer', 'batch' => 'integer']
            )->fetchAll('assoc');

            if (!$rows) {
                $db->commit();
                return [];
            }

            $ids = array_map(static fn($r) => (int)$r['id'], $rows);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            $db->execute(
                "UPDATE sms_notification_history
                 SET delivery_status = 'processing',
                     attempted_at = CURRENT_TIMESTAMP
                 WHERE id IN ($placeholders)",
                $ids
            );

            $batch = $db->execute(
                "SELECT
                    h.*,
                    r.template_id
                FROM sms_notification_history h
                LEFT JOIN sms_reminder_rules r
                    ON r.module_name = h.module_name
                    AND r.reminder_day = h.reminder_day
                WHERE h.id IN ($placeholders)
                ORDER BY h.id",
                $ids
            )->fetchAll('assoc');

            $db->commit();

            return $batch;
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    private function markResult(
        $db,
        int $historyId,
        string $status,
        string $response,
        bool $testMode
    ): void {
        $attempts = (int)$db->execute(
            'SELECT attempt_count
             FROM sms_notification_history
             WHERE id = :id',
            ['id' => $historyId],
            ['id' => 'integer']
        )->fetch('assoc')['attempt_count'];

        $attempts++;

        // Retry failed records on a later run, not repeatedly in this batch loop.
        $nextAttempt = $status === 'failed' && $attempts < self::MAX_ATTEMPTS
            ? date('Y-m-d H:i:sP', time() + 86400)
            : null;

        $db->execute(
            "UPDATE sms_notification_history
            SET delivery_status = CAST(:status AS VARCHAR(50)),
                response_message = :response,
                attempt_count = :attempts,
                attempted_at = CURRENT_TIMESTAMP,
                sent_at = CASE
                    WHEN CAST(:sent_status AS VARCHAR(20)) = 'sent' THEN CURRENT_TIMESTAMP
                    ELSE sent_at
                END,
                next_attempt_at = :next_attempt,
                test_mode = :test_mode
            WHERE id = :id",
            [
                'status' => $status,
                'sent_status' => $status,
                'response' => $response,
                'attempts' => $attempts,
                'next_attempt' => $nextAttempt,
                'test_mode' => $testMode,
                'id' => $historyId,
            ],
            [
                'id' => 'integer',
                'attempts' => 'integer',
                'test_mode' => 'boolean',
            ]
        );
    }

    private function updateCronCounts(
        $db,
        int $runId,
        array $counts,
        bool $finish
    ): void {
        $status = $finish
            ? ($counts['failed'] > 0 ? 'partial' : 'success')
            : 'running';

       
        $db->execute(
            "UPDATE sms_notification_cron_logs
            SET processed_count = :processed,
                sent_count = :sent,
                failed_count = :failed,
                batch_count = :batches,
                total_count = (
                    SELECT COUNT(*)
                    FROM sms_notification_history
                    WHERE cron_run_id = :total_run_id
                ),
                queued_count = (
                    SELECT COUNT(*)
                    FROM sms_notification_history
                    WHERE cron_run_id = :queued_run_id
                    AND delivery_status = 'processing'
                ),
                pending_count = (
                    SELECT COUNT(*)
                    FROM sms_notification_history
                    WHERE cron_run_id = :pending_run_id
                    AND delivery_status = 'pending'
                ),
                run_status = :status,
                finished_at = CASE
                    WHEN :finish THEN CURRENT_TIMESTAMP
                    ELSE finished_at
                END
            WHERE id = :where_run_id",
            [
                'processed' => $counts['processed'],
                'sent' => $counts['sent'],
                'failed' => $counts['failed'],
                'batches' => $counts['batches'],
                'total_run_id' => $runId,
                'queued_run_id' => $runId,
                'pending_run_id' => $runId,
                'status' => $status,
                'finish' => $finish,
                'where_run_id' => $runId,
            ],
            [
                'total_run_id' => 'integer',
                'queued_run_id' => 'integer',
                'pending_run_id' => 'integer',
                'where_run_id' => 'integer',
                'finish' => 'boolean',
            ]
        );
    }

    private function sendSmsReminder(
        string $mobileNumber,
        string $message,
        string $templateId
    ): array {

        // $smsService = new SmsService();
        // $marathiText = "276504SC003 संस्थेचा शिक्षक व शिक्षकेतर कर्मचारी मान्यता प्रस्ताव आपल्या कार्यालयात प्रलंबित आहे. पुढील कार्यवाही करून निर्णय घ्यावा. -Sch Edu and Sports dept";
        
        // $mobileNumbers = "9039243544";
        // print_r($mobileNumbers);

        // $smsService = new SmsService();                         
        // $result = $smsService->testSendUnicodeSms('21_DAYS_REMINDER_MANYAT_APPLICATION',$mobileNumbers, $marathiText);
        // echo "Final Response: ";
        // return [
        //     $result
        // ];

        // Select recipient based on test/live mode.
        if (self::TEST_MODE) {
            $recipientMobile = trim(self::TEST_MOBILE);
        } else {
            $recipientMobile = trim($mobileNumber);
        }

        if ($recipientMobile === '') {
            return [
                'status'       => false,
                'httpCode'     => null,
                'responseCode' => '',
                'response'     => '',
                'message'      => 'Recipient mobile number is empty.'
            ];
        }

        if (trim($templateId) === '') {
            return [
                'status'       => false,
                'httpCode'     => null,
                'responseCode' => '',
                'response'     => '',
                'message'      => 'SMS template ID is missing.'
            ];
        }

        try {
            $smsService = new SmsService();

            // Send Marathi Unicode SMS.
            $response = $smsService->sendUnicodeSms(
                $recipientMobile,
                $message,
                $templateId
            );

            // Log final SMS result.
            if ($response['status']) {
                $this->logDebug(
                    'SMS SUCCESS | Mobile: ' . $recipientMobile
                    . ' | Message: ' . $response['message']
                );
            } else {
                $smsError = 'SMS FAILED | Mobile: ' . $recipientMobile
                    . ' | Error: ' . $response['message']
                    . ' | Response: ' . $response['response'];
                $this->logDebug($smsError);
                $this->logError($smsError);
            }

            return $response;

        } catch (\Throwable $e) {
            $this->logError('SMS Reminder Exception: ' . $e->getMessage());

            return [
                'status'       => false,
                'httpCode'     => null,
                'responseCode' => '',
                'response'     => '',
                'message'      => 'SMS Reminder Exception: ' . $e->getMessage()
            ];
        }
    }

    private function sendInfobipSms(
        string $mobileNumber,
        string $message
    ): string {

        return 'Infobip API call skipped. Test mode only.';

        $config = Configure::read('Infobip');

        if (empty($config['baseUrl']) || empty($config['apiKey'])) {
            throw new \RuntimeException('Infobip configuration not found.');
        }

        $baseUrl = rtrim($config['baseUrl'], '/');
        $apiKey = $config['apiKey'];

        $http = new Client(['timeout' => 30]);

        $payload = [
            'messages' => [
                [
                    'sender' => 'InfoSMS',
                    'destinations' => [
                        [
                            'to' => $mobileNumber
                        ]
                    ],
                    'content' => [
                        'text' => $message
                    ]
                ]
            ]
        ];

        $response = $http->post(
            $baseUrl . '/sms/3/messages',
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            [
                'headers' => [
                    'Authorization' => 'App ' . $apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ]
            ]
        );

        $responseBody = $response->getStringBody();

        if (!$response->isSuccess()) {
            throw new \RuntimeException(
                'Infobip SMS failed. HTTP Status: '
                . $response->getStatusCode()
                . ' Response: ' . $responseBody
            );
        }

        return 'SMS accepted by Infobip. Response: ' . $responseBody;
    }

    private function generateReminderLetterPdf(array $row): string
    {
        $appId = (int)$row['application_id'];
        $moduleName = (string)$row['module_name'];
        $reminderDay = (int)$row['reminder_day'];

        if ($appId <= 0) {
            throw new \InvalidArgumentException('Invalid application ID for reminder PDF.');
        }

        $uploadDir = ROOT . DS . 'webroot' . DS . 'uploads' . DS
            . 'staffonboarding' . DS . 'reminder_letters' . DS;

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new \RuntimeException('Unable to create reminder letter upload directory.');
        }

        $generatedAt = date('Ymd_His');
        $fileName = 'reminder_' . $moduleName . '_' . $appId . '_' . $reminderDay . '_' . $generatedAt . '.pdf';

        $relativePath = 'uploads/staffonboarding/reminder_letters/' . $fileName;
        $outputPath = $uploadDir . $fileName;

        $html = $this->renderReminderLetterHtml($row);

        $tempHtmlPath = $uploadDir . 'temp_reminder_' . $appId . '_' . uniqid() . '.html';

        $writeResult = file_put_contents($tempHtmlPath, $html);

        if ($writeResult === false) {
            throw new \RuntimeException('Unable to write reminder letter HTML.');
        }

        try {
            $chromeBinary = $this->findChromeBinary();

            $htmlFileUri = 'file:///' . str_replace(
                '\\',
                '/',
                realpath($tempHtmlPath)
            );

            $cmd = sprintf(
                '%s --headless --disable-gpu --no-pdf-header-footer --print-to-pdf=%s %s',
                escapeshellarg($chromeBinary),
                escapeshellarg($outputPath),
                escapeshellarg($htmlFileUri)
            );

            exec($cmd . ' 2>&1', $output, $statusCode);

            if ($statusCode !== 0 || !file_exists($outputPath) || filesize($outputPath) === 0) {
                $error = implode("\n", $output);
                throw new \RuntimeException('Reminder PDF generation failed: ' . $error);
            }

            // Apply DSC signing only when DSC integration is configured.
            if (self::DSC_ENABLED) {
                $signedPdf = $this->signPdfWithDsc(
                    $outputPath,
                    $uploadDir,
                    $fileName
                );

                return $signedPdf;
            }

            return $relativePath;

        } finally {
            if (file_exists($tempHtmlPath)) {
                unlink($tempHtmlPath);
            }
        }
    }

    private function findChromeBinaryold(): string
    {
        $possiblePaths = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            getenv('LOCALAPPDATA') . '\\Google\\Chrome\\Application\\chrome.exe',
        ];

        foreach ($possiblePaths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new \RuntimeException('Google Chrome executable not found.');
    }

    private function findChromeBinary(): string
    {
        // Get the server's local IP address.
        $serverIp = gethostbyname(gethostname());

        // UAT environment
        if ($serverIp === '10.48.144.3') {
            $chromePath = '/usr/bin/google-chrome';
        }
        // Production environment
        elseif ($serverIp === '10.48.168.24') {
            $chromePath = '/usr/bin/google-chrome';
        }
        // Local environment (Windows)
        else {
            $possiblePaths = [
                'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
                getenv('LOCALAPPDATA') . '\\Google\\Chrome\\Application\\chrome.exe',
            ];

            foreach ($possiblePaths as $path) {
                if (is_file($path)) {
                    return $path;
                }
            }

            throw new \RuntimeException('Google Chrome executable not found on local system.');
        }

        if (is_file($chromePath) && is_executable($chromePath)) {
            return $chromePath;
        }

        throw new \RuntimeException(
            'Google Chrome executable not found at: ' . $chromePath
        );
    }

    /**
     * Sign the generated PDF using a Digital Signature Certificate.
     *
     * This function will be implemented when the DSC token/API
     * and signing software details are available.
     *
     * @param string $unsignedPdfPath Absolute path of unsigned PDF.
     * @param string $uploadDir Directory where signed PDF will be stored.
     * @param string $originalFileName Original generated PDF filename.
     * @return string Relative path of signed PDF.
     */
    private function signPdfWithDsc(
        string $unsignedPdfPath,
        string $uploadDir,
        string $originalFileName
    ): string {
        if (!file_exists($unsignedPdfPath)) {
            throw new \RuntimeException('Unsigned PDF file does not exist.');
        }

        /*
        * FUTURE DSC IMPLEMENTATION:
        *
        * 1. Load DSC certificate/token.
        * 2. Authenticate using the authorized signing process.
        * 3. Digitally sign the unsigned PDF.
        * 4. Save the signed PDF separately.
        * 5. Verify the digital signature.
        *
        * The actual implementation depends on the DSC token,
        * vendor software/API and certificate configuration.
        */

        throw new \RuntimeException(
            'DSC signing is not configured yet. Keep DSC_ENABLED false.'
        );
    }

    private function renderReminderLetterHtml(array $row): string
    {
        $moduleName = (string)$row['module_name'];

        // Load the original logo images from webroot.
        $logoDirectory = WWW_ROOT . 'img' . DS . 'reminder-letter' . DS;

        $logo1Path = $logoDirectory . 'image1.jpg';
        $logo2Path = $logoDirectory . 'image2.jpg';

        if (!is_file($logo1Path) || !is_file($logo2Path)) {
            throw new \RuntimeException(
                'Reminder letter logo images are missing.'
            );
        }

        $logo1 = 'data:image/jpeg;base64,' . base64_encode(
            file_get_contents($logo1Path)
        );

        $logo2 = 'data:image/jpeg;base64,' . base64_encode(
            file_get_contents($logo2Path)
        );

        // Advertisement letter: original text from the supplied document.
        if ($moduleName === 'advertisement') {

            $subject = 'शिक्षकेत्‍तर पदाकरीता जाहिरातीस मान्यता देण्याच्या विलंबाबाबत.';

            $body = '
                <p>
                    उपरोक्त संदर्भिय विषयान्वये शिक्षकेत्‍तर पद भरती वैयक्तीक मान्यता व जाहिरातीस मान्यता देणेकामीचे पोर्टल कार्यान्वित करण्यात आले आहे. प्रकरणी जाहिरात देणेकामीचा प्रस्ताव १५ दिवसांच्या आत सदर शाळेला मान्यता देणे अपेक्षित आहे. सबब सदर प्रकरणी आपण सदर शाळेला १५ दिवसांच्या आत मान्यतेस परवानगी दिली नसल्याचे निर्देशनास येत आहे.
                </p>

                <p>
                    तसेच आपलेस्तरावरुन पडताळणी करुन मान्य/अमान्य निर्णय न दिल्याने संस्था पातळीवर आपली मान्यता आहे असे गृहित धरुन, भरती प्रक्रीया राबवली जाणार आहे. भरती करताना आपल्या जिल्हयात/विभागात अतिरिक्त कर्मचारी उपलब्ध नसणे बंधनकारक आहे,
                </p>

                <p>
                    भरती प्रक्रिया करतांना कोणत्याही प्रकारची अनियमितता झाल्यास त्यांस आपणांस जबाबदार धरुन आपणाविरुद्ध म.ना.से १९७९ (शिस्त व अपील ) नियम १० नुसार शिस्तभंगाची कारवाई प्रस्तावित करण्यात येईल यांची नोंद घ्यावी.
                </p>

                <p>
                    तथापि प्रकरणी सदर बाबींचा खुलासा संचालनालयास 07 दिवसांत सादर करावा.
                </p>
            ';

        // Application letter: original text from the supplied document.
        } elseif ($moduleName === 'application') {

            $subject = 'कनिष्ठ लिपिक पदास वैयक्तीक मान्यता देण्याच्या विलंबाबाबत.';

            $body = '
                <p>
                    उपरोक्त संदर्भिय विषयान्वये शिक्षकेत्‍तर पद भरती वैयक्तीक मान्यता व जाहिरातीस मान्यता देणेकामीचे पोर्टल कार्यान्वित करण्यात आले आहे. प्रकरणी वैयक्तीक मान्यता देणेकामीचा प्रस्ताव ३० दिवसांच्या मान्यता देणे अपेक्षित आहे. तथापि सदर प्रकरणी आपण कनिष्ठ लिपिक पदास ३० दिवसांच्या आत मान्यता दिली नसल्याचे निर्देशनास येत आहे.
                </p>

                <p>
                    तसेच आपलेस्तरावरुन पडताळणी करुन मान्य/अमान्य निर्णय न दिल्याने संस्था पातळीवर आपली मान्यता आहे असे गृहित धरुन, भरती प्रक्रीया राबवली जाणार आहे. भरती करताना आपल्या जिल्हयात/विभागात अतिरिक्त कर्मचारी उपलब्ध नसणे बंधनकारक आहे.
                </p>

                <p>
                    भरती प्रक्रिया करतांना कोणत्याही प्रकारची अनियमितता झाल्यास त्यांस आपणांस जबाबदार धरुन आपणाविरुद्ध म.ना.से १९७९ (शिस्त व अपील ) नियम १० नुसार शिस्तभंगाची कारवाई प्रस्तावित करण्यात येईल यांची नोंद घ्यावी.
                </p>

                <p>
                    तथापि प्रकरणी सदर बाबींचा खुलासा संचालनालयास 07 दिवसांत सादर करावा.
                </p>
            ';

        } else {
            throw new \RuntimeException(
                'Unsupported reminder letter module: ' . $moduleName
            );
        }

        // References exactly as provided in the Word document.
        $references = '
            <div class="reference-row">
                १. शासन पत्र क्र.न्यायाप्र/२०२३/प्र.क्र.३०/टिएनटी-२ दि.२१.०२.२०२४
            </div>

            <div class="reference-row">
                २. शिक्षण संचालनालयाचे पत्रक्र.शिसंमा-२०२४/शिक्षकेत्‍तर/न्याप्र-५०५८/२१/टी-४/११७९
                <span class="reference-continuation">दि.०१.०३.२०२४</span>
            </div>

            <div class="reference-row">
                ३. संचालनालयाचे पत्रक्र.शिसंमा/शिक्षकेत्‍तर पदभरती/कार्यासन टि-४/२५९२ दि.२८.०५.२०२५
            </div>

            <div class="reference-row">
                ४. शालेय शिक्षण व क्रीडा विभाग यांचे शासन निर्णय क्रमांक संकीर्ण-२०२६/प्र.क्र.२६६/ई-
                <span class="reference-continuation">१७६८६६७/टीएनटी-१ दि.११.०८.२०२६</span>
            </div>

            <div class="reference-row">
                ५. संचालनालयाचे पत्रक्र.शिसंमा/शिक्षकेत्‍तर पदभरती/कार्यासन-टि-४/२१२९२४० दि.१०.०९.२०२६
            </div>

            <div class="reference-row">
                ६. शाळेचा प्रस्ताव.
            </div>
        ';

        $html = '<!DOCTYPE html>
            <html lang="mr">
            <head>
                <meta charset="UTF-8">

                <title>ज्ञापन</title>

                <style>
                    @page {
                        size: A4;
                        margin: 15mm 16mm 15mm 16mm;
                    }

                    * {
                        box-sizing: border-box;
                    }

                    body {
                        font-family: "Mangal", "Noto Sans Devanagari", sans-serif;
                        font-size: 13px;
                        line-height: 1.65;
                        color: #000000;
                        margin: 0;
                        padding: 0;
                    }

                    .letter-header {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 5px;
                    }

                    .letter-header td {
                        vertical-align: middle;
                    }

                    .logo-left {
                        width: 85px;
                        text-align: left;
                    }

                    .logo-left img {
                        width: 70px;
                        height: 70px;
                    }

                    .header-title {
                        text-align: center;
                        font-size: 15px;
                        font-weight: bold;
                        line-height: 1.7;
                    }

                    .logo-right {
                        width: 65px;
                        text-align: right;
                    }

                    .logo-right img {
                        width: 35px;
                        height: 45px;
                    }

                    .department-name {
                        font-size: 17px;
                        font-weight: bold;
                    }

                    .office-address {
                        text-align: center;
                        font-size: 12px;
                        font-weight: bold;
                        margin-top: 3px;
                    }

                    .contact-row {
                        width: 100%;
                        margin-top: 8px;
                        font-size: 11px;
                        font-weight: bold;
                    }

                    .contact-table {
                        width: 100%;
                        border-collapse: collapse;
                    }

                    .contact-table td {
                        padding: 0;
                    }

                    .contact-right {
                        text-align: right;
                    }

                    .header-line {
                        border-top: 2px solid #E58A3A;
                        border-bottom: 1px solid #A6A6A6;
                        height: 4px;
                        margin-top: 8px;
                        margin-bottom: 12px;
                    }

                    .letter-number-table {
                        width: 100%;
                        border-collapse: collapse;
                        font-size: 11px;
                    }

                    .letter-number-table td {
                        vertical-align: top;
                        padding: 0;
                    }

                    .letter-date {
                        text-align: right;
                        white-space: nowrap;
                    }

                    .document-title {
                        text-align: center;
                        font-size: 17px;
                        font-weight: bold;
                        text-decoration: underline;
                        margin-top: 38px;
                        margin-bottom: 36px;
                    }

                    .subject {
                        margin-left: 55px;
                        font-weight: bold;
                        margin-bottom: 8px;
                    }

                    .reference-heading {
                        margin-left: 55px;
                        font-weight: bold;
                    }

                    .references {
                        margin-left: 80px;
                        font-weight: bold;
                        font-size: 11.5px;
                        line-height: 1.55;
                    }

                    .reference-row {
                        margin-bottom: 2px;
                    }

                    .reference-continuation {
                        display: block;
                        margin-left: 18px;
                    }

                    .letter-body {
                        margin-top: 20px;
                        text-align: justify;
                        font-size: 12.5px;
                        line-height: 1.75;
                    }

                    .letter-body p {
                        margin: 0 0 5px 0;
                        text-indent: 38px;
                    }

                    .signature {
                        text-align: right;
                        margin-top: 38px;
                        margin-right: 25px;
                        font-size: 12px;
                        line-height: 1.55;
                    }

                    .signature-name {
                        font-weight: bold;
                    }

                    .copy-to {
                        margin-top: 30px;
                        font-weight: bold;
                        font-size: 12px;
                    }
                </style>
            </head>

            <body>

                <table class="letter-header">
                    <tr>
                        <td class="logo-left">
                            <img src="' . $logo1 . '" alt="">
                        </td>

                        <td class="header-title">
                            <div>महाराष्ट्र शासन</div>
                            <div class="department-name">शिक्षण संचालनालय</div>
                        </td>

                        <td class="logo-right">
                            <img src="' . $logo2 . '" alt="">
                        </td>
                    </tr>
                </table>

                <div class="office-address">
                    माध्यमिक व उच्च माध्यमिक, महाराष्ट्र राज्य, पुणे-४११ ००१
                </div>

                <div class="contact-row">
                    <table class="contact-table">
                        <tr>
                            <td>ई-मेल:- doesecondary1@gmail.com</td>
                            <td class="contact-right">फोन नं. 020-26126463</td>
                        </tr>
                    </table>
                </div>

                <div class="header-line"></div>

                <table class="letter-number-table">
                    <tr>
                        <td>
                            जा.क्र.शिसंमा-२०२६/टी-4/शिक्षकेत्‍तर पदभरती/
                        </td>

                        <td class="letter-date">
                            दिनांक:- Digital Signed Date
                        </td>
                    </tr>
                </table>

                <div class="document-title">
                    ज्ञापन
                </div>

                <div class="subject">
                    विषय:- ' . $subject . '
                </div>

                <div class="reference-heading">
                    संदर्भ :-
                </div>

                <div class="references">
                    ' . $references . '
                </div>

                <div class="letter-body">
                    ' . $body . '
                </div>

                <div class="signature">
                    <div class="signature-name">(डॉ. महेश पालकर)</div>
                    <div>शिक्षण संचालक</div>
                    <div>(माध्यमिक व उच्च माध्यमिक)</div>
                    <div>महाराष्ट्र राज्य, पुणे-०१</div>
                </div>

                <div class="copy-to">
                    प्रत- १. संबंधित शिक्षणाधिकारी (माध्यमिक) जि.प. ...........
                </div>

            </body>
            </html>';

        return $html;
    }

    private function findWkhtmltopdfBinary(): string
    {
        $possiblePaths = [
            'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
            'C:\\Program Files (x86)\\wkhtmltopdf\\bin\\wkhtmltopdf.exe',
        ];

        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        $command = PHP_OS_FAMILY === 'Windows'
            ? 'where wkhtmltopdf 2>NUL'
            : 'which wkhtmltopdf 2>/dev/null';

        exec($command, $output, $statusCode);

        if ($statusCode === 0 && !empty($output[0]) && file_exists(trim($output[0]))) {
            return trim($output[0]);
        }

        throw new \RuntimeException('wkhtmltopdf is not installed or not available in PATH.');
    }

    private function sendEmailReminder(
        string $message,
        string $applicationId
    ): string {
        $emailData = json_decode(
            $message,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $toRecipients = $emailData['to'] ?? [];
        $ccRecipients = $emailData['cc'] ?? [];

        if (empty($toRecipients) || !is_array($toRecipients)) {
            throw new \RuntimeException(
                "No valid To recipients for application ID: {$applicationId}"
            );
        }

        foreach (array_merge($toRecipients, $ccRecipients) as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException(
                    "Invalid email address for application ID: {$applicationId}"
                );
            }
        }

        // Get generated PDF file from JSON metadata.
        $pdfFile = (string)($emailData['pdf_file'] ?? '');

        $expectedPrefix = 'uploads/staffonboarding/reminder_letters/';

        if (
            $pdfFile === ''
            || !str_starts_with($pdfFile, $expectedPrefix)
        ) {
            throw new \RuntimeException(
                "Reminder PDF filename not found for application ID: {$applicationId}"
            );
        }

        $pdfPath = ROOT . DS . 'webroot' . DS
            . str_replace(['/', '\\'], DS, $pdfFile);

        if (!is_file($pdfPath) || !is_readable($pdfPath)) {
            throw new \RuntimeException(
                "Reminder PDF file not found or not readable: {$pdfFile}"
            );
        }

        $subject = (string)($emailData['subject'] ?? 'Application Reminder');

        $templateData = [
            'applicationId' => $applicationId,
            'institutionName' => (string)($emailData['institution_name'] ?? ''),
            'pendingDays' => (int)($emailData['pending_days'] ?? 0),
        ];

        // Load the HTML email template.
        $templatePath = ROOT . DS . 'templates' . DS . 'email' . DS . 'reminder.php';

        if (!file_exists($templatePath)) {
            throw new \RuntimeException(
                'Email template not found: ' . $templatePath
            );
        }

        extract($templateData, EXTR_SKIP);

        ob_start();
        require $templatePath;
        $body = ob_get_clean();

        if ($body === false || trim($body) === '') {
            throw new \RuntimeException(
                "Email template generated an empty body for application ID: {$applicationId}"
            );
        }

        $mailer = new Mailer('default');

        if (self::TEST_MODE) {
            $toRecipients[] = self::TEST_EMAIL;
        }

        $toRecipients = array_values(array_unique($toRecipients));

        $ccRecipients = array_values(
            array_diff(array_unique($ccRecipients), $toRecipients)
        );

        // Convert email lists into CakePHP email => name format.
        $toRecipients = array_fill_keys($toRecipients, '');
        $ccRecipients = array_fill_keys($ccRecipients, '');

        $mailer->setTo($toRecipients);

        if (!empty($ccRecipients)) {
            $mailer->setCc($ccRecipients);
        }

        // Attach generated Marathi reminder PDF.
        $mailer->setAttachments([$pdfPath]);

        $mailer
            ->setSubject($subject)
            ->setEmailFormat('html')
            ->deliver($body);

        return self::TEST_MODE
            ? "Test email sent to " . self::TEST_EMAIL . " with PDF attachment."
            : "Email sent successfully to all configured To/CC recipients with PDF attachment.";
    }

}