<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$sched = App\Models\ExamSchedule::find(5) ?? App\Models\ExamSchedule::first();
$gen = app(App\Services\ProctoringScheduleGeneratorService::class);
$data = $sched->schedule_data ?? [];

echo "=== SECTOR COVERS (sample) ===\n";
$covers = $gen->buildSectorCovers($data, null);
foreach ([0, 10] as $idx) {
    if (!isset($covers[$idx])) continue;
    $labels = array_column($covers[$idx]['grades'] ?? [], 'label');
    echo "Cover #$idx ({$covers[$idx]['time']}): " . implode(' | ', $labels) . "\n";
}

echo "\n=== BOOKLET LOGS (sample) ===\n";
$logs = $gen->buildBookletLogs($data, null);
$seenSlots = [];
foreach ($logs as $p) {
    $sid = $p['slot_id'];
    if (isset($seenSlots[$sid])) continue;
    $seenSlots[$sid] = true;
    $stages = array_column($p['subject_lines'] ?? [], 'stage');
    echo "Slot $sid ({$p['time']}): summary={$p['stages_summary']} | stages=" . implode(' , ', $stages) . "\n";
}
