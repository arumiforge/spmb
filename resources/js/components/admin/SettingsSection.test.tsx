import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { SettingsSection, SettingsSections } from './SettingsSection';

describe('SettingsSection', () => {
    it('labels the section with its title and shows the help text', () => {
        render(
            <SettingsSection id="nomor" title="Nomor pendaftaran" description="Bentuk nomor yang diberikan.">
                <input aria-label="Format" />
            </SettingsSection>,
        );

        expect(screen.getByRole('region', { name: 'Nomor pendaftaran' })).toHaveAttribute('id', 'nomor');
        expect(screen.getByText('Bentuk nomor yang diberikan.')).toBeInTheDocument();
    });

    it('shows the rail with links to each section when there are two or more', () => {
        render(
            <SettingsSections
                rail={[
                    { id: 'umum', label: 'Umum' },
                    { id: 'nomor', label: 'Nomor' },
                ]}
            >
                <SettingsSection id="umum" title="Umum">
                    a
                </SettingsSection>
                <SettingsSection id="nomor" title="Nomor">
                    b
                </SettingsSection>
            </SettingsSections>,
        );

        const nav = screen.getByRole('navigation', { name: 'Isi halaman' });
        expect(nav.querySelector('a[href="#nomor"]')).toHaveTextContent('Nomor');
    });

    it('leaves the rail out for a single section', () => {
        render(
            <SettingsSections rail={[{ id: 'umum', label: 'Umum' }]}>
                <SettingsSection title="Umum">a</SettingsSection>
            </SettingsSections>,
        );

        expect(screen.queryByRole('navigation')).not.toBeInTheDocument();
    });
});
