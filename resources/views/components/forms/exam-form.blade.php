@props([
    'preview' => false,
    'examForm' => null,
    'examSubmission' => null,
    'studentName' => null,
    'showPreviewBanner' => false,
])

@php
    $isPreview = (bool) $preview;
    $resolvedExamForm = $examForm;

    if (!$resolvedExamForm) {
        $resolvedExamForm = \App\Models\ExamForm::query()
            ->orderByDesc('id')
            ->first();
    }

    if (!$resolvedExamForm) {
        $resolvedExamForm = new \App\Models\ExamForm([
            'open_mode_fee' => 500,
            'center_mode_fee' => 700,
            'is_enabled' => true,
        ]);
    }

    $resolvedStudentName = $studentName;
    if (is_null($resolvedStudentName) || $resolvedStudentName === '') {
        $resolvedStudentName = $isPreview ? 'Preview Student' : (string) ($examSubmission->student_name ?? auth()->user()->name ?? '');
    }
@endphp

@once
    <style>
        @include('components.forms.main-exam-form-styles')
    </style>
@endonce

<div class="table-card exam-form-page">
    <h3 class="exam-form-title">Main University Exam Form</h3>
    <div class="exam-form-subtitle">Fill the details and pay the exam fee.</div>

    @if(!$isPreview && $errors->any())
        <div class="fee-alert-banner fee-alert-overdue exam-error-banner">
            Please fix the errors and submit again.
        </div>
    @endif

    <x-forms.main-exam-form
        :preview="$isPreview"
        :exam-form="$resolvedExamForm"
        :exam-submission="$examSubmission"
        :student-name="$resolvedStudentName"
        :show-preview-banner="$showPreviewBanner"
    />
</div>
