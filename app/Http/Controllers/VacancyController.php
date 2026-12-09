<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VacancyController extends Controller
{
    /** Public: open vacancies for the careers page. */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => JobVacancy::query()
                ->where('status', 'open')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    /** Public: one vacancy by its generated slug (open or closed — the page
     *  shows a "position closed" state instead of 404ing shared links). */
    public function show(JobVacancy $vacancy): JsonResponse
    {
        return response()->json(['data' => $vacancy]);
    }

    /** Public: apply to an open vacancy. */
    public function apply(Request $request, JobVacancy $vacancy): JsonResponse
    {
        abort_if($vacancy->status !== 'open', 409, 'This position is closed.');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:48'],
            'location' => ['nullable', 'string', 'max:190'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'resume_url' => ['nullable', 'url', 'max:255'],
            'experience' => ['nullable', 'string', 'max:64'],
            'expected_salary' => ['nullable', 'string', 'max:64'],
            'available_from' => ['nullable', 'date'],
            'message' => ['nullable', 'string', 'max:3000'],
            'answers' => ['nullable', 'array', 'max:30'],
            'answers.*.label' => ['required', 'string', 'max:160'],
            'answers.*.value' => ['nullable', 'string', 'max:3000'],
        ]);

        // Enforce the vacancy's required custom questions server-side.
        $answers = collect($data['answers'] ?? [])->keyBy('label');
        foreach ($vacancy->custom_fields ?? [] as $field) {
            $value = trim((string) ($answers[$field['label']]['value'] ?? ''));
            if (($field['required'] ?? false) && $value === '') {
                throw ValidationException::withMessages([
                    'answers' => ["The \"{$field['label']}\" field is required."],
                ]);
            }
        }

        $application = $vacancy->applications()->create($data);

        return response()->json(['data' => $application], 201);
    }

    /** Admin: all vacancies with application counts. */
    public function adminIndex(): JsonResponse
    {
        return response()->json([
            'data' => JobVacancy::query()
                ->withCount('applications')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    /** Admin: create a vacancy — generates the shareable slug link. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'department' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:160'],
            'employment_type' => ['nullable', 'string', 'max:48'],
            'description' => ['required', 'string', 'max:8000'],
            'requirements' => ['nullable', 'string', 'max:8000'],
            'custom_fields' => ['nullable', 'array', 'max:20'],
            'custom_fields.*.label' => ['required', 'string', 'max:160'],
            'custom_fields.*.type' => ['required', 'in:text,textarea'],
            'custom_fields.*.required' => ['sometimes', 'boolean'],
        ]);

        $vacancy = JobVacancy::create([
            ...$data,
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(6)),
            'location' => ($data['location'] ?? null) ?: 'Surallah HQ / Remote',
            'employment_type' => ($data['employment_type'] ?? null) ?: 'Full-time',
            'status' => 'open',
        ]);

        return response()->json(['data' => $vacancy], 201);
    }

    /** Admin: open/close or edit a vacancy. */
    public function update(Request $request, JobVacancy $vacancy): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:open,closed'],
            'title' => ['sometimes', 'string', 'min:3', 'max:160'],
            'description' => ['sometimes', 'string', 'max:8000'],
            'requirements' => ['nullable', 'string', 'max:8000'],
            'custom_fields' => ['nullable', 'array', 'max:20'],
            'custom_fields.*.label' => ['required', 'string', 'max:160'],
            'custom_fields.*.type' => ['required', 'in:text,textarea'],
            'custom_fields.*.required' => ['sometimes', 'boolean'],
        ]);

        $vacancy->update($data);

        return response()->json(['data' => $vacancy->refresh()]);
    }

    /** Admin: applications for one vacancy. */
    public function applications(JobVacancy $vacancy): JsonResponse
    {
        return response()->json([
            'data' => $vacancy->applications()->orderByDesc('created_at')->get(),
        ]);
    }

    /** Admin: move an application through the hiring pipeline. */
    public function updateApplication(Request $request, JobVacancy $vacancy, JobApplication $application): JsonResponse
    {
        abort_if($application->job_vacancy_id !== $vacancy->id, 404);

        $data = $request->validate([
            'status' => ['required', 'in:new,reviewing,shortlisted,hired,rejected'],
        ]);

        $application->update($data);

        return response()->json(['data' => $application->refresh()]);
    }
}
