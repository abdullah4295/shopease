package shopease.tests;

import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Statement Coverage Test
 * Verifies 100% of executable statements in ShopEaseLogicModel are executed.
 */
public class StatementCoverageTest {

    public static void main(String[] args) {
        ShopEaseLogicModel.EXECUTED_STATEMENTS.clear();

        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "AeroSound Pro", 149.00, 95.00, 18, 5, true));
        catalog.put(2, new Product(2, "Archived Item", 50.00, 20.00, 10, 3, false));

        // Execute all paths in calculateCart
        ShopEaseLogicModel.calculateCart(List.of(
            new CartLine(0, 1),   // hits skip_invalid_pid
            new CartLine(2, 1),   // hits skip_inactive
            new CartLine(1, 2)    // hits line_sub, acc_subtotal, acc_cost, acc_count
        ), 10.0, catalog);

        // Execute all paths in csvSanitize, isLowStock, escapeHtml, isPasswordWithinBcryptLimit
        ShopEaseLogicModel.csvSanitize("");
        ShopEaseLogicModel.csvSanitize("=SUM(A1)");
        ShopEaseLogicModel.csvSanitize("Safe");
        ShopEaseLogicModel.isLowStock(3, 5);
        ShopEaseLogicModel.escapeHtml("<b>Test</b>");
        ShopEaseLogicModel.isPasswordWithinBcryptLimit("Admin123!");

        int hit = ShopEaseLogicModel.EXECUTED_STATEMENTS.size();
        int total = ShopEaseLogicModel.TOTAL_STATEMENTS;
        double pct = (hit * 100.0) / total;
        System.out.printf("Statement Coverage: %d / %d (%.1f%%)%n", hit, total, pct);
        if (hit != total) {
            System.exit(1);
        }
        System.out.println("[PASS] StatementCoverageTest");
    }
}
