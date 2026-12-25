<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_changes', function (Blueprint $table): void {
            $table->id();
            // The history outlives the token and the person who created it.
            $table->foreignId('mcp_token_id')->nullable()->constrained()->nullOnDelete();
            $table->string('token_name');
            $table->string('action', 20);
            $table->string('content_type', 50);
            $table->string('content_id', 100);
            $table->string('content_label');
            $table->json('changes');
            $table->timestamp('reverted_at')->nullable();
            $table->string('reverted_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_changes');
    }
};
