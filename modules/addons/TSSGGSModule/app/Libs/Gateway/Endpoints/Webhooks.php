<?php

namespace TSSGGSModule\App\Libs\Gateway\Endpoints;

/**
 * Webhooks of the GoGetSSL account (GW-022): one URL per event, set with the account's own credentials.
 * Part of SSLTrustCenterApi (used there as a trait): $this is the API client with its credentials.
 */
trait Webhooks
{
    /** @return array[] the account's webhooks [{id, event, url}], also those set in the GoGetSSL customer portal */
    public function webhooks(): array
    {
        $list = $this->call('/webhooks');

        return is_array($list) ? array_values(array_filter($list, 'is_array')) : [];
    }

    /**
     * The gateway posts {"event":"PING","challenge":...} to the URL, which must answer with the same challenge
     * @return bool the URL answered with the challenge
     */
    public function pingWebhook(string $url, string $challenge): bool
    {
        $answer = $this->call('/webhooks/ping', ['url' => $url, 'challenge' => $challenge]);

        return is_array($answer) && !empty($answer['confirmed']) && (string)($answer['challenge'] ?? '') === $challenge;
    }

    /**
     * @param array $hooks [{url, event}]; refused as a whole when one of the events has a webhook already (GGS-3)
     * @return array[] the webhooks made [{id, event, url}]
     */
    public function addWebhooks(array $hooks): array
    {
        $made = $this->call('/webhooks', ['webhooks' => array_values($hooks)]);

        return is_array($made) ? array_values(array_filter($made, 'is_array')) : [];
    }

    public function deleteWebhook(int $id): void
    {
        $this->call('/webhooks/' . $id, [], 'DELETE');
    }
}
