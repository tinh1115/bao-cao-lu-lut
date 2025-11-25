<?php

class m241124_000002_seed_sample_reports extends CDbMigration
{
    public function up()
    {
        // Sample report 1 - Housing damage
        $this->insert('reports', array(
            'user_id' => 2, // demo user
            'title' => 'Severe Flooding - Residential Area',
            'description' => 'Multiple houses affected by flood waters. Residents evacuated to temporary shelters. Water level reached 2 meters in some areas.',
            'category' => 'housing',
            'location_lat' => 1.3521,
            'location_lng' => 103.8198,
            'address' => '123 Flood Street, Singapore',
            'status' => 'submitted',
            'data_json' => json_encode(array(
                'houses_affected' => 45,
                'estimated_damage' => 250000,
                'people_displaced' => 120,
                'water_level' => 2.0,
            )),
            'is_public' => 1,
        ));

        // Sample report 2 - Crop damage
        $this->insert('reports', array(
            'user_id' => 2,
            'title' => 'Paddy Fields Submerged',
            'description' => 'Flood waters have submerged approximately 50 hectares of rice paddy fields. Crop loss estimated at 80%.',
            'category' => 'crop',
            'location_lat' => 1.3000,
            'location_lng' => 103.8000,
            'address' => 'Rural District, Singapore',
            'status' => 'inspected',
            'data_json' => json_encode(array(
                'area_affected_hectares' => 50,
                'crop_type' => 'rice',
                'loss_percentage' => 80,
                'estimated_loss' => 150000,
            )),
            'is_public' => 1,
        ));

        // Sample report 3 - Infrastructure
        $this->insert('reports', array(
            'user_id' => 2,
            'title' => 'Road Bridge Structural Damage',
            'description' => 'Main bridge connecting two districts shows cracks and structural weakness after flood. Requires immediate inspection and repair.',
            'category' => 'infrastructure',
            'location_lat' => 1.3200,
            'location_lng' => 103.8500,
            'address' => 'Main Highway Bridge, Singapore',
            'status' => 'verified',
            'data_json' => json_encode(array(
                'structure_type' => 'bridge',
                'damage_level' => 'severe',
                'repair_cost_estimate' => 500000,
                'closure_required' => true,
            )),
            'is_public' => 1,
        ));
    }

    public function down()
    {
        $this->delete('reports', 'user_id = 2');
    }
}
