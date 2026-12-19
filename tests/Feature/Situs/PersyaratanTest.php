<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Situs\Data\PersyaratanDocumentData;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The public page "Persyaratan" (D-235): each school's own open classes, statements, documents and flow stages, in
 * the visitor's language, with empty lists when nothing is set yet.
 */
beforeEach(function (): void {
    $this->withoutVite();
    school('a', makeCurrent: false);
    school('b', makeCurrent: false);
});

/**
 * Removes the rows a new school may start with, so each test sets exactly what it checks.
 */
function emptyRequirements(string $key): void
{
    school($key);
    ClassStatement::query()->forceDelete();
    ClassType::query()->forceDelete();
    DocumentType::query()->forceDelete();
    Flow::query()->delete();
}

/**
 * @return array<string, mixed>
 */
function persyaratanProps(string $url): array
{
    $props = null;

    test()->get($url)->assertOk()->assertInertia(function (Assert $page) use (&$props): Assert {
        $page->component('Situs/Persyaratan');
        $props = $page->toArray()['props'];

        return $page;
    });

    expect($props)->toBeArray();

    /** @var array<string, mixed> $props */
    return $props;
}

it('shows only the school\'s own active classes, statements, documents and flow stages', function (): void {
    emptyRequirements('b');
    emptyRequirements('a');
    $regular = ClassType::factory()->create(['code' => 1, 'name' => 'Reguler', 'description' => 'Kelas umum', 'sort_order' => 1]);
    $tahfidz = ClassType::factory()->create(['code' => 2, 'name' => 'Tahfidz', 'sort_order' => 2]);
    ClassType::factory()->inactive()->create(['code' => 3, 'name' => 'Ditutup']);
    ClassStatement::factory()->create(['text' => 'Mengikuti tata tertib', 'sort_order' => 1]);
    ClassStatement::factory()->forClass($tahfidz)->create(['text' => 'Siap menghafal', 'is_required' => false]);
    ClassStatement::factory()->create(['text' => 'Tidak aktif', 'is_active' => false]);
    DocumentType::factory()->create(['code' => 'kk', 'name' => 'Kartu Keluarga', 'is_required' => true, 'sort_order' => 1]);
    DocumentType::factory()->paper()->create([
        'code' => 'ijazah', 'name' => 'Ijazah', 'sort_order' => 2,
        'due_self' => DocumentDue::None, 'due_assisted' => DocumentDue::Reregistration,
    ]);
    DocumentType::factory()->create(['code' => 'tidak-diminta', 'due_self' => DocumentDue::None, 'due_assisted' => DocumentDue::None]);
    DocumentType::factory()->create(['code' => 'nonaktif', 'is_active' => false]);
    $flow = StandardFlow::definition();
    foreach ($flow['stages'] as $i => $stage) {
        $flow['stages'][$i]['enabled'] = match ($stage['key']) {
            'test' => false,
            'interview' => true,
            default => $stage['enabled'],
        };
    }
    Flow::factory()->create(['definition' => $flow]);

    $page = persyaratanProps('http://a.test/persyaratan')['persyaratan'];

    expect($page['classes'])->toBe([
        ['code' => 1, 'name' => 'Reguler', 'description' => 'Kelas umum', 'statements' => []],
        ['code' => 2, 'name' => 'Tahfidz', 'description' => null, 'statements' => [['text' => 'Siap menghafal', 'required' => false]]],
    ])
        ->and($page['statements'])->toBe([['text' => 'Mengikuti tata tertib', 'required' => true]])
        ->and(array_column($page['documents'], 'code'))->toBe(['kk', 'ijazah'])
        ->and($page['documents'][0])->toMatchArray([
            'name' => 'Kartu Keluarga', 'required' => true, 'kind' => 'upload', 'due' => 'registration',
            'extensions' => ['jpg', 'jpeg', 'png', 'pdf'], 'maxSizeKb' => 2048, 'exampleUrl' => null,
        ])
        ->and($page['documents'][1])->toMatchArray(['kind' => 'paper', 'due' => 'reregistration'])
        ->and($page['steps'])->toBe(['registration', 'documents', 'interview', 'announcement', 'reregistration']);

    $other = persyaratanProps('http://b.test/persyaratan')['persyaratan'];

    expect($other['classes'])->toBe([])
        ->and($other['statements'])->toBe([])
        ->and($other['documents'])->toBe([])
        ->and($other['steps'])->toBe(['registration', 'documents', 'test', 'announcement', 'reregistration']);
});

it('translates the content and falls back to Indonesian', function (): void {
    emptyRequirements('a');
    ClassType::factory()->create(['code' => 1, 'name' => 'Reguler', 'name_en' => 'Regular', 'name_ar' => null]);
    DocumentType::factory()->create(['name' => 'Akta kelahiran', 'name_en' => null, 'description' => 'Fotokopi', 'description_en' => 'A copy']);
    schoolSetting('a', 'school.languages', ['id', 'en']);

    $page = persyaratanProps('http://a.test/en/persyaratan');

    expect($page['persyaratan']['classes'][0]['name'])->toBe('Regular')
        ->and($page['persyaratan']['documents'][0])->toMatchArray(['name' => 'Akta kelahiran', 'description' => 'A copy'])
        ->and($page['t']['SitusPersyaratan']['title'])->toBe('Admission requirements');
});

it('links to the public example download of a document type that has one', function (): void {
    emptyRequirements('a');
    $type = DocumentType::factory()->create(['code' => 'surat', 'template_enabled' => true, 'template_path' => 'contoh/surat.pdf', 'template_label' => 'Contoh surat']);
    DocumentType::factory()->create(['code' => 'akta', 'template_enabled' => false, 'template_path' => null]);

    $documents = collect(persyaratanProps('http://a.test/persyaratan')['persyaratan']['documents'])->keyBy('code');

    expect(Route::has(PersyaratanDocumentData::EXAMPLE_ROUTE))->toBeTrue()
        ->and($documents['surat'])->toMatchArray(['exampleUrl' => '/contoh-berkas/'.$type->id, 'exampleLabel' => 'Contoh surat'])
        ->and($documents['akta'])->toMatchArray(['exampleUrl' => null, 'exampleLabel' => null]);
});

it('links to the schedule and to the questions page only while the menu shows them', function (): void {
    expect(persyaratanProps('http://a.test/persyaratan')['links'])->toBe(['schedule' => '/jadwal', 'qna' => null]);
});

it('sends the page texts in every language', function (): void {
    $id = require lang_path('id/SitusPersyaratan.php');

    foreach (['en', 'ar'] as $locale) {
        $texts = require lang_path($locale.'/SitusPersyaratan.php');
        $missing = array_diff_key(Arr::dot($id), Arr::dot($texts));

        expect(array_keys($missing))->toBe([]);
    }
});
