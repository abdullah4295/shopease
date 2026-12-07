package shopease.tests.debugging;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 5: Debugging -> 3. Debuggers
 * Verifies breakpoint state snapshots, live watch-expression invariants,
 * and StackWalker call-stack frame inspection on ShopEase workflows.
 */
public class DebuggersTest {

    private record BreakpointSnapshot(int stepIndex, int productId, int qty, double runningSubtotal, double runningCost) {}

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] DebuggersTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Latte", 4.00, 1.50, 50, 5, true));
        catalog.put(2, new Product(2, "Cold Brew", 5.00, 1.75, 40, 5, true));
        catalog.put(3, new Product(3, "Croissant", 3.50, 1.20, 20, 4, true));

        List<CartLine> lines = List.of(
                new CartLine(1, 1),
                new CartLine(2, 3), // conditional breakpoint hit: qty >= 2
                new CartLine(3, 2)  // conditional breakpoint hit: qty >= 2
        );

        // 1. Conditional breakpoint snapshots & watch-expression invariants
        List<BreakpointSnapshot> hits = new ArrayList<>();
        double runningSub = 0.0;
        double runningCost = 0.0;
        boolean watchInvariantsHold = true;

        for (int i = 0; i < lines.size(); i++) {
            CartLine line = lines.get(i);
            Product p = catalog.get(line.productId);
            runningSub = ShopEaseLogicModel.round2(runningSub + p.sellingPrice * line.quantity);
            runningCost = ShopEaseLogicModel.round2(runningCost + p.costPrice * line.quantity);

            // Watch invariants evaluated on every step
            if (runningSub < 0 || runningCost > runningSub) {
                watchInvariantsHold = false;
            }

            // Conditional breakpoint condition: qty >= 2
            if (line.quantity >= 2) {
                hits.add(new BreakpointSnapshot(i, p.id, line.quantity, runningSub, runningCost));
            }
        }

        CartResult modelRes = ShopEaseLogicModel.calculateCart(lines, 0.0, catalog);
        if (check(hits.size() == 2
                && hits.get(0).productId() == 2 && hits.get(0).runningSubtotal() == 19.00
                && hits.get(1).productId() == 3 && hits.get(1).runningSubtotal() == 26.00
                && runningSub == modelRes.subtotal,
                "Conditional breakpoint snapshots captured expected intermediate totals")) {
            passed++;
        } else {
            failed++;
        }

        if (check(watchInvariantsHold, "Live watch invariants held at every execution frame")) {
            passed++;
        } else {
            failed++;
        }

        // 2. Call Stack inspection via JDK StackWalker inside nested pricing execution
        List<String> capturedStack = invokeNestedOrderFlow();
        boolean hasNestedOrder = capturedStack.contains("invokeNestedOrderFlow");
        boolean hasPricingStep = capturedStack.contains("applyCheckoutPricing");
        boolean hasStackProbe = capturedStack.contains("captureFrames");
        if (check(hasNestedOrder && hasPricingStep && hasStackProbe
                && capturedStack.indexOf("captureFrames") < capturedStack.indexOf("applyCheckoutPricing")
                && capturedStack.indexOf("applyCheckoutPricing") < capturedStack.indexOf("invokeNestedOrderFlow"),
                "StackWalker inspected exact nested call-stack frame order")) {
            passed++;
        } else {
            failed++;
        }

        return new int[]{passed, failed};
    }

    private static List<String> invokeNestedOrderFlow() {
        return applyCheckoutPricing();
    }

    private static List<String> applyCheckoutPricing() {
        return captureFrames();
    }

    private static List<String> captureFrames() {
        return StackWalker.getInstance()
                .walk(frames -> frames
                        .limit(6)
                        .map(StackWalker.StackFrame::getMethodName)
                        .toList());
    }

    private static boolean check(boolean cond, String label) {
        if (!cond) {
            System.err.println("[FAIL] " + label);
            return false;
        }
        return true;
    }
}
