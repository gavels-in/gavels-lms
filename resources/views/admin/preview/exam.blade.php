@extends('student.layouts.app')

@section('title', 'Exam Form Preview')
@section('topbar_title', 'Exam Form Preview')
@section('topbar_subtitle', 'Student UI simulation (preview only)')

@section('sidebar_dynamic')
@endsection

@section('content')
    <x-forms.exam-form :preview="true" />
@endsection
