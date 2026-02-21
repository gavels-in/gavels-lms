<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseLessonProgress;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;

class CourseProgressController extends Controller
{
    public function index(Request $request, Course $course)
    {
        $courseId = $request->query('course_id');
        $courseId = is_numeric($courseId) ? (int) $courseId : null;

        $activeCourse = $courseId ? Course::find($courseId) : null;
        $activeCourseTitle = $activeCourse ? $activeCourse->title : 'All Courses';

        $lessonIds = [];
        $totalLessons = 0;
        if ($activeCourse) {
            $lessonIds = CourseLesson::where('course_id', $activeCourse->id)
                ->visibleForStudent()
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->toArray();
            $totalLessons = count($lessonIds);
        }

        $studentId = $request->query('student_id');
        $studentId = is_numeric($studentId) ? (int) $studentId : null;
        $q = trim((string) $request->query('q', ''));

        $studentQuery = User::where('role', 'student')
            ->select(['id', 'name', 'email'])
            ->orderBy('name');

        if ($activeCourse) {
            $studentQuery->whereHas('enrollments', function ($eq) use ($activeCourse) {
                $eq->where('course_id', $activeCourse->id)
                    ->where('status', 'enrolled');
            });
        }

        if ($studentId) {
            $studentQuery->where('id', $studentId);
        }

        if ($q !== '') {
            $studentQuery->where(function ($uq) use ($q) {
                $uq->where('name', 'like', '%' . $q . '%')
                    ->orWhere('email', 'like', '%' . $q . '%');
            });
        }

        $filteredStudents = $studentQuery->get();

        $studentsListQuery = User::where('role', 'student')
            ->select(['id', 'name', 'email'])
            ->orderBy('name');

        if ($activeCourse) {
            $studentsListQuery->whereHas('enrollments', function ($eq) use ($activeCourse) {
                $eq->where('course_id', $activeCourse->id)
                    ->where('status', 'enrolled');
            });
        }

        $students = $studentsListQuery->get();

        $userIds = $filteredStudents->pluck('id')->map(fn ($v) => (int) $v)->toArray();

        $completedByUser = [];
        if ($activeCourse && !empty($lessonIds) && !empty($userIds)) {
            $rows = CourseLessonProgress::where('course_id', $activeCourse->id)
                ->whereIn('user_id', $userIds)
                ->whereIn('course_lesson_id', $lessonIds)
                ->whereNotNull('completed_at')
                ->selectRaw('user_id, COUNT(*) as c')
                ->groupBy('user_id')
                ->get();

            foreach ($rows as $r) {
                $completedByUser[(int) $r->user_id] = (int) $r->c;
            }
        }

        $progressRows = $filteredStudents->map(function ($student) use ($completedByUser, $totalLessons) {
            $completed = $completedByUser[(int) $student->id] ?? 0;
            $percent = $totalLessons > 0 ? (int) round(($completed / $totalLessons) * 100) : 0;
            return (object) [
                'user' => $student,
                'completed' => $completed,
                'total' => $totalLessons,
                'percent' => $percent,
            ];
        });

        return view('admin.courses.progress.index', [
            'course' => $course,
            'activeCourse' => $activeCourse,
            'activeCourseTitle' => $activeCourseTitle,
            'courseId' => $courseId,
            'courses' => Course::select(['id', 'title'])->orderBy('title')->get(),
            'rows' => $progressRows,
            'students' => $students,
            'studentId' => $studentId,
            'q' => $q,
        ]);
    }
}
