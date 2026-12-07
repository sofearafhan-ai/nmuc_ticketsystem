<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inspection_sessions')) {
            Schema::create('inspection_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('doc_id', 100);
                $table->string('revision', 50);
                $table->date('doc_date');
                $table->date('inspection_date');
                $table->time('inspection_time');
                $table->time('end_time')->nullable();
                $table->string('type', 50); // WINDOWS, IMAC, SERVER ROOM
                $table->string('location', 150);
                $table->unsignedBigInteger('inspected_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('inspection_session_items')) {
            Schema::create('inspection_session_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id');
                $table->unsignedBigInteger('item_id')->nullable();
                $table->string('item_name');
                $table->string('serial_number')->nullable();
                $table->boolean('lan_connectivity')->default(false);
                $table->boolean('keyboard')->default(false);
                $table->boolean('mouse')->default(false);
                $table->boolean('cable')->default(false);
                $table->string('condition')->nullable();
                $table->string('remarks', 50)->default('INCOMPLETED');
                $table->timestamps();

                $table->foreign('session_id')
                      ->references('id')
                      ->on('inspection_sessions')
                      ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_session_items');
        Schema::dropIfExists('inspection_sessions');
    }
};