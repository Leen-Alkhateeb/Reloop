<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_order_reads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->timestamps();
            $table->unique(['admin_id', 'order_id']);
        });

        $this->preserveExistingReadStates();
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_order_reads');
    }

    private function preserveExistingReadStates(): void
    {
        DB::table('notifications')
            ->join('users', 'users.id', '=', 'notifications.notifiable_id')
            ->where('users.role', 'admin')
            ->where('notifications.type', 'marketplace_order')
            ->whereNotNull('notifications.read_at')
            ->select([
                'notifications.id',
                'notifications.notifiable_id',
                'notifications.data',
                'notifications.read_at',
                'notifications.created_at',
                'notifications.updated_at',
            ])
            ->orderBy('notifications.id')
            ->chunkById(500, function ($notifications): void {
                $rows = [];
                foreach ($notifications as $notification) {
                    $data = is_array($notification->data)
                        ? $notification->data
                        : json_decode($notification->data, true, 512, JSON_THROW_ON_ERROR);
                    $orderId = $data['order_id'] ?? null;
                    if (! is_numeric($orderId)) {
                        continue;
                    }

                    $rows[] = [
                        'admin_id' => $notification->notifiable_id,
                        'order_id' => (int) $orderId,
                        'read_at' => $notification->read_at,
                        'created_at' => $notification->created_at,
                        'updated_at' => $notification->updated_at,
                    ];
                }

                if ($rows === []) {
                    return;
                }

                $existingOrderIds = DB::table('orders')
                    ->whereIn('id', array_column($rows, 'order_id'))
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
                $rows = array_values(array_filter(
                    $rows,
                    fn (array $row): bool => in_array($row['order_id'], $existingOrderIds, true)
                ));

                if ($rows !== []) {
                    DB::table('admin_order_reads')->upsert(
                        $rows,
                        ['admin_id', 'order_id'],
                        ['read_at', 'updated_at']
                    );
                }
            }, 'notifications.id', 'id');
    }
};
