<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class TrainingCourse extends Model {
    use SoftDeletes;
    protected $guarded = [];
    public function userCourseEnrollments() { return $this->hasMany(UserCourseEnrollment::class, "course_id"); }
}