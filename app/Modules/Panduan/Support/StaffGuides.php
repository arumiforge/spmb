<?php

declare(strict_types=1);

namespace App\Modules\Panduan\Support;

use App\Auth\Roles\SchoolRole;
use App\Auth\Roles\SchoolRoles;
use App\Http\Frontend\SchoolBranding;
use App\Models\User;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Str;

/**
 * The staff guides per role inside the dashboard (D-097, D-163, D-263). A role's guide is its intro
 * (`Guide/peran/<role>.md`) followed by the guide sections of the modules that are on for the school and written for
 * the role (ModuleManager::guideSections()); a section that names a permission shows only on the guide of a role
 * that holds it (or, on the reader's own role, when the reader holds it directly). Staff read the guides of their own
 * roles; Super Admin reads every role's.
 *
 * Scoped: one instance per request (it holds the scoped ModuleManager).
 */
final readonly class StaffGuides
{
    /** Placeholders a guide may use; filled per school. */
    public const array PLACEHOLDERS = ['{nama_sekolah}', '{nama_singkat_sekolah}'];

    public function __construct(
        private ModuleManager $modules,
        private SchoolRoles $roles,
        private GuideRenderer $renderer,
    ) {}

    /**
     * The reader's own school roles, in role order.
     *
     * @return list<SchoolRole>
     */
    public function ownRoles(User $user): array
    {
        $names = $user->getRoleNames()->all();

        return array_values(array_filter(
            SchoolRole::cases(),
            static fn (SchoolRole $role): bool => in_array($role->value, $names, true),
        ));
    }

    public function readsEveryRole(User $user): bool
    {
        return in_array(SchoolRole::SuperAdmin, $this->ownRoles($user), true);
    }

    /**
     * Roles whose guide the reader may open: their own first, then (Super Admin) the others.
     *
     * @return list<SchoolRole>
     */
    public function readableRoles(User $user): array
    {
        $own = $this->ownRoles($user);

        if (! $this->readsEveryRole($user)) {
            return $own;
        }

        return [...$own, ...array_values(array_filter(SchoolRole::cases(), static fn (SchoolRole $role): bool => ! in_array($role, $own, true)))];
    }

    public function canRead(User $user, SchoolRole $role): bool
    {
        return in_array($role, $this->readableRoles($user), true);
    }

    /**
     * A role's guide as the reader sees it: the intro parts (`Guide/peran/<role>.md`), then the sections with their
     * parts. Every anchor on the page (part ids and section keys) is unique.
     *
     * @return array{intro: list<GuidePart>, chapters: list<GuideChapter>}
     */
    public function page(User $user, SchoolRole $role): array
    {
        $chapters = [];

        foreach ($this->sections($user, $role) as $section) {
            $parts = $this->filled($this->renderer->parts($section->page, $section->key));

            if ($parts !== []) {
                $chapters[] = new GuideChapter($section->key, $section->title, $parts);
            }
        }

        $used = [];

        foreach ($chapters as $chapter) {
            $used[$chapter->key] = true;
        }

        $intro = $this->unique($this->filled($this->renderer->parts('peran/'.$role->value)), $used);
        $unique = [];

        foreach ($chapters as $chapter) {
            $unique[] = new GuideChapter($chapter->key, $chapter->title, $this->unique($chapter->parts, $used));
        }

        return ['intro' => $intro, 'chapters' => $unique];
    }

    /**
     * Guide sections of the modules that are on, written for the role, without those that need a permission the
     * role lacks.
     *
     * @return list<GuideSection>
     */
    public function sections(User $user, SchoolRole $role): array
    {
        $granted = $this->roles->permissions($role);
        $own = in_array($role, $this->ownRoles($user), true);

        return array_values(array_filter(
            $this->modules->guideSections($role->value),
            static fn (GuideSection $section): bool => $section->permission === null
                || in_array($section->permission, $granted, true)
                || ($own && $user->can($section->permission)),
        ));
    }

    /**
     * Parts of every guide the reader may open that contain all words of the query (title and text), at most `$limit`.
     * A section in several guides is listed once, under the first guide (the reader's own roles come first).
     *
     * @return list<array{url: string, role: string, section: string, title: string, excerpt: string}>
     */
    public function search(User $user, string $query, int $limit = 20): array
    {
        $words = self::words($query);

        if ($words === []) {
            return [];
        }

        $results = [];
        $seen = [];

        foreach ($this->readableRoles($user) as $role) {
            $url = route('panduan.peran', ['peran' => $role->value], false);
            $page = $this->page($user, $role);
            $groups = [['peran-'.$role->value, self::copy('introTitle', ['role' => $role->label()]), $page['intro']]];

            foreach ($page['chapters'] as $chapter) {
                $groups[] = [$chapter->key, $chapter->title, $chapter->parts];
            }

            foreach ($groups as [$group, $section, $parts]) {
                foreach ($parts as $part) {
                    $text = $part->text();

                    if (isset($seen[$group.'#'.$part->id]) || ! $this->matches($text, $words)) {
                        continue;
                    }

                    $seen[$group.'#'.$part->id] = true;
                    $results[] = [
                        'url' => $url.'#'.$part->id,
                        'role' => $role->label(),
                        'section' => $section,
                        'title' => $part->title ?? $section,
                        'excerpt' => $this->excerpt($text, $words),
                    ];

                    if (count($results) >= $limit) {
                        return $results;
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Normalised words of a query: lower case, accents removed, punctuation as spaces.
     *
     * @return list<string>
     */
    public static function words(string $query): array
    {
        $text = self::normalise(Str::limit($query, 100, ''));

        return $text === '' ? [] : array_values(array_unique(explode(' ', $text)));
    }

    public static function normalise(string $text): string
    {
        $text = Str::lower(Str::ascii($text));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $text));
    }

    /**
     * @param  list<string>  $words
     */
    private function matches(string $text, array $words): bool
    {
        $text = ' '.self::normalise($text).' ';

        return array_all($words, fn (string $word): bool => str_contains($text, $word));
    }

    /**
     * About 160 characters of the text around the first word of the query.
     *
     * @param  list<string>  $words
     */
    private function excerpt(string $text, array $words): string
    {
        $position = mb_stripos(Str::ascii($text), $words[0]);
        $start = max(0, ($position === false ? 0 : $position) - 60);
        $excerpt = trim(mb_substr($text, $start, 160));

        return ($start > 0 ? '…' : '').$excerpt.(mb_strlen($text) > $start + 160 ? '…' : '');
    }

    /**
     * Parts with the school's placeholders filled in (escaped: a school name never becomes HTML).
     *
     * @param  list<GuidePart>  $parts
     * @return list<GuidePart>
     */
    private function filled(array $parts): array
    {
        $branding = SchoolBranding::current();
        $values = [e($branding->name()), e($branding->shortName())];

        return array_map(
            static fn (GuidePart $part): GuidePart => $part->withHtml(str_replace(self::PLACEHOLDERS, $values, $part->html)),
            $parts,
        );
    }

    /**
     * Anchors stay unique on a page: a repeated one gets `-2`, `-3`, …
     *
     * @param  list<GuidePart>  $parts
     * @param  array<string, true>  $used  anchors already on the page
     * @return list<GuidePart>
     */
    private function unique(array $parts, array &$used): array
    {
        $result = [];

        foreach ($parts as $part) {
            $id = $part->id;

            for ($i = 2; isset($used[$id]); $i++) {
                $id = $part->id.'-'.$i;
            }

            $used[$id] = true;
            $result[] = $part->withId($id);
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $replace
     */
    public static function copy(string $key, array $replace = []): string
    {
        $line = __('Panduan.'.$key, $replace);

        return is_string($line) ? $line : 'Panduan.'.$key;
    }
}
