<?php

declare(strict_types=1);

namespace App\Database\Concerns;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Forge;

/**
 * Helpers for the overhaul migrations (D-139) that move a column from an old table to a new one:
 * drop the foreign key on a column whatever its name, and rename a column in place.
 *
 * @property BaseConnection $db
 * @property Forge          $forge
 */
trait RepointsColumns
{
    /**
     * Drops every foreign key on one column of a table (names differ between installations).
     */
    protected function dropForeignKeysOn(string $table, string $column): void
    {
        foreach ($this->db->getForeignKeyData($table) as $key) {
            if (in_array($column, (array) $key->column_name, true)) {
                $this->db->query('ALTER TABLE ' . $this->db->escapeIdentifiers($this->db->prefixTable($table)) . ' DROP FOREIGN KEY ' . $this->db->escapeIdentifiers($key->constraint_name));
            }
        }
    }

    /**
     * Drops the indexes that contain a column (before the column is renamed or dropped).
     *
     * @return list<string> the dropped index names
     */
    protected function dropIndexesOn(string $table, string $column): array
    {
        $dropped = [];

        foreach ($this->db->getIndexData($table) as $name => $index) {
            if ($index->type !== 'PRIMARY' && in_array($column, $index->fields, true)) {
                $this->db->query('ALTER TABLE ' . $this->db->escapeIdentifiers($this->db->prefixTable($table)) . ' DROP INDEX ' . $this->db->escapeIdentifiers((string) $name));
                $dropped[] = (string) $name;
            }
        }

        return $dropped;
    }
}
