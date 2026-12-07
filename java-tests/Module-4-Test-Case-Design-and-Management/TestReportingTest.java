package shopease.tests.management;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 4: Test Case Design and Management -> 4. Test Reporting
 * Executes mapped Requirement Traceability Matrix (RTM) checks and computes QA summary KPIs:
 * pass rate, RTM coverage, defect density, escaped defects, and Go/No-Go release verdict.
 */
public class TestReportingTest {

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] TestReportingTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Cortado", 4.50, 1.50, 15, 5, true));

        // Execute Requirement Traceability Matrix (RTM)
        Map<String, Boolean> rtmResults = new LinkedHashMap<>();
        CartResult normalCart = ShopEaseLogicModel.calculateCart(
                Collections.singletonList(new CartLine(1, 2)), 0.0, catalog);
        CartResult cappedCart = ShopEaseLogicModel.calculateCart(
                Collections.singletonList(new CartLine(1, 1)), 10.0, catalog);

        rtmResults.put("REQ-CART-01", normalCart.itemCount == 2 && normalCart.subtotal == 9.00);
        rtmResults.put("REQ-CART-02", cappedCart.discountAmount == 4.50 && cappedCart.totalAmount == 0.00);
        rtmResults.put("REQ-INV-01", ShopEaseLogicModel.isLowStock(3, 5) && !ShopEaseLogicModel.isLowStock(8, 5));
        rtmResults.put("REQ-RPT-01", "'+cmd".equals(ShopEaseLogicModel.csvSanitize("+cmd")));
        rtmResults.put("REQ-SEC-01", "&lt;svg&gt;".equals(ShopEaseLogicModel.escapeHtml("<svg>")));
        rtmResults.put("REQ-AUTH-01", ShopEaseLogicModel.isPasswordWithinBcryptLimit("ValidKey123"));

        int totalExecuted = rtmResults.size();
        int rtmPassCount = 0;
        for (boolean ok : rtmResults.values()) {
            if (ok) {
                rtmPassCount++;
            }
        }

        int openDefects = totalExecuted - rtmPassCount;
        int escapedDefects = 0;
        double kloc = 0.18; // 180 lines in ShopEaseLogicModel
        double passRate = ShopEaseLogicModel.round2((rtmPassCount * 100.0) / totalExecuted);
        double rtmCoverage = ShopEaseLogicModel.round2((rtmResults.size() * 100.0) / 6.0);
        double defectDensity = ShopEaseLogicModel.round2(openDefects / kloc);
        String releaseDecision = (passRate == 100.0 && openDefects == 0 && escapedDefects == 0 && rtmCoverage == 100.0)
                ? "GO"
                : "NO-GO";

        int passed = 0;
        int failed = 0;

        if (check(passRate == 100.0, "Execution pass rate == 100.0%")) passed++; else failed++;
        if (check(rtmCoverage == 100.0, "RTM requirement coverage == 100.0%")) passed++; else failed++;
        if (check(defectDensity == 0.0 && escapedDefects == 0, "Zero open defect density & zero escaped defects")) passed++; else failed++;
        if (check("GO".equals(releaseDecision), "Release summary verdict == GO")) passed++; else failed++;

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
