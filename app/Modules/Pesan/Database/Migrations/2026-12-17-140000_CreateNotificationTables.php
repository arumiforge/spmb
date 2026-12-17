<?php

declare(strict_types=1);

namespace Modules\Pesan\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * WhatsApp sending (D-125, D-157, D-158; schema 2.8 of the overhaul plan): templates, send-outs (one per
 * "Kirim" action or automatic event), the message queue with its delivery log, and the provider's webhook log.
 * Owned by the coordinator (overhaul stage 14).
 */
class CreateNotificationTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code'                   => ['type' => 'VARCHAR', 'constraint' => 40],
            'channel'                => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'whatsapp'],
            'name'                   => ['type' => 'VARCHAR', 'constraint' => 100],
            'body'                   => ['type' => 'TEXT', 'comment' => '{nama}-style placeholders (Libraries\Placeholders)'],
            'event'                  => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'comment' => 'registration_received | result_published | NULL (manual)'],
            'provider_template_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'is_active'              => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('code');
        $this->forge->addKey(['event', 'is_active']);
        $this->forge->createTable('notification_templates');

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'template_id'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kind'         => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'manual', 'comment' => 'manual | event'],
            'event'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'title'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'audience'     => ['type' => 'JSON', 'null' => true, 'comment' => 'filters or picked registration ids'],
            'total'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'skipped'      => ['type' => 'INT', 'unsigned' => true, 'default' => 0, 'comment' => 'no valid number or already sent'],
            'scheduled_at' => ['type' => 'DATETIME', 'null' => true],
            'created_by'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('template_id', 'notification_templates', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('notification_batches');

        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'batch_id'            => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'template_id'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'registration_id'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'recipient_phone'     => ['type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'digits with country code, e.g. 628123456789'],
            'payload'             => ['type' => 'JSON', 'comment' => 'placeholder values (whitelist only, D-126)'],
            'body'                => ['type' => 'TEXT', 'comment' => 'rendered text, as sent'],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'queued', 'comment' => 'queued | sending | sent | delivered | read | failed'],
            'attempts'            => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'dedupe_key'          => ['type' => 'CHAR', 'constraint' => 64, 'comment' => 'sha256 (template + registration + event)'],
            'driver'              => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'comment' => 'driver that sent it'],
            'provider_message_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'error'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'scheduled_at'        => ['type' => 'DATETIME', 'null' => true, 'comment' => 'not before'],
            'next_attempt_at'     => ['type' => 'DATETIME', 'null' => true, 'comment' => 'backoff after a failed attempt'],
            'locked_at'           => ['type' => 'DATETIME', 'null' => true, 'comment' => 'worker claim (status sending)'],
            'sent_at'             => ['type' => 'DATETIME', 'null' => true],
            'delivered_at'        => ['type' => 'DATETIME', 'null' => true],
            'read_at'             => ['type' => 'DATETIME', 'null' => true],
            'created_by'          => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('dedupe_key');
        $this->forge->addKey(['status', 'next_attempt_at']);
        $this->forge->addKey('provider_message_id');
        $this->forge->addKey(['registration_id', 'created_at']);
        $this->forge->addKey('batch_id');
        $this->forge->addForeignKey('batch_id', 'notification_batches', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('template_id', 'notification_templates', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('registration_id', 'registrations', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('notifications');

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'notification_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'provider'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'event'           => ['type' => 'VARCHAR', 'constraint' => 30, 'comment' => 'status code as the provider sent it, normalised'],
            'raw'             => ['type' => 'JSON'],
            'received_at'     => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('notification_id');
        $this->forge->addKey('received_at');
        $this->forge->addForeignKey('notification_id', 'notifications', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('notification_events');
    }

    public function down(): void
    {
        $this->forge->dropTable('notification_events', true);
        $this->forge->dropTable('notifications', true);
        $this->forge->dropTable('notification_batches', true);
        $this->forge->dropTable('notification_templates', true);
    }
}
