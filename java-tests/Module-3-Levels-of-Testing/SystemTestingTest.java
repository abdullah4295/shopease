package shopease.tests.levels;

import shopease.tests.LiveSystemIntegrationTests;
import java.util.*;

/**
 * Module 3: Levels of Testing -> 3. System Testing
 */
public class SystemTestingTest {

    public static void main(String[] args) {
        LiveSystemIntegrationTests suite = new LiveSystemIntegrationTests();
        Map<String, int[]> results = suite.runAll();
        int[] sys = results.getOrDefault("System Testing", new int[]{0, 1});
        if (sys[1] > 0 || sys[0] == 0) {
            System.exit(1);
        }
        System.out.println("[PASS] SystemTestingTest (" + sys[0] + " live system checks passed)");
    }
}
