package shopease.tests.debugging;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 5: Debugging -> 1. Debugging Process
 * Exercises the structured 5-step debugging lifecycle:
 * Reproduce -> Isolate -> Root Cause Analysis -> Apply Fix -> Regression Verify.
 */
public class DebuggingProcessTest {

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] DebuggingProcessTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    private static double buggyCalculateTotal(double subtotal, double rawDiscount) {
        // Defect: directly subtracts unvalidated discount (allows negative total or negative discount inflation)
        return ShopEaseLogicModel.round2(subtotal - rawDiscount);
    }

    private static double fixedCalculateTotal(double subtotal, double rawDiscount) {
        double safeDiscount = Math.min(Math.max(0.0, rawDiscount), subtotal);
        return ShopEaseLogicModel.round2(subtotal - safeDiscount);
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Espresso", 5.00, 1.80, 30, 5, true));
        List<CartLine> cart = Collections.singletonList(new CartLine(1, 2)); // subtotal = 10.00

        // Step 1: Reproduce defect on over-discount & negative-discount inputs
        double reproOverDiscount = buggyCalculateTotal(10.00, 15.00);
        double reproNegativeDiscount = buggyCalculateTotal(10.00, -2.00);
        if (check(reproOverDiscount == -5.00 && reproNegativeDiscount == 12.00,
                "Step 1 (Reproduce): Unclamped discount bug reproduced")) {
            passed++;
        } else {
            failed++;
        }

        // Step 2: Isolate failing condition vs oracle ShopEaseLogicModel.calculateCart
        CartResult expectedOver = ShopEaseLogicModel.calculateCart(cart, 15.00, catalog);
        CartResult expectedNeg = ShopEaseLogicModel.calculateCart(cart, -2.00, catalog);
        boolean isolatedDiff = (reproOverDiscount != expectedOver.totalAmount)
                && (reproNegativeDiscount != expectedNeg.totalAmount);
        if (check(isolatedDiff, "Step 2 (Isolate): Exact failing inputs isolated against model")) {
            passed++;
        } else {
            failed++;
        }

        // Step 3 & 4: Root cause identified (missing clamp) & fix verified against multiple inputs
        double fixedNormal = fixedCalculateTotal(10.00, 2.50);
        double fixedOver = fixedCalculateTotal(10.00, 15.00);
        double fixedNeg = fixedCalculateTotal(10.00, -2.00);
        if (check(fixedNormal == 7.50 && fixedOver == 0.00 && fixedNeg == 10.00,
                "Step 3-4 (Root Cause & Fix): Discount clamp fix passes all edge inputs")) {
            passed++;
        } else {
            failed++;
        }

        // Step 5: Regression verification against authoritative ShopEaseLogicModel
        CartResult expectedNormal = ShopEaseLogicModel.calculateCart(cart, 2.50, catalog);
        if (check(fixedNormal == expectedNormal.totalAmount
                && fixedOver == expectedOver.totalAmount
                && fixedNeg == expectedNeg.totalAmount,
                "Step 5 (Regression Verify): Fixed output matches ShopEaseLogicModel with 0 regressions")) {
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
