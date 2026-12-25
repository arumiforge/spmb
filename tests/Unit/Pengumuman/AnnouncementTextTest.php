<?php

declare(strict_types=1);

use App\Modules\Pengumuman\Support\AnnouncementText;

it('renders markdown with lists, headings and single line breaks', function (): void {
    $html = AnnouncementText::html("# Jadwal\n\nBaris satu\nBaris **dua**\n\n#### Bawa\n\n- KK\n- Akta");

    expect($html)->toContain('<h2>Jadwal</h2>', "Baris satu<br>\nBaris <strong>dua</strong>", '<h3>Bawa</h3>', '<li>KK</li>');
});

it('drops raw html and unsafe links', function (): void {
    $html = AnnouncementText::html("<script>alert(1)</script>\n\nHalo <b onclick=\"x()\">ibu</b> [klik](javascript:alert(1)) [web](https://contoh.test)\n\n![foto](https://contoh.test/a.png)\n\n<iframe src=\"https://contoh.test\"></iframe>");

    expect($html)->not->toContain('<script', '<b', 'onclick', 'javascript:', '<img', '<iframe')
        ->toContain('Halo ibu', '<a href="https://contoh.test">web</a>');
});

it('gives nothing for an empty text', function (): void {
    expect(AnnouncementText::html("  \n"))->toBe('')->and(AnnouncementText::excerpt(''))->toBe('');
});

it('makes a one line plain excerpt', function (): void {
    expect(AnnouncementText::excerpt("## Info\n\nBawa berkas **asli** & [denah](https://contoh.test):\n\n- KK;\n- Akta.\n\nTerima kasih"))
        ->toBe('Info Bawa berkas asli & denah: KK, Akta. Terima kasih');
});

it('cuts a long excerpt at the limit', function (): void {
    expect(mb_strlen(AnnouncementText::excerpt(str_repeat('é', 500))))->toBe(200)
        ->and(AnnouncementText::excerpt(str_repeat('a', 500), 10))->toBe('aaaaaaaaa…')
        ->and(AnnouncementText::excerpt(str_repeat('a', 10), 10))->toBe('aaaaaaaaaa');
});
