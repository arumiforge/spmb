import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations } from '@/components/public/fixtures';
import { makeT } from '@/lib/i18n';
import { renderPage, sharedProps } from '@/test/inertia';

import Landing, { type LandingProps } from './Landing';
import { type LandingContact, landingChrome } from './landing-chrome';

const t = {
    ...publicTranslations,
    PlatformLanding: {
        nav: {
            home: 'Beranda',
            features: 'Fitur',
            join: 'Cara bergabung',
            contact: 'Kontak',
            register: 'Daftarkan sekolah',
        },
        hero: {
            eyebrow: 'Sistem Penerimaan Murid Baru',
            heading: 'Penerimaan murid baru yang mudah',
            register: 'Daftarkan sekolah Anda',
            features: 'Lihat fitur',
        },
        features: { title: 'Yang sekolah Anda dapatkan', items: { website: { title: 'Situs pendaftaran sendiri' } } },
        join: { title: 'Cara sekolah bergabung', steps: { contact: { title: 'Hubungi kami' } } },
        contact: { title: 'Hubungi kami', email: 'Email', phone: 'Telepon', none: 'Kontak belum tersedia.' },
        staff: { title: 'Untuk petugas', signIn: 'Masuk' },
    },
};

const noContact: LandingContact = { name: '', email: '', phone: '', phoneHref: '' };

function props(contact: LandingContact = noContact, locale: 'id' | 'en' | 'ar' = 'id'): Record<string, unknown> {
    return {
        ...sharedProps({
            locale,
            t,
            school: { name: 'SPMB', shortName: 'SPMB', tagline: '', logo: null, primaryColor: '' },
        }),
        title: 'SPMB: penerimaan murid baru',
        contact,
    } satisfies LandingProps & Record<string, unknown>;
}

describe('landingChrome', () => {
    it('lists the page sections and sends the register button to the contact section', () => {
        const shared = sharedProps({ locale: 'en', t });
        const contact = { name: 'Arumi', email: 'halo@example.test', phone: '0812', phoneHref: 'tel:0812' };
        const chrome = landingChrome(shared, '/en', makeT(t), contact);

        expect(chrome.nav.map((item) => item.url)).toEqual(['/en', '#fitur', '#cara-bergabung', '#kontak']);
        expect(chrome.nav[0]?.active).toBe(true);
        expect(chrome.nav.slice(1).every((item) => !item.active)).toBe(true);
        expect(chrome.register).toEqual({ label: 'Daftarkan sekolah', url: '#kontak' });
        expect(chrome.tagline).toBe('Sistem Penerimaan Murid Baru');
        expect(chrome.contact.email).toBe('halo@example.test');
        expect(chrome.contact.phoneHref).toBe('tel:0812');
    });
});

describe('Platform/Landing', () => {
    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
    });

    it('shows the hero, the sections and a note when no contact is filled in', async () => {
        await renderPage('Platform/Landing', Landing as never, props(), '/');

        expect(screen.getByRole('heading', { level: 1, name: 'Penerimaan murid baru yang mudah' })).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Daftarkan sekolah Anda/ })).toHaveAttribute('href', '#kontak');
        expect(screen.getByRole('link', { name: 'Lihat fitur' })).toHaveAttribute('href', '#fitur');
        expect(screen.getByText('Situs pendaftaran sendiri')).toBeInTheDocument();
        expect(screen.getByText('Kontak belum tersedia.')).toBeInTheDocument();
        expect(screen.queryByTestId('landing-contact')).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Masuk$/ })).toHaveAttribute('href', '/masuk');
        expect(document.getElementById('cara-bergabung')).not.toBeNull();
    });

    it('lists the platform contact with mail and phone links', async () => {
        const contact = { name: 'Arumi', email: 'halo@example.test', phone: '0812-3456', phoneHref: 'tel:08123456' };
        await renderPage('Platform/Landing', Landing as never, props(contact), '/');

        const list = within(screen.getByTestId('landing-contact'));
        expect(list.getByText('Arumi')).toBeInTheDocument();
        expect(list.getByRole('link', { name: /halo@example.test/ })).toHaveAttribute(
            'href',
            'mailto:halo@example.test',
        );
        expect(list.getByRole('link', { name: /0812-3456/ })).toHaveAttribute('href', 'tel:08123456');
        expect(screen.queryByText('Kontak belum tersedia.')).not.toBeInTheDocument();
    });

    it('numbers the join steps and keeps the section anchors in Arabic', async () => {
        await renderPage('Platform/Landing', Landing as never, props(noContact, 'ar'), '/ar');

        const steps = within(document.getElementById('cara-bergabung')!).getAllByRole('listitem');
        expect(steps.map((step) => step.textContent?.charAt(0))).toEqual(['1', '2', '3', '4']);
        expect(screen.getAllByRole('link', { name: 'Fitur' })[0]).toHaveAttribute('href', '#fitur');
    });
});
