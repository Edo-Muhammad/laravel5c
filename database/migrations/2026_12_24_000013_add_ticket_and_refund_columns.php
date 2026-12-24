<?php

use App\Models\Booking;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('code', 8)->nullable()->unique()->after('id');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('rescheduled_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('refund_amount', 12, 2)->default(0)->after('amount');
        });

        // Data lama: beri kode tiket, dan anggap refund lama penuh.
        foreach (DB::table('bookings')->whereNull('code')->pluck('id') as $id) {
            DB::table('bookings')->where('id', $id)->update(['code' => Booking::newCode()]);
        }
        DB::table('payments')->where('status', 'refunded')->update(['refund_amount' => DB::raw('amount')]);
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('refund_amount'));
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'checked_in_at', 'rescheduled_at', 'cancelled_at', 'cancel_reason']);
        });
    }
};
