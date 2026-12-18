<?php

declare(strict_types=1);

namespace App\Central\Admins\Http;

use App\Central\Admins\Copy;
use App\Central\Models\PlatformUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Fields of the add and edit forms of a Platform Admin: name and email (the email is also the sign-in name).
 * Authorisation is done by AdminPolicy in the controller.
 */
final class SaveAdminRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('admin');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:254',
                Rule::unique(PlatformUser::class, 'email')->ignore($target instanceof PlatformUser ? $target->id : null),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => Copy::get('validation.nameRequired'),
            'name.max' => Copy::get('validation.nameTooLong'),
            'email.required' => Copy::get('validation.emailRequired'),
            'email.email' => Copy::get('validation.emailFormat'),
            'email.max' => Copy::get('validation.emailFormat'),
            'email.unique' => Copy::get('validation.emailTaken'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => Copy::get('fields.name'),
            'email' => Copy::get('fields.email'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $email = $this->input('email');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'email' => is_string($email) ? mb_strtolower(trim($email)) : $email,
        ]);
    }

    /**
     * @return array{name: string, email: string}
     */
    public function fields(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'email' => $this->string('email')->toString(),
        ];
    }
}
