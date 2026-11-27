package shopease.tests.management;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 4: Test Case Design and Management -> 3. Test Planning and Estimation
 * Validates PERT three-point test effort estimation and QA Entry/Exit gate checks
 * for ShopEase release planning.
 */
public class TestPlanningAndEstimationTest {

    private record ModuleEstimate(String moduleName, double optimistic, double mostLikely, double pessimistic) {
        double expectedHours() {
            return (optimistic + 4.0 * mostLikely + pessimistic) / 6.0;
        }

        double stdDev() {
            return (pessimistic - optimistic) / 6.0;
        }
    }

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] TestPlanningAndEstimationTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        List<ModuleEstimate> plan = List.of(
                new ModuleEstimate("Auth & OTP Recovery", 3.0, 5.0, 9.0),       // E = 5.3333, SD = 1.0
                new ModuleEstimate("POS Cart & Checkout", 4.0, 7.0, 12.0),      // E = 7.3333, SD = 1.3333
                new ModuleEstimate("Inventory & Low Stock", 2.0, 3.0, 6.0),     // E = 3.3333, SD = 0.6667
                new ModuleEstimate("CSV & Closing Reports", 2.0, 4.0, 6.0),     // E = 4.0000, SD = 0.6667
                new ModuleEstimate("Security (XSS & Bcrypt)", 3.0, 5.0, 10.0)   // E = 5.5000, SD = 1.1667
        );

        double totalPertHours = 0.0;
        double sumVariance = 0.0;
        for (ModuleEstimate m : plan) {
            totalPertHours += m.expectedHours();
            double sd = m.stdDev();
            sumVariance += sd * sd;
        }

        double roundedPert = ShopEaseLogicModel.round2(totalPertHours);
        double combinedSd = Math.sqrt(sumVariance);
        double upper95Budget = ShopEaseLogicModel.round2(totalPertHours + 2.0 * combinedSd);
        double sprintQaCapacityHours = 40.0;

        // 1. Verify exact PERT total = 25.50 hrs
        if (check(Math.abs(roundedPert - 25.50) < 0.01,
                "PERT expected total effort == 25.50 hrs (got " + roundedPert + ")")) {
            passed++;
        } else {
            failed++;
        }

        // 2. Verify 95% confidence estimate (E + 2*SD) fits inside 40-hour sprint QA capacity
        if (check(upper95Budget <= sprintQaCapacityHours && upper95Budget > roundedPert,
                "95% confidence buffer fits sprint capacity (" + upper95Budget + " <= " + sprintQaCapacityHours + ")")) {
            passed++;
        } else {
            failed++;
        }

        // 3. Entry Criteria Gate: valid active product catalog + responsive calculation engine
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Mocha", 6.00, 2.20, 20, 5, true));
        boolean hasActiveProduct = catalog.values().stream().anyMatch(p -> p.active && p.stock > 0);
        CartResult entryProbe = ShopEaseLogicModel.calculateCart(
                Collections.singletonList(new CartLine(1, 1)), 0.0, catalog);
        if (check(hasActiveProduct && entryProbe != null && entryProbe.totalAmount == 6.00,
                "QA Entry Gate satisfied")) {
            passed++;
        } else {
            failed++;
        }

        // 4. Exit Criteria Gate: all P0 smoke assertions pass with zero blockers
        boolean exitSecurityPass = !ShopEaseLogicModel.escapeHtml("<b>").contains("<")
                && "'=1+1".equals(ShopEaseLogicModel.csvSanitize("=1+1"))
                && !ShopEaseLogicModel.isPasswordWithinBcryptLimit("x".repeat(80));
        if (check(exitSecurityPass, "QA Exit Gate satisfied (0 P0 security blockers)")) {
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
