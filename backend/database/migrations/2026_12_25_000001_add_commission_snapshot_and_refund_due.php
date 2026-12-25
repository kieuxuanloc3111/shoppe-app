<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Migration MỚI (chỉ thêm cột) → `php artisan migrate`, không cần fresh.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // % hoa hồng chốt lúc đặt hàng. Trước đây phí tính theo danh mục HIỆN TẠI của sản phẩm lúc
            // giao/thanh toán → seller xóa sản phẩm (hoặc đổi sang danh mục rẻ hơn) trước khi giao là
            // hoa hồng về 0. null = đơn cũ trước khi có cột này → FeeCalculator tra theo danh mục như cũ.
            $table->decimal('commission_rate', 5, 2)->nullable()->after('line_total');
        });

        Schema::table('payments', function (Blueprint $table) {
            // Tiền khách đã trả qua VNPay nhưng sàn phải trả lại (đơn bị hủy, trả 2 lần, trả thừa).
            // Hoàn qua VNPay vẫn làm tay → admin lọc theo cờ này.
            $table->boolean('refund_due')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('commission_rate'));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('refund_due'));
    }
};
