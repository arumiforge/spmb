<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Chrome;

use App\Http\Frontend\SchoolBranding;

/**
 * The school's identity in the site chrome: wide logos, motto, tagline, contacts, social links and the parent
 * organisation, from the `school.identity.*` and `school.branding.*` settings (white label, D-165). Image values go
 * through SchoolBranding::assetUrl(), so a stored value never becomes a script URL.
 */
final readonly class Identity
{
    /** Networks of `school.identity.social_links` (network => https address) with their display names (D-105). */
    private const array NETWORKS = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'];

    public function __construct(private SettingReader $settings) {}

    /**
     * @return array{light: string, dark: string}|null
     */
    public function logoWide(): ?array
    {
        $light = $this->image('school.branding.logo_landscape');

        if ($light === null) {
            return null;
        }

        return ['light' => $light, 'dark' => $this->image('school.branding.logo_dark') ?? $light];
    }

    public function motto(): string
    {
        return $this->settings->translated('school.identity.motto');
    }

    public function tagline(): string
    {
        $tagline = $this->settings->translated('school.identity.tagline');

        if ($tagline !== '') {
            return $tagline;
        }

        $default = __('App.defaultTagline');

        return is_string($default) ? $default : '';
    }

    /**
     * @return list<array{network: string, label: string, url: string}>
     */
    public function social(): array
    {
        $stored = $this->settings->raw('school.identity.social_links');
        $links = [];

        foreach (self::NETWORKS as $network => $label) {
            $url = is_array($stored) && is_string($stored[$network] ?? null) ? trim($stored[$network]) : '';

            if (self::isWebAddress($url)) {
                $links[] = ['network' => $network, 'label' => $label, 'url' => $url];
            }
        }

        $whatsapp = self::whatsappUrl($this->settings->text('school.identity.whatsapp'));

        if ($whatsapp !== '') {
            $links[] = ['network' => 'whatsapp', 'label' => 'WhatsApp', 'url' => $whatsapp];
        }

        return $links;
    }

    /**
     * @return array{address: string, phone: string, phoneHref: string, whatsapp: string, whatsappUrl: string, email: string}
     */
    public function contact(): array
    {
        $phone = $this->settings->text('school.identity.phone');
        $whatsapp = $this->settings->text('school.identity.whatsapp');
        $email = $this->settings->text('school.identity.email');
        $digits = preg_replace('/[^0-9+]/', '', $phone) ?? '';

        return [
            'address' => $this->settings->text('school.identity.address'),
            'phone' => $digits === '' ? '' : $phone,
            'phoneHref' => $digits === '' ? '' : 'tel:'.$digits,
            'whatsapp' => self::whatsappUrl($whatsapp) === '' ? '' : $whatsapp,
            'whatsappUrl' => self::whatsappUrl($whatsapp),
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) === false ? '' : $email,
        ];
    }

    /**
     * @return array{name: string, logo: string|null}|null
     */
    public function partner(): ?array
    {
        $name = $this->settings->text('school.identity.parent_organization_name');
        $logo = $this->image('school.identity.parent_organization_logo');

        return $name === '' && $logo === null ? null : ['name' => $name, 'logo' => $logo];
    }

    /** `https://wa.me/<number>` with the Indonesian trunk 0 replaced by 62; '' without a usable number. */
    public static function whatsappUrl(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return strlen($digits) >= 8 ? 'https://wa.me/'.$digits : '';
    }

    public static function isWebAddress(string $url): bool
    {
        return preg_match('#^https?://[^\s/$.?\#][^\s]*$#i', $url) === 1;
    }

    private function image(string $key): ?string
    {
        $value = $this->settings->text($key);

        return $value === '' ? null : SchoolBranding::assetUrl($value);
    }
}
