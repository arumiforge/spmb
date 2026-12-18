<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Http\Requests;

use App\Auth\Roles\SchoolRole;
use App\Auth\Username;
use App\Models\User;
use App\Modules\Pengguna\Support\Copy;
use App\Modules\Pengguna\Support\InterviewAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Fields of the add and edit forms. `roles` and `interview` are optional on edit (left out when the person saving
 * may not change them, e.g. on their own account); authorisation of the values is done by UserPolicy.
 */
final class SaveUserRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('pengguna');
        $ignore = $target instanceof User ? $target->id : null;
        $creating = ! $target instanceof User;

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                ...Username::rules(),
                Rule::unique(User::class, 'username')->ignore($ignore),
            ],
            'email' => ['nullable', 'string', 'email', 'max:254', Rule::unique(User::class, 'email')->ignore($ignore)],
            'roles' => [$creating ? 'required' : 'sometimes', 'array', 'min:1'],
            'roles.*' => ['string', Rule::enum(SchoolRole::class)],
            'interview' => ['sometimes', Rule::enum(InterviewAccess::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.regex' => Copy::get('validation.usernameFormat'),
            'username.unique' => Copy::get('validation.usernameTaken'),
            'email.unique' => Copy::get('validation.emailTaken'),
            'roles.required' => Copy::get('validation.rolesRequired'),
            'roles.min' => Copy::get('validation.rolesRequired'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => Copy::get('fields.name'),
            'username' => Copy::get('fields.username'),
            'email' => Copy::get('fields.email'),
            'roles' => Copy::get('fields.roles'),
            'interview' => Copy::get('fields.interview'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $username = $this->input('username');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'username' => is_string($username) ? mb_strtolower(trim($username)) : $username,
            'email' => is_string($email) && trim($email) !== '' ? mb_strtolower(trim($email)) : null,
        ]);
    }

    /**
     * @return array{name: string, username: string, email: string|null}
     */
    public function fields(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'username' => $this->string('username')->toString(),
            'email' => $this->filled('email') ? $this->string('email')->toString() : null,
        ];
    }

    /**
     * @return list<SchoolRole>|null null when the field was not sent
     */
    public function roles(): ?array
    {
        if (! $this->has('roles')) {
            return null;
        }

        /** @var list<string> $names */
        $names = (array) $this->input('roles', []);

        return array_values(array_filter(SchoolRole::cases(), static fn (SchoolRole $role): bool => in_array($role->value, $names, true)));
    }

    public function interview(): ?InterviewAccess
    {
        return $this->has('interview') ? InterviewAccess::from($this->string('interview')->toString()) : null;
    }
}
