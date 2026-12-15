<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for the comprehensive re-engineering modules.
     */
    public function up(): void
    {
        // 1. Employee Documents Repository (بطاقة الموظف + إدارة ملفات الموظفين)
        if (!Schema::hasTable('employee_documents')) {
            Schema::create('employee_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->string('document_type')->default('identification'); // identification, contract, degree, medical, certificate, memo, other
                $table->string('file_name');
                $table->string('file_path');
                $table->string('file_size')->nullable();
                $table->string('file_mime')->nullable();
                $table->date('expiry_date')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'document_type']);
            });
        }

        // 2. Employee Medical Profiles (الحالة الطبية وزمرة الدم)
        if (!Schema::hasTable('employee_medical_records')) {
            Schema::create('employee_medical_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('blood_group', 10)->nullable(); // A+, A-, B+, B-, AB+, AB-, O+, O-
                $table->text('chronic_diseases')->nullable();
                $table->text('allergies')->nullable();
                $table->text('regular_medications')->nullable();
                $table->string('emergency_contact_name')->nullable();
                $table->string('emergency_contact_phone')->nullable();
                $table->string('emergency_contact_relation')->nullable();
                $table->text('medical_notes')->nullable();
                $table->foreignId('last_updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 3. Employee Relations Memos (المذكرات الإدارية ولفت النظر)
        if (!Schema::hasTable('employee_memos')) {
            Schema::create('employee_memos', function (Blueprint $table) {
                $table->id();
                $table->string('reference_no')->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
                $table->string('memo_type'); // attention_notice (لفت نظر), warning (إنذار إداري), appreciation (شكر وتقدير), directive (توجيه إداري), inquiry (استفسار)
                $table->string('subject');
                $table->longText('content');
                $table->date('issue_date');
                $table->string('severity')->default('normal'); // info, low, medium, high, critical
                $table->string('file_url')->nullable();
                $table->string('file_name')->nullable();
                $table->boolean('requires_acknowledgment')->default(true);
                $table->timestamp('acknowledged_at')->nullable();
                $table->text('employee_response')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'memo_type']);
            });
        }

        // 4. Performance Evaluation Templates (قوالب تقييم الأداء)
        if (!Schema::hasTable('performance_templates')) {
            Schema::create('performance_templates', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('cycle_type')->default('annual'); // annual, semi_annual, quarterly, probation
                $table->json('criteria_json'); // array of [{id, title, description, weight, max_score: 5, category}]
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 5. Performance Evaluations (سجلات ودورات تقييم الأداء 360)
        if (!Schema::hasTable('performance_evaluations')) {
            Schema::create('performance_evaluations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('template_id')->nullable()->constrained('performance_templates')->nullOnDelete();
                $table->foreignId('direct_manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('cycle_name'); // e.g. "Q4 2026", "Annual 2026"
                $table->enum('status', [
                    'draft',
                    'self_review',          // بانتظار تقييم الموظف الذاتي
                    'manager_review',       // بانتظار مراجعة المدير المباشر ومناقشته
                    'hr_calibration',       // بانتظار مراجعة واعتماد الموارد البشرية
                    'completed',            // مكتمل ومعتمد
                    'rejected'
                ])->default('self_review');

                // التقييم الذاتي
                $table->json('self_scores_json')->nullable(); // scores from 1-5 per criteria
                $table->text('self_comments')->nullable();
                $table->timestamp('self_submitted_at')->nullable();

                // تقييم المدير المباشر بعد المناقشة
                $table->json('manager_scores_json')->nullable();
                $table->text('manager_notes')->nullable();
                $table->timestamp('manager_submitted_at')->nullable();

                // السكور السلوكي المقترح من الخوارزمية الذكية الداخلية
                $table->decimal('algorithm_score', 4, 2)->nullable(); // out of 5.0
                $table->json('algorithm_breakdown_json')->nullable(); // attendance, leaves, tickets, kudos data

                // السكور النهائي بعد اعتماد الـ HR
                $table->decimal('final_score', 4, 2)->nullable(); // out of 5.0
                $table->string('final_grade')->nullable(); // Excellent, Exceeds, Meets, Needs Improvement, Unsatisfactory
                $table->text('hr_final_notes')->nullable();
                $table->foreignId('hr_calibrated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('completed_at')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['user_id', 'status']);
            });
        }

        // 6. Update financial_advances table to support Loans (3x salary, max 6 months) and workflow stages
        Schema::table('financial_advances', function (Blueprint $table) {
            if (!Schema::hasColumn('financial_advances', 'request_type')) {
                $table->string('request_type')->default('advance')->after('user_id'); // advance, loan
            }
            if (!Schema::hasColumn('financial_advances', 'installments_count')) {
                $table->unsignedInteger('installments_count')->default(1)->after('amount'); // 1 to 6
            }
            if (!Schema::hasColumn('financial_advances', 'cfo_approved_at')) {
                $table->timestamp('cfo_approved_at')->nullable()->after('status');
                $table->foreignId('cfo_approved_by')->nullable()->after('cfo_approved_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('financial_advances', 'ceo_approved_at')) {
                $table->timestamp('ceo_approved_at')->nullable()->after('cfo_approved_by');
                $table->foreignId('ceo_approved_by')->nullable()->after('ceo_approved_at')->constrained('users')->nullOnDelete();
            }
        });

        // 7. Update leaves table to ensure explicit approval hierarchy tracking
        Schema::table('leaves', function (Blueprint $table) {
            if (!Schema::hasColumn('leaves', 'direct_manager_approved_at')) {
                $table->timestamp('direct_manager_approved_at')->nullable()->after('status');
                $table->foreignId('direct_manager_approved_by')->nullable()->after('direct_manager_approved_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('leaves', 'hr_approved_at')) {
                $table->timestamp('hr_approved_at')->nullable()->after('direct_manager_approved_by');
                $table->foreignId('hr_approved_by')->nullable()->after('hr_approved_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('leaves', 'reflected_in_attendance')) {
                $table->boolean('reflected_in_attendance')->default(false)->after('hr_approved_at');
            }
        });

        // 8. Update announcements table for rich text, media and shareable tokens
        Schema::table('announcements', function (Blueprint $table) {
            if (!Schema::hasColumn('announcements', 'share_token')) {
                $table->string('share_token', 64)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('announcements', 'attachments_json')) {
                $table->json('attachments_json')->nullable()->after('pdf_file_url');
            }
        });

        // 9. Update kudos table for multi-tagging receivers
        Schema::table('kudos', function (Blueprint $table) {
            if (!Schema::hasColumn('kudos', 'receivers_json')) {
                $table->json('receivers_json')->nullable()->after('receiver_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_evaluations');
        Schema::dropIfExists('performance_templates');
        Schema::dropIfExists('employee_memos');
        Schema::dropIfExists('employee_medical_records');
        Schema::dropIfExists('employee_documents');
    }
};
