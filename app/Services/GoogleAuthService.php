<?php

namespace App\Services;

use App\Models\GoogleToken;
use App\Models\User;
use Google\Client as GoogleClient;

class GoogleAuthService
{
    private GoogleClient $client;

    public function __construct()
    {
        $this->client = new GoogleClient();
        $this->client->setClientId(config('services.google.client_id'));
        $this->client->setClientSecret(config('services.google.client_secret'));
        $this->client->setRedirectUri(config('services.google.redirect'));
        $this->client->setAccessType('offline');         // get refresh token
        $this->client->setPrompt('consent');             // force consent to get refresh token
        $this->client->setIncludeGrantedScopes(true);

        foreach (config('services.google.scopes') as $scope) {
            $this->client->addScope($scope);
        }
    }

    /**
     * Get a configured Google Client for a specific user.
     * Handles token refresh automatically.
     */
    public function getClientForUser(User $user): GoogleClient
    {
        $token = $user->googleToken;

        if (!$token) {
            throw new \RuntimeException('User has no Google token. Please reconnect your Google account.');
        }

        $this->client->setAccessToken([
            'access_token' => $token->access_token,
            'refresh_token' => $token->refresh_token,
            'expires_in' => $token->expires_at->diffInSeconds(now()),
            'created' => $token->updated_at->timestamp,
        ]);

        // Refresh if token is expired or about to expire
        if ($token->expiresWithinMinutes(5)) {
            $this->refreshToken($user, $token);
        }

        return $this->client;
    }

    /**
     * Store tokens from the OAuth callback.
     */
    public function storeTokens(User $user, array $tokenData): GoogleToken
    {
        return GoogleToken::updateOrCreate(
            ['user_id' => $user->id],
            [
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? $user->googleToken?->refresh_token,
                'expires_at' => now()->addSeconds($tokenData['expires_in'] ?? 3600),
                'scopes' => $tokenData['scope'] ?? null,
            ]
        );
    }

    /**
     * Refresh an expired access token.
     */
    private function refreshToken(User $user, GoogleToken $token): void
    {
        $this->client->refreshToken($token->refresh_token);
        $newToken = $this->client->getAccessToken();

        $token->update([
            'access_token' => $newToken['access_token'],
            'expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3600),
        ]);
    }

    /**
     * Revoke user's Google access.
     */
    public function revokeAccess(User $user): void
    {
        $token = $user->googleToken;
        if ($token) {
            $this->client->revokeToken($token->access_token);
            $token->delete();
        }
    }

    public function getClient(): GoogleClient
    {
        return $this->client;
    }
}
