<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\LessonPlan;
use App\Models\ParentMeeting;
use App\Models\Role;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\StudyMaterial;
use App\Models\SubjectAllocation;
use App\Models\TeacherEmploymentRecord;
use App\Models\TeacherProfile;
use App\Models\TeacherQualification;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\GuardianService;
use App\Services\RoleService;
use App\Services\SchoolAdmin\AuditService;
use App\Services\TenantService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TeacherManagementController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = $school->users()->where('role', 'teacher')->with(['teacherProfile', 'teacherQualifications', 'employmentRecords.department'])->withCount('subjectAllocations');
        if ($request->user()->role === 'teacher') {
            $query->whereKey($request->user()->getKey());
        }

        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    public function store(Request $request, RoleService $roles, AuditService $audit): JsonResponse
    {
        $this->assertAdministrator($request->user());
        $school = $this->school($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())],
            'employee_number' => ['nullable', 'string', 'max:80', Rule::unique('teacher_profiles', 'employee_number')->where('school_id', $school->getKey())],
            'designation' => ['nullable', 'string', 'max:120'], 'employment_type' => ['nullable', Rule::in(['full_time', 'part_time', 'contract', 'substitute'])],
            'joined_on' => ['nullable', 'date'], 'phone' => ['nullable', 'string', 'max:40'], 'address' => ['nullable', 'string', 'max:5000'], 'bio' => ['nullable', 'string', 'max:5000'],
        ]);
        $tenant = $school->tenant()->withoutGlobalScope(TenantScope::class)->firstOrFail();
        $teacher = DB::transaction(function () use ($data, $school, $tenant, $roles, $request): User {
            $teacher = $school->users()->create(['name' => $data['name'], 'email' => $data['email'], 'role' => 'teacher', 'department_id' => $data['department_id'] ?? null, 'password' => $data['password'], 'is_active' => true]);
            TenantMembership::query()->create(['tenant_id' => $tenant->getKey(), 'user_id' => $teacher->getKey(), 'role' => 'teacher', 'status' => 'active']);
            $role = Role::query()->withoutGlobalScope(TenantScope::class)->whereNull('tenant_id')->where('slug', 'teacher')->firstOrFail();
            $roles->assign($tenant, $teacher, [$role->getKey()], $request->user());
            $teacher->teacherProfile()->create(['tenant_id' => $tenant->getKey(), 'school_id' => $school->getKey(), 'employee_number' => $data['employee_number'] ?? null, 'designation' => $data['designation'] ?? null, 'employment_type' => $data['employment_type'] ?? 'full_time', 'joined_on' => $data['joined_on'] ?? null, 'phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null, 'bio' => $data['bio'] ?? null, 'status' => 'active']);

            return $teacher;
        });
        $audit->record($school, 'teacher.created', User::class, $teacher->getKey());

        return response()->json(['data' => $teacher->load('teacherProfile')], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $teacher = $this->teacherForViewer($request, $id);

        return response()->json(['data' => $teacher->load(['teacherProfile', 'teacherQualifications', 'employmentRecords.department'])]);
    }

    public function updateProfile(Request $request, int $id, AuditService $audit): JsonResponse
    {
        $school = $this->school($request);
        $teacher = $this->teacherForViewer($request, $id);
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:120'], 'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())], 'employee_number' => ['nullable', 'string', 'max:80', Rule::unique('teacher_profiles', 'employee_number')->where('school_id', $school->getKey())->ignore($teacher->teacherProfile?->getKey())], 'designation' => ['nullable', 'string', 'max:120'], 'employment_type' => ['sometimes', Rule::in(['full_time', 'part_time', 'contract', 'substitute'])], 'joined_on' => ['nullable', 'date'], 'phone' => ['nullable', 'string', 'max:40'], 'address' => ['nullable', 'string', 'max:5000'], 'bio' => ['nullable', 'string', 'max:5000'], 'status' => ['sometimes', Rule::in(['active', 'inactive', 'on_leave'])]]);
        if ($request->user()->role === 'teacher') {
            $teacher->update(collect($data)->only(['name'])->all());
            $profileData = collect($data)->only(['phone', 'address', 'bio'])->all();
        } else {
            $teacher->update(collect($data)->only(['name', 'department_id'])->all());
            $profileData = collect($data)->except(['name', 'department_id'])->all();
        }
        $profile = $teacher->teacherProfile()->updateOrCreate(['teacher_id' => $teacher->getKey()], ['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey()] + $profileData);
        $audit->record($school, 'teacher.profile.updated', TeacherProfile::class, $profile->getKey());

        return response()->json(['data' => $teacher->refresh()->load('teacherProfile')]);
    }

    public function storeQualification(Request $request, int $id, TenantService $tenantFiles, AuditService $audit): JsonResponse
    {
        $school = $this->school($request);
        $teacher = $this->teacherForViewer($request, $id);
        $data = $request->validate(['qualification' => ['required', 'string', 'max:180'], 'institution' => ['nullable', 'string', 'max:180'], 'specialization' => ['nullable', 'string', 'max:180'], 'completed_year' => ['nullable', 'integer', 'between:1900,2100'], 'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240']]);
        $document = $request->file('document');
        $path = $document instanceof UploadedFile ? $document->store($tenantFiles->storagePathForSchool($school, 'teachers/'.$teacher->getKey().'/qualifications'), 'local') : null;
        $qualification = TeacherQualification::query()->create(['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'teacher_id' => $teacher->getKey(), 'qualification' => $data['qualification'], 'institution' => $data['institution'] ?? null, 'specialization' => $data['specialization'] ?? null, 'completed_year' => $data['completed_year'] ?? null, 'document_disk' => $path ? 'local' : null, 'document_path' => $path, 'document_name' => $document?->getClientOriginalName()]);
        $audit->record($school, 'teacher.qualification.created', TeacherQualification::class, $qualification->getKey());

        return response()->json(['data' => $qualification], 201);
    }

    public function downloadQualification(Request $request, int $teacher, int $qualification): StreamedResponse
    {
        $recordOwner = $this->teacherForViewer($request, $teacher);
        $record = $recordOwner->teacherQualifications()->findOrFail($qualification);
        abort_unless($record->document_disk && $record->document_path, 404, 'Qualification document not found.');
        abort_unless(Storage::disk($record->document_disk)->exists($record->document_path), 404, 'Qualification document not found.');

        return Storage::disk($record->document_disk)->download($record->document_path, $record->document_name ?: 'qualification-document');
    }

    public function storeEmploymentRecord(Request $request, int $id, AuditService $audit): JsonResponse
    {
        $school = $this->school($request);
        $teacher = $this->teacherForViewer($request, $id);
        $this->assertAdministrator($request->user());
        $data = $request->validate(['department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $school->getKey())], 'job_title' => ['required', 'string', 'max:120'], 'started_on' => ['required', 'date'], 'ended_on' => ['nullable', 'date', 'after_or_equal:started_on'], 'status' => ['sometimes', Rule::in(['active', 'completed', 'on_leave'])], 'notes' => ['nullable', 'string', 'max:5000']]);
        $record = TeacherEmploymentRecord::query()->create($data + ['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'teacher_id' => $teacher->getKey()]);
        $audit->record($school, 'teacher.employment_record.created', TeacherEmploymentRecord::class, $record->getKey());

        return response()->json(['data' => $record->load('department')], 201);
    }

    public function classes(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $teacherId = $request->user()->role === 'teacher' ? $request->user()->getKey() : ($request->integer('teacher_id') ?: $request->user()->getKey());
        $teacher = $school->users()->where('role', 'teacher')->findOrFail($teacherId);
        $allocations = SubjectAllocation::query()->where('school_id', $school->getKey())->where('teacher_id', $teacher->getKey())->with(['academicClass', 'subject'])->get();
        $classTeacherSections = AcademicSection::query()->where('school_id', $school->getKey())->where('class_teacher_id', $teacher->getKey())->with('academicClass')->get();
        $classIds = $allocations->pluck('academic_class_id')->merge($classTeacherSections->pluck('academic_class_id'))->unique()->values();
        $classNames = AcademicClass::query()->whereIn('id', $classIds)->pluck('name', 'id');
        $studentCounts = $school->students()->whereIn('class_name', $classNames->values())->select('class_name')->selectRaw('COUNT(*) as aggregate')->groupBy('class_name')->pluck('aggregate', 'class_name');
        $classes = $classIds->map(function (int $classId) use ($allocations, $classTeacherSections, $studentCounts): ?array {
            $class = $allocations->firstWhere('academic_class_id', $classId)?->academicClass ?: $classTeacherSections->firstWhere('academic_class_id', $classId)?->academicClass;
            if (! $class) {
                return null;
            }

            return ['id' => $class->getKey(), 'name' => $class->name, 'code' => $class->code, 'students' => (int) $studentCounts->get($class->name, 0), 'is_class_teacher' => $classTeacherSections->contains('academic_class_id', $class->getKey()), 'subjects' => $allocations->where('academic_class_id', $class->getKey())->map(fn (SubjectAllocation $item): array => ['id' => $item->subject_id, 'name' => $item->subject?->name, 'code' => $item->subject?->code, 'periods_per_week' => $item->periods_per_week])->values()->all(), 'sections' => $classTeacherSections->where('academic_class_id', $class->getKey())->map(fn (AcademicSection $section): array => ['id' => $section->getKey(), 'name' => $section->name, 'room' => $section->room])->values()->all()];
        })->filter()->values();

        return response()->json(['data' => ['teacher' => $teacher->only(['id', 'name', 'email']), 'classes' => $classes]]);
    }

    public function storeAssignment(Request $request, AuditService $audit): JsonResponse
    {
        $this->assertAdministrator($request->user());
        $school = $this->school($request);
        $data = $request->validate(['academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())], 'academic_section_id' => ['nullable', 'integer', Rule::exists('academic_sections', 'id')->where('school_id', $school->getKey())], 'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())], 'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())->where('role', 'teacher')->where('is_active', true)], 'periods_per_week' => ['nullable', 'integer', 'between:1,20']]);
        abort_unless($data['subject_id'] ?? $data['academic_section_id'] ?? null, 422, 'Provide a subject or section for the teacher assignment.');
        $class = $school->academicClasses()->findOrFail($data['academic_class_id']);
        $section = null;
        if ($data['academic_section_id'] ?? null) {
            $section = $class->sections()->findOrFail($data['academic_section_id']);
            $section->update(['class_teacher_id' => $data['teacher_id']]);
        }
        $allocation = null;
        if ($data['subject_id'] ?? null) {
            $allocation = SubjectAllocation::query()->updateOrCreate(['school_id' => $school->getKey(), 'academic_class_id' => $class->getKey(), 'subject_id' => $data['subject_id']], ['teacher_id' => $data['teacher_id'], 'periods_per_week' => $data['periods_per_week'] ?? 1]);
        }
        $audit->record($school, 'teacher.assignment.created', SubjectAllocation::class, $allocation?->getKey() ?? $class->getKey(), ['teacher_id' => $data['teacher_id'], 'section_id' => $data['academic_section_id'] ?? null]);

        return response()->json(['data' => ['allocation' => $allocation?->load(['academicClass', 'subject', 'teacher']), 'section' => $section?->refresh()]], 201);
    }

    public function lessonPlans(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = LessonPlan::query()->where('school_id', $school->getKey())->with(['academicClass:id,name', 'academicSection:id,name', 'subject:id,name,code', 'teacher:id,name']);
        $this->scopeTeacherOwned($query, $request, 'teacher_id');
        $query->when($request->integer('academic_class_id'), fn (Builder $builder, int $classId): Builder => $builder->where('academic_class_id', $classId));
        $query->when($request->date('from'), fn (Builder $builder, $date): Builder => $builder->whereDate('plan_date', '>=', $date));
        $query->when($request->date('to'), fn (Builder $builder, $date): Builder => $builder->whereDate('plan_date', '<=', $date));

        return response()->json(['data' => $query->orderBy('plan_date')->orderBy('id')->paginate(min($request->integer('per_page', 25), 100))]);
    }

    public function storeLessonPlan(Request $request, AuditService $audit): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate($this->lessonPlanRules($school));
        $teacherId = $request->user()->role === 'teacher' ? $request->user()->getKey() : ($data['teacher_id'] ?? null);
        abort_unless($teacherId, 422, 'A teacher is required for a lesson plan.');
        $school->users()->where('role', 'teacher')->findOrFail($teacherId);
        $this->assertAcademicContext($school, $data['academic_year_id'], $data['academic_class_id'], $data['subject_id'], $data['academic_section_id'] ?? null);
        $this->assertTeachingScope($school, $request->user(), $data['academic_class_id'], $data['subject_id'], $data['academic_section_id'] ?? null);
        $class = $school->academicClasses()->findOrFail($data['academic_class_id']);
        abort_unless((int) $class->academic_year_id === (int) $data['academic_year_id'], 422, 'The class does not belong to the selected academic year.');
        if ($request->user()->role !== 'teacher' && isset($data['teacher_id'])) {
            $school->users()->where('role', 'teacher')->findOrFail($data['teacher_id']);
        }
        unset($data['teacher_id']);
        $plan = LessonPlan::query()->create($data + ['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'teacher_id' => $teacherId, 'created_by' => $request->user()->getKey(), 'status' => $data['status'] ?? 'draft']);
        $audit->record($school, 'lesson_plan.created', LessonPlan::class, $plan->getKey());

        return response()->json(['data' => $plan->load(['academicClass', 'academicSection', 'subject', 'teacher'])], 201);
    }

    public function updateLessonPlan(Request $request, int $id, AuditService $audit): JsonResponse
    {
        $school = $this->school($request);
        $plan = LessonPlan::query()->where('school_id', $school->getKey())->findOrFail($id);
        $this->assertPlanOwner($request->user(), $plan);
        $data = $request->validate(['title' => ['sometimes', 'string', 'max:200'], 'plan_date' => ['sometimes', 'date'], 'week_start' => ['nullable', 'date'], 'week_end' => ['nullable', 'date', 'after_or_equal:week_start'], 'objectives' => ['nullable', 'string', 'max:10000'], 'activities' => ['nullable', 'string', 'max:10000'], 'resources' => ['nullable', 'string', 'max:10000'], 'status' => ['sometimes', Rule::in(['draft', 'published', 'completed'])], 'metadata' => ['nullable', 'array']]);
        $plan->update($data);
        $audit->record($school, 'lesson_plan.updated', LessonPlan::class, $plan->getKey());

        return response()->json(['data' => $plan->refresh()->load(['academicClass', 'academicSection', 'subject', 'teacher'])]);
    }

    public function materials(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = StudyMaterial::query()->where('school_id', $school->getKey())->with(['academicClass:id,name', 'academicSection:id,name', 'subject:id,name,code', 'teacher:id,name']);
        if ($request->user()->role === 'teacher') {
            $query->where('teacher_id', $request->user()->getKey());
        } elseif (in_array($request->user()->role, ['student', 'parent'], true)) {
            $this->scopeMaterialsToViewer($query, $school, $request->user());
            $query->where('status', 'published');
        }

        return response()->json(['data' => $query->latest('id')->paginate(min($request->integer('per_page', 25), 100))]);
    }

    public function storeMaterial(Request $request, TenantService $tenantFiles, AuditService $audit): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate(['academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())], 'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())], 'academic_section_id' => ['nullable', 'integer', Rule::exists('academic_sections', 'id')->where('school_id', $school->getKey())], 'subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())], 'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())->where('role', 'teacher')], 'title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:10000'], 'status' => ['sometimes', Rule::in(['draft', 'published'])], 'file' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,mp4,webm', 'extensions:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,mp4,webm', 'max:51200']]);
        $this->assertAcademicContext($school, $data['academic_year_id'] ?? null, $data['academic_class_id'], $data['subject_id'] ?? null, $data['academic_section_id'] ?? null);
        $teacherId = $request->user()->role === 'teacher' ? $request->user()->getKey() : ($data['teacher_id'] ?? null);
        abort_unless($teacherId, 422, 'A teacher is required for a study material.');
        $school->users()->where('role', 'teacher')->findOrFail($teacherId);
        $this->assertTeachingScope($school, $request->user(), $data['academic_class_id'], $data['subject_id'] ?? null, $data['academic_section_id'] ?? null);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422, 'A study material file is required.');
        $path = $file->store($tenantFiles->storagePathForSchool($school, 'study-materials/'.$data['academic_class_id']), 'local');
        $material = StudyMaterial::query()->create(['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'academic_year_id' => $data['academic_year_id'] ?? $school->academicClasses()->findOrFail($data['academic_class_id'])->academic_year_id, 'academic_class_id' => $data['academic_class_id'], 'academic_section_id' => $data['academic_section_id'] ?? null, 'subject_id' => $data['subject_id'] ?? null, 'teacher_id' => $teacherId, 'uploaded_by' => $request->user()->getKey(), 'title' => $data['title'], 'description' => $data['description'] ?? null, 'disk' => 'local', 'path' => $path, 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'status' => $data['status'] ?? 'draft']);
        $audit->record($school, 'study_material.created', StudyMaterial::class, $material->getKey());

        return response()->json(['data' => $material->load(['academicClass', 'academicSection', 'subject', 'teacher'])], 201);
    }

    public function downloadMaterial(Request $request, int $id): StreamedResponse
    {
        $school = $this->school($request);
        $material = StudyMaterial::query()->where('school_id', $school->getKey())->findOrFail($id);
        if ($request->user()->role === 'teacher') {
            $this->assertTeachingScope($school, $request->user(), $material->academic_class_id, $material->subject_id, $material->academic_section_id);
        } elseif (in_array($request->user()->role, ['student', 'parent'], true)) {
            abort_unless($material->status === 'published', 404);
            $query = StudyMaterial::query()->whereKey($material->getKey());
            $this->scopeMaterialsToViewer($query, $school, $request->user());
            abort_unless($query->exists(), 404);
        } else {
            abort_unless(in_array($request->user()->role, ['super_admin', 'school_admin', 'principal'], true), 403, 'You cannot download this study material.');
        }
        abort_unless(Storage::disk($material->disk)->exists($material->path), 404, 'Study material file not found.');

        return Storage::disk($material->disk)->download($material->path, $material->original_name);
    }

    public function meetings(Request $request, GuardianService $guardians): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['teacher', 'parent', 'school_admin', 'principal', 'super_admin'], true), 403, 'This account cannot access parent meetings.');
        $school = $this->school($request);
        $query = ParentMeeting::query()->where('school_id', $school->getKey())->with(['student:id,first_name,last_name,class_name,section', 'parent:id,name', 'teacher:id,name']);
        if ($request->user()->role === 'teacher') {
            $query->where('teacher_id', $request->user()->getKey());
        } elseif ($request->user()->role === 'parent') {
            $query
                ->where('parent_id', $request->user()->getKey())
                ->whereIn('student_id', $guardians->accessibleStudents($school, $request->user())->select('students.id'));
        }

        return response()->json(['data' => $query->orderBy('scheduled_at')->paginate(min($request->integer('per_page', 25), 100))]);
    }

    public function storeMeeting(Request $request, AuditService $audit, GuardianService $guardians): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['teacher', 'parent', 'school_admin', 'principal', 'super_admin'], true), 403, 'This account cannot create parent meetings.');
        $school = $this->school($request);
        $data = $request->validate(['student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())], 'teacher_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())->where('role', 'teacher')], 'parent_id' => ['nullable', 'integer'], 'scheduled_at' => ['required', 'date', 'after:now'], 'duration_minutes' => ['sometimes', 'integer', 'between:15,180'], 'mode' => ['sometimes', Rule::in(['in_person', 'online', 'phone'])], 'purpose' => ['nullable', 'string', 'max:200'], 'notes' => ['nullable', 'string', 'max:5000']]);
        $student = $school->students()->findOrFail($data['student_id']);
        if ($request->user()->role === 'parent') {
            abort_unless($guardians->canAccess($request->user(), $student), 404, 'Student profile not found.');
        }
        $teacher = $school->users()->where('role', 'teacher')->findOrFail($data['teacher_id']);
        if ($request->user()->role === 'teacher') {
            abort_unless((int) $teacher->getKey() === (int) $request->user()->getKey(), 403, 'You can only create meetings for yourself.');
        }
        $this->assertTeacherCanReachStudent($school, $teacher, $student);
        $guardianUserIds = $student->guardians()
            ->where('student_guardians.school_id', $school->getKey())
            ->where('student_guardians.authorized_for_portal', true)
            ->whereHas('guardian', fn (Builder $guardianQuery): Builder => $guardianQuery
                ->where('guardians.school_id', $school->getKey())
                ->whereHas('user', fn (Builder $userQuery): Builder => $userQuery
                    ->where('users.school_id', $school->getKey())
                    ->where('users.role', 'parent')))
            ->with('guardian')
            ->get()
            ->pluck('guardian.user_id')
            ->filter()
            ->values();
        $parentId = $request->user()->role === 'parent' ? $request->user()->getKey() : ($request->integer('parent_id') ?: $guardianUserIds->first());
        abort_unless($parentId, 422, 'A parent account is required for the meeting.');
        abort_unless($guardianUserIds->contains((int) $parentId), 403, 'The parent is not linked to this student.');
        $meeting = ParentMeeting::query()->create(collect($data)->except('parent_id')->all() + ['tenant_id' => $school->tenant_id, 'school_id' => $school->getKey(), 'parent_id' => $parentId, 'status' => 'requested', 'duration_minutes' => $data['duration_minutes'] ?? 30, 'mode' => $data['mode'] ?? 'in_person']);
        $audit->record($school, 'parent_meeting.created', ParentMeeting::class, $meeting->getKey());

        return response()->json(['data' => $meeting->load(['student', 'parent', 'teacher'])], 201);
    }

    public function updateMeeting(Request $request, int $id, AuditService $audit, GuardianService $guardians): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['teacher', 'parent', 'school_admin', 'principal', 'super_admin'], true), 403, 'This account cannot update parent meetings.');
        $school = $this->school($request);
        $meeting = ParentMeeting::query()->where('school_id', $school->getKey())->findOrFail($id);
        if ($request->user()->role === 'parent') {
            $student = $school->students()->findOrFail($meeting->student_id);
            abort_unless($guardians->canAccess($request->user(), $student), 404, 'Meeting not found.');
        }
        abort_unless(in_array($request->user()->role, ['super_admin', 'school_admin', 'principal'], true) || in_array($request->user()->getKey(), [$meeting->teacher_id, $meeting->parent_id], true), 403, 'You cannot update this meeting.');
        $data = $request->validate(['scheduled_at' => ['sometimes', 'date', 'after:now'], 'status' => ['sometimes', Rule::in(['requested', 'confirmed', 'declined', 'completed', 'cancelled'])], 'notes' => ['nullable', 'string', 'max:5000']]);
        $meeting->update($data);
        $audit->record($school, 'parent_meeting.updated', ParentMeeting::class, $meeting->getKey());

        return response()->json(['data' => $meeting->refresh()->load(['student', 'parent', 'teacher'])]);
    }

    /** @return array<string, mixed> */
    private function lessonPlanRules(School $school): array
    {
        return ['academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())], 'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())], 'academic_section_id' => ['nullable', 'integer', Rule::exists('academic_sections', 'id')->where('school_id', $school->getKey())], 'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())], 'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())->where('role', 'teacher')], 'title' => ['required', 'string', 'max:200'], 'plan_date' => ['required', 'date'], 'week_start' => ['nullable', 'date'], 'week_end' => ['nullable', 'date', 'after_or_equal:week_start'], 'objectives' => ['nullable', 'string', 'max:10000'], 'activities' => ['nullable', 'string', 'max:10000'], 'resources' => ['nullable', 'string', 'max:10000'], 'status' => ['sometimes', Rule::in(['draft', 'published', 'completed'])], 'metadata' => ['nullable', 'array']];
    }

    private function assertTeachingScope(School $school, User $actor, int $classId, ?int $subjectId, ?int $sectionId): void
    {
        if (in_array($actor->role, ['super_admin', 'school_admin', 'principal'], true)) {
            return;
        }
        abort_unless($actor->role === 'teacher', 403, 'Only teachers can manage teaching content.');
        $subjectAssignment = $subjectId !== null && SubjectAllocation::query()->where('school_id', $school->getKey())->where('academic_class_id', $classId)->where('subject_id', $subjectId)->where('teacher_id', $actor->getKey())->exists();
        $classTeacherQuery = AcademicSection::query()->where('school_id', $school->getKey())->where('academic_class_id', $classId)->where('class_teacher_id', $actor->getKey());
        if ($sectionId !== null) {
            $classTeacherQuery->whereKey($sectionId);
        }
        $classTeacher = $classTeacherQuery->exists();
        $classAssignment = $subjectId === null && SubjectAllocation::query()->where('school_id', $school->getKey())->where('academic_class_id', $classId)->where('teacher_id', $actor->getKey())->exists();
        abort_unless($subjectAssignment || $classTeacher || $classAssignment, 403, 'You are not assigned to this class or subject.');
    }

    private function assertAcademicContext(School $school, ?int $academicYearId, int $classId, ?int $subjectId, ?int $sectionId): void
    {
        $class = $school->academicClasses()->findOrFail($classId);
        if ($academicYearId !== null) {
            abort_unless((int) $class->academic_year_id === (int) $academicYearId, 422, 'The class does not belong to the selected academic year.');
        }
        if ($sectionId !== null) {
            $class->sections()->findOrFail($sectionId);
        }
        if ($subjectId !== null) {
            $school->subjects()->findOrFail($subjectId);
        }
    }

    private function assertTeacherCanReachStudent(School $school, User $teacher, Student $student): void
    {
        $class = AcademicClass::query()->where('school_id', $school->getKey())->where('name', $student->class_name)->first();
        abort_unless($class, 404, 'The student class is not configured.');
        $sectionId = AcademicSection::query()->where('school_id', $school->getKey())->where('academic_class_id', $class->getKey())->where('name', $student->section)->value('id');
        $this->assertTeachingScope($school, $teacher, $class->getKey(), null, $sectionId);
    }

    private function scopeMaterialsToViewer(Builder $query, School $school, User $viewer): void
    {
        $students = $school->students();
        if ($viewer->role === 'student') {
            $students->where('user_id', $viewer->getKey());
        } else {
            $students->whereHas('guardians', fn (Builder $guardianQuery): Builder => $guardianQuery->where('authorized_for_portal', true)->whereHas('guardian', fn (Builder $userQuery): Builder => $userQuery->where('user_id', $viewer->getKey())));
        }
        $linkedStudents = $students->get(['id', 'academic_year_id', 'class_name', 'section']);
        abort_unless($linkedStudents->isNotEmpty(), 404, 'No linked student profile found.');
        $classes = AcademicClass::query()->where('school_id', $school->getKey())->whereIn('name', $linkedStudents->pluck('class_name'))->get(['id', 'name', 'academic_year_id']);
        $sections = AcademicSection::query()
            ->where('school_id', $school->getKey())
            ->whereIn('academic_class_id', $classes->modelKeys())
            ->get(['id', 'academic_class_id', 'name']);
        $contexts = $linkedStudents->map(function (Student $student) use ($classes, $sections): ?array {
            $academicClass = $classes->first(function (AcademicClass $class) use ($student): bool {
                return $class->name === $student->class_name
                    && ($student->academic_year_id === null || (int) $class->academic_year_id === (int) $student->academic_year_id);
            });
            if (! $academicClass) {
                return null;
            }

            return [
                'class_id' => $academicClass->getKey(),
                'academic_year_id' => $student->academic_year_id,
                'section_id' => $sections->first(fn (AcademicSection $section): bool => (int) $section->academic_class_id === (int) $academicClass->getKey() && $section->name === $student->section)?->getKey(),
            ];
        })->filter()->values();
        if ($contexts->isEmpty()) {
            $query->whereKey(0);

            return;
        }

        $query->where(function (Builder $materialQuery) use ($contexts): void {
            foreach ($contexts as $index => $context) {
                $method = $index === 0 ? 'where' : 'orWhere';
                $materialQuery->{$method}(function (Builder $scope) use ($context): void {
                    $scope->where('academic_class_id', $context['class_id'])
                        ->where(function (Builder $yearScope) use ($context): void {
                            if ($context['academic_year_id'] === null) {
                                $yearScope->whereNull('academic_year_id');

                                return;
                            }

                            $yearScope->where('academic_year_id', $context['academic_year_id']);
                        })
                        ->where(function (Builder $sectionScope) use ($context): void {
                            $sectionScope->whereNull('academic_section_id');
                            if ($context['section_id'] !== null) {
                                $sectionScope->orWhere('academic_section_id', $context['section_id']);
                            }
                        });
                });
            }
        });
    }

    private function assertPlanOwner(User $actor, LessonPlan $plan): void
    {
        abort_unless(in_array($actor->role, ['super_admin', 'school_admin', 'principal'], true) || (int) $plan->teacher_id === (int) $actor->getKey() || (int) $plan->created_by === (int) $actor->getKey(), 403, 'You cannot update this lesson plan.');
    }

    private function scopeTeacherOwned(Builder $query, Request $request, string $column): void
    {
        if ($request->user()->role === 'teacher') {
            $query->where($column, $request->user()->getKey());
        } elseif ($request->filled('teacher_id')) {
            $query->where($column, $request->integer('teacher_id'));
        }
    }

    private function teacherForViewer(Request $request, int $id): User
    {
        $teacher = $this->school($request)->users()->where('role', 'teacher')->with('teacherProfile')->findOrFail($id);
        abort_unless($request->user()->role !== 'teacher' || (int) $teacher->getKey() === (int) $request->user()->getKey(), 403, 'You can only access your own teacher profile.');

        return $teacher;
    }

    private function assertAdministrator(User $actor): void
    {
        abort_unless(in_array($actor->role, ['super_admin', 'school_admin', 'principal'], true), 403, 'Only school administrators can manage teacher records.');
    }

    private function school(Request $request): School
    {
        $tenant = $this->tenantContext->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned for teacher management.');

        return $tenant->schools()->firstOrFail();
    }
}
