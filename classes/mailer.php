<?php
// classes/Mailer.php

// Supports either Composer OR manual PHPMailer installation in libs/PHPMailer/
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../libs/PHPMailer/src/PHPMailer.php')) {
    require_once __DIR__ . '/../libs/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../libs/PHPMailer/src/SMTP.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private array $config = [];

    public function __construct(?string $envPath = null)
    {
        $path = $envPath ?? (__DIR__ . '/../.env');
        if (file_exists($path)) {
            $parsed = parse_ini_file($path, false, INI_SCANNER_RAW);
            if (is_array($parsed)) {
                foreach ($parsed as $key => $value) {
                    $this->config[trim($key)] = trim((string)$value, " \t\n\r\0\x0B\"'");
                }
            }
        }
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['SMTP_HOST'])
            && !empty($this->config['SMTP_USERNAME'])
            && !empty($this->config['SMTP_PASSWORD'])
            && !empty($this->config['SMTP_FROM_EMAIL']);
    }

    public function sendDeadlineAlert(array $data): array
    {
        if (!class_exists(PHPMailer::class)) {
            return [
                'success' => false,
                'error' => 'PHPMailer is not installed. Run "composer require phpmailer/phpmailer" or place it in libs/PHPMailer/.'
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Mail settings are missing in your .env file.'
            ];
        }

        $recipientEmail = trim($data['email'] ?? '');
        $recipientName  = trim($data['name'] ?? 'User');

        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'error' => 'Invalid user email address in database.'
            ];
        }

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = $this->config['SMTP_HOST'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->config['SMTP_USERNAME'];
            $mail->Password   = $this->config['SMTP_PASSWORD'];
            $mail->Port       = (int)($this->config['SMTP_PORT'] ?? 587);

            $encryption = strtolower($this->config['SMTP_ENCRYPTION'] ?? 'tls');
            $mail->SMTPSecure = ($encryption === 'ssl')
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;

            $mail->CharSet = 'UTF-8';
            $mail->setFrom(
                $this->config['SMTP_FROM_EMAIL'],
                $this->config['SMTP_FROM_NAME'] ?? 'TaskFlow Alerts'
            );

            // Recipient comes strictly from the MySQL users table
            $mail->addAddress($recipientEmail, $recipientName);

            $taskTitle    = htmlspecialchars((string)($data['task_title'] ?? 'Untitled Task'), ENT_QUOTES, 'UTF-8');
            $message      = htmlspecialchars((string)($data['message'] ?? ''), ENT_QUOTES, 'UTF-8');
            $priority     = htmlspecialchars((string)($data['priority'] ?? 'Medium'), ENT_QUOTES, 'UTF-8');
            $role         = htmlspecialchars((string)($data['role'] ?? ''), ENT_QUOTES, 'UTF-8');
            $safeName     = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
            $reminderTime = !empty($data['reminder_date'])
                ? date('M d, Y h:i A', strtotime($data['reminder_date']))
                : 'Now';
            $taskDue      = !empty($data['task_due_date'])
                ? date('M d, Y h:i A', strtotime($data['task_due_date']))
                : 'No deadline set';

            $mail->isHTML(true);
            $mail->Subject = "Deadline Reminder: {$data['task_title']}";
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; border: 1px solid #dee2e6; border-radius: 8px; overflow: hidden;'>
                    <div style='background: #0d6efd; color: #ffffff; padding: 16px 20px;'>
                        <h2 style='margin: 0; font-size: 18px;'>Upcoming Task Deadline Alert</h2>
                    </div>
                    <div style='padding: 20px; color: #212529;'>
                        <p>Hi <strong>{$safeName}</strong> ({$role}),</p>
                        <p>This is a reminder for your task:</p>
                        <table style='width: 100%; border-collapse: collapse; margin: 16px 0;'>
                            <tr>
                                <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>Task</td>
                                <td style='padding: 8px; border-bottom: 1px solid #eee;'>{$taskTitle}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>Reminder Message</td>
                                <td style='padding: 8px; border-bottom: 1px solid #eee;'>{$message}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>Priority</td>
                                <td style='padding: 8px; border-bottom: 1px solid #eee;'>{$priority}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>Alert Time</td>
                                <td style='padding: 8px; border-bottom: 1px solid #eee;'>{$reminderTime}</td>
                            </tr>
                            <tr>
                                <td style='padding: 8px; font-weight: bold;'>Task Deadline</td>
                                <td style='padding: 8px;'>{$taskDue}</td>
                            </tr>
                        </table>
                        <p style='font-size: 13px; color: #6c757d; margin-bottom: 0;'>
                            Sent automatically by your Personal Task Management System.
                        </p>
                    </div>
                </div>
            ";

            $mail->AltBody = "Hi {$recipientName} ({$data['role']}),\n\n"
                . "Task: {$data['task_title']}\n"
                . "Message: {$data['message']}\n"
                . "Priority: {$data['priority']}\n"
                . "Alert Time: {$reminderTime}\n"
                . "Task Deadline: {$taskDue}\n";

            $mail->send();
            return ['success' => true, 'error' => ''];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $mail->ErrorInfo ?: $e->getMessage()];
        }
    }
}