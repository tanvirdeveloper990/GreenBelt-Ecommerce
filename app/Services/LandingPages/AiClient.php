<?php

namespace App\Services\LandingPages;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Models\IntegrationSetting;
use Illuminate\Validation\ValidationException;

/**
 * Server-side Claude API access for the landing page tools. The API key is stored encrypted
 * in integration_settings (provider "anthropic") or read from ANTHROPIC_API_KEY; it never
 * reaches the browser.
 */
class AiClient
{
    public const MODEL = 'claude-opus-5-5';

    private function setting(): ?IntegrationSetting
    {
        return IntegrationSetting::where('provider', 'anthropic')->first();
    }

    private function key(): ?string
    {
        $stored = $this->setting()?->credentials['api_key'] ?? null;

        return $stored ?: (env('ANTHROPIC_API_KEY') ?: null);
    }

    public function available(): bool
    {
        $setting = $this->setting();

        return (bool) $this->key() && ($setting === null || ($setting->settings['enabled'] ?? true));
    }

    public function status(): array
    {
        $setting = $this->setting();

        return [
            'available' => $this->available(),
            'configured' => (bool) $this->key(),
            'enabled' => $setting === null ? true : (bool) ($setting->settings['enabled'] ?? true),
            'source' => ($setting?->credentials['api_key'] ?? null) ? 'settings' : (env('ANTHROPIC_API_KEY') ? 'environment' : null),
            'model' => self::MODEL,
        ];
    }

    /**
     * One structured-output request. Returns the decoded JSON object.
     *
     * @throws ValidationException with a user-facing message on any failure
     */
    public function json(string $system, string $prompt, array $schema, int $maxTokens = 8000): array
    {
        if (! $this->available()) {
            throw ValidationException::withMessages(['ai' => 'AI is not configured. Add a Claude API key in Smart Generator → AI settings.']);
        }
        try {
            $client = new Client(apiKey: $this->key());
            // Refusal fallback is enabled by default: on a policy decline the API retries on its default fallback model.
            $message = $client->beta->messages->create(
                model: self::MODEL,
                maxTokens: $maxTokens,
                system: $system,
                messages: [['role' => 'user', 'content' => $prompt]],
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
                requestOptions: ['timeout' => 120.0, 'maxRetries' => 2],
            );
        } catch (AuthenticationException) {
            throw ValidationException::withMessages(['ai' => 'The Claude API key was rejected. Check it in AI settings.']);
        } catch (RateLimitException) {
            throw ValidationException::withMessages(['ai' => 'The AI service is busy (rate limit). Please try again in a minute.']);
        } catch (APIConnectionException) {
            throw ValidationException::withMessages(['ai' => 'Could not reach the AI service. Check the server\'s internet connection and try again.']);
        } catch (APIStatusException $e) {
            report($e);
            throw ValidationException::withMessages(['ai' => 'The AI service returned an error ('.($e->type?->value ?? 'unknown').'). Please try again.']);
        }

        if ($message->stopReason === 'refusal') {
            throw ValidationException::withMessages(['ai' => 'The AI declined this request. Try rewording it or edit the content manually.']);
        }
        if ($message->stopReason === 'max_tokens') {
            throw ValidationException::withMessages(['ai' => 'The AI response was too long and got cut off. Try again or ask for less.']);
        }
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);
                if (is_array($data)) {
                    return $data;
                }
            }
        }
        throw ValidationException::withMessages(['ai' => 'The AI returned an unreadable answer. Please try again.']);
    }

    public function save(?string $key, bool $enabled, bool $remove = false): void
    {
        $setting = IntegrationSetting::firstOrNew(['provider' => 'anthropic']);
        $credentials = $setting->credentials ?? [];
        if ($remove) {
            $credentials = [];
        } elseif ($key) {
            $credentials['api_key'] = $key;
        }
        $setting->credentials = $credentials;
        $setting->settings = ['enabled' => $enabled];
        $setting->save();
    }

    public function test(): void
    {
        $this->json('Reply with JSON only.', 'Return {"ok": true}.', ['type' => 'object', 'properties' => ['ok' => ['type' => 'boolean']], 'required' => ['ok'], 'additionalProperties' => false], 2000);
    }
}
