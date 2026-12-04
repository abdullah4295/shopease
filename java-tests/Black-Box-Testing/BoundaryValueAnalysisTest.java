package shopease.tests.blackbox;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Black-Box Testing: 2. Boundary Value Analysis (BVA)
 */
public class BoundaryValueAnalysisTest {

    public static void main(String[] args) {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(2, new Product(2, "SonicPulse Earbuds", 79.00, 45.00, 5, 5, true));

        // Quantity boundaries: 0 (min-1), 1 (min)
        assertCond(ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 0)), 0.0, catalog).itemCount == 1, "BVA Qty=0");
        assertCond(ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), 0.0, catalog).itemCount == 1, "BVA Qty=1");

        // Discount boundaries around 0 and subtotal (79.00)
        assertCond(ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), -0.01, catalog).discountAmount == 0.00, "BVA Disc=-0.01");
        assertCond(ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), 79.00, catalog).totalAmount == 0.00, "BVA Disc==subtotal");
        assertCond(ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), 79.01, catalog).discountAmount == 79.00, "BVA Disc=subtotal+0.01");

        // Low-stock threshold boundaries: 5 (==threshold), 6 (threshold+1)
        assertCond(ShopEaseLogicModel.isLowStock(5, 5), "BVA LowStock=5");
        assertCond(!ShopEaseLogicModel.isLowStock(6, 5), "BVA LowStock=6");

        // Bcrypt password byte length boundary: 72 vs 73
        assertCond(ShopEaseLogicModel.isPasswordWithinBcryptLimit("A".repeat(72)), "BVA Password=72 bytes");
        assertCond(!ShopEaseLogicModel.isPasswordWithinBcryptLimit("A".repeat(73)), "BVA Password=73 bytes");

        System.out.println("[PASS] BoundaryValueAnalysisTest (All 9 boundaries verified)");
    }

    private static void assertCond(boolean c, String msg) {
        if (!c) {
            System.err.println("[FAIL] " + msg);
            System.exit(1);
        }
    }
}
