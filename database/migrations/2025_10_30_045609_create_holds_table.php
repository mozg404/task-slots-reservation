<?php

use App\Enum\HoldStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slot_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30)->default('held');
            $table->string('idempotency_key', 36)->unique();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['slot_id', 'status', 'expires_at']);
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE holds ADD CONSTRAINT status_enum_variants CHECK (status IN ("held", "confirmed", "cancelled"))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('holds');
    }
};
