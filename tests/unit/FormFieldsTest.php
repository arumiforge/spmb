<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Libraries\FormFields;

/**
 * Registry of the registration form fields (D-037, D-120, D-126).
 *
 * @internal
 */
final class FormFieldsTest extends CIUnitTestCase
{
    public function testCoreFieldsAreAlwaysRequiredAndNotConfigurable(): void
    {
        $fields = new FormFields(['full_name' => 'hidden', 'contact_phone' => 'optional']);

        foreach (['full_name', 'gender', 'birth_place', 'birth_date', 'address', 'contact_phone', 'origin_school_name'] as $field) {
            $this->assertTrue(FormFields::isCore($field), $field);
            $this->assertSame('required', $fields->mode($field), $field);
            $this->assertSame([], FormFields::allowedModes($field), $field);
            $this->assertNotContains($field, FormFields::configurable());
        }
    }

    public function testDefaultsFollowTheDecisions(): void
    {
        $fields = new FormFields([]);

        $this->assertSame('required', $fields->mode('contact_phone_owner'), 'D-120: owner of the main number required by default');
        $this->assertSame('required', $fields->mode('nisn'));

        foreach (['rt', 'rw', 'postal_code', 'child_order', 'siblings_count', 'alt_phone', 'achievements'] as $field) {
            $this->assertSame('optional', $fields->mode($field), $field);
            $this->assertSame(FormFields::MODES, FormFields::allowedModes($field));
        }
    }

    public function testEconomicAndDerivedFieldsAreNotFormFields(): void
    {
        foreach (['father_occupation', 'mother_income', 'guardian_income', 'origin_school_npsn', 'origin_school_type', 'village_code'] as $field) {
            $this->assertFalse(FormFields::exists($field), $field);
        }

        $this->assertSame(['origin_school_npsn', 'origin_school_type'], FormFields::DERIVED);
    }

    public function testEverySectionAndLabelIsKnown(): void
    {
        foreach (FormFields::keys() as $field) {
            $this->assertContains(FormFields::section($field), FormFields::SECTIONS, $field);
            $this->assertNotSame('Pendaftaran.fields.' . $field, FormFields::label($field), "label of {$field}");
        }
    }

    public function testModesDecideWhereAFieldShows(): void
    {
        $fields = new FormFields(['nik' => 'staff', 'kk_number' => 'hidden', 'rt' => 'required', 'rw' => 'nonsense']);

        $this->assertFalse($fields->shows('nik'));
        $this->assertTrue($fields->shows('nik', true));
        $this->assertFalse($fields->shows('kk_number', true));
        $this->assertTrue($fields->requires('rt'));
        $this->assertSame('optional', $fields->mode('rw'), 'unknown mode falls back to the default');
        $this->assertNotContains('nik', $fields->visible());
        $this->assertContains('nik', $fields->visible(true));
        $this->assertSame('hidden', $fields->mode('no_such_field'));
    }

    public function testCheckKeepsOneParentNameOnThePublicForm(): void
    {
        [$modes, $errors] = FormFields::check(['father_name' => 'staff', 'mother_name' => 'hidden', 'guardian_name' => 'staff']);

        $this->assertArrayHasKey('fields.father_name', $errors);
        $this->assertSame('staff', $modes['father_name']);

        [, $errors] = FormFields::check(['father_name' => 'hidden', 'mother_name' => 'optional', 'guardian_name' => 'hidden']);
        $this->assertSame([], $errors);
    }

    public function testCheckRefusesUnknownModesAndFillsDefaults(): void
    {
        [$modes, $errors] = FormFields::check(['nik' => 'maybe', 'full_name' => 'hidden']);

        $this->assertArrayHasKey('fields.nik', $errors);
        $this->assertArrayNotHasKey('full_name', $modes, 'core fields are not saved');
        $this->assertSame('required', $modes['contact_phone_owner']);
        $this->assertSame(FormFields::configurable(), array_keys($modes));
    }

    public function testOlderListsCarryOver(): void
    {
        $map    = FormFields::fromLegacyLists(['nik', 'parent_email'], ['kk_number', 'father_occupation'], ['religion', 'kk_number']);
        $fields = new FormFields($map);

        $this->assertSame('required', $fields->mode('nik'));
        $this->assertSame('required', $fields->mode('contact_email'), 'old key parent_email');
        $this->assertSame('hidden', $fields->mode('kk_number'), 'hidden wins');
        $this->assertSame('staff', $fields->mode('religion'));
        $this->assertSame('optional', $fields->mode('nisn'), 'known to the old lists, in none of them');
        $this->assertSame('required', $fields->mode('contact_phone_owner'), 'new field: registry default');
        $this->assertArrayNotHasKey('father_occupation', $map);
    }
}
