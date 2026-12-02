<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use App\Models\Student;
use App\Services\AssessmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssessmentAttemptController extends Controller
{
    public function __construct(private readonly AssessmentService $assessments) {}

    public function index()
    {
        $student = $this->portalStudent();

        if (! $student) {
            return redirect()->route('portal.index')->with('error', 'Please verify your student portal identity first.');
        }

        $available = $this->assessments->availableExamsFor($student);
        $attempts = ExamAttempt::withoutGlobalScope('branch')
            ->with(['exam' => fn ($q) => $q->withoutGlobalScope('branch')])
            ->where('student_id', $student->id)
            ->where('institute_id', $student->institute_id)
            ->latest('id')
            ->get();

        return view('portal.exams.index', compact('student', 'available', 'attempts'));
    }

    public function instructions(string $exam)
    {
        $student = $this->portalStudent();

        if (! $student) {
            return redirect()->route('portal.index')->with('error', 'Please verify your student portal identity first.');
        }

        $exam = $this->accessibleExam((int) $exam, $student);
        $attempts = ExamAttempt::withoutGlobalScope('branch')
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->count();

        return view('portal.exams.instructions', compact('student', 'exam', 'attempts'));
    }

    public function start(string $exam)
    {
        $student = $this->portalStudent();

        if (! $student) {
            return redirect()->route('portal.index')->with('error', 'Please verify your student portal identity first.');
        }

        $exam = $this->accessibleExam((int) $exam, $student);
        $attempt = $this->assessments->startAttempt($exam, $student);

        return redirect()->route('portal.exams.take', $attempt);
    }

    public function take(string $attempt)
    {
        $student = $this->portalStudent();

        if (! $student) {
            return redirect()->route('portal.index')->with('error', 'Please verify your student portal identity first.');
        }

        $attempt = $this->ownedAttempt((int) $attempt, $student)->load([
            'exam' => fn ($q) => $q->withoutGlobalScope('branch'),
            'student' => fn ($q) => $q->withoutGlobalScope('branch'),
        ]);

        if (! $attempt->isInProgress()) {
            return redirect()->route('portal.exams.result', $attempt);
        }

        return view('portal.exams.take', [
            'student' => $student,
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'questions' => $this->assessments->questionPayload($attempt),
            'remaining' => $attempt->remainingSeconds(),
        ]);
    }

    public function saveAnswer(Request $request, string $attempt, string $question): JsonResponse
    {
        $student = $this->portalStudent();
        abort_unless($student, 403);

        $attempt = $this->ownedAttempt((int) $attempt, $student);
        $question = ExamQuestion::findOrFail((int) $question);
        $validated = $request->validate([
            'selected_options' => ['nullable'], // array for MCQ/fill/matching
            'selected_options.*' => ['nullable'],
            'answer_text' => ['nullable', 'string', 'max:20000'],
            'marked_for_review' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        abort_unless(in_array($question->id, (array) $attempt->question_ids, true), 404);
        abort_if($question->isAutoGradable() && $request->hasFile('file'), 422, 'File uploads are not allowed for auto-graded questions.');

        $answer = $this->assessments->saveAnswer(
            $attempt,
            $question,
            $validated,
            $request->file('file')
        );

        return response()->json([
            'ok' => true,
            'answer_id' => $answer->id,
            'saved_at' => now()->format('H:i:s'),
            'marked' => (bool) $answer->marked_for_review,
        ]);
    }

    public function submit(string $attempt)
    {
        $student = $this->portalStudent();

        if (! $student) {
            return redirect()->route('portal.index')->with('error', 'Please verify your student portal identity first.');
        }

        $attempt = $this->ownedAttempt((int) $attempt, $student);
        $this->assessments->submitAttempt($attempt);

        return redirect()->route('portal.exams.result', $attempt)->with('success', 'Your exam has been submitted.');
    }

    public function result(string $attempt)
    {
        $student = $this->portalStudent();

        if (! $student) {
            return redirect()->route('portal.index')->with('error', 'Please verify your student portal identity first.');
        }

        $attempt = $this->ownedAttempt((int) $attempt, $student)->load([
            'exam' => fn ($q) => $q->withoutGlobalScope('branch'),
            'answers.question',
        ]);

        $result = ExamResult::withoutGlobalScope('branch')
            ->where('exam_attempt_id', $attempt->id)
            ->first();
        $attempt->setRelation('result', $result);
        abort_unless(
            $result && ! $attempt->hasPendingManualEvaluation() && $result->isPublishedForStudent(),
            403,
            'Your result has not been published yet.'
        );

        return view('portal.exams.result', [
            'student' => $student,
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'result' => $result,
            'answers' => $attempt->answers->sortBy('question_order')->values(),
        ]);
    }

    public function answerFile(string $answer)
    {
        $student = $this->portalStudent();
        abort_unless($student, 403);

        $answer = ExamAnswer::findOrFail((int) $answer);
        $attempt = ExamAttempt::withoutGlobalScope('branch')->findOrFail($answer->exam_attempt_id);
        abort_unless($attempt->student_id === $student->id, 403);

        abort_unless($answer->file_path && Storage::disk('local')->exists($answer->file_path), 404, 'File not found.');

        return Storage::disk('local')->response(
            $answer->file_path,
            $answer->file_name ?: basename($answer->file_path)
        );
    }

    private function portalStudent(): ?Student
    {
        $id = session('portal_student_id');

        if (! $id) {
            return null;
        }

        return Student::withoutGlobalScope('branch')
            ->where('institute_id', session('portal_institute_id'))
            ->find($id);
    }

    private function accessibleExam(int $examId, Student $student): Exam
    {
        $exam = Exam::withoutGlobalScope('branch')->findOrFail($examId);
        $exam->syncLifecycleStatus();

        abort_unless($exam->institute_id === $student->institute_id, 403);
        abort_unless($exam->batch_id === $student->batch_id, 403, 'This exam is not assigned to your batch.');
        abort_unless($exam->isOpenForSubmissions(), 403, 'This exam is not open for submissions right now.');

        return $exam;
    }

    private function ownedAttempt(int $attemptId, Student $student): ExamAttempt
    {
        $attempt = ExamAttempt::withoutGlobalScope('branch')->findOrFail($attemptId);

        abort_unless($attempt->student_id === $student->id, 403);
        abort_unless($attempt->institute_id === $student->institute_id, 403);

        return $attempt;
    }
}
