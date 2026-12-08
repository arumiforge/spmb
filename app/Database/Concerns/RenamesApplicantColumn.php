<?php

declare(strict_types=1);

namespace App\Database\Concerns;

/**
 * Renames applicant_id to registration_id on a table and points its foreign key at registrations
 * (overhaul plan 2.9 step 6). Registrations kept the applicants' ids, so the values stay as they are.
 * down() points the column back at applicants (foreign key checks off: the old table comes back empty).
 */
trait RenamesApplicantColumn
{
    use RepointsColumns;

    /**
     * @param list<string> $index columns of the index to recreate with the renamed column (first is it)
     */
    protected function renameApplicantColumn(string $table, string $comment, array $index, bool $unique): void
    {
        $this->dropForeignKeysOn($table, 'applicant_id');
        $this->dropIndexesOn($table, 'applicant_id');
        $this->forge->modifyColumn($table, [
            'applicant_id' => ['name' => 'registration_id', 'type' => 'INT', 'unsigned' => true, 'null' => false, 'comment' => $comment],
        ]);
        $this->addKeyAndForeignKey($table, 'registration_id', 'registrations', $index, $unique);
    }

    /**
     * @param list<string> $index
     */
    protected function restoreApplicantColumn(string $table, array $index, bool $unique): void
    {
        $this->dropForeignKeysOn($table, 'registration_id');
        $this->dropIndexesOn($table, 'registration_id');
        $this->forge->modifyColumn($table, [
            'registration_id' => ['name' => 'applicant_id', 'type' => 'INT', 'unsigned' => true, 'null' => false],
        ]);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            $this->addKeyAndForeignKey($table, 'applicant_id', 'applicants', $index, $unique);
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    /**
     * @param list<string> $index
     */
    private function addKeyAndForeignKey(string $table, string $column, string $target, array $index, bool $unique): void
    {
        $fields = [$column, ...array_slice($index, 1)];
        $fields = count($fields) === 1 ? $fields[0] : $fields;

        if ($unique) {
            $this->forge->addUniqueKey($fields);
        } else {
            $this->forge->addKey($fields);
        }

        $this->forge->addForeignKey($column, $target, 'id', 'CASCADE', 'CASCADE');
        $this->forge->processIndexes($table);
    }
}
