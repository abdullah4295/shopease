package shopease.tests.levels;

import shopease.tests.LiveSystemIntegrationTests;
import java.util.*;

/**
 * Module 3: Levels of Testing -> 2. Integration Testing
 */
public class IntegrationTestingTest {

    public static void main(String[] args) {
        LiveSystemIntegrationTests suite = new LiveSystemIntegrationTests();
        Map<String, int[]> results = suite.runAll();
        int[] integ = results.getOrDefault("Integration Testing", new int[]{0, 1});
        if (integ[1] > 0 || integ[0] == 0) {
            System.exit(1);
        }
        System.out.println("[PASS] IntegrationTestingTest (" + integ[0] + " integration suites passed)");
    }
}
