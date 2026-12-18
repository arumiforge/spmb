<?php

declare(strict_types=1);

namespace App\Platform\Audit\Contracts;

/**
 * The actor of an audited change (D-184). Serialisable so queued jobs carry the actor that dispatched them.
 * `supportSessionId` marks changes a platform user made inside a school during a support session (filled by R5).
 */
final readonly class AuditActor
{
    public function __construct(
        public AuditActorType $type,
        public int|string|null $id = null,
        public ?string $name = null,
        public ?string $supportSessionId = null,
    ) {}

    public static function user(int|string $id, ?string $name = null, ?string $supportSessionId = null): self
    {
        return new self(AuditActorType::User, $id, $name, $supportSessionId);
    }

    public static function platformUser(int|string $id, ?string $name = null, ?string $supportSessionId = null): self
    {
        return new self(AuditActorType::PlatformUser, $id, $name, $supportSessionId);
    }

    /**
     * A person on a public page without an account (D-213). `$id` may later name what they act on (for example an
     * applicant's registration token holder); null for an anonymous visitor.
     */
    public static function guest(int|string|null $id = null, ?string $name = null): self
    {
        return new self(AuditActorType::Guest, $id, $name);
    }

    public static function system(?string $name = null): self
    {
        return new self(AuditActorType::System, null, $name);
    }

    public static function console(?string $command = null): self
    {
        return new self(AuditActorType::Console, null, $command);
    }

    /**
     * Short stable string for columns that store "who made it" as text, such as `pdf_archive.created_by` (D-214):
     * `<type>` or `<type>:<id>` (or `<type>:<name>` when there is no id), e.g. `user:12`, `platform_user:3`,
     * `guest`, `system:scheduler`, `console:referensi:import`.
     */
    public function key(): string
    {
        $suffix = $this->id ?? $this->name;

        return $suffix === null || $suffix === '' ? $this->type->value : $this->type->value.':'.$suffix;
    }

    /**
     * @return array{type: string, id: int|string|null, name: string|null, support_session_id: string|null}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'id' => $this->id,
            'name' => $this->name,
            'support_session_id' => $this->supportSessionId,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $type = AuditActorType::from(is_string($data['type'] ?? null) ? $data['type'] : '');
        $id = $data['id'] ?? null;
        $name = $data['name'] ?? null;
        $support = $data['support_session_id'] ?? null;

        return new self(
            $type,
            is_int($id) || is_string($id) ? $id : null,
            is_string($name) ? $name : null,
            is_string($support) ? $support : null,
        );
    }
}
