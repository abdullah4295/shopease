package shopease.tests.debugging;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 5: Debugging -> 2. Debugging Techniques
 * Implements Binary Search (bisection) fault localization, Backtracking, and Cause Elimination.
 */
public class DebuggingTechniquesTest {

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] DebuggingTechniquesTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        // 1. Binary Search / Bisection Localization across a 6-stage ShopEase checkout pipeline
        // True means stage output matches expected invariant; stage 3 (0-based index 3) injects corruption -> all stages >= 3 see corrupted state
        List<String> stageNames = List.of(
                "AuthSessionCheck",
                "CatalogLookup",
                "LineSubtotalCalc",
                "PromoDiscountApply", // fault originates at index 3
                "TaxRounding",
                "ReceiptSerialize"
        );
        boolean[] stageHealthy = {true, true, true, false, false, false};

        int low = 0;
        int high = stageHealthy.length - 1;
        int probes = 0;
        while (low < high) {
            int mid = low + (high - low) / 2;
            probes++;
            if (stageHealthy[mid]) {
                low = mid + 1;
            } else {
                high = mid;
            }
        }
        if (check(low == 3 && "PromoDiscountApply".equals(stageNames.get(low)) && probes <= 3,
                "Binary search localized first failing stage in O(log N) probes")) {
            passed++;
        } else {
            failed++;
        }

        // 2. Backtracking from corrupted CSV output to upstream sanitization step
        String exportedOutput = "=cmd|'/C calc'!A0";
        boolean symptomObserved = exportedOutput.startsWith("=") && !exportedOutput.startsWith("'");
        // Trace backward: CSV Writer -> Cell Formatter -> csvSanitize()
        String upstreamAfterSanitize = ShopEaseLogicModel.csvSanitize(exportedOutput);
        if (check(symptomObserved && "'=cmd|'/C calc'!A0".equals(upstreamAfterSanitize),
                "Backtracking traced missing csvSanitize() prefix cleanly")) {
            passed++;
        } else {
            failed++;
        }

        // 3. Cause Elimination against concrete evidence (qty=0 produced 0 instead of clamped 1)
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Matcha Latte", 6.00, 2.50, 10, 3, true));
        CartResult modelRes = ShopEaseLogicModel.calculateCart(
                Collections.singletonList(new CartLine(1, 0)), 0.0, catalog);

        boolean productIsActive = catalog.get(1).active;            // rules out H1: inactive product
        boolean unitPricePositive = catalog.get(1).sellingPrice > 0; // rules out H2: zero price
        boolean modelClampsQtyToOne = (modelRes.itemCount == 1 && modelRes.subtotal == 6.00); // confirms H3: missing Math.max(1, qty)

        List<String> survivingHypotheses = new ArrayList<>();
        if (!productIsActive) survivingHypotheses.add("H1:InactiveProduct");
        if (!unitPricePositive) survivingHypotheses.add("H2:InvalidUnitPrice");
        if (modelClampsQtyToOne) survivingHypotheses.add("H3:UnclampedZeroQuantity");

        if (check(survivingHypotheses.size() == 1 && "H3:UnclampedZeroQuantity".equals(survivingHypotheses.get(0)),
                "Cause elimination narrowed 3 hypotheses to sole root cause H3")) {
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
