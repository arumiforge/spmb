<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\BrandImages;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Situs\Staff\Actions\SavePopup;
use App\Modules\Situs\Staff\Support\Crumbs;
use App\Modules\Situs\Staff\Support\PopupImage;
use App\Modules\Situs\Support\Chrome\Popup;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Popup" (`situs.kelola`, D-072, D-264): the announcement box of the public home page. The picture is saved at once,
 * the rest with the save button; the preview opens the home page with the saved popup.
 */
final readonly class PopupController
{
    public function __construct(
        private SettingsForm $form,
        private SchoolSettings $settings,
        private SchoolTime $time,
        private PopupImage $image,
    ) {}

    public function show(): Response
    {
        $choices = [];

        foreach (SettingsCatalogue::POPUP_FREQUENCIES as $choice) {
            $choices[$choice] = Copy::get('SitusAdmin.popup.frequencies.'.$choice);
        }

        return Inertia::render('Situs/Staff/Popup', [
            ...Crumbs::page('popup'),
            'fields' => $this->form->fields(SavePopup::FIELDS, ['frequency' => $choices]),
            'values' => [
                ...$this->form->values(SavePopup::FIELDS),
                'starts_at' => $this->moment('site.popup.starts_at'),
                'ends_at' => $this->moment('site.popup.ends_at'),
            ],
            'image' => ['url' => $this->image->url(), 'maxKb' => PopupImage::MAX_KB],
            'previewUrl' => route('beranda', [Popup::PREVIEW_QUERY => Popup::PREVIEW_VALUE], absolute: false),
        ]);
    }

    public function update(Request $request, SavePopup $save): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->only(array_keys(SavePopup::FIELDS));
        $save->handle($input);
        Inertia::flash('success', Copy::get('SitusAdmin.popup.saved'));

        return to_route('situs-admin.popup');
    }

    public function storeImage(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', BrandImages::EXTENSIONS),
                'mimetypes:'.implode(',', BrandImages::MIME_TYPES),
                'max:'.PopupImage::MAX_KB,
            ],
        ], [
            'file.required' => Copy::get('Pengaturan.image.required'),
            'file.file' => Copy::get('Pengaturan.image.required'),
            'file.mimes' => Copy::get('Pengaturan.image.type'),
            'file.mimetypes' => Copy::get('Pengaturan.image.type'),
            'file.max' => Copy::get('Pengaturan.image.size', ['size' => intdiv(PopupImage::MAX_KB, 1024)]),
        ]);

        $file = $request->file('file');
        assert($file instanceof UploadedFile);
        $this->image->store($file);
        Inertia::flash('success', Copy::get('Pengaturan.image.saved'));

        return back();
    }

    public function destroyImage(): RedirectResponse
    {
        $this->image->remove();
        Inertia::flash('success', Copy::get('Pengaturan.image.removed'));

        return back();
    }

    /** A stored time on the school's clock, for a date and time input ('' when not set). */
    private function moment(string $key): string
    {
        $value = $this->settings->get($key);

        return $value instanceof CarbonInterface ? (string) $this->time->local($value) : '';
    }
}
