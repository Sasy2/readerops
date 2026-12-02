<?php

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\LogRecord;

/**
 * Log channel tap (config/logging.php): runs the Redactor over the message, context and
 * extra data of every log line, so personal data cannot reach the log files (X-14).
 */
class RedactSensitiveData
{
    public function __invoke(Logger $logger): void
    {
        /** @var \Monolog\Logger $monolog */
        $monolog = $logger->getLogger();

        $monolog->pushProcessor(fn (LogRecord $record): LogRecord => $record->with(
            message: Redactor::redactText($record->message),
            context: Redactor::redactArray($record->context),
            extra: Redactor::redactArray($record->extra),
        ));
    }
}
