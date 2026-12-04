package shopease.tests.automation;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Module 6: Test Automation -> 3. Writing Test Scripts
 * Implements a keyword-driven and data-driven test script executor that parses tabular steps
 * and dispatches actions cleanly against ShopEase business rules.
 */
public class WritingTestScriptsTest {

    private record ScriptStep(String keyword, String arg1, String arg2, String expected) {}

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] WritingTestScriptsTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "Mocha", 5.00, 1.80, 40, 5, true));

        List<ScriptStep> script = List.of(
                new ScriptStep("ACTION_ADD_CART", "2", "1.00", "9.00"),
                new ScriptStep("ACTION_ADD_CART", "1", "25.00", "0.00"),
                new ScriptStep("ACTION_SANITIZE_CSV", "=CMD|calc", "", "'=CMD|calc"),
                new ScriptStep("ACTION_SANITIZE_CSV", "Dark Roast", "", "Dark Roast"),
                new ScriptStep("ACTION_CHECK_STOCK", "4", "5", "true"),
                new ScriptStep("ACTION_CHECK_PASSWORD", "72", "", "true"),
                new ScriptStep("ACTION_CHECK_PASSWORD", "73", "", "false")
        );

        int passed = 0;
        int failed = 0;

        for (ScriptStep step : script) {
            String actual = executeKeyword(step, catalog);
            if (step.expected().equals(actual)) {
                passed++;
            } else {
                failed++;
                System.err.printf("[FAIL] Script step %s(%s, %s): expected=%s got=%s%n",
                        step.keyword(), step.arg1(), step.arg2(), step.expected(), actual);
            }
        }

        return new int[]{passed, failed};
    }

    private static String executeKeyword(ScriptStep step, Map<Integer, Product> catalog) {
        return switch (step.keyword()) {
            case "ACTION_ADD_CART" -> {
                int qty = Integer.parseInt(step.arg1());
                double discount = Double.parseDouble(step.arg2());
                CartResult res = ShopEaseLogicModel.calculateCart(
                        Collections.singletonList(new CartLine(1, qty)), discount, catalog);
                yield String.format(Locale.US, "%.2f", res.totalAmount);
            }
            case "ACTION_SANITIZE_CSV" -> ShopEaseLogicModel.csvSanitize(step.arg1());
            case "ACTION_CHECK_STOCK" -> String.valueOf(
                    ShopEaseLogicModel.isLowStock(Integer.parseInt(step.arg1()), Integer.parseInt(step.arg2())));
            case "ACTION_CHECK_PASSWORD" -> String.valueOf(
                    ShopEaseLogicModel.isPasswordWithinBcryptLimit("p".repeat(Integer.parseInt(step.arg1()))));
            default -> throw new IllegalArgumentException("Unknown script keyword: " + step.keyword());
        };
    }
}
