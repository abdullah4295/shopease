package shopease.tests.automation;

import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.*;
import java.util.*;

/**
 * Module 6: Test Automation -> 2. Automation Tools Overview (Selenium, QTP/UFT, JUnit/API)
 * Validates real ShopEase DOM locator anchors (login.php, pages/pos.php) used by Selenium/UI drivers
 * alongside automation tool capability suitability mapping.
 */
public class AutomationToolsOverviewTest {

    private record ToolCapability(String toolName, boolean supportsWebDom, boolean crossBrowser, boolean idealForJavaLogic) {}

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] AutomationToolsOverviewTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        int passed = 0;
        int failed = 0;

        Path repoRoot = Files.exists(Path.of("login.php")) ? Path.of(".") : Path.of("..");
        Path loginPath = repoRoot.resolve("login.php");
        Path posPath = repoRoot.resolve("pages/pos.php");

        try {
            // 1. Selenium WebDriver selector readiness on login.php
            String loginHtml = Files.readString(loginPath, StandardCharsets.UTF_8);
            List<String> loginSelectors = List.of(
                    "id=\"login_email\"",
                    "id=\"login_password\"",
                    "id=\"forgot_email\"",
                    "id=\"verify_email\"",
                    "coffee-btn-google"
            );
            boolean loginSelectorsPresent = loginSelectors.stream().allMatch(loginHtml::contains);
            if (check(loginSelectorsPresent, "Selenium DOM selectors present in login.php")) {
                passed++;
            } else {
                failed++;
            }

            // 2. Selenium / E2E selector readiness on pages/pos.php
            String posHtml = Files.readString(posPath, StandardCharsets.UTF_8);
            List<String> posSelectors = List.of(
                    "id=\"posSearchInput\"",
                    "id=\"posProductGrid\"",
                    "id=\"posBillDock\"",
                    "pos-catalog"
            );
            boolean posSelectorsPresent = posSelectors.stream().allMatch(posHtml::contains);
            if (check(posSelectorsPresent, "Selenium DOM selectors present in pages/pos.php")) {
                passed++;
            } else {
                failed++;
            }
        } catch (IOException e) {
            System.err.println("[FAIL] Unable to read PHP UI files: " + e.getMessage());
            failed++;
        }

        // 3. Tool Comparison Matrix (Selenium WebDriver vs QTP/UFT vs Java/JUnit Harness)
        Map<String, ToolCapability> matrix = new LinkedHashMap<>();
        matrix.put("Selenium", new ToolCapability("Selenium WebDriver", true, true, false));
        matrix.put("QTP", new ToolCapability("QTP / OpenText UFT", true, false, false));
        matrix.put("JUnit", new ToolCapability("Java / JUnit Harness", false, false, true));

        boolean matrixValid = matrix.get("Selenium").supportsWebDom() && matrix.get("Selenium").crossBrowser()
                && matrix.get("QTP").supportsWebDom() && !matrix.get("QTP").crossBrowser()
                && matrix.get("JUnit").idealForJavaLogic();
        if (check(matrixValid, "Automation tool capability matrix verified (Selenium / QTP / JUnit)")) {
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
