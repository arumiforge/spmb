// Harness smoke test (D-210): two demo schools on two hosts and the central host, served by one app.
import { DEMO_SCHOOLS, expect, fixture, gotoCentral, gotoSchool, HOSTS, test } from '../support/index.ts';

interface SchoolRow {
    slug: string;
    name: string;
    hosts: string[];
}

test('each demo school shows its own name on its own host', async ({ page }) => {
    const schools = fixture<SchoolRow[]>('demo-schools');
    const names = new Set<string>();

    for (const [key, slug] of Object.entries(DEMO_SCHOOLS)) {
        const school = schools.find((row) => row.slug === slug);
        expect(school, `school ${slug} is installed`).toBeDefined();
        expect(school!.hosts).toContain(HOSTS[key as keyof typeof DEMO_SCHOOLS]);

        const response = await gotoSchool(page, key);
        expect(response?.status()).toBe(200);
        await expect(page.getByRole('heading', { level: 1 })).toContainText(school!.name);

        names.add(school!.name);
    }

    expect(names.size).toBe(Object.keys(DEMO_SCHOOLS).length);
});

// The central `/` (the skeleton welcome page) is replaced by the platform sign-in and landing pages (R5, R7); until
// then the central host is checked through the health route and a school-only route.
test('the central host answers without a school', async ({ page }) => {
    const health = await gotoCentral(page, '/up');
    expect(health?.status()).toBe(200);

    const probe = await gotoCentral(page, '/_probe');
    expect(probe?.status()).toBe(404);
});

test('a school host is served with its own database and cache', async ({ page }) => {
    const seen = new Map<string, { school: string; database: string; cache_prefix: string }>();

    for (const [key, slug] of Object.entries(DEMO_SCHOOLS)) {
        const response = await gotoSchool(page, key, '/_probe');
        expect(response?.status()).toBe(200);

        const probe = (await response!.json()) as { school: string; database: string; cache_prefix: string };
        expect(probe.school).toBe(slug);
        seen.set(slug, probe);
    }

    const [satu, dua] = [seen.get(DEMO_SCHOOLS.satu)!, seen.get(DEMO_SCHOOLS.dua)!];
    expect(satu.database).not.toBe(dua.database);
    expect(satu.cache_prefix).not.toBe(dua.cache_prefix);
});

test('an unknown host gets a 404', async ({ page }) => {
    const response = await gotoSchool(page, 'tidak-ada.localhost');
    expect(response?.status()).toBe(404);
});

test('fixtures run inside the school they name', () => {
    const satu = fixture<{ slug: string; database: string }>('current-school', { school: DEMO_SCHOOLS.satu });
    const dua = fixture<{ slug: string; database: string }>('current-school', { school: DEMO_SCHOOLS.dua });

    expect(satu.slug).toBe(DEMO_SCHOOLS.satu);
    expect(dua.slug).toBe(DEMO_SCHOOLS.dua);
    expect(satu.database).not.toBe(dua.database);
});
