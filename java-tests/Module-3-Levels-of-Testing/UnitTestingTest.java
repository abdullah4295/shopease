package shopease.tests.levels;

import shopease.tests.ShopEaseLogicModel;

/**
 * Module 3: Levels of Testing -> 1. Unit Testing
 */
public class UnitTestingTest {

    public static void main(String[] args) {
        assertCond("&lt;script&gt;alert(1)&lt;/script&gt;".equals(ShopEaseLogicModel.escapeHtml("<script>alert(1)</script>")), "escapeHtml XSS");
        assertCond("".equals(ShopEaseLogicModel.escapeHtml(null)), "escapeHtml null");
        assertCond("'=SUM(A1)".equals(ShopEaseLogicModel.csvSanitize("=SUM(A1)")), "csvSanitize formula");
        assertCond("Laptop Pro".equals(ShopEaseLogicModel.csvSanitize("Laptop Pro")), "csvSanitize safe");
        assertCond("".equals(ShopEaseLogicModel.csvSanitize("")), "csvSanitize empty");
        assertCond(ShopEaseLogicModel.round2(10.125) == 10.13, "round2 currency");

        System.out.println("[PASS] UnitTestingTest (All 6 unit checks passed)");
    }

    private static void assertCond(boolean c, String msg) {
        if (!c) {
            System.err.println("[FAIL] " + msg);
            System.exit(1);
        }
    }
}
