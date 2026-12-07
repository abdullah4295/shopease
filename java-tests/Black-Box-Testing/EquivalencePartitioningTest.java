package shopease.tests.blackbox;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Black-Box Testing: 1. Equivalence Partitioning (EP)
 */
public class EquivalencePartitioningTest {

    public static void main(String[] args) {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "AeroSound Pro", 149.00, 95.00, 18, 5, true));
        catalog.put(3, new Product(3, "Archived Item", 50.00, 20.00, 10, 3, false));

        // Partition P1: Negative Discount (<0) -> clamped to 0.00
        CartResult p1 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), -25.00, catalog);
        assertCond(p1.discountAmount == 0.00 && p1.totalAmount == 149.00, "Discount Partition P1 (<0)");

        // Partition P2: Valid Discount [0, subtotal]
        CartResult p2 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 2)), 20.00, catalog);
        assertCond(p2.discountAmount == 20.00 && p2.totalAmount == 278.00, "Discount Partition P2 (0..subtotal)");

        // Partition P3: Excessive Discount (>subtotal) -> capped at subtotal
        CartResult p3 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), 999.00, catalog);
        assertCond(p3.discountAmount == 149.00 && p3.totalAmount == 0.00, "Discount Partition P3 (>subtotal)");

        // Partition P4: Invalid Product ID (<=0) & Inactive Product
        CartResult p4 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(-5, 2), new CartLine(3, 1)), 0.0, catalog);
        assertCond(p4.itemCount == 0, "Invalid/Inactive Product Partitions");

        System.out.println("[PASS] EquivalencePartitioningTest (All partitions verified)");
    }

    private static void assertCond(boolean c, String msg) {
        if (!c) {
            System.err.println("[FAIL] " + msg);
            System.exit(1);
        }
    }
}
