@extends('layouts.guest-exam')

@section('title', __('Exam not available'))

@section('content')
    @if ($exam?->isScheduled())
        {{-- Published for a later time: the link works, the exam isn't open yet. --}}
        <h1 class="text-xl font-bold">{{ $exam->scheduledStartMessage() }}</h1>
        <p class="text-gray-500 mt-2">{{ __('Open this link again at that time to start the exam.') }}</p>
    @else
        <h1 class="text-xl font-bold">{{ __('This exam link is no longer active.') }}</h1>
        <p class="text-gray-500 mt-2">{{ __('It may have expired or been deactivated by the teacher.') }}</p>
    @endif

    {{-- The link no longer starts attempts, but results stay reachable —
         a School's exam by class and roll, any other by a guest's name.
         Before a scheduled start there are no results to look up. --}}
    @if (($exam ?? null) && ! $exam->isScheduled())
        @if ($exam->isSchoolExam())
            @if ($schoolClasses)
                @include('guest-exam.partials.school-result-lookup', ['exam' => $exam, 'classes' => $schoolClasses])
            @endif
        @else
            @include('guest-exam.partials.result-lookup', ['exam' => $exam])
        @endif
    @endif
@endsection
