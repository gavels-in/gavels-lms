@extends('student.layouts.app')

@section('title', $lesson->title . ' - Locked')

@section('sidebar_dynamic')
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <div>
                <h2>{{ $lesson->title }}</h2>
                <div class="card-sub">{{ $lesson->course->title }}</div>
            </div>
        </div>
        <h2>Enroll to access</h2>
        <p>This lesson requires enrollment in the course.</p>
    </section>
@endsection
