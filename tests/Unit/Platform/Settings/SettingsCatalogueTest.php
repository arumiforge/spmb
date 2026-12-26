<?php

declare(strict_types=1);

use App\Platform\Permissions\PermissionRegistry;
use App\Platform\Settings\Contracts\SettingDefinition;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Exceptions\UnknownSetting;
use App\Platform\Settings\SettingCaster;
use App\Platform\Settings\SettingsCatalogue;

/*
 * The catalogue covers every row of rewrite plan §5.1 and §5.3. A new setting is added here and in the plan on
 * purpose; table-like rows and Pennant features are listed in SettingsCatalogue::EXCLUDED with the reason.
 */
const EXPECTED_SETTING_KEYS = [
    // §5.1 platform
    'platform.identity.name', 'platform.identity.address', 'platform.identity.email', 'platform.identity.phone',
    'platform.identity.bank_accounts', 'platform.identity.logo', 'platform.identity.invoice_footer',
    'platform.subscription.trial_days', 'platform.subscription.grace_days', 'platform.subscription.read_only_days',
    'platform.subscription.archive_after_days', 'platform.subscription.reminder_days',
    'platform.subscription.hold_during_open_wave',
    'platform.subscription.invoice_due_days', 'platform.subscription.proof_max_kb',
    'platform.support.max_grant_days', 'platform.support.handover_seconds',
    'platform.ai.enabled',
    'platform.mail.mailer', 'platform.mail.scheme', 'platform.mail.host', 'platform.mail.port',
    'platform.mail.username', 'platform.mail.password', 'platform.mail.from_address', 'platform.mail.from_name',
    'platform.whatsapp.driver', 'platform.whatsapp.fonnte_token', 'platform.whatsapp.device',
    'platform.cloudflare.token', 'platform.cloudflare.account_id', 'platform.cloudflare.tunnel_id',
    'platform.storage.driver', 'platform.storage.endpoint', 'platform.storage.region', 'platform.storage.bucket',
    'platform.storage.access_key_id', 'platform.storage.secret_access_key',
    'platform.turnstile.site_key', 'platform.turnstile.secret_key',
    'platform.pdf.gotenberg_url', 'platform.backup.stanza', 'platform.backup.bucket',
    'platform.locale.default_timezone',
    // §5.3 school: identity and look
    'school.identity.name', 'school.identity.short_name', 'school.identity.npsn', 'school.identity.address',
    'school.identity.region_code', 'school.identity.phone', 'school.identity.whatsapp', 'school.identity.email',
    'school.identity.map_embed', 'school.identity.social_links', 'school.identity.motto',
    'school.identity.parent_organization_name', 'school.identity.parent_organization_logo',
    'school.identity.tagline', 'school.identity.website', // R8
    'school.branding.brand_color', 'school.branding.logo_square', 'school.branding.logo_landscape',
    'school.branding.logo_dark', 'school.branding.app_icon', 'school.branding.share_image',
    'school.branding.favicon', 'school.branding.hero_photos', 'school.branding.art_accent',
    'school.timezone', 'school.languages', 'school.modules',
    'school.academic_years', 'school.classes', 'school.class_statements', 'school.waves',
    // §5.3 school: admission flow
    'registration.online_open', 'registration.number.strategy', 'registration.number.format',
    'registration.number.scope', 'registration.method_question', 'registration.applicant_session_minutes',
    'registration.draft_retention_hours', // R11
    'staff.list_page_size', 'staff.receipt_note', // R13
    'registration.turnstile', 'registration.form', 'registration.flow', 'registration.duplicate_scope',
    'documents.types', 'documents.image_max_edge', 'documents.image_quality', 'documents.image_upload_limit_kb',
    'card.available_when', 'card.note', 'status_page.corrections_enabled', 'status_page.uploads_enabled',
    'tes.eligible_statuses', 'tes.require_complete_documents', 'tes.schedule_visible', 'tes.instructions',
    'scores.components', 'scores.formula.strategy', 'selection.strategy', 'results.outcomes', 'results.note', 'interview.lists',
    'reregistration.allow_done_with_open_installments',
    'payments.fee.strategy', 'payments.fees', 'payments.discounts', 'equipment.items', 'equipment.packages',
    // §5.3 school: messages, documents, site, assistant, security
    'messages.driver', 'messages.fonnte_token', 'messages.device', 'messages.webhook_secret',
    'messages.batch_size', 'messages.pause_seconds', 'messages.max_attempts', 'messages.templates',
    'mail.sender_name', 'mail.reply_to',
    'pdf.engine.card', 'pdf.engine.attendance', 'pdf.engine.proof', 'pdf.engine.receipt', 'pdf.engine.invoice',
    'pdf.engine.report', 'pdf.fallback',
    'site.ticker.enabled', 'site.ticker.items', 'site.popup.enabled', 'site.popup.title', 'site.popup.body',
    'site.popup.image', 'site.popup.link_url', 'site.footer_links', 'site.qna.enabled', 'site.qna.items',
    'site.home_sections', 'site.seo.title', 'site.seo.description',
    'site.ticker.interval_seconds', 'site.popup.frequency', 'site.popup.button_label', 'site.popup.starts_at',
    'site.popup.ends_at', 'site.footer_text', 'site.requirements.intro', 'site.schedule.intro', 'site.menu', // R16
    'asisten.widget_enabled', 'asisten.greeting', 'asisten.quick_choices', 'asisten.picture', 'asisten.ai_enabled',
    'asisten.visitor_daily_limit', 'asisten.retention_days', // R18
    'analytics.footer_counter',
    'security.two_factor_required_roles', 'support.access.enabled', 'support.access.until',
];

it('covers every key of §5.1 and §5.3 as a setting or a documented exclusion', function (): void {
    $catalogue = new SettingsCatalogue;
    $keys = array_keys($catalogue->all());
    $excluded = array_keys(SettingsCatalogue::EXCLUDED);

    expect(array_intersect($keys, $excluded))->toBe([])
        ->and(EXPECTED_SETTING_KEYS)->toHaveCount(count(array_unique(EXPECTED_SETTING_KEYS)));

    $actual = [...$keys, ...$excluded];
    sort($actual);
    $expected = EXPECTED_SETTING_KEYS;
    sort($expected);

    expect($actual)->toBe($expected);

    foreach (SettingsCatalogue::EXCLUDED as $reason) {
        expect($reason)->toBeString()->not->toBe('');
    }
});

it('keeps plan limits out of this catalogue', function (): void {
    expect((new SettingsCatalogue)->forScope(SettingScope::Plan))->toBe([]);
});

it('gives every school setting a known permission and platform settings none', function (): void {
    $permissions = new PermissionRegistry;

    foreach ((new SettingsCatalogue)->all() as $key => $definition) {
        expect($definition->key)->toBe($key)
            ->and($definition->label)->not->toBe('');

        if ($definition->scope === SettingScope::Platform) {
            expect($definition->permission)->toBeNull("{$key} is a platform setting");
            expect($key)->toStartWith('platform.');

            continue;
        }

        expect($definition->scope)->toBe(SettingScope::School)
            ->and($definition->permission)->not->toBeNull("{$key} needs a permission")
            ->and($permissions->has((string) $definition->permission))->toBeTrue("{$key}: unknown permission");
    }
});

it('uses the agreed permissions for security, support and site settings', function (): void {
    $catalogue = new SettingsCatalogue;

    expect($catalogue->get('security.two_factor_required_roles')->permission)->toBe('sistem.keamanan')
        ->and($catalogue->get('support.access.enabled')->permission)->toBe('sistem.keamanan')
        ->and($catalogue->get('support.access.until')->permission)->toBe('sistem.keamanan')
        ->and($catalogue->get('registration.turnstile')->permission)->toBe(SettingsCatalogue::SUPER_ADMIN)
        ->and($catalogue->get('messages.fonnte_token')->permission)->toBe(SettingsCatalogue::SUPER_ADMIN);

    foreach ($catalogue->forScope(SettingScope::School) as $key => $definition) {
        if (str_starts_with($key, 'site.')) {
            expect($definition->permission)->toBe('situs.kelola');
        }
    }
});

it('maps every environment variable in config/spmb-settings.php', function (): void {
    $configured = array_keys((array) config('spmb-settings.env'));
    $used = [];

    foreach ((new SettingsCatalogue)->all() as $definition) {
        if ($definition->env !== null) {
            $used[] = $definition->env;
            expect($definition->scope)->toBe(SettingScope::Platform);
        }
    }

    sort($configured);
    sort($used);

    expect($used)->toBe($configured);

    foreach (SettingsCatalogue::ENV_ONLY as $key) {
        expect((new SettingsCatalogue)->get($key)->env)->not->toBeNull();
    }
});

it('has defaults that pass their own validation', function (): void {
    $caster = resolve(SettingCaster::class);

    foreach ((new SettingsCatalogue)->all() as $definition) {
        /** @var SettingDefinition $definition */
        if ($definition->default !== null) {
            expect($caster->validate($definition, $definition->default))->toEqual($definition->default);
        }
    }

    // Identity has no default: a school always brings its own.
    foreach (['school.identity.name', 'school.identity.npsn', 'platform.identity.name'] as $key) {
        expect((new SettingsCatalogue)->get($key)->default)->toBeNull();
    }
});

it('marks secret settings', function (): void {
    $catalogue = new SettingsCatalogue;

    foreach (['platform.mail.password', 'platform.storage.secret_access_key', 'platform.turnstile.secret_key',
        'platform.cloudflare.token', 'messages.fonnte_token', 'messages.webhook_secret'] as $key) {
        expect($catalogue->get($key)->isSecret())->toBeTrue($key);
    }

    expect($catalogue->get('school.identity.name')->isSecret())->toBeFalse();
});

it('throws for unknown keys and keys of another scope', function (): void {
    $catalogue = new SettingsCatalogue;

    expect(fn (): SettingDefinition => $catalogue->get('nope.nothing'))->toThrow(UnknownSetting::class)
        ->and(fn (): SettingDefinition => $catalogue->get('school.identity.name', SettingScope::Platform))->toThrow(UnknownSetting::class)
        ->and($catalogue->has('school.modules'))->toBeFalse();
});
