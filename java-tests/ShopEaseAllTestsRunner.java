package shopease.tests;

import shopease.tests.management.*;
import shopease.tests.debugging.*;
import shopease.tests.automation.*;
import java.util.*;

/**
 * Master Java Test Runner for ShopEase
 * Executes all 22 Software Testing Methodologies across Modules 1-6 in one unified run.
 */
public class ShopEaseAllTestsRunner {

    public static void main(String[] args) {
        System.out.println("====================================================================");
        System.out.println("     SHOPEASE UNIFIED JAVA QA SUITE (ALL 22 TESTING DISCIPLINES)    ");
        System.out.println("====================================================================");

        Map<String, int[]> summary = new LinkedHashMap<>();

        BlackBoxAndWhiteBoxTests bw = new BlackBoxAndWhiteBoxTests();
        summary.putAll(bw.runAll());

        MutationTests mt = new MutationTests();
        summary.put("Mutation Testing", mt.runAll());

        LiveSystemIntegrationTests sys = new LiveSystemIntegrationTests();
        summary.putAll(sys.runAll());

        summary.put("M4.1 Test Case Design Principles", TestCaseDesignPrinciplesTest.run());
        summary.put("M4.2 Writing Effective Test Cases", WritingEffectiveTestCasesTest.run());
        summary.put("M4.3 Test Planning & Estimation", TestPlanningAndEstimationTest.run());
        summary.put("M4.4 Test Reporting & RTM", TestReportingTest.run());
        summary.put("M5.1 Debugging Process", DebuggingProcessTest.run());
        summary.put("M5.2 Debugging Techniques", DebuggingTechniquesTest.run());
        summary.put("M5.3 Debuggers & StackWalker", DebuggersTest.run());
        summary.put("M6.1 Introduction to Automation", IntroductionToAutomationTest.run());
        summary.put("M6.2 Automation Tools Overview", AutomationToolsOverviewTest.run());
        summary.put("M6.3 Writing Test Scripts", WritingTestScriptsTest.run());
        summary.put("M6.4 Benefits & Limitations", BenefitsAndLimitationsOfAutomationTest.run());

        System.out.println("\n====================================================================");
        System.out.println("UNIFIED JAVA TEST SUMMARY (22 METHODOLOGIES):");
        int totalPass = 0;
        int totalFail = 0;
        for (Map.Entry<String, int[]> e : summary.entrySet()) {
            int p = e.getValue()[0];
            int f = e.getValue()[1];
            totalPass += p;
            totalFail += f;
            System.out.printf("  %-36s Passed: %2d | Failed: %2d%n", e.getKey(), p, f);
        }
        System.out.println("--------------------------------------------------------------------");
        System.out.printf("  GRAND TOTAL:                         Passed: %2d | Failed: %2d%n", totalPass, totalFail);
        System.out.println("====================================================================");

        System.exit(totalFail > 0 ? 1 : 0);
    }
}
