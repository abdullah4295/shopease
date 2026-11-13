package shopease.tests;

import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Covers:
 *  1. Unit Testing
 *  2. Equivalence Partitioning (EP)
 *  3. Boundary Value Analysis (BVA)
 *  4. Cause-Effect Graphing
 *  5. Data Flow Testing (Def-Use)
 *  6. Statement Coverage
 *  7. Decision & Condition Coverage
 */
public class BlackBoxAndWhiteBoxTests {

    private final Map<String, int[]> counts = new LinkedHashMap<>();

    private void check(String category, boolean cond, String name) {
        counts.computeIfAbsent(category, k -> new int[2]);
        if (cond) {
            counts.get(category)[0]++;
            System.out.println("  [PASS] " + name);
        } else {
            counts.get(category)[1]++;
            System.out.println("  [FAIL] " + name);
        }
    }

    public Map<String, int[]> runAll() {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "AeroSound Pro", 149.00, 95.00, 18, 5, true));
        catalog.put(2, new Product(2, "SonicPulse Earbuds", 79.00, 45.00, 5, 5, true));
        catalog.put(3, new Product(3, "Archived Item", 50.00, 20.00, 10, 3, false));

        // 1. UNIT TESTING
        System.out.println("\n--- 1. UNIT TESTING (Java) ---");
        check("Unit Testing", "&lt;script&gt;alert(1)&lt;/script&gt;".equals(ShopEaseLogicModel.escapeHtml("<script>alert(1)</script>")), "escapeHtml() neutralizes XSS payload");
        check("Unit Testing", "".equals(ShopEaseLogicModel.escapeHtml(null)), "escapeHtml() handles null safely");
        check("Unit Testing", "'=SUM(A1)".equals(ShopEaseLogicModel.csvSanitize("=SUM(A1)")), "csvSanitize() prefixes formula '='");
        check("Unit Testing", "Laptop Pro".equals(ShopEaseLogicModel.csvSanitize("Laptop Pro")), "csvSanitize() preserves safe strings");
        check("Unit Testing", "".equals(ShopEaseLogicModel.csvSanitize("")), "csvSanitize() handles empty string");
        check("Unit Testing", ShopEaseLogicModel.round2(10.125) == 10.13, "round2() rounds currency to 2 decimals");

        // 2. EQUIVALENCE PARTITIONING (EP)
        System.out.println("\n--- 2. EQUIVALENCE PARTITIONING (EP) ---");
        CartResult epNeg = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), -25.00, catalog);
        check("Equivalence Partitioning", epNeg.discountAmount == 0.00 && epNeg.totalAmount == 149.00, "EP Discount P1 (<0): clamped to 0.00");

        CartResult epValid = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 2)), 20.00, catalog);
        check("Equivalence Partitioning", epValid.discountAmount == 20.00 && epValid.totalAmount == 278.00, "EP Discount P2 (0..subtotal): applied exact");

        CartResult epOver = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), 999.00, catalog);
        check("Equivalence Partitioning", epOver.discountAmount == 149.00 && epOver.totalAmount == 0.00, "EP Discount P3 (>subtotal): capped at subtotal");

        CartResult epNegId = ShopEaseLogicModel.calculateCart(List.of(new CartLine(-5, 2)), 0.0, catalog);
        check("Equivalence Partitioning", epNegId.itemCount == 0, "EP Product ID (<=0): ignored");

        CartResult epInactive = ShopEaseLogicModel.calculateCart(List.of(new CartLine(3, 1)), 0.0, catalog);
        check("Equivalence Partitioning", epInactive.itemCount == 0, "EP Product (inactive): excluded");

        // 3. BOUNDARY VALUE ANALYSIS (BVA)
        System.out.println("\n--- 3. BOUNDARY VALUE ANALYSIS (BVA) ---");
        check("Boundary Value Analysis", ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 0)), 0.0, catalog).itemCount == 1, "BVA Qty=0 (min-1): clamped to 1");
        check("Boundary Value Analysis", ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), 0.0, catalog).itemCount == 1, "BVA Qty=1 (min): exact 1");
        check("Boundary Value Analysis", ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), -0.01, catalog).discountAmount == 0.00, "BVA Discount=-0.01: clamped to 0.00");
        check("Boundary Value Analysis", ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), 79.00, catalog).totalAmount == 0.00, "BVA Discount==subtotal (79.00): total 0.00");
        check("Boundary Value Analysis", ShopEaseLogicModel.calculateCart(List.of(new CartLine(2, 1)), 79.01, catalog).discountAmount == 79.00, "BVA Discount=subtotal+0.01: capped at 79.00");
        check("Boundary Value Analysis", ShopEaseLogicModel.isLowStock(5, 5), "BVA LowStock (stock == threshold 5): true");
        check("Boundary Value Analysis", !ShopEaseLogicModel.isLowStock(6, 5), "BVA LowStock (stock == threshold+1 6): false");
        check("Boundary Value Analysis", ShopEaseLogicModel.isPasswordWithinBcryptLimit("A".repeat(72)), "BVA Password 72 bytes: accepted");
        check("Boundary Value Analysis", !ShopEaseLogicModel.isPasswordWithinBcryptLimit("A".repeat(73)), "BVA Password 73 bytes: rejected");

        // 4. CAUSE-EFFECT GRAPHING
        System.out.println("\n--- 4. CAUSE-EFFECT GRAPHING (Decision Table) ---");
        // C1: Active Product, C2: Qty >= 1, C3: Discount >= 0, C4: Discount <= Subtotal
        CartResult ce1 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 2)), 10.0, catalog);
        check("Cause-Effect Graphing", ce1.itemCount == 2 && ce1.discountAmount == 10.0, "CE-1 (Active + Valid Disc) -> Included & Exact Discount");
        CartResult ce2 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), -10.0, catalog);
        check("Cause-Effect Graphing", ce2.itemCount == 1 && ce2.discountAmount == 0.0, "CE-2 (Active + Neg Disc) -> Included & Disc=0");
        CartResult ce3 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), 500.0, catalog);
        check("Cause-Effect Graphing", ce3.itemCount == 1 && ce3.discountAmount == 149.0, "CE-3 (Active + Over Disc) -> Included & Capped");
        CartResult ce4 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(999, 2)), 10.0, catalog);
        check("Cause-Effect Graphing", ce4.itemCount == 0 && ce4.discountAmount == 0.0, "CE-4 (Missing Product) -> Excluded & Disc=0");

        // 5. DATA FLOW TESTING (Def-Use Chains)
        System.out.println("\n--- 5. DATA FLOW TESTING (Def-Use Chains) ---");
        CartResult df = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 2), new CartLine(2, 1)), 17.00, catalog);
        // subtotal def(0) -> loop(+298, +79 = 377) -> discount(17) -> total(360)
        check("Data Flow Testing", df.subtotal == 377.00, "DU-Chain ($subtotal): def(0) -> loop accumulation -> return(377.00)");
        check("Data Flow Testing", df.itemCount == 3, "DU-Chain ($itemCount): def(0) -> loop(+2,+1) -> return(3)");
        check("Data Flow Testing", df.totalAmount == 360.00, "DU-Chain ($discountAmount -> $totalAmount): def -> min/max -> return(360.00)");

        // 6. STATEMENT COVERAGE & 7. DECISION/CONDITION COVERAGE
        System.out.println("\n--- 6. STATEMENT COVERAGE (Instrumented Java Execution) ---");
        double stmtPct = (ShopEaseLogicModel.EXECUTED_STATEMENTS.size() * 100.0) / ShopEaseLogicModel.TOTAL_STATEMENTS;
        System.out.printf("  Statements Executed: %d / %d (%.1f%%)%n", ShopEaseLogicModel.EXECUTED_STATEMENTS.size(), ShopEaseLogicModel.TOTAL_STATEMENTS, stmtPct);
        check("Statement Coverage", stmtPct == 100.0, "100.0% Statement Coverage achieved across instrumented model");

        System.out.println("\n--- 7. DECISION & CONDITION COVERAGE ---");
        double branchPct = (ShopEaseLogicModel.EXECUTED_BRANCHES.size() * 100.0) / ShopEaseLogicModel.TOTAL_BRANCHES;
        System.out.printf("  Branches Covered: %d / %d (%.1f%%)%n", ShopEaseLogicModel.EXECUTED_BRANCHES.size(), ShopEaseLogicModel.TOTAL_BRANCHES, branchPct);
        check("Decision & Condition Coverage", branchPct == 100.0, "100.0% Decision/Branch Coverage (all T & F outcomes covered)");

        return counts;
    }
}
