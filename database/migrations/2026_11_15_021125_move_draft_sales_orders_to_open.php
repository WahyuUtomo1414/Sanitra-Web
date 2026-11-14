<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $statuses = DB::table('ms_status')
            ->where('type', 'order')
            ->whereIn('code', ['draft', 'open'])
            ->pluck('id', 'code');

        if (! isset($statuses['draft']) || ! DB::table('trans_sales_order_hd')->where('status_id', $statuses['draft'])->exists()) {
            return;
        }

        if (! isset($statuses['open'])) {
            throw new RuntimeException('Status order.open diperlukan untuk memindahkan Sales Order lama.');
        }

        DB::table('trans_sales_order_hd')
            ->where('status_id', $statuses['draft'])
            ->update(['status_id' => $statuses['open']]);
    }

    public function down(): void {}
};
