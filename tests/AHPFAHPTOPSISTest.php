<?php

use PHPUnit\Framework\TestCase;

// Include the original classes (assuming they are in the same file or required separately)
require_once __DIR__ . '/../src/ahp_classes.php';

class AHPFAHPTOPSISTest extends TestCase
{
    private $criteria_names;
    private $default_attributes;

    protected function setUp(): void
    {
        $this->criteria_names = array(
            'K1' => 'Tinggi Badan (Height)',
            'K2' => 'Berat Badan (Weight)', 
            'K3' => 'Umur (Age)',
            'K4' => 'Lingkar Kepala (Head Circumference)'
        );

        // All criteria are benefit type for child development
        $this->default_attributes = array(
            'K1' => 'benefit',
            'K2' => 'benefit',
            'K3' => 'benefit',
            'K4' => 'benefit'
        );
    }

    /**
     * Test Case 1: Balanced criteria comparison
     * All criteria have equal importance
     */
    public function testBalancedCriteriaComparison()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1),
            'K2' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1),
            'K3' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1),
            'K4' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1)
        );

        $rel_alternatif = array(
            'A1' => array('K1' => 0.8, 'K2' => 0.7, 'K3' => 0.9, 'K4' => 0.8),
            'A2' => array('K1' => 0.6, 'K2' => 0.5, 'K3' => 0.7, 'K4' => 0.6),
            'A3' => array('K1' => 0.9, 'K2' => 0.8, 'K3' => 0.8, 'K4' => 0.9)
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);
        $ahp = new AHP($fahp_topsis->konversi_kriteria);

        // Test AHP consistency
        $this->assertEquals('Konsisten', $ahp->konsistensi);
        $this->assertLessThanOrEqual(0.1, $ahp->CR);

        // Test FAHP weights (should be approximately equal for balanced criteria)
        foreach ($fahp_topsis->fahp->w_lokal as $weight) {
            $this->assertGreaterThan(0.2, $weight); // Each should be around 0.25
            $this->assertLessThan(0.3, $weight);
        }

        // Test TOPSIS results
        $this->assertArrayHasKey('A1', $fahp_topsis->balita);
        $this->assertArrayHasKey('A2', $fahp_topsis->balita);
        $this->assertArrayHasKey('A3', $fahp_topsis->balita);

        // A3 should have the highest score (best values across all criteria)
        $this->assertGreaterThan($fahp_topsis->balita['A1'], $fahp_topsis->balita['A3']);
        $this->assertGreaterThan($fahp_topsis->balita['A2'], $fahp_topsis->balita['A3']);
    }

    /**
     * Test Case 2: Height-prioritized criteria (Height > Weight > Age > Head Circumference)
     * Realistic scenario for stunting assessment
     */
    public function testHeightPrioritizedCriteria()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1,   'K2' => 3,   'K3' => 5,   'K4' => 7),
            'K2' => array('K1' => 1/3, 'K2' => 1,   'K3' => 3,   'K4' => 5), 
            'K3' => array('K1' => 1/5, 'K2' => 1/3, 'K3' => 1,   'K4' => 3),
            'K4' => array('K1' => 1/7, 'K2' => 1/5, 'K3' => 1/3, 'K4' => 1)
        );

        $rel_alternatif = array(
            'A1' => array('K1' => 0.9, 'K2' => 0.5, 'K3' => 0.6, 'K4' => 0.7), // High height, low others
            'A2' => array('K1' => 0.5, 'K2' => 0.9, 'K3' => 0.8, 'K4' => 0.9), // Low height, high others
            'A3' => array('K1' => 0.8, 'K2' => 0.8, 'K3' => 0.8, 'K4' => 0.8), // Balanced
            'A4' => array('K1' => 0.3, 'K2' => 0.3, 'K3' => 0.3, 'K4' => 0.3)  // Low all
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);
        $ahp = new AHP($fahp_topsis->konversi_kriteria);

        // Test AHP consistency
        $this->assertLessThanOrEqual(0.1, $ahp->CR);

        // Test criteria weights - K1 (Height) should have the highest weight
        $weights = $fahp_topsis->fahp->w_lokal;
        $this->assertGreaterThan($weights['K2'], $weights['K1']);
        $this->assertGreaterThan($weights['K3'], $weights['K2']);
        $this->assertGreaterThan($weights['K4'], $weights['K3']);

        // A1 should rank higher than A2 due to height priority
        $this->assertGreaterThan($fahp_topsis->balita['A2'], $fahp_topsis->balita['A1']);

        // A4 should have the lowest score
        $scores = $fahp_topsis->balita;
        $min_score = min($scores);
        $this->assertEquals($min_score, $scores['A4']);
    }

    /**
     * Test Case 3: Extreme values test
     * Testing with perfect and worst case scenarios
     */
    public function testExtremeValues()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 2, 'K3' => 3, 'K4' => 4),
            'K2' => array('K1' => 0.5, 'K2' => 1, 'K3' => 2, 'K4' => 3),
            'K3' => array('K1' => 1/3, 'K2' => 0.5, 'K3' => 1, 'K4' => 2),
            'K4' => array('K1' => 0.25, 'K2' => 1/3, 'K3' => 0.5, 'K4' => 1)
        );

        $rel_alternatif = array(
            'PERFECT' => array('K1' => 1.0, 'K2' => 1.0, 'K3' => 1.0, 'K4' => 1.0),
            'WORST' => array('K1' => 0.1, 'K2' => 0.1, 'K3' => 0.1, 'K4' => 0.1),
            'AVERAGE' => array('K1' => 0.5, 'K2' => 0.5, 'K3' => 0.5, 'K4' => 0.5)
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);

        // PERFECT should have the highest score
        $this->assertGreaterThan($fahp_topsis->balita['AVERAGE'], $fahp_topsis->balita['PERFECT']);
        $this->assertGreaterThan($fahp_topsis->balita['WORST'], $fahp_topsis->balita['PERFECT']);

        // WORST should have the lowest score
        $this->assertLessThan($fahp_topsis->balita['AVERAGE'], $fahp_topsis->balita['WORST']);
        $this->assertLessThan($fahp_topsis->balita['PERFECT'], $fahp_topsis->balita['WORST']);

        // Test stunting classification
        $this->assertEquals('normal', $fahp_topsis->stunting['PERFECT']);
        $this->assertEquals('Stunting', $fahp_topsis->stunting['WORST']);
    }

    /**
     * Test Case 4: Mixed attribute types (benefit and cost)
     * Testing with some criteria as cost (lower is better)
     */
    public function testMixedAttributeTypes()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 2, 'K3' => 1, 'K4' => 3),
            'K2' => array('K1' => 0.5, 'K2' => 1, 'K3' => 0.5, 'K4' => 2),
            'K3' => array('K1' => 1, 'K2' => 2, 'K3' => 1, 'K4' => 3),
            'K4' => array('K1' => 1/3, 'K2' => 0.5, 'K3' => 1/3, 'K4' => 1)
        );

        // Mix of benefit and cost attributes
        $mixed_attributes = array(
            'K1' => 'benefit', // Height (higher is better)
            'K2' => 'benefit', // Weight (higher is better)
            'K3' => 'cost',    // Age (lower might be better for some assessments)
            'K4' => 'benefit'  // Head Circumference (higher is better)
        );

        $rel_alternatif = array(
            'A1' => array('K1' => 0.8, 'K2' => 0.7, 'K3' => 0.9, 'K4' => 0.8),
            'A2' => array('K1' => 0.6, 'K2' => 0.5, 'K3' => 0.3, 'K4' => 0.6), // Low age (good for cost)
            'A3' => array('K1' => 0.9, 'K2' => 0.8, 'K3' => 0.8, 'K4' => 0.9)
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $mixed_attributes);

        // A2 might rank higher than expected due to low age (cost criterion)
        $this->assertArrayHasKey('A1', $fahp_topsis->balita);
        $this->assertArrayHasKey('A2', $fahp_topsis->balita);
        $this->assertArrayHasKey('A3', $fahp_topsis->balita);

        // All preference values should be between 0 and 1
        foreach ($fahp_topsis->balita as $score) {
            $this->assertGreaterThanOrEqual(0, $score);
            $this->assertLessThanOrEqual(1, $score);
        }
    }

    /**
     * Test Case 5: Large dataset with multiple alternatives
     */
    public function testLargeDataset()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 3, 'K3' => 5, 'K4' => 7),
            'K2' => array('K1' => 1/3, 'K2' => 1, 'K3' => 3, 'K4' => 5),
            'K3' => array('K1' => 1/5, 'K2' => 1/3, 'K3' => 1, 'K4' => 3),
            'K4' => array('K1' => 1/7, 'K2' => 1/5, 'K3' => 1/3, 'K4' => 1)
        );

        // Generate 10 children with random-like values
        $rel_alternatif = array();
        $test_values = [
            [0.9, 0.8, 0.9, 0.9], [0.7, 0.6, 0.7, 0.7], [0.5, 0.4, 0.5, 0.5],
            [0.8, 0.7, 0.8, 0.8], [0.6, 0.5, 0.6, 0.6], [0.4, 0.3, 0.4, 0.4],
            [0.3, 0.2, 0.3, 0.3], [0.85, 0.75, 0.85, 0.85], [0.65, 0.55, 0.65, 0.65],
            [0.45, 0.35, 0.45, 0.45]
        ];

        for ($i = 1; $i <= 10; $i++) {
            $values = $test_values[$i-1];
            $rel_alternatif["CHILD$i"] = array(
                'K1' => $values[0], 'K2' => $values[1], 
                'K3' => $values[2], 'K4' => $values[3]
            );
        }

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);
        $ahp = new AHP($fahp_topsis->konversi_kriteria);

        // Test that all children are processed
        $this->assertCount(10, $fahp_topsis->balita);
        $this->assertCount(10, $fahp_topsis->stunting);

        // Test consistency
        $this->assertLessThanOrEqual(0.1, $ahp->CR);

        // Test that rankings are properly distributed
        $ranks = get_rank($fahp_topsis->balita);
        $this->assertCount(10, $ranks);
        
        // Check that ranks are from 1 to 10
        $rank_values = array_values($ranks);
        sort($rank_values);
        $this->assertEquals(range(1, 10), $rank_values);

        // CHILD1 should have the highest score (best values)
        $max_score = max($fahp_topsis->balita);
        $this->assertEquals($max_score, $fahp_topsis->balita['CHILD1']);

        // CHILD7 should have the lowest score (worst values)
        $min_score = min($fahp_topsis->balita);
        $this->assertEquals($min_score, $fahp_topsis->balita['CHILD7']);
    }

    /**
     * Test Case 6: Edge case - Single alternative
     */
    public function testSingleAlternative()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 2, 'K3' => 3, 'K4' => 4),
            'K2' => array('K1' => 0.5, 'K2' => 1, 'K3' => 2, 'K4' => 3),
            'K3' => array('K1' => 1/3, 'K2' => 0.5, 'K3' => 1, 'K4' => 2),
            'K4' => array('K1' => 0.25, 'K2' => 1/3, 'K3' => 0.5, 'K4' => 1)
        );

        $rel_alternatif = array(
            'SINGLE' => array('K1' => 0.7, 'K2' => 0.6, 'K3' => 0.8, 'K4' => 0.7)
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);

        // Should handle single alternative gracefully
        $this->assertArrayHasKey('SINGLE', $fahp_topsis->balita);
        $this->assertIsFloat($fahp_topsis->balita['SINGLE']);
        $this->assertGreaterThanOrEqual(0, $fahp_topsis->balita['SINGLE']);
        $this->assertLessThanOrEqual(1, $fahp_topsis->balita['SINGLE']);
    }

    /**
     * Test Case 7: Inconsistent matrix test
     */
    public function testInconsistentMatrix()
    {
        // Create an inconsistent pairwise comparison matrix
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 9, 'K3' => 5, 'K4' => 2),
            'K2' => array('K1' => 1/9, 'K2' => 1, 'K3' => 7, 'K4' => 8),
            'K3' => array('K1' => 1/5, 'K2' => 1/7, 'K3' => 1, 'K4' => 9),
            'K4' => array('K1' => 1/2, 'K2' => 1/8, 'K3' => 1/9, 'K4' => 1)
        );

        $rel_alternatif = array(
            'A1' => array('K1' => 0.7, 'K2' => 0.6, 'K3' => 0.8, 'K4' => 0.7),
            'A2' => array('K1' => 0.5, 'K2' => 0.4, 'K3' => 0.6, 'K4' => 0.5)
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);
        $ahp = new AHP($fahp_topsis->konversi_kriteria);

        // Should detect inconsistency
        $this->assertGreaterThan(0.1, $ahp->CR);
        $this->assertEquals('Tidak Konsisten', $ahp->konsistensi);

        // But should still produce results
        $this->assertArrayHasKey('A1', $fahp_topsis->balita);
        $this->assertArrayHasKey('A2', $fahp_topsis->balita);
    }

    /**
     * Test Case 8: Stunting classification boundaries
     */
    public function testStuntingClassificationBoundaries()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1),
            'K2' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1),
            'K3' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1),
            'K4' => array('K1' => 1, 'K2' => 1, 'K3' => 1, 'K4' => 1)
        );

        // Create alternatives with scores around the classification boundaries
        $rel_alternatif = array(
            'NORMAL_HIGH' => array('K1' => 0.8, 'K2' => 0.8, 'K3' => 0.8, 'K4' => 0.8),    // Should be > 0.5
            'NORMAL_LOW' => array('K1' => 0.65, 'K2' => 0.65, 'K3' => 0.65, 'K4' => 0.65), // Should be around 0.5
            'STUNTING_HIGH' => array('K1' => 0.45, 'K2' => 0.45, 'K3' => 0.45, 'K4' => 0.45), // Should be 0.25-0.5
            'STUNTING_LOW' => array('K1' => 0.3, 'K2' => 0.3, 'K3' => 0.3, 'K4' => 0.3),   // Should be around 0.25
            'SEVERE' => array('K1' => 0.15, 'K2' => 0.15, 'K3' => 0.15, 'K4' => 0.15)     // Should be < 0.25
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);

        // Test classification boundaries
        $this->assertEquals('normal', $fahp_topsis->stunting['NORMAL_HIGH']);
        $this->assertTrue($fahp_topsis->balita['NORMAL_HIGH'] >= 0.5);

        $this->assertEquals('Stunting', $fahp_topsis->stunting['SEVERE']);
        $this->assertTrue($fahp_topsis->balita['SEVERE'] < 0.25);

        // Test ordering
        $this->assertGreaterThan($fahp_topsis->balita['NORMAL_LOW'], $fahp_topsis->balita['NORMAL_HIGH']);
        $this->assertGreaterThan($fahp_topsis->balita['STUNTING_HIGH'], $fahp_topsis->balita['NORMAL_LOW']);
        $this->assertGreaterThan($fahp_topsis->balita['STUNTING_LOW'], $fahp_topsis->balita['STUNTING_HIGH']);
        $this->assertGreaterThan($fahp_topsis->balita['SEVERE'], $fahp_topsis->balita['STUNTING_LOW']);
    }

    /**
     * Test Case 9: Weight normalization test
     */
    public function testWeightNormalization()
    {
        $rel_kriteria = array(
            'K1' => array('K1' => 1, 'K2' => 3, 'K3' => 5, 'K4' => 7),
            'K2' => array('K1' => 1/3, 'K2' => 1, 'K3' => 3, 'K4' => 5),
            'K3' => array('K1' => 1/5, 'K2' => 1/3, 'K3' => 1, 'K4' => 3),
            'K4' => array('K1' => 1/7, 'K2' => 1/5, 'K3' => 1/3, 'K4' => 1)
        );

        $rel_alternatif = array(
            'A1' => array('K1' => 0.7, 'K2' => 0.6, 'K3' => 0.8, 'K4' => 0.7)
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);

        // Test that weights sum to 1
        $weight_sum = array_sum($fahp_topsis->fahp->w_lokal);
        $this->assertEqualsWithDelta(1.0, $weight_sum, 0.0001);

        // Test that all weights are positive
        foreach ($fahp_topsis->fahp->w_lokal as $weight) {
            $this->assertGreaterThan(0, $weight);
            $this->assertLessThan(1, $weight);
        }
    }

    /**
     * Test Case 10: Performance test with realistic child nutrition data
     */
    public function testRealisticChildNutritionScenario()
    {
        // Realistic criteria comparison based on WHO stunting guidelines
        $rel_kriteria = array(
            'K1' => array('K1' => 1,   'K2' => 2,   'K3' => 4,   'K4' => 3), // Height most important
            'K2' => array('K1' => 0.5, 'K2' => 1,   'K3' => 3,   'K4' => 2), // Weight second
            'K3' => array('K1' => 0.25,'K2' => 1/3, 'K3' => 1,   'K4' => 0.5), // Age less critical
            'K4' => array('K1' => 1/3, 'K2' => 0.5, 'K3' => 2,   'K4' => 1)  // Head circumference moderate
        );

        // Realistic child data (normalized Z-scores)
        $rel_alternatif = array(
            'HEALTHY_CHILD' => array('K1' => 0.85, 'K2' => 0.80, 'K3' => 0.90, 'K4' => 0.85),
            'MILD_STUNTED' => array('K1' => 0.45, 'K2' => 0.60, 'K3' => 0.70, 'K4' => 0.55),
            'SEVERE_STUNTED' => array('K1' => 0.20, 'K2' => 0.25, 'K3' => 0.30, 'K4' => 0.25),
            'UNDERWEIGHT' => array('K1' => 0.60, 'K2' => 0.30, 'K3' => 0.75, 'K4' => 0.65),
            'NORMAL_VARIANT' => array('K1' => 0.70, 'K2' => 0.75, 'K3' => 0.65, 'K4' => 0.70)
        );

        $fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $this->default_attributes);
        $ahp = new AHP($fahp_topsis->konversi_kriteria);

        // Test realistic expectations
        $this->assertEquals('normal', $fahp_topsis->stunting['HEALTHY_CHILD']);
        $this->assertEquals('Stunting', $fahp_topsis->stunting['SEVERE_STUNTED']);
        
        // Healthy child should rank highest
        $scores = $fahp_topsis->balita;
        arsort($scores);
        $highest_scoring = array_key_first($scores);
        $this->assertEquals('HEALTHY_CHILD', $highest_scoring);

        // Severe stunted should rank lowest
        $lowest_scoring = array_key_last($scores);
        $this->assertEquals('SEVERE_STUNTED', $lowest_scoring);

        // Test consistency for realistic data
        $this->assertLessThanOrEqual(0.1, $ahp->CR, 'Realistic criteria should be consistent');

        // Height should have the highest weight
        $weights = $fahp_topsis->fahp->w_lokal;
        $max_weight = max($weights);
        $height_weight = $weights['K1'];
        $this->assertEquals($max_weight, $height_weight, 'Height should have maximum weight');
    }
}
?>