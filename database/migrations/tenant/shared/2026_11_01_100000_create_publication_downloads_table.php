<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('tenant')->create('publication_downloads', function (Blueprint $table) {
            $table->id();

            // Null on delete: the download log outlives a removed publication,
            // it just no longer says which one.
            $table->foreignId('publication_id')->nullable()->constrained('publications')->nullOnDelete();

            $table->string('name');
            $table->string('email');
            $table->text('description')->nullable();

            $table->string('ip')->nullable();
            // Null when the link email failed to send.
            $table->timestamp('emailed_at')->nullable();

            $table->timestamps();

            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('publication_downloads');
    }
};
