<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Staff\Http\Controllers;

use App\Central\Ai\AiGateway;
use App\Http\Frontend\Locales;
use App\Modules\Asisten\Answers\Assistant;
use App\Modules\Asisten\Enums\ChoiceKind;
use App\Modules\Asisten\Enums\ChoicePage;
use App\Modules\Asisten\Staff\Support\AssistantPicture;
use App\Modules\Asisten\Support\QuickChoices;
use App\Modules\Asisten\Support\UsageLimiter;
use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Settings of Tanya Asisten: the widget, the greeting, the picture, AI answers and the quick choices (D-110). */
final readonly class AsistenController
{
    public const int GREETING_MAX = 300;

    private const array FIELDS = [
        'widget_enabled' => 'asisten.widget_enabled',
        'greeting' => 'asisten.greeting',
        'visitor_daily_limit' => 'asisten.visitor_daily_limit',
        'retention_days' => 'asisten.retention_days',
    ];

    /** Only for staff with `asisten.ai`. */
    private const array AI_FIELDS = ['ai_enabled' => 'asisten.ai_enabled'];

    public function __construct(private SettingsForm $form, private QuickChoices $choices) {}

    public function index(Request $request, AssistantPicture $picture): Response
    {
        $title = Copy::get('AsistenAdmin.title');
        $mayAi = $request->user()?->can('asisten.ai') === true;
        $fields = $mayAi ? [...self::FIELDS, ...self::AI_FIELDS] : self::FIELDS;

        return Inertia::render('Asisten/Pengaturan', [
            'title' => $title,
            'description' => Copy::get('AsistenAdmin.description'),
            'breadcrumbs' => [['label' => $title]],
            'abilities' => ['ai' => $mayAi],
            'fields' => $this->form->fields($fields),
            'values' => $this->form->values($fields),
            'builtInGreeting' => __('Asisten.greeting', [], Locales::DEFAULT),
            'picture' => ['url' => $picture->url(), 'maxKb' => BrandImages::MAX_KB],
            'ai' => $mayAi ? $this->ai() : null,
            'choices' => $this->rows(),
            'builtIn' => ! $this->choices->isCustom(),
            'maxChoices' => QuickChoices::MAX,
            'pages' => array_map(static fn (ChoicePage $page): array => ['value' => $page->value, 'shown' => $page->url() !== null], ChoicePage::cases()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $mayAi = $request->user()?->can('asisten.ai') === true;
        // Changed only with its own permission; without it the page does not even send it.
        abort_if($request->has('ai_enabled') && ! $mayAi, 403);

        $request->validate(
            [
                'widget_enabled' => ['sometimes', 'required', 'boolean'],
                'greeting' => ['sometimes', 'nullable', 'array'],
                'greeting.*' => ['nullable', 'string', 'max:'.self::GREETING_MAX],
                'ai_enabled' => ['sometimes', 'required', 'boolean'],
                'visitor_daily_limit' => ['sometimes', 'required', 'integer'],
                'retention_days' => ['sometimes', 'required', 'integer'],
            ],
            ['greeting.*.max' => Copy::get('AsistenAdmin.greeting.tooLong', ['max' => self::GREETING_MAX])],
            ['visitor_daily_limit' => Copy::get('AsistenAdmin.ai.visitorLimit'), 'retention_days' => Copy::get('AsistenAdmin.log.retention')],
        );

        $fields = $mayAi ? [...self::FIELDS, ...self::AI_FIELDS] : self::FIELDS;
        $this->form->save($fields, $request->only(array_keys($fields)));
        Inertia::flash('success', Copy::get('AsistenAdmin.saved'));

        return back(fallback: route('asisten'));
    }

    /**
     * What the plan allows per day (null: no limit, 0: the plan has no AI answers), today's use, and whether the
     * service can answer at all.
     *
     * @return array{limit: int|null, used: int, ready: bool}
     */
    private function ai(): array
    {
        $limiter = resolve(UsageLimiter::class);

        return [
            'limit' => $limiter->schoolLimit(),
            'used' => $limiter->usedToday(resolve(Assistant::class)->today()),
            'ready' => resolve(AiGateway::class)->available(),
        ];
    }

    /**
     * The choices with what the editor needs, and whether visitors see each one now.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(): array
    {
        $visible = array_column($this->choices->visible(), 'id');

        return array_map(static fn (array $choice): array => [
            'id' => $choice['id'],
            'kind' => $choice['kind'],
            'page' => $choice['page'],
            'label' => self::texts($choice['label']),
            'answer' => self::texts($choice['answer']),
            'hidden' => match (true) {
                in_array($choice['id'], $visible, true) => null,
                $choice['kind'] === ChoiceKind::Whatsapp->value => 'whatsapp',
                default => 'page',
            },
        ], $this->choices->all());
    }

    /**
     * @param  array<string, string|null>|null  $texts
     * @return array<string, string>
     */
    private static function texts(?array $texts): array
    {
        return array_combine(Locales::ALL, array_map(static fn (string $locale): string => $texts[$locale] ?? '', Locales::ALL));
    }
}
