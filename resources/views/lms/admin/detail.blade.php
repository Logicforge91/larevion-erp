@extends('layouts.edunexa')

@section('title', $title.' · Learning management')

@section('content')
    <main class="operations-page">
        <div class="operations-breadcrumbs">
            <a href="{{ route('school-admin.lms.index') }}">Learning management</a><span>/</span>
            <a href="{{ route('school-admin.lms.screen', ['screen' => $type === 'question-bank' ? 'question-bank' : ($type === 'quiz' ? 'quizzes' : 'courses')]) }}">{{ $type === 'question-bank' ? 'Question bank' : ucfirst($type).'s' }}</a><span>/</span>
            <strong>{{ $title }}</strong>
        </div>

        @if (session('status'))
            <div class="dashboard-config-status" role="status">{{ session('status') }}</div>
        @endif

        @if ($type === 'course')
            <section class="module-card">
                <div class="module-card__heading">
                    <div><span class="eyebrow">Course detail</span><h1>{{ $course->title }}</h1><p>{{ $course->code ?: 'No course code' }} · {{ ucfirst($course->status) }}</p></div>
                    <a class="ui-button ui-button--outline" href="{{ route('school-admin.lms.screen', ['screen' => 'lessons', 'course_id' => $course->id]) }}">Manage lessons</a>
                </div>
                @if ($course->description)<p>{{ $course->description }}</p>@endif
                <div class="operations-stat-grid">
                    <div><span>Modules</span><strong>{{ $course->modules->count() }}</strong></div>
                    <div><span>Lessons</span><strong>{{ $lessons->count() }}</strong></div>
                    <div><span>Enrolled students</span><strong>{{ $course->enrollments->count() }}</strong></div>
                </div>
            </section>

            <section class="module-card">
                <div class="module-card__heading"><div><h2>Enrolment</h2><p>Assign this published course to a student.</p></div></div>
                @if ($canEnroll && $course->status === 'published')
                    <form class="operations-inline-form" method="POST" action="{{ route('school-admin.lms.courses.enroll', ['course' => $course->id]) }}">
                        @csrf
                        <select name="student_id" required aria-label="Student to enroll"><option value="">Select a student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->full_name ?: trim($student->first_name.' '.$student->last_name) }}</option>@endforeach</select>
                        <button class="ui-button ui-button--primary" type="submit">Enroll student</button>
                    </form>
                @else
                    <p class="muted-text">Enrolment becomes available after the course is published.</p>
                @endif
                <div class="operations-table-wrap"><table class="data-table"><thead><tr><th>Student</th><th>Admission no.</th><th>Status</th><th>Enrolled</th></tr></thead><tbody>@forelse ($course->enrollments as $enrollment)<tr><td>{{ $enrollment->student?->full_name ?: trim($enrollment->student?->first_name.' '.$enrollment->student?->last_name) }}</td><td>{{ $enrollment->student?->admission_number ?: '—' }}</td><td><x-ui.badge :status="$enrollment->status">{{ ucfirst($enrollment->status) }}</x-ui.badge></td><td>{{ $enrollment->enrolled_at?->format('d M Y') ?: '—' }}</td></tr>@empty<tr><td colspan="4"><div class="operations-empty"><strong>No students enrolled</strong><span>Use the enrolment form above to assign this course.</span></div></td></tr>@endforelse</tbody></table></div>
            </section>

            <section class="module-card">
                <div class="module-card__heading"><div><h2>Course lessons</h2><p>The same lesson collection returned by the LMS course endpoint.</p></div></div>
                <div class="operations-table-wrap"><table class="data-table"><thead><tr><th>Lesson</th><th>Module</th><th>Type</th><th>Status</th><th>Duration</th></tr></thead><tbody>@forelse ($lessons as $lesson)<tr><td><strong>{{ $lesson->title }}</strong><small>{{ Str::limit($lesson->description ?: $lesson->content, 90) }}</small></td><td>{{ $lesson->module?->title ?: '—' }}</td><td>{{ ucfirst($lesson->lesson_type) }}</td><td><x-ui.badge :status="$lesson->status">{{ ucfirst($lesson->status) }}</x-ui.badge></td><td>{{ $lesson->duration_minutes ? $lesson->duration_minutes.' min' : '—' }}</td></tr>@empty<tr><td colspan="5"><div class="operations-empty"><strong>No lessons yet</strong><span>Add a lesson from the course lessons screen.</span></div></td></tr>@endforelse</tbody></table></div>
            </section>
        @elseif ($type === 'question-bank')
            <section class="module-card">
                <div class="module-card__heading"><div><span class="eyebrow">Question bank</span><h1>{{ $questionBank->name }}</h1><p>{{ $questionBank->code }} · {{ ucfirst($questionBank->status) }}</p></div></div>
                @if ($questionBank->description)<p>{{ $questionBank->description }}</p>@endif
                @if ($canCreate)
                    <form class="operations-form" method="POST" action="{{ route('school-admin.lms.question-banks.questions.store', ['questionBank' => $questionBank->id]) }}">
                        @csrf
                        <div class="operations-field-grid"><label class="operations-field operations-field--wide"><span>Question prompt</span><textarea name="prompt" rows="3" required></textarea></label><label class="operations-field"><span>Question type</span><select name="question_type"><option value="single_choice">Single choice</option><option value="multiple_choice">Multiple choice</option><option value="true_false">True / false</option><option value="short_answer">Short answer</option><option value="essay">Essay</option></select></label><label class="operations-field"><span>Marks</span><input name="marks" type="number" min="0.01" step="0.01" value="1"></label><label class="operations-field"><span>Evaluation</span><select name="evaluation_mode"><option value="automatic">Automatic</option><option value="manual">Manual</option></select></label></div>
                        <button class="ui-button ui-button--primary" type="submit">Add question</button>
                    </form>
                @endif
            </section>
            <section class="module-card"><div class="module-card__heading"><div><h2>Questions</h2><p>{{ $questionBank->questions->count() }} question(s) in this bank.</p></div></div><div class="operations-table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Prompt</th><th>Type</th><th>Marks</th><th>Options</th></tr></thead><tbody>@forelse ($questionBank->questions as $question)<tr><td>{{ $question->sort_order }}</td><td>{{ $question->prompt }}</td><td>{{ ucfirst(str_replace('_', ' ', $question->question_type)) }}</td><td>{{ $question->marks }}</td><td>{{ $question->options->count() }}</td></tr>@empty<tr><td colspan="5"><div class="operations-empty"><strong>No questions</strong><span>Add a question to make this bank available to quizzes.</span></div></td></tr>@endforelse</tbody></table></div></section>
        @else
            <section class="module-card"><div class="module-card__heading"><div><span class="eyebrow">Quiz detail</span><h1>{{ $quiz['title'] }}</h1><p>{{ $quiz['course']['title'] ?? 'Standalone quiz' }} · {{ ucfirst($quiz['status']) }}</p></div></div>@if ($quiz['description'])<p>{{ $quiz['description'] }}</p>@endif<div class="operations-stat-grid"><div><span>Questions</span><strong>{{ count($quiz['questions']) }}</strong></div><div><span>Attempts allowed</span><strong>{{ $quiz['attempts_allowed'] }}</strong></div><div><span>Time limit</span><strong>{{ $quiz['time_limit_minutes'] ? $quiz['time_limit_minutes'].' min' : 'None' }}</strong></div></div></section>
            <section class="module-card"><div class="module-card__heading"><div><h2>Questions</h2><p>Questions exposed by the quiz presentation service.</p></div></div><ol>@foreach ($quiz['questions'] as $question)<li><strong>{{ $question['prompt'] }}</strong> <small>{{ $question['marks'] }} mark(s) · {{ ucfirst(str_replace('_', ' ', $question['question_type'])) }}</small>@if ($question['options'])<ul>@foreach ($question['options'] as $option)<li>{{ $option['option_text'] }}</li>@endforeach</ul>@endif</li>@endforeach</ol></section>
            <section class="module-card"><div class="module-card__heading"><div><h2>Quiz attempts</h2><p>{{ count($attempts) }} attempt(s) returned for this quiz.</p></div></div><div class="operations-table-wrap"><table class="data-table"><thead><tr><th>Student</th><th>Attempt</th><th>Status</th><th>Score</th><th>Evaluation</th></tr></thead><tbody>@forelse ($attempts as $attempt)<tr><td>{{ $students[$attempt['student_id']]?->full_name ?: trim($students[$attempt['student_id']]?->first_name.' '.$students[$attempt['student_id']]?->last_name) ?: 'Student #'.$attempt['student_id'] }}</td><td>#{{ $attempt['attempt_number'] }}</td><td><x-ui.badge :status="$attempt['status']">{{ ucfirst(str_replace('_', ' ', $attempt['status'])) }}</x-ui.badge></td><td>{{ $attempt['percentage'] !== null ? $attempt['percentage'].'%' : 'Pending' }}</td><td>@if ($canEvaluate && in_array($attempt['status'], ['submitted', 'evaluated'], true))<form method="POST" action="{{ route('school-admin.lms.quiz-attempts.evaluate', ['attempt' => $attempt['id']]) }}" class="operations-form"><input type="hidden" name="quiz_id" value="{{ $quiz['id'] }}">@csrf@foreach ($attempt['answers'] as $answer)<div class="operations-inline-fields"><input type="hidden" name="answers[{{ $loop->index }}][question_id]" value="{{ $answer['question_id'] }}"><input name="answers[{{ $loop->index }}][marks_awarded]" type="number" min="0" step="0.01" value="{{ $answer['marks_awarded'] ?? 0 }}" placeholder="Marks" required><input name="answers[{{ $loop->index }}][feedback]" value="{{ $answer['feedback'] ?? '' }}" placeholder="Feedback"></div>@endforeach<button class="operations-row-button" type="submit">Save evaluation</button></form>@else<span>{{ ucfirst(str_replace('_', ' ', $attempt['status'])) }}</span>@endif</td></tr>@empty<tr><td colspan="5"><div class="operations-empty"><strong>No quiz attempts</strong><span>Attempts will appear after learners start the published quiz.</span></div></td></tr>@endforelse</tbody></table></div></section>
        @endif
    </main>
@endsection
