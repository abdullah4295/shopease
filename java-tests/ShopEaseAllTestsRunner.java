package shopease.tests;

import java.util.*;

/**
 * Master Java Test Runner for ShopEase
 * Executes all 11 Software Testing Methodologies in one unified run.
 */
public class ShopEaseAllTestsRunner {

    public static void main(String[] args) {
        System.out.println("====================================================================");
        System.out.println("     SHOPEASE UNIFIED JAVA QA SUITE (ALL 11 TESTING DISCIPLINES)    ");
        System.out.println("====================================================================");

        Map<String, int[]> summary = new LinkedHashMap<>();

        BlackBoxAndWhiteBoxTests bw = new BlackBoxAndWhiteBoxTests();
        summary.putAll(bw.runAll());

        MutationTests mt = new MutationTests();
        summary.put("Mutation Testing", mt.runAll());

        LiveSystemIntegrationTests sys = new LiveSystemIntegrationTests();
        summary.putAll(sys.runAll());

        System.out.println("\n====================================================================");
        System.out.println("UNIFIED JAVA TEST SUMMARY (11 METHODOLOGIES):");
        int totalPass = 0;
        int totalFail = 0;
        for (Map.Entry<String, int[]> e : summary.entrySet()) {
            int p = e.getValue()[0];
            int f = e.getValue()[1];
            totalPass += p;
            totalFail += f;
            System.out.printf("  %-32s Passed: %2d | Failed: %2d%n", e.getKey(), p, f);
        }
        System.out.println("--------------------------------------------------------------------");
        System.out.printf("  GRAND TOTAL:                     Passed: %2d | Failed: %2d%n", totalPass, totalFail);
        System.out.println("====================================================================");

        System.exit(totalFail > 0 ? 1 : 0);
    }
}
