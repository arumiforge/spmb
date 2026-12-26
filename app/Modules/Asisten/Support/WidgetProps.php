<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Support;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Http\Frontend\SchoolBranding;
use App\Modules\Asisten\Providers\AsistenServiceProvider;
use App\Modules\Situs\Support\Chrome\Identity;
use App\Modules\Situs\Support\Chrome\SettingReader;
use App\Platform\Modules\ModuleManager;
use Illuminate\Http\Request;

/**
 * The shared page prop `asisten` of public and applicant pages; null while the module or the widget is off, so the
 * page loads none of its code. It only reads settings: no visitor key, no count and no session on a page view.
 */
final readonly class WidgetProps
{
    public function __construct(private ModuleManager $modules, private SettingReader $settings, private QuickChoices $choices) {}

    /**
     * @return array<string, mixed>|null
     */
    public function for(Request $request): ?array
    {
        if (! PublicRoute::isPublic($request) || ! $this->modules->isEnabled(AsistenServiceProvider::KEY) || ! $this->settings->flag('asisten.widget_enabled')) {
            return null;
        }

        $locale = Locales::current();
        $greeting = $this->settings->translated('asisten.greeting');
        $picture = $this->settings->text('asisten.picture');
        $texts = __('Asisten.widget');
        $whatsapp = new Identity($this->settings)->contact()['whatsappUrl'];

        return [
            'askUrl' => route(PublicRoute::name('asisten.tanya', $locale), absolute: false),
            'choiceUrl' => route(PublicRoute::name('asisten.pilihan', $locale), absolute: false),
            'greeting' => $greeting !== '' ? $greeting : __('Asisten.greeting'),
            'picture' => $picture === '' ? null : SchoolBranding::assetUrl($picture),
            'choices' => $this->choices->visible(),
            'whatsappUrl' => $whatsapp === '' ? null : $whatsapp,
            'maxLength' => config()->integer('asisten.max_length'),
            'texts' => is_array($texts) ? $texts : [],
        ];
    }
}
