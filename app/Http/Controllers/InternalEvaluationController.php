<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\InternalEvaluation;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InternalEvaluationController extends Controller
{
    public function index()
    {
        $instituteId = Auth::user()->institute_id;
        $projectId = session('current_project_id');

        $evaluations = InternalEvaluation::with(['batch.course', 'trainer', 'student'])
            ->where('institute_id', $instituteId)
            ->whereHas('batch', fn ($q) => $q->where('project_id', $projectId))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $batches = Batch::with('course')
            ->where('institute_id', $instituteId)
            ->where('project_id', $projectId)
            ->get();

        $trainers = User::where('institute_id', $instituteId)
            ->where('role', 'trainer')
            ->where('branch_id', BranchContext::scopeId())
            ->get();

        return view('evaluations.index', compact('evaluations', 'batches', 'trainers'));
    }

    public function create()
    {
        $instituteId = Auth::user()->institute_id;
        $projectId = session('current_project_id');

        $batches = Batch::with('course')
            ->where('institute_id', $instituteId)
            ->where('project_id', $projectId)
            ->get();

        $trainers = User::where('institute_id', $instituteId)
            ->where('role', 'trainer')
            ->where('branch_id', BranchContext::scopeId())
            ->get();

        return view('evaluations.create', compact('batches', 'trainers'));
    }

    public function store(Request $request)
    {
        $instituteId = Auth::user()->institute_id;

        $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'trainer_id' => 'required|exists:users,id',
            'rating_score' => 'required|integer|min:1|max:5',
            'review_comments' => 'nullable|string|max:1000',
            'is_anonymous' => 'boolean',
        ]);

        $batch = Batch::findOrFail($request->batch_id);
        $this->assertBranchContext($batch, ['project']);

        $trainer = User::findOrFail($request->trainer_id);
        $this->assertBranchContext($trainer);

        InternalEvaluation::create([
            'institute_id' => $instituteId,
            'batch_id' => $request->batch_id,
            'trainer_id' => $request->trainer_id,
            'student_id' => Auth::user()->isTrainer() ? null : $request->student_id,
            'rating_score' => $request->rating_score,
            'review_comments' => $request->review_comments,
            'is_anonymous' => $request->is_anonymous ?? true,
        ]);

        return redirect()->route('evaluations.index')
            ->with('success', 'Evaluation submitted successfully.');
    }

    public function edit(InternalEvaluation $evaluation)
    {
        $this->assertBranchContext($evaluation, ['batch.project', 'trainer']);

        $instituteId = Auth::user()->institute_id;
        $projectId = session('current_project_id');

        $batches = Batch::with('course')
            ->where('institute_id', $instituteId)
            ->where('project_id', $projectId)
            ->get();

        $trainers = User::where('institute_id', $instituteId)
            ->where('role', 'trainer')
            ->where('branch_id', BranchContext::scopeId())
            ->get();

        return view('evaluations.edit', compact('evaluation', 'batches', 'trainers'));
    }

    public function update(Request $request, InternalEvaluation $evaluation)
    {
        $this->assertBranchContext($evaluation, ['batch.project', 'trainer']);

        $data = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'trainer_id' => 'required|exists:users,id',
            'rating_score' => 'required|integer|min:1|max:5',
            'review_comments' => 'nullable|string|max:1000',
            'is_anonymous' => 'boolean',
        ]);

        $batch = Batch::findOrFail($data['batch_id']);
        $this->assertBranchContext($batch, ['project']);

        $trainer = User::findOrFail($data['trainer_id']);
        $this->assertBranchContext($trainer);

        $evaluation->update([
            'batch_id' => $batch->id,
            'trainer_id' => $trainer->id,
            'rating_score' => $data['rating_score'],
            'review_comments' => $data['review_comments'] ?? null,
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);

        return redirect()->route('evaluations.index')
            ->with('success', 'Evaluation updated successfully.');
    }

    public function destroy(InternalEvaluation $evaluation)
    {
        $this->assertBranchContext($evaluation, ['batch.project', 'trainer']);

        $evaluation->delete();

        return redirect()->route('evaluations.index')
            ->with('success', 'Evaluation deleted successfully.');
    }

    public function report(Request $request)
    {
        $instituteId = Auth::user()->institute_id;
        $projectId = session('current_project_id');

        $trainers = User::where('institute_id', $instituteId)
            ->where('role', 'trainer')
            ->where('branch_id', BranchContext::scopeId())
            ->get();

        $selectedTrainerId = $request->trainer_id;

        $evaluations = InternalEvaluation::with(['batch.course', 'trainer'])
            ->where('institute_id', $instituteId)
            ->whereHas('batch', fn ($q) => $q->where('project_id', $projectId));

        if ($selectedTrainerId) {
            $this->assertBranchContext(User::findOrFail($selectedTrainerId));
            $evaluations->where('trainer_id', $selectedTrainerId);
        }

        $evaluations = $evaluations->get();

        $avgRating = $evaluations->avg('rating_score');

        $ratingsByTrainer = $evaluations->groupBy('trainer_id')->map(function ($items) {
            return [
                'trainer' => $items->first()->trainer,
                'avg_rating' => round($items->avg('rating_score'), 1),
                'count' => $items->count(),
            ];
        });

        return view('evaluations.report', compact('trainers', 'selectedTrainerId', 'evaluations', 'avgRating', 'ratingsByTrainer'));
    }
}
