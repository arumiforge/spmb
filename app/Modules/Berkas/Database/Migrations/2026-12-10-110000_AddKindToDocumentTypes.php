<?php

declare(strict_types=1);

namespace Modules\Berkas\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Document types get a kind (upload or paper), whether they are asked inside the registration form,
 * when they are due per registration method and whether the photo prints on the card (D-118).
 *
 * Existing types are set by code (overhaul plan 2.9 step 5): the photo and the letter from the SD/MI
 * stay uploads asked inside the form (photo up to 2 MB, letter up to 5 MB); every other type becomes a
 * paper document, due at registration when assisted and at re-registration when self-registered.
 */
class AddKindToDocumentTypes extends Migration
{
    /**
     * Types that stay uploads inside the form, with their new size limit in KB.
     */
    public const IN_FORM = ['foto' => 2048, 'sk-aktif' => 5120];

    public function up(): void
    {
        $this->forge->addColumn('document_types', [
            'kind'         => ['type' => 'VARCHAR', 'constraint' => 6, 'default' => 'upload', 'after' => 'code', 'comment' => 'upload | paper'],
            'in_form'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'kind', 'comment' => '1 = asked inside the registration form'],
            'due_self'     => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'registration', 'after' => 'in_form', 'comment' => 'registration | reregistration | none'],
            'due_assisted' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'registration', 'after' => 'due_self', 'comment' => 'registration | reregistration | none'],
            'show_on_card' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'due_assisted', 'comment' => '1 = the photo printed on the card'],
        ]);

        foreach ($this->db->table('document_types')->get()->getResultArray() as $type) {
            $code = (string) $type['code'];

            $changes = isset(self::IN_FORM[$code])
                ? ['kind' => 'upload', 'in_form' => 1, 'due_self' => 'registration', 'due_assisted' => 'registration', 'max_size_kb' => self::IN_FORM[$code], 'show_on_card' => $code === 'foto' ? 1 : 0]
                : ['kind' => 'paper', 'in_form' => 0, 'due_self' => 'reregistration', 'due_assisted' => 'registration', 'show_on_card' => 0];

            $this->db->table('document_types')->where('id', $type['id'])->update($changes);
        }
    }

    public function down(): void
    {
        $this->forge->dropColumn('document_types', ['kind', 'in_form', 'due_self', 'due_assisted', 'show_on_card']);
    }
}
