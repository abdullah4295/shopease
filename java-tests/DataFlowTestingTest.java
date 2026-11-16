package shopease.tests;

import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Data Flow Testing (Def-Use Chains)
 * Traces definitions and uses of subtotal, itemCount, discountAmount, and totalAmount.
 */
public class DataFlowTestingTest {

    public static void main(String[] args) {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "AeroSound Pro", 149.00, 95.00, 18, 5, true));
        catalog.put(2, new Product(2, "SonicPulse Earbuds", 79.00, 45.00, 5, 5, true));

        // DU-Chain: def(0) -> loop accumulation (+298, +79 = 377) -> discount(17) -> total(360)
        CartResult res = ShopEaseLogicModel.calculateCart(
            List.of(new CartLine(1, 2), new CartLine(2, 1)),
            17.00,
            catalog
        );

        assertTrue(res.subtotal == 377.00, "DU($subtotal): expected 377.00, got " + res.subtotal);
        assertTrue(res.itemCount == 3, "DU($itemCount): expected 3, got " + res.itemCount);
        assertTrue(res.discountAmount == 17.00, "DU($discountAmount): expected 17.00, got " + res.discountAmount);
        assertTrue(res.totalAmount == 360.00, "DU($totalAmount): expected 360.00, got " + res.totalAmount);

        System.out.println("[PASS] DataFlowTestingTest (All 4 Def-Use chains verified)");
    }

    private static void assertTrue(boolean cond, String msg) {
        if (!cond) {
            System.err.println("[FAIL] " + msg);
            System.exit(1);
        }
    }
}
