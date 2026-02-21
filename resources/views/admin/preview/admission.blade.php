@extends('student.layouts.app')

@section('title', 'Admission Form Preview')
@section('topbar_title', 'Admission Form Preview')
@section('topbar_subtitle', 'Student UI simulation (preview only)')

@section('content')
    <x-forms.admission-modal-shell aria-label="Admission Form Preview">
        <x-forms.admission-form :preview="true" />
    </x-forms.admission-modal-shell>
@endsection
