<?php

use PHPMailer\PHPMailer\OAuthTokenProvider;

// Gets an access token for Microsoft 365 with the client credentials flow.
final class MicrosoftToken implements OAuthTokenProvider
{
    private string $token = '';
    private int $expires = 0;

    public function __construct(
        private string $tenantId,
        private string $clientId,
        #[SensitiveParameter] private string $clientSecret,
        private string $mailbox,
        private string $loginServer = 'https://login.microsoftonline.com',
    ) {
    }

    public function getOauth64(): string
    {
        return base64_encode("user=$this->mailbox\x01auth=Bearer {$this->accessToken()}\x01\x01");
    }

    private function accessToken(): string
    {
        if (time() < $this->expires - 60) {
            return $this->token;
        }

        $curl = curl_init("$this->loginServer/$this->tenantId/oauth2/v2.0/token");
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'scope' => 'https://outlook.office365.com/.default',
            ]),
        ]);
        $answer = curl_exec($curl);
        $data = is_string($answer) ? json_decode($answer, true) : null;
        if (!isset($data['access_token'], $data['expires_in'])) {
            throw new RuntimeException('No token: ' . ($data['error_description'] ?? curl_error($curl)));
        }

        $this->token = $data['access_token'];
        $this->expires = time() + (int) $data['expires_in'];
        return $this->token;
    }
}
