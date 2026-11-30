<?php
namespace Tests\Support;
use Illuminate\Support\Facades\DB;
trait RequiredCardFields
{
    private function requiredCardFields(): array
    {
        $area = DB::table('areas')->value('id') ?? DB::table('areas')->insertGetId(['name' => 'Учебный район']);
        $district = DB::table('districts')->where('area_id', $area)->value('id') ?? DB::table('districts')->insertGetId(['name' => 'Учебный округ', 'area_id' => $area]);
        $type = DB::table('incident_types')->where('name', 'Происшествие')->value('id') ?? DB::table('incident_types')->insertGetId(['name' => 'Происшествие']);
        return ['district_id' => $district, 'incident_type_id' => $type];
    }
}
