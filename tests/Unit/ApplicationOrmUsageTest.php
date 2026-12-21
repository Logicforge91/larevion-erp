<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class ApplicationOrmUsageTest extends TestCase
{
    public function test_application_code_uses_eloquent_instead_of_raw_query_builder(): void
    {
        $forbiddenPatterns = [
            'DB::table(',
            'DB::raw(',
            'DB::select(',
            'DB::insert(',
            'DB::update(',
            'DB::delete(',
            'DB::statement(',
            'selectRaw(',
            'whereRaw(',
            'orWhereRaw(',
            'havingRaw(',
            'orderByRaw(',
            'groupByRaw(',
        ];
        $backupCommand = base_path('app/Console/Commands/BackupDatabase.php');
        $violations = [];

        foreach (File::allFiles(base_path('app')) as $file) {
            if ($file->getRealPath() === $backupCommand) {
                continue;
            }

            $lines = preg_split('/\R/', File::get($file->getRealPath())) ?: [];
            foreach ($lines as $lineNumber => $line) {
                foreach ($forbiddenPatterns as $pattern) {
                    if (str_contains($line, $pattern)) {
                        $violations[] = $file->getRelativePathname().':'.($lineNumber + 1).' contains '.$pattern;
                    }
                }
            }
        }

        self::assertSame([], $violations, implode(PHP_EOL, $violations));
    }
}
