<?php

namespace App\Services;

use App\Models\WorkspaceRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class ImportCenterService
{
    public const MAX_ROWS = 1000;

    /** @var array<string, string> */
    private const TARGETS = [
        'students' => 'Students',
        'workspace_records' => 'Workspace records',
    ];

    /**
     * @return array<string, string>
     */
    public function targets(): array
    {
        return self::TARGETS;
    }

    /**
     * @return array<string, array{label: string, required: bool, help: string}>
     */
    public function columns(string $target): array
    {
        return match ($target) {
            'students' => [
                'first_name' => ['label' => 'First name', 'required' => true, 'help' => 'Student given name'],
                'last_name' => ['label' => 'Last name', 'required' => true, 'help' => 'Student family name'],
                'date_of_birth' => ['label' => 'Date of birth', 'required' => false, 'help' => 'YYYY-MM-DD or a spreadsheet date'],
                'gender' => ['label' => 'Gender', 'required' => false, 'help' => 'Optional'],
                'blood_group' => ['label' => 'Blood group', 'required' => false, 'help' => 'Optional'],
                'admission_date' => ['label' => 'Admission date', 'required' => false, 'help' => 'Optional'],
                'class_name' => ['label' => 'Class name', 'required' => true, 'help' => 'Class or grade'],
                'section' => ['label' => 'Section', 'required' => false, 'help' => 'Optional'],
                'academic_year_id' => ['label' => 'Academic year ID', 'required' => true, 'help' => 'ID from this school'],
                'branch_id' => ['label' => 'Branch ID', 'required' => false, 'help' => 'ID from this school'],
                'guardian_name' => ['label' => 'Guardian name', 'required' => false, 'help' => 'Optional'],
                'guardian_phone' => ['label' => 'Guardian phone', 'required' => false, 'help' => 'Optional'],
                'guardian_email' => ['label' => 'Guardian email', 'required' => false, 'help' => 'Optional'],
            ],
            'workspace_records' => [
                'name' => ['label' => 'Name', 'required' => true, 'help' => 'Record name or title'],
                'detail' => ['label' => 'Detail', 'required' => false, 'help' => 'Optional short description'],
                'owner' => ['label' => 'Owner', 'required' => false, 'help' => 'Optional owner or audience'],
                'effective_date' => ['label' => 'Effective date', 'required' => false, 'help' => 'Optional date'],
                'status' => ['label' => 'Status', 'required' => false, 'help' => 'Draft, active, pending, or another supported status'],
                'notes' => ['label' => 'Notes', 'required' => false, 'help' => 'Optional long-form notes'],
            ],
            default => [],
        };
    }

    /**
     * @return array{headers: list<string>, rows: list<array<string, string|null>>}
     */
    public function parse(UploadedFile $file): array
    {
        return app(StudentImportService::class)->read($file, self::MAX_ROWS);
    }

    /**
     * @param  list<string>  $headers
     * @param  array<string, mixed>  $requested
     * @return array{mapping: array<string, string|null>, errors: list<array{field: string, message: string}>}
     */
    public function prepareMapping(string $target, array $headers, array $requested = []): array
    {
        $columns = $this->columns($target);
        abort_if($columns === [], 422, 'The selected import target is not supported.');

        $mapping = [];
        $errors = [];
        $usedHeaders = [];

        foreach ($columns as $field => $definition) {
            $source = $requested[$field] ?? (in_array($field, $headers, true) ? $field : null);
            $source = is_string($source) && $source !== '' && $source !== '__ignore__' ? $source : null;
            $mapping[$field] = $source;

            if ($source !== null && ! in_array($source, $headers, true)) {
                $errors[] = ['field' => $field, 'message' => "The source column '{$source}' does not exist in this file."];
            }

            if ($source !== null && in_array($source, $usedHeaders, true)) {
                $errors[] = ['field' => $field, 'message' => "The source column '{$source}' is mapped more than once."];
            }

            if ($source !== null) {
                $usedHeaders[] = $source;
            }

            if ($definition['required'] && $source === null) {
                $errors[] = ['field' => $field, 'message' => $definition['label'].' must be mapped to a source column.'];
            }
        }

        return ['mapping' => $mapping, 'errors' => $errors];
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @param  array<string, string|null>  $mapping
     * @return list<array<string, string|null>>
     */
    public function mapRows(array $rows, array $mapping): array
    {
        return array_map(static function (array $row) use ($mapping): array {
            $mapped = [];
            foreach ($mapping as $field => $source) {
                $mapped[$field] = $source === null ? null : ($row[$source] ?? null);
            }

            return $mapped;
        }, $rows);
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @return array{valid_rows: list<array<string, mixed>>, errors: list<array{row: int, field: string, message: string}>}
     */
    public function validateRows(string $target, array $rows, ?int $schoolId = null): array
    {
        $validRows = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $validator = validator($row, $this->rules($target, $schoolId));
            if ($validator->fails()) {
                foreach ($validator->errors()->messages() as $field => $messages) {
                    foreach ($messages as $message) {
                        $errors[] = ['row' => $index + 2, 'field' => $field, 'message' => $message];
                    }
                }

                continue;
            }

            $validRows[] = $validator->validated();
        }

        return ['valid_rows' => $validRows, 'errors' => $errors];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(string $target, ?int $schoolId): array
    {
        return match ($target) {
            'students' => [
                'first_name' => ['required', 'string', 'max:100'],
                'last_name' => ['required', 'string', 'max:100'],
                'date_of_birth' => ['nullable', 'date', 'before:today'],
                'gender' => ['nullable', 'string', 'max:30'],
                'blood_group' => ['nullable', 'string', 'max:10'],
                'admission_date' => ['nullable', 'date'],
                'class_name' => ['required', 'string', 'max:80'],
                'section' => ['nullable', 'string', 'max:30'],
                'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
                'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
                'guardian_name' => ['nullable', 'string', 'max:150'],
                'guardian_phone' => ['nullable', 'string', 'max:40'],
                'guardian_email' => ['nullable', 'email', 'max:150'],
            ],
            'workspace_records' => [
                'name' => ['required', 'string', 'max:180'],
                'detail' => ['nullable', 'string', 'max:255'],
                'owner' => ['nullable', 'string', 'max:180'],
                'effective_date' => ['nullable', 'date'],
                'status' => ['nullable', Rule::in(array_keys(WorkspaceRecord::STATUSES))],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            default => throw new \InvalidArgumentException('The selected import target is not supported.'),
        };
    }
}
