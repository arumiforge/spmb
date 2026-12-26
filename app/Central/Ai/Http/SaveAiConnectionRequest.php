<?php

declare(strict_types=1);

namespace App\Central\Ai\Http;

use App\Central\Ai\AiBaseUrl;
use App\Central\Ai\AiCopy;
use App\Central\Ai\AiProvider;
use App\Central\Ai\Models\AiConnection;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Fields of the add and change forms of an AI connection. On a change, a field that is not sent keeps its value (the
 * on/off switch of the list sends only `is_active`). The key is write-only: empty means "keep the saved one", which
 * is refused as soon as the service or the base address changes, so a saved key never goes to another address.
 * Authorisation is done in AiConnectionController (active Platform Admin).
 */
final class SaveAiConnectionRequest extends FormRequest
{
    private const array TEXTS = ['name', 'provider', 'base_url', 'model', 'api_key'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $current = $this->current();

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique(AiConnection::class, 'name')->ignore($current?->id)],
            'provider' => ['required', 'string', Rule::enum(AiProvider::class)],
            'base_url' => [
                Rule::requiredIf(fn (): bool => $this->provider()?->needsBaseUrl() === true),
                'nullable',
                'string',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! AiBaseUrl::parse($value) instanceof AiBaseUrl) {
                        $fail(AiCopy::get('validation.addressRefused'));
                    }
                },
            ],
            'model' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9][A-Za-z0-9._:\/@-]*$/'],
            // Printable characters only: the key is sent in a request header.
            'api_key' => [$current instanceof AiConnection ? 'nullable' : 'required', 'string', 'min:8', 'max:500', 'regex:/^[\x21-\x7E]+$/'],
            'timeout_seconds' => ['required', 'integer', 'between:5,30'],
            'max_tokens' => ['required', 'integer', 'between:50,4000'],
            'temperature' => ['nullable', 'numeric', 'between:0,2'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $current = $this->current();

            if (! $current instanceof AiConnection || $this->filled('api_key') || $validator->errors()->isNotEmpty()) {
                return;
            }

            $values = $this->fields();

            if ($values['provider'] !== $current->provider || $values['base_url'] !== $current->base_url) {
                $validator->errors()->add('api_key', AiCopy::get('validation.keyNeeded'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $name = AiCopy::get('validation.name');
        $model = AiCopy::get('validation.model');
        $key = AiCopy::get('validation.keyFormat');

        return [
            'name.required' => $name,
            'name.string' => $name,
            'name.max' => $name,
            'name.unique' => AiCopy::get('validation.nameTaken'),
            'provider' => AiCopy::get('validation.provider'),
            'base_url.required' => AiCopy::get('validation.addressRequired'),
            'base_url.string' => AiCopy::get('validation.addressRefused'),
            'model' => $model,
            'api_key.required' => AiCopy::get('validation.keyRequired'),
            'api_key.string' => $key,
            'api_key.min' => $key,
            'api_key.max' => $key,
            'api_key.regex' => $key,
            'timeout_seconds' => AiCopy::get('validation.timeout'),
            'max_tokens' => AiCopy::get('validation.maxTokens'),
            'temperature' => AiCopy::get('validation.temperature'),
            'is_active' => AiCopy::get('validation.active'),
        ];
    }

    /**
     * The checked values without the key.
     *
     * @return array{name: string, provider: AiProvider, base_url: string|null, model: string, timeout_seconds: int, max_tokens: int, temperature: float|null, is_active: bool}
     */
    public function fields(): array
    {
        $provider = $this->provider() ?? AiProvider::Compatible;

        return [
            'name' => $this->string('name')->toString(),
            'provider' => $provider,
            // Kept only for a service that needs one, so an old address never stays behind unseen.
            'base_url' => $provider->needsBaseUrl() ? AiBaseUrl::parse($this->string('base_url')->toString())?->url : null,
            'model' => $this->string('model')->toString(),
            'timeout_seconds' => $this->integer('timeout_seconds'),
            'max_tokens' => $this->integer('max_tokens'),
            'temperature' => $this->filled('temperature') ? $this->float('temperature') : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /** The new key, or null to keep the saved one. */
    public function newKey(): ?string
    {
        return $this->filled('api_key') ? $this->string('api_key')->toString() : null;
    }

    protected function prepareForValidation(): void
    {
        $current = $this->current();

        if ($current instanceof AiConnection) {
            $this->mergeIfMissing([
                'name' => $current->name,
                'provider' => $current->provider->value,
                'base_url' => $current->base_url,
                'model' => $current->model,
                'timeout_seconds' => $current->timeout_seconds,
                'max_tokens' => $current->max_tokens,
                'temperature' => $current->temperature,
                'is_active' => $current->is_active,
            ]);
        }

        foreach (self::TEXTS as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => trim($value)]);
            }
        }

        // An address typed before another service was chosen is not checked, only dropped.
        if ($this->provider()?->needsBaseUrl() === false) {
            $this->merge(['base_url' => null]);
        }
    }

    private function current(): ?AiConnection
    {
        $connection = $this->route('connection');

        return $connection instanceof AiConnection ? $connection : null;
    }

    private function provider(): ?AiProvider
    {
        $value = $this->input('provider');

        return is_string($value) ? AiProvider::tryFrom($value) : null;
    }
}
