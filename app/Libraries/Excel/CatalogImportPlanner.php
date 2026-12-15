<?php

namespace App\Libraries\Excel;

/**
 * Pure planning for catalog imports: decides create/update/skip per row
 * against a snapshot of existing items (by normalized name) plus rows
 * created earlier in the same file. No DB access.
 */
class CatalogImportPlanner
{
    public static function normalizeName(string $name): string
    {
        $collapsed = (string) preg_replace('/\s+/', ' ', trim($name));

        return function_exists('mb_strtolower') ? mb_strtolower($collapsed) : strtolower($collapsed);
    }

    /**
     * @param list<array{row:int,data:array}> $validRows validated rows in file order
     * @param array<string, list<array{id:int,name:string}>> $existingByNormName snapshot map
     * @return array{actions: list<array>, errors: list<array{row:int,field:string,message:string,value:string}>,
     *               summary: array{created_rows:int,updated_rows:int,skipped_rows:int}}
     */
    public static function plan(array $validRows, array $existingByNormName, string $duplicateAction): array
    {
        $map = $existingByNormName;
        $actions = [];
        $errors = [];
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($validRows as $i => $entry) {
            $data = $entry['data'];
            $norm = self::normalizeName((string) $data['name']);

            if (str_starts_with($norm, 'example')) {
                $errors[] = [
                    'row' => $entry['row'],
                    'field' => 'name',
                    'message' => 'This looks like the template EXAMPLE row. Delete it from your file before importing.',
                    'value' => mb_substr((string) $data['name'], 0, 80),
                ];
                $actions[] = ['row' => $entry['row'], 'action' => 'error', 'data' => $data];
                continue;
            }
            $matches = $map[$norm] ?? [];

            if (count($matches) > 1) {
                $errors[] = [
                    'row' => $entry['row'],
                    'field' => 'name',
                    'message' => 'Ambiguous: ' . count($matches) . ' existing items named "' . $data['name'] . '". Rename or merge them first.',
                    'value' => mb_substr((string) $data['name'], 0, 80),
                ];
                $actions[] = ['row' => $entry['row'], 'action' => 'error', 'data' => $data];
                continue;
            }

            if (count($matches) === 1) {
                $target = $matches[0];
                if ($duplicateAction === 'skip') {
                    $skipped++;
                    $actions[] = ['row' => $entry['row'], 'action' => 'skip', 'data' => $data];
                } elseif ($duplicateAction === 'create') {
                    $temp = 'new:' . $i;
                    $map[$norm][] = ['id' => null, 'temp' => $temp, 'name' => $data['name']];
                    $created++;
                    $actions[] = ['row' => $entry['row'], 'action' => 'create', 'temp' => $temp, 'data' => $data];
                } else { // update (default)
                    $updated++;
                    $actions[] = [
                        'row' => $entry['row'],
                        'action' => 'update',
                        'target_id' => $target['id'] ?? null,
                        'target_temp' => $target['temp'] ?? null,
                        'data' => $data,
                    ];
                }
                continue;
            }

            $temp = 'new:' . $i;
            $map[$norm][] = ['id' => null, 'temp' => $temp, 'name' => $data['name']];
            $created++;
            $actions[] = ['row' => $entry['row'], 'action' => 'create', 'temp' => $temp, 'data' => $data];
        }

        return [
            'actions' => $actions,
            'errors' => $errors,
            'summary' => [
                'created_rows' => $created,
                'updated_rows' => $updated,
                'skipped_rows' => $skipped,
            ],
        ];
    }
}
