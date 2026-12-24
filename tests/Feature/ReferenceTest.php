<?php

namespace Tests\Feature;

use App\Services\PlanView;
use App\Services\VzeTool;

/** Demodaten aus der Datenbank ergeben dieselben Werte wie der Prototyp (STF-P-02). */
final class ReferenceTest extends StaffingTestCase
{
    public function test_pensen_wie_im_prototyp(): void
    {
        $reference = json_decode((string) file_get_contents(base_path('tests/fixtures/reference.json')), true, flags: JSON_THROW_ON_ERROR);
        $calculator = (new PlanView($this->plan))->calculator;
        $checked = 0;
        foreach ($reference['expected']['workloads'] as $id => $expected) {
            $actual = $calculator->workload($this->member($reference['input']['people'][$id]['name'])->id);
            foreach (['lessons', 'teaching_hours', 'class_teacher_hours', 'additional_hours', 'workload_percent', 'other_percent', 'total_percent'] as $key) {
                if (array_key_exists($key, $expected)) {
                    $this->assertEqualsWithDelta($expected[$key], $actual[$key], 0.0001, "{$id} {$key}");
                    $checked++;
                }
            }
        }
        $this->assertGreaterThan(50, $checked);
    }

    public function test_ressourcen_wie_im_prototyp(): void
    {
        $reference = json_decode((string) file_get_contents(base_path('tests/fixtures/reference.json')), true, flags: JSON_THROW_ON_ERROR);
        $rows = array_column((new PlanView($this->plan))->resources(), null, 'code');
        foreach ($reference['expected']['resources'] as $id => $expected) {
            $row = $rows[$reference['input']['resources'][$id]['code']];
            foreach (['budget', 'required', 'planned'] as $key) {
                $this->assertEqualsWithDelta($expected[$key], $row[$key], 0.0001, "{$id} {$key}");
            }
        }
    }

    public function test_angaben_fuer_das_vze_tool(): void
    {
        $data = VzeTool::data(new PlanView($this->plan));
        $this->assertSame(['1A', '1B', '2A', '2B', '3A', '3B'], array_column($data['classes'], 'code'));
        $this->assertSame([38.0, 38.0, 37.0, 37.0, 22.0, 23.0], array_column($data['classes'], 'lessons'));
        $this->assertSame(2.0, $data['classes'][4]['pool_lessons']);
        $this->assertSame(12.0, $data['special_needs_lessons']);
        $this->assertSame([['name' => 'Petra Leitwerk', 'fte' => 0.52]], $data['principal']['people']);
        $this->assertSame([['lessons' => 24.0]], $data['substitutions']);
    }
}
