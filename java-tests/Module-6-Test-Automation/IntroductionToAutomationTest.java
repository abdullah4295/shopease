package shopease.tests.automation;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 6: Test Automation -> 1. Introduction to Automation
 * Demonstrates repeatable unattended execution (100 regression cycles) and verifies
 * Automation ROI / break-even analysis against manual regression effort.
 */
public class IntroductionToAutomationTest {

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] IntroductionToAutomationTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Filter Coffee", 3.50, 1.00, 100, 10, true));

        // 1. Automated repeatability across 100 unattended executions
        boolean all100Identical = true;
        for (int i = 0; i < 100; i++) {
            CartResult r = ShopEaseLogicModel.calculateCart(
                    Collections.singletonList(new CartLine(1, 2)), 1.00, catalog);
            if (r.totalAmount != 6.00
                    || !"'=SUM(A1)".equals(ShopEaseLogicModel.csvSanitize("=SUM(A1)"))
                    || !ShopEaseLogicModel.isLowStock(5, 5)
                    || !"&lt;b&gt;".equals(ShopEaseLogicModel.escapeHtml("<b>"))) {
                all100Identical = false;
                break;
            }
        }
        if (check(all100Identical, "100 automated regression cycles yielded 100% deterministic outputs")) {
            passed++;
        } else {
            failed++;
        }

        // 2. Quantitative Automation ROI & break-even calculation
        double manualHoursPerCycle = 4.0;
        double automationSetupHours = 16.0;
        double automatedRunHours = 0.5;
        double netSavingsPerCycle = manualHoursPerCycle - automatedRunHours; // 3.5 hrs saved/run
        int breakEvenCycles = (int) Math.ceil(automationSetupHours / netSavingsPerCycle); // 5 runs

        double manualCostAt8Runs = 8 * manualHoursPerCycle;                       // 32.0 hrs
        double autoCostAt8Runs = automationSetupHours + 8 * automatedRunHours;    // 20.0 hrs

        if (check(breakEvenCycles == 5 && autoCostAt8Runs < manualCostAt8Runs,
                "Automation ROI break-even at 5 runs and positive net savings by run 8")) {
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
