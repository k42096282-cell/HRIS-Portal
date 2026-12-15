<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_knowledge_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('title');
            $table->string('category')->default('general_policy'); // attendance, leaves, advances, custodies, disciplinary, labor_law, general_policy
            $table->string('source_reference')->nullable(); // e.g. "Policy #2026/04 Article 12", "HR Circular 8"
            $table->longText('content');
            $table->json('keywords_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('question');
            $table->longText('answer');
            $table->json('citations_json')->nullable();
            $table->string('feedback')->nullable(); // helpful, unhelpful
            $table->boolean('escalated_to_ticket')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_knowledge_documents');
    }
};
