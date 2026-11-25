package shopease.tests.management;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 4: Test Case Design and Management -> 1. Test Case Design Principles
 * Verifies atomicity, determinism, isolation, positive/negative coverage, and traceability
 * across ShopEase business logic.
 */
public class TestCaseDesignPrinciplesTest {

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] TestCaseDesignPrinciplesTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Cappuccino", 5.50, 2.00, 25, 5, true));
        catalog.put(2, new Product(2, "Archived Blend", 4.00, 1.50, 10, 2, false));

        // 1. Principle of Atomicity (one test asserts one distinct responsibility)
        if (check("'\"?\"".length() > 0 && "'=HYPERLINK(\"http://x\",\"click\")".equals(
                ShopEaseLogicModel.csvSanitize("=HYPERLINK(\"http://x\",\"click\")")),
                "P1: Atomicity - CSV sanitization check")) {
            passed++;
        } else {
            failed++;
        }

        if (check(ShopEaseLogicModel.isLowStock(5, 5) && !ShopEaseLogicModel.isLowStock(6, 5),
                "P1: Atomicity - Low stock threshold check")) {
            passed++;
        } else {
            failed++;
        }

        // 2. Principle of Determinism / Repeatability (identical input -> identical output across 5 runs)
        boolean deterministic = true;
        for (int runIdx = 0; runIdx < 5; runIdx++) {
            CartResult r = ShopEaseLogicModel.calculateCart(
                    Collections.singletonList(new CartLine(1, 2)),
                    1.50,
                    catalog
            );
            if (r.itemCount != 2 || r.subtotal != 11.0 || r.discountAmount != 1.50 || r.totalAmount != 9.50) {
                deterministic = false;
                break;
            }
        }
        if (check(deterministic, "P2: Determinism across 5 repeated cart runs")) {
            passed++;
        } else {
            failed++;
        }

        // 3. Principle of Isolation (invalid/negative inputs must not pollute valid runs)
        CartResult negativeRun = ShopEaseLogicModel.calculateCart(
                Arrays.asList(new CartLine(-9, 3), new CartLine(2, 2)),
                99.00,
                catalog
        );
        CartResult cleanRun = ShopEaseLogicModel.calculateCart(
                Collections.singletonList(new CartLine(1, 1)),
                0.0,
                catalog
        );
        if (check(negativeRun.itemCount == 0 && negativeRun.totalAmount == 0.0
                && cleanRun.itemCount == 1 && cleanRun.totalAmount == 5.50,
                "P3: Isolation between negative and clean cart executions")) {
            passed++;
        } else {
            failed++;
        }

        // 4. Positive & Negative Input Balance + Requirement Traceability tags
        Map<String, Boolean> reqChecks = new LinkedHashMap<>();
        reqChecks.put("REQ-POS-01", ShopEaseLogicModel.escapeHtml("Cafe Latte").equals("Cafe Latte"));
        reqChecks.put("REQ-SEC-01", ShopEaseLogicModel.escapeHtml("<img onerror=alert(1)>").contains("&lt;img"));
        reqChecks.put("REQ-AUTH-01", ShopEaseLogicModel.isPasswordWithinBcryptLimit("StrongPass123!"));
        reqChecks.put("REQ-AUTH-02", !ShopEaseLogicModel.isPasswordWithinBcryptLimit("A".repeat(73)));

        boolean allReqValid = !reqChecks.isEmpty() && !reqChecks.containsValue(false);
        if (check(allReqValid, "P4: Balanced positive/negative checks mapped to requirement IDs")) {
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
