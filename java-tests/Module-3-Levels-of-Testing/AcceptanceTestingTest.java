package shopease.tests.levels;

import shopease.tests.LiveSystemIntegrationTests;
import java.util.*;

/**
 * Module 3: Levels of Testing -> 4. Acceptance Testing (UAT)
 */
public class AcceptanceTestingTest {

    public static void main(String[] args) {
        LiveSystemIntegrationTests suite = new LiveSystemIntegrationTests();
        Map<String, int[]> results = suite.runAll();
        int[] uat = results.getOrDefault("Acceptance Testing", new int[]{0, 1});
        if (uat[1] > 0 || uat[0] == 0) {
            System.exit(1);
        }
        System.out.println("[PASS] AcceptanceTestingTest (" + uat[0] + " UAT criteria passed)");
    }
}
