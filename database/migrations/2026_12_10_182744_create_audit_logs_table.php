<?php

use App\Models\AuditLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::connection($this->getConnection())->getDriverName();

        if ($driver === 'pgsql') {
            DB::connection($this->getConnection())->statement(
                sprintf('CREATE SCHEMA IF NOT EXISTS "%s"', AuditLog::SCHEMA),
            );
        }

        $tableName = AuditLog::qualifiedTableName($driver);

        Schema::connection($this->getConnection())->create($tableName, function (Blueprint $table) use ($driver): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('impersonator_id')->nullable()->index();
            $table->string('action', 50)->index();
            $table->string('auditable_type')->nullable();
            $table->string('auditable_id')->nullable();
            $table->string('description')->nullable();

            if ($driver === 'pgsql') {
                $table->jsonb('old_values')->nullable();
                $table->jsonb('new_values')->nullable();
                $table->jsonb('metadata')->nullable();
            } else {
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->json('metadata')->nullable();
            }

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();
            $table->string('method', 10)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id'], 'audit_logs_auditable_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection($this->getConnection())->getDriverName();
        $tableName = AuditLog::qualifiedTableName($driver);

        Schema::connection($this->getConnection())->dropIfExists($tableName);
    }
};
