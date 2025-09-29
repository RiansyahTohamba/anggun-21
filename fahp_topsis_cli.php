<?php
// Include the original classes (assuming they are in ahp_classes.php)
require_once __DIR__ . '/ahp_classes.php';

// Sample data functions
function get_rel_kriteria() {
    // Criteria comparison matrix for child nutrition evaluation
    // K1: Height (Tinggi Badan), K2: Weight (Berat Badan), K3: Age (Umur), K4: Head Circumference (Lingkar Kepala)
    return array(
        'K1' => array('K1' => 1,   'K2' => 3,   'K3' => 5,   'K4' => 7),
        'K2' => array('K1' => 1/3, 'K2' => 1,   'K3' => 3,   'K4' => 5), 
        'K3' => array('K1' => 1/5, 'K2' => 1/3, 'K3' => 1,   'K4' => 3),
        'K4' => array('K1' => 1/7, 'K2' => 1/5, 'K3' => 1/3, 'K4' => 1)
    );
}

function get_rel_alternatif() {
    // Alternative data for children (stunting assessment)
    // Values represent normalized scores for each criteria
    return array(
        'A1' => array('K1' => 0.8, 'K2' => 0.7, 'K3' => 0.9, 'K4' => 0.8), // Child 1
        'A2' => array('K1' => 0.6, 'K2' => 0.5, 'K3' => 0.7, 'K4' => 0.6), // Child 2  
        'A3' => array('K1' => 0.9, 'K2' => 0.8, 'K3' => 0.8, 'K4' => 0.9), // Child 3
        'A4' => array('K1' => 0.4, 'K2' => 0.3, 'K3' => 0.5, 'K4' => 0.4), // Child 4
        'A5' => array('K1' => 0.7, 'K2' => 0.6, 'K3' => 0.6, 'K4' => 0.7)  // Child 5
    );
}

// Define criteria names and attributes
$KRITERIA = array(
    'K1' => 'Tinggi Badan (Height)',
    'K2' => 'Berat Badan (Weight)', 
    'K3' => 'Umur (Age)',
    'K4' => 'Lingkar Kepala (Head Circumference)'
);

// CLI Implementation
echo "=============================================================\n";
echo "       AHP-FAHP-TOPSIS Decision Support System\n";
echo "           Child Nutrition Assessment System\n";
echo "=============================================================\n\n";

// Get sample data
$rel_kriteria = get_rel_kriteria();

// Set all criteria as benefit (higher is better for child development)
$atribut = array();
foreach ($KRITERIA as $key => $val) {
    $atribut[$key] = 'benefit';
}

$rel_alternatif = get_rel_alternatif();

echo "1. CRITERIA COMPARISON MATRIX\n";
echo "-------------------------------------------------------------\n";
printf("%-4s", "");
foreach ($KRITERIA as $key => $val) {
    printf("%-8s", $key);
}
echo "\n";

foreach ($rel_kriteria as $key => $val) {
    printf("%-4s", $key);
    foreach ($val as $k => $v) {
        printf("%-8.3f", $v);
    }
    echo "\n";
}

echo "\n2. CRITERIA DEFINITIONS\n";
echo "-------------------------------------------------------------\n";
foreach ($KRITERIA as $key => $val) {
    echo "$key: $val (Attribute: {$atribut[$key]})\n";
}

echo "\n3. ALTERNATIVE DATA (CHILDREN)\n";
echo "-------------------------------------------------------------\n";
printf("%-6s", "Child");
foreach ($KRITERIA as $key => $val) {
    printf("%-8s", $key);
}
echo "\n";

foreach ($rel_alternatif as $key => $val) {
    printf("%-6s", $key);
    foreach ($val as $k => $v) {
        printf("%-8.3f", $v);
    }
    echo "\n";
}

// Execute FAHP-TOPSIS
echo "\n4. PROCESSING WITH FAHP-TOPSIS...\n";
echo "-------------------------------------------------------------\n";

$fahp_topsis = new FAHPTOPSIS($rel_kriteria, $rel_alternatif, $atribut);
$ahp = new AHP($fahp_topsis->konversi_kriteria);

echo "✓ FAHP processing completed\n";
echo "✓ TOPSIS processing completed\n";
echo "✓ AHP consistency check completed\n";

echo "\n5. AHP CONSISTENCY CHECK\n";
echo "-------------------------------------------------------------\n";
echo "Consistency Index (CI): " . number_format($ahp->CI, 4) . "\n";
echo "Consistency Ratio (CR): " . number_format($ahp->CR, 4) . "\n";
echo "Matrix Consistency: " . $ahp->konsistensi . "\n";
if ($ahp->CR <= 0.1) {
    echo "✓ The pairwise comparison matrix is consistent (CR ≤ 0.1)\n";
} else {
    echo "✗ The pairwise comparison matrix is inconsistent (CR > 0.1)\n";
}

echo "\n6. CRITERIA WEIGHTS (FAHP)\n";
echo "-------------------------------------------------------------\n";
foreach ($fahp_topsis->fahp->w_lokal as $key => $val) {
    echo "$key ({$KRITERIA[$key]}): " . number_format($val, 4) . " (" . number_format($val * 100, 2) . "%)\n";
}

echo "\n7. TOPSIS PREFERENCE VALUES\n";
echo "-------------------------------------------------------------\n";
foreach ($fahp_topsis->balita as $key => $val) {
    echo "$key: " . number_format($val, 4) . "\n";
}

echo "\n8. RANKING RESULTS\n";
echo "-------------------------------------------------------------\n";
printf("%-6s %-10s %-12s %-15s\n", "Rank", "Child", "Score", "Status");
echo "-------------------------------------------------------------\n";

// Sort by preference value (descending)
$sorted_results = $fahp_topsis->balita;
arsort($sorted_results);

$rank = 1;
foreach ($sorted_results as $child => $score) {
    $status = $fahp_topsis->stunting[$child];
    $status_color = ($status == 'normal') ? '✓' : (($status == 'stunting') ? '⚠' : '✗');
    printf("%-6d %-10s %-12s %s %-13s\n", $rank++, $child, number_format($score, 4), $status_color, ucfirst($status));
}

echo "\n9. DETAILED ANALYSIS\n";
echo "-------------------------------------------------------------\n";
$normal_count = 0;
$stunting_count = 0;
$severe_stunting_count = 0;

foreach ($fahp_topsis->stunting as $status) {
    if ($status == 'normal') $normal_count++;
    elseif ($status == 'stunting') $stunting_count++;
    else $severe_stunting_count++;
}

echo "Total Children Assessed: " . count($fahp_topsis->stunting) . "\n";
echo "Normal Nutrition: $normal_count children\n";
echo "Mild Stunting: $stunting_count children\n";
echo "Severe Stunting: $severe_stunting_count children\n";

$percentage_normal = ($normal_count / count($fahp_topsis->stunting)) * 100;
echo "\nNormal Nutrition Rate: " . number_format($percentage_normal, 1) . "%\n";

echo "\n10. INTERPRETATION\n";
echo "-------------------------------------------------------------\n";
echo "Score Interpretation:\n";
echo "• ≥ 0.5000: Normal nutrition status\n";
echo "• 0.2500 - 0.4999: Mild stunting risk\n";
echo "• < 0.2500: Severe stunting risk\n\n";

echo "Criteria Priority (from highest to lowest):\n";
$sorted_weights = $fahp_topsis->fahp->w_lokal;
arsort($sorted_weights);
$priority = 1;
foreach ($sorted_weights as $key => $weight) {
    echo "$priority. $key ({$KRITERIA[$key]}): " . number_format($weight * 100, 2) . "%\n";
    $priority++;
}

echo "\n=============================================================\n";
echo "                    Analysis Complete\n";
echo "=============================================================\n";

// Optional: Save results to file
$output_file = 'fahp_topsis_results.txt';
ob_start();
echo "FAHP-TOPSIS Analysis Results\n";
echo "Generated on: " . date('Y-m-d H:i:s') . "\n\n";

echo "Final Rankings:\n";
foreach ($sorted_results as $child => $score) {
    echo "$child: " . number_format($score, 4) . " ({$fahp_topsis->stunting[$child]})\n";
}

$content = ob_get_clean();
file_put_contents($output_file, $content);
echo "\n📄 Results saved to: $output_file\n";
?>