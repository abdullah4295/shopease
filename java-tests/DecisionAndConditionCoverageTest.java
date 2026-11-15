package shopease.tests;

import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Decision and Condition Coverage Test
 * Covers every True/False decision outcome and atomic condition in ShopEaseLogicModel.
 */
public class DecisionAndConditionCoverageTest {

    public static void main(String[] args) {
        ShopEaseLogicModel.EXECUTED_BRANCHES.clear();

        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "AeroSound Pro", 149.00, 95.00, 18, 5, true));
        catalog.put(2, new Product(2, "Inactive", 50.00, 20.00, 10, 3, false));

        // D1: pid <= 0 (True & False)
        // D2: p == null || !p.active (Condition1 True, Condition2 True, Both False)
        ShopEaseLogicModel.calculateCart(List.of(
            new CartLine(0, 1),
            new CartLine(999, 1),
            new CartLine(2, 1),
            new CartLine(1, 1)
        ), 0.0, catalog);

        // D3: csv empty (True & False), D4: csv formula (True & False)
        ShopEaseLogicModel.csvSanitize("");
        ShopEaseLogicModel.csvSanitize("=CMD");
        ShopEaseLogicModel.csvSanitize("Normal");

        // D5: low stock (True & False)
        ShopEaseLogicModel.isLowStock(5, 5);
        ShopEaseLogicModel.isLowStock(6, 5);

        int hit = ShopEaseLogicModel.EXECUTED_BRANCHES.size();
        int total = ShopEaseLogicModel.TOTAL_BRANCHES;
        double pct = (hit * 100.0) / total;
        System.out.printf("Decision & Condition Coverage: %d / %d branches (%.1f%%)%n", hit, total, pct);
        if (hit != total) {
            System.exit(1);
        }
        System.out.println("[PASS] DecisionAndConditionCoverageTest");
    }
}
