package shopease.tests.automation;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 6: Test Automation -> 4. Benefits and Limitations of Automation
 * Demonstrates high-speed zero-fatigue batch execution (500 iterations) alongside
 * an explicit suitability classifier contrasting automatable vs human-judgment QA scenarios.
 */
public class BenefitsAndLimitationsOfAutomationTest {

    private record QaScenario(
            String name,
            boolean stableRequirements,
            boolean deterministicOracle,
            boolean highRepetition,
            boolean subjectiveUiJudgment
    ) {
        String recommendedStrategy() {
            if (stableRequirements && deterministicOracle && highRepetition && !subjectiveUiJudgment) {
                return "SUITABLE_FOR_AUTOMATION";
            }
            return "REQUIRES_HUMAN_TESTING";
        }
    }

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] BenefitsAndLimitationsOfAutomationTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Flat White", 4.50, 1.40, 30, 5, true));

        // 1. Benefit: High-speed throughput & zero fatigue across 500 regression iterations (2,500 checks)
        long startNs = System.nanoTime();
        boolean batchAccurate = true;
        for (int i = 0; i < 500; i++) {
            CartResult cart = ShopEaseLogicModel.calculateCart(
                    Collections.singletonList(new CartLine(1, 2)), 1.50, catalog);
            if (cart.totalAmount != 7.50
                    || !"'=1+2".equals(ShopEaseLogicModel.csvSanitize("=1+2"))
                    || !"&lt;script&gt;".equals(ShopEaseLogicModel.escapeHtml("<script>"))
                    || !ShopEaseLogicModel.isLowStock(2, 5)
                    || ShopEaseLogicModel.isPasswordWithinBcryptLimit("x".repeat(75))) {
                batchAccurate = false;
                break;
            }
        }
        long elapsedMs = (System.nanoTime() - startNs) / 1_000_000L;

        if (check(batchAccurate && elapsedMs < 500L,
                "500 regression batches finished accurately in " + elapsedMs + " ms (< 500 ms limit)")) {
            passed++;
        } else {
            failed++;
        }

        // 2. Limitation: Automation cannot judge aesthetic layout or rapidly shifting ad-hoc prototypes
        List<QaScenario> scenarios = List.of(
                new QaScenario("POS Cart Discount Regression", true, true, true, false),
                new QaScenario("CSV Injection & XSS Sanitization", true, true, true, false),
                new QaScenario("72-Byte Bcrypt Password Limit", true, true, true, false),
                new QaScenario("Exploratory Coffee Theme Aesthetics", true, false, false, true),
                new QaScenario("Unstable Draft UI Prototype", false, false, false, true)
        );

        boolean classificationOk = "SUITABLE_FOR_AUTOMATION".equals(scenarios.get(0).recommendedStrategy())
                && "SUITABLE_FOR_AUTOMATION".equals(scenarios.get(1).recommendedStrategy())
                && "SUITABLE_FOR_AUTOMATION".equals(scenarios.get(2).recommendedStrategy())
                && "REQUIRES_HUMAN_TESTING".equals(scenarios.get(3).recommendedStrategy())
                && "REQUIRES_HUMAN_TESTING".equals(scenarios.get(4).recommendedStrategy());

        if (check(classificationOk,
                "Automation suitability boundary accurately separates automatable vs human-judgment work")) {
            passed++;
        } else {
            failed++;
        }

        return new int[]{passed, failed};
    }

    private static boolean check(boolean cond, String label) {
        if (!cond) {
            System.err.println("[FAIL] " + label);
            return false;
        }
        return true;
    }
}
