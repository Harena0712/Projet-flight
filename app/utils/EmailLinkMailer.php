<?php

namespace app\utils;

class EmailLinkMailer
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function localLink(string $path, string $token): ?string
    {
        $baseUrl = $this->baseUrl();
        $parsed = is_string($baseUrl) ? parse_url($baseUrl) : false;
        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';

        if (
            !is_array($parsed)
            || ($parsed['scheme'] ?? '') !== 'http'
            || !in_array($parsed['host'] ?? '', ['localhost', '127.0.0.1', '::1', '[::1]'], true)
            || !is_string($remoteAddress)
            || !in_array($remoteAddress, ['127.0.0.1', '::1'], true)
            || isset($parsed['user'])
            || isset($parsed['pass'])
            || isset($parsed['query'])
            || isset($parsed['fragment'])
            || !$this->isSafeLinkPath($path, $token)
        ) {
            return null;
        }

        $requestOrigin = $this->localRequestOrigin();

        return rtrim($requestOrigin ?? $baseUrl, '/') . $path . '?token=' . rawurlencode($token);
    }

    public function sendLink(
        string $email,
        string $subject,
        string $message,
        string $path,
        string $token
    ): bool {
        $baseUrl = $this->baseUrl();
        $fromEmail = $this->fromEmail();
        $parsed = is_string($baseUrl) ? parse_url($baseUrl) : false;
        $isLocalHttpUrl = is_array($parsed)
            && ($parsed['scheme'] ?? '') === 'http'
            && in_array($parsed['host'] ?? '', ['localhost', '127.0.0.1', '::1'], true);

        if (
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || !is_array($parsed)
            || filter_var($baseUrl, FILTER_VALIDATE_URL) === false
            || (!in_array($parsed['scheme'] ?? '', ['https'], true) && !$isLocalHttpUrl)
            || isset($parsed['user'])
            || isset($parsed['pass'])
            || isset($parsed['query'])
            || isset($parsed['fragment'])
            || !is_string($fromEmail)
            || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false
            || !$this->isSafeLinkPath($path, $token)
        ) {
            error_log('Account email link is not configured with a valid URL and sender address.');
            return false;
        }

        $url = rtrim($baseUrl, '/') . $path . '?token=' . rawurlencode($token);
        $subjectHeader = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $body = $message . "\n" . $url . "\n";
        $headers = [
            'From: ' . $fromEmail,
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: PHP/' . PHP_VERSION,
        ];

        if (!mail($email, $subjectHeader, $body, implode("\r\n", $headers))) {
            error_log('Unable to send an account email link.');
            return false;
        }

        return true;
    }

    private function baseUrl(): ?string
    {
        $emailConfig = $this->config['email'] ?? $this->config['password_reset'] ?? [];
        $baseUrl = is_array($emailConfig) ? ($emailConfig['base_url'] ?? '') : '';

        return is_string($baseUrl) ? $baseUrl : null;
    }

    private function fromEmail(): ?string
    {
        $emailConfig = $this->config['email'] ?? $this->config['password_reset'] ?? [];
        $fromEmail = is_array($emailConfig) ? ($emailConfig['from_email'] ?? '') : '';

        return is_string($fromEmail) ? $fromEmail : null;
    }

    private function localRequestOrigin(): ?string
    {
        $hostHeader = $_SERVER['HTTP_HOST'] ?? '';
        if (!is_string($hostHeader) || $hostHeader === '') {
            return null;
        }

        $parsed = parse_url('http://' . $hostHeader);
        if (
            !is_array($parsed)
            || !in_array($parsed['host'] ?? '', ['localhost', '127.0.0.1', '::1', '[::1]'], true)
            || isset($parsed['user'])
            || isset($parsed['pass'])
            || isset($parsed['path'])
            || isset($parsed['query'])
            || isset($parsed['fragment'])
        ) {
            return null;
        }

        $port = $parsed['port'] ?? null;
        if ($port !== null && ($port < 1 || $port > 65535)) {
            return null;
        }

        return 'http://' . $parsed['host'] . ($port === null ? '' : ':' . $port);
    }

    private function isSafeLinkPath(string $path, string $token): bool
    {
        return strncmp($path, '/', 1) === 0
            && strncmp($path, '//', 2) !== 0
            && strpos($path, '?') === false
            && strpos($path, '#') === false
            && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
    }
}
