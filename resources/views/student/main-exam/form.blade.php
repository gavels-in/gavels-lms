@extends('student.layouts.app')

@section('title', 'Main Exam Form')

@section('content')
    <x-forms.exam-form
        :preview="false"
        :exam-form="$examForm"
        :exam-submission="$examSubmission ?? null"
        :show-preview-banner="false"
    />
@endsection
