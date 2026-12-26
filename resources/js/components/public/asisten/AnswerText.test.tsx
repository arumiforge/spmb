import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { AnswerText } from './AnswerText';

const WHATSAPP = 'https://wa.me/6281200000000';

function show(text: string) {
    return render(<AnswerText text={text} whatsappUrl={WHATSAPP} onNavigate={() => undefined} />).container;
}

describe('AnswerText', () => {
    it('shows paragraphs, bold and lists', () => {
        const box = show(
            'Siapkan **dua** berkas:\n\n1. Kartu keluarga\n2. Akta\n   kelahiran\n\n- satu\n\n## Lalu\ndaftar',
        );

        expect(box.querySelector('strong')).toHaveTextContent('dua');
        expect([...box.querySelectorAll('ol li')].map((item) => item.textContent)).toEqual([
            'Kartu keluarga',
            'Akta kelahiran',
        ]);
        expect(box.querySelectorAll('ul li')).toHaveLength(1);
        expect([...box.querySelectorAll('p')].map((line) => line.textContent)).toEqual([
            'Siapkan dua berkas:',
            'Lalu',
            'daftar',
        ]);
    });

    it('links to this website and the WhatsApp of the committee only', () => {
        show(
            `[Jadwal](/jadwal) [Wa](${WHATSAPP}) [luar](https://jahat.example/x) [dua](//jahat.example) [balik](/\\jahat.example) [js](javascript:alert(1)) [data](data:text/html,x)`,
        );

        expect(screen.getAllByRole('link').map((link) => link.getAttribute('href'))).toEqual(['/jadwal', WHATSAPP]);
        expect(screen.getByRole('link', { name: 'Wa' })).toHaveAttribute('target', '_blank');
        expect(screen.getByText(/luar/)).toBeInTheDocument();
    });

    it('keeps HTML as plain text', () => {
        const box = show('<img src=x onerror=alert(1)> <b>tebal</b>');

        expect(box.querySelector('img, b')).toBeNull();
        expect(box).toHaveTextContent('<b>tebal</b>');
    });
});
