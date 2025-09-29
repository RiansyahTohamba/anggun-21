# 1. install PHPUnit
composer require --dev phpunit/phpunit

# run the test code
vendor/bin/phpunit AHPFAHPTOPSISTest.php

# overview
Test Cases Overview:
1. testBalancedCriteriaComparison()

Tests equal importance of all criteria
Validates consistency and weight distribution
Ensures proper ranking based on alternative values

2. testHeightPrioritizedCriteria()

Realistic stunting assessment scenario
Tests Height > Weight > Age > Head Circumference priority
Validates that height-advantaged alternatives rank higher

3. testExtremeValues()

Tests with perfect (1.0) and worst (0.1) case scenarios
Validates proper handling of boundary conditions
Tests stunting classification accuracy

4. testMixedAttributeTypes()

Tests combination of benefit and cost criteria
Validates TOPSIS behavior with mixed attribute types
Ensures proper optimization direction handling

5. testLargeDataset()

Tests with 10 alternatives (children)
Validates scalability and performance
Ensures proper ranking distribution

6. testSingleAlternative()

Edge case testing with only one alternative
Validates graceful handling of minimal data

7. testInconsistentMatrix()

Tests with deliberately inconsistent pairwise comparisons
Validates AHP consistency detection (CR > 0.1)
Ensures system still produces results despite inconsistency

8. testStuntingClassificationBoundaries()

Tests classification thresholds:

Normal: ≥ 0.5
Mild Stunting: 0.25-0.499
Severe Stunting: < 0.25


Validates boundary condition handling

9. testWeightNormalization()

Validates that FAHP weights sum to 1.0
Ensures all weights are positive
Tests mathematical correctness

10. testRealisticChildNutritionScenario()

Most comprehensive test with WHO-based criteria
Tests realistic child nutrition assessment
Validates expected outcomes for different nutrition states