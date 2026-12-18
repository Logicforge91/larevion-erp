<?php

namespace Tests\Feature;

use App\Jobs\ProcessImportBatchJob;
use App\Services\ImportCenterService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Tests\TestCase;

class ImportCenterTest extends TestCase
{
    public function test_import_center_maps_canonical_fields_to_uploaded_columns(): void
    {
        $service = app(ImportCenterService::class);
        $prepared = $service->prepareMapping('workspace_records', ['record_title', 'owner'], [
            'name' => 'record_title',
            'owner' => 'owner',
        ]);

        self::assertSame('record_title', $prepared['mapping']['name']);
        self::assertSame('owner', $prepared['mapping']['owner']);
        self::assertNull($prepared['mapping']['detail']);
        self::assertSame([], $prepared['errors']);
    }

    public function test_import_center_validates_workspace_rows_before_queueing(): void
    {
        $service = app(ImportCenterService::class);
        $result = $service->validateRows('workspace_records', [
            ['name' => 'Visitor day', 'status' => 'active'],
            ['name' => '', 'status' => 'not-a-status'],
        ]);

        self::assertCount(1, $result['valid_rows']);
        self::assertCount(2, $result['errors']);
        self::assertSame(3, $result['errors'][0]['row']);
    }

    public function test_import_processing_is_a_unique_background_job(): void
    {
        $job = new ProcessImportBatchJob('batch-id', 'task-id', 12);

        self::assertInstanceOf(ShouldBeUnique::class, $job);
        self::assertSame('import-center:12:batch-id', $job->uniqueId());
        self::assertSame('imports', $job->queue);
    }
}
