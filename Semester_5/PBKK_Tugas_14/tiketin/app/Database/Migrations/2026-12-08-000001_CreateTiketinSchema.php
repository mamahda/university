<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Skema TIKETIN: 13 tabel PRD §8 + tabel settings (key/value).
 * Stok tiket = quota - reserved_qty - sold_qty.
 */
class CreateTiketinSchema extends Migration
{
    private function make(string $table, array $fields, array $opts = []): void
    {
        $base = ['id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true]];
        $this->forge->addField($base + $fields);
        $this->forge->addKey('id', true);
        foreach ($opts['unique'] ?? [] as $u) {
            $this->forge->addUniqueKey($u);
        }
        foreach ($opts['index'] ?? [] as $i) {
            $this->forge->addKey($i);
        }
        foreach ($opts['fk'] ?? [] as $col => [$ref, $onDelete]) {
            $this->forge->addForeignKey($col, $ref, 'id', 'RESTRICT', $onDelete);
        }
        $this->forge->createTable($table, true, ['ENGINE' => 'InnoDB']);
    }

    public function up()
    {
        $id   = ['type' => 'INT', 'unsigned' => true];
        $idN  = $id + ['null' => true];
        $str  = static fn (int $n, bool $null = false) => ['type' => 'VARCHAR', 'constraint' => $n, 'null' => $null];
        $dt   = ['type' => 'DATETIME', 'null' => true];
        $money = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0];
        $uint = ['type' => 'INT', 'unsigned' => true, 'default' => 0];
        $enum = static fn (array $v, string $d) => ['type' => 'ENUM', 'constraint' => $v, 'default' => $d];
        $ts   = ['created_at' => $dt, 'updated_at' => $dt];
        $soft = $ts + ['deleted_at' => $dt];

        $this->make('roles', ['role_name' => $str(30), 'description' => $str(150, true)], ['unique' => ['role_name']]);

        $this->make('users', [
            'role_id' => $id, 'name' => $str(120), 'email' => $str(150), 'password' => $str(255),
            'phone' => $str(25, true), 'status' => $enum(['active', 'inactive'], 'active'),
            'reset_token' => $str(64, true), 'reset_expires' => $dt,
        ] + $soft, ['unique' => ['email'], 'fk' => ['role_id' => ['roles', 'RESTRICT']]]);

        $this->make('event_categories', ['category_name' => $str(80), 'description' => $str(200, true)] + $soft);

        $this->make('events', [
            'organizer_id' => $id, 'category_id' => $id, 'event_name' => $str(150), 'slug' => $str(170),
            'description' => ['type' => 'TEXT', 'null' => true], 'poster' => $str(200, true),
            'event_date' => ['type' => 'DATE'], 'start_time' => ['type' => 'TIME'], 'end_time' => ['type' => 'TIME', 'null' => true],
            'venue' => $str(150), 'address' => $str(255, true), 'city' => $str(60, true),
            'status' => $enum(['draft', 'pending', 'published', 'archived'], 'draft'),
        ] + $soft, [
            'unique' => ['slug'], 'index' => [['status', 'event_date']],
            'fk' => ['organizer_id' => ['users', 'RESTRICT'], 'category_id' => ['event_categories', 'RESTRICT']],
        ]);

        $this->make('ticket_categories', [
            'event_id' => $id, 'ticket_name' => $str(80), 'price' => $money, 'quota' => $uint,
            'reserved_qty' => $uint, 'sold_qty' => $uint, 'max_per_order' => ['type' => 'INT', 'unsigned' => true, 'default' => 5],
            'sale_start' => $dt, 'sale_end' => $dt, 'status' => $enum(['active', 'inactive'], 'active'),
        ] + $soft, ['fk' => ['event_id' => ['events', 'RESTRICT']]]);

        $this->make('bookings', [
            'booking_code' => $str(24), 'user_id' => $id, 'event_id' => $id,
            'buyer_name' => $str(120), 'buyer_email' => $str(150), 'buyer_phone' => $str(25, true),
            'booking_date' => ['type' => 'DATETIME'], 'subtotal' => $money, 'admin_fee' => $money,
            'discount' => $money, 'total_amount' => $money,
            'status' => $enum(['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'], 'Pending'),
            'expired_at' => $dt,
        ] + $ts, [
            'unique' => ['booking_code'], 'index' => [['status', 'expired_at']],
            'fk' => ['user_id' => ['users', 'RESTRICT'], 'event_id' => ['events', 'RESTRICT']],
        ]);

        $this->make('booking_items', [
            'booking_id' => $id, 'ticket_category_id' => $id, 'quantity' => $uint,
            'unit_price' => $money, 'subtotal' => $money, 'attendees' => ['type' => 'TEXT', 'null' => true],
        ], ['fk' => ['booking_id' => ['bookings', 'CASCADE'], 'ticket_category_id' => ['ticket_categories', 'RESTRICT']]]);

        $this->make('payments', [
            'booking_id' => $id, 'payment_reference' => $str(40), 'payment_method' => $str(30),
            'payment_code' => $str(60, true), 'amount' => $money,
            'payment_status' => $enum(['Pending', 'Paid', 'Failed', 'Expired', 'Refunded'], 'Pending'),
            'paid_at' => $dt, 'created_at' => $dt,
        ], ['unique' => ['payment_reference'], 'fk' => ['booking_id' => ['bookings', 'CASCADE']]]);

        $this->make('e_tickets', [
            'booking_item_id' => $id, 'ticket_code' => $str(24), 'attendee_name' => $str(120),
            'attendee_email' => $str(150, true), 'qr_token' => $str(64),
            'status' => $enum(['Valid', 'Used', 'Cancelled'], 'Valid'), 'issued_at' => ['type' => 'DATETIME'],
        ], ['unique' => ['ticket_code', 'qr_token'], 'fk' => ['booking_item_id' => ['booking_items', 'RESTRICT']]]);

        $this->make('check_ins', [
            'e_ticket_id' => $id, 'officer_id' => $id, 'checkin_time' => ['type' => 'DATETIME'], 'status' => $str(30),
        ], ['fk' => ['e_ticket_id' => ['e_tickets', 'RESTRICT'], 'officer_id' => ['users', 'RESTRICT']]]);

        $this->make('payment_logs', [
            'payment_id' => $idN, 'gateway_event_id' => $str(80), 'payload' => ['type' => 'TEXT', 'null' => true],
            'signature_valid' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'result' => $str(40, true), 'processed_at' => $dt,
        ], ['unique' => ['gateway_event_id'], 'fk' => ['payment_id' => ['payments', 'SET NULL']]]);

        $this->make('activity_logs', [
            'user_id' => $idN, 'activity' => $str(60), 'description' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => $str(45, true), 'created_at' => $dt,
        ], ['index' => ['created_at'], 'fk' => ['user_id' => ['users', 'SET NULL']]]);

        $this->make('event_officers', ['event_id' => $id, 'officer_id' => $id, 'assigned_at' => $dt], [
            'unique' => [['event_id', 'officer_id']],
            'fk' => ['event_id' => ['events', 'CASCADE'], 'officer_id' => ['users', 'CASCADE']],
        ]);

        $this->forge->addField(['key' => $str(50), 'value' => $str(255, true)]);
        $this->forge->addKey('key', true);
        $this->forge->createTable('settings', true);
    }

    public function down()
    {
        foreach (['settings', 'event_officers', 'activity_logs', 'payment_logs', 'check_ins', 'e_tickets', 'payments',
            'booking_items', 'bookings', 'ticket_categories', 'events', 'event_categories', 'users', 'roles'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
