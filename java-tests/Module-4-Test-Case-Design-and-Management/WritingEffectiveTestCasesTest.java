package shopease.tests.management;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;
import java.util.function.BooleanSupplier;

/**
 * Module 4: Test Case Design and Management -> 2. Writing Effective Test Cases
 * Models IEEE-829 style structured test specifications (ID, precondition, steps, expected result)
 * and executes each specification against ShopEase domain behavior.
 */
public class WritingEffectiveTestCasesTest {

    private record TestCaseSpec(
            String id,
            String title,
            String precondition,
            List<String> steps,
            String expectedResult,
            String priority,
            BooleanSupplier verifier
    ) {
        boolean hasValidStructure() {
            return id != null && !id.isBlank()
                    && title != null && !title.isBlank()
                    && precondition != null && !precondition.isBlank()
                    && steps != null && !steps.isEmpty()
                    && expectedResult != null && !expectedResult.isBlank()
                    && priority != null && !priority.isBlank();
        }
    }

    public static void main(String[] args) {
        int[] res = run();
        System.out.printf("[PASS] WritingEffectiveTestCasesTest (Passed: %d, Failed: %d)%n", res[0], res[1]);
        if (res[1] > 0) {
            System.exit(1);
        }
    }

    public static int[] run() {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(10, new Product(10, "Iced Americano", 5.00, 1.25, 12, 4, true));

        List<TestCaseSpec> specs = List.of(
                new TestCaseSpec(
                        "TC-SEC-001",
                        "Verify HTML escaping neutralizes script tags",
                        "User submits product name containing <script> payload",
                        List.of("1. Pass payload to escapeHtml()", "2. Inspect returned sanitized string"),
                        "Angle brackets and quotes are encoded into safe HTML entities",
                        "HIGH",
                        () -> "&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;"
                                .equals(ShopEaseLogicModel.escapeHtml("<script>alert('xss')</script>"))
                ),
                new TestCaseSpec(
                        "TC-POS-002",
                        "Verify POS discount cannot exceed cart subtotal",
                        "Catalog contains active item priced at 5.00",
                        List.of("1. Add 3x Iced Americano (subtotal 15.00)", "2. Apply 50.00 discount"),
                        "Discount is capped at 15.00 and payable total becomes 0.00",
                        "HIGH",
                        () -> {
                            CartResult r = ShopEaseLogicModel.calculateCart(
                                    Collections.singletonList(new CartLine(10, 3)),
                                    50.00,
                                    catalog
                            );
                            return r.subtotal == 15.00 && r.discountAmount == 15.00 && r.totalAmount == 0.00;
                        }
                ),
                new TestCaseSpec(
                        "TC-INV-003",
                        "Verify inclusive low-stock warning threshold",
                        "Low stock threshold configured to 5 units",
                        List.of("1. Check stock = 5", "2. Check stock = 6"),
                        "stock = 5 triggers low stock (true); stock = 6 stays healthy (false)",
                        "MEDIUM",
                        () -> ShopEaseLogicModel.isLowStock(5, 5) && !ShopEaseLogicModel.isLowStock(6, 5)
                ),
                new TestCaseSpec(
                        "TC-AUTH-004",
                        "Verify UTF-8 byte boundary for bcrypt 72-byte password rule",
                        "Registration password validator active",
                        List.of("1. Test 72 ASCII chars", "2. Test 73 ASCII chars", "3. Test 25x 3-byte UTF-8 chars"),
                        "<= 72 UTF-8 bytes accepted; > 72 UTF-8 bytes rejected",
                        "HIGH",
                        () -> ShopEaseLogicModel.isPasswordWithinBcryptLimit("a".repeat(72))
                                && !ShopEaseLogicModel.isPasswordWithinBcryptLimit("a".repeat(73))
                                && ShopEaseLogicModel.isPasswordWithinBcryptLimit("\u20AC".repeat(24))
                                && !ShopEaseLogicModel.isPasswordWithinBcryptLimit("\u20AC".repeat(25))
                ),
                new TestCaseSpec(
                        "TC-RPT-005",
                        "Verify CSV formula neutralization for exported sales rows",
                        "Sales export contains cell starting with '='",
                        List.of("1. Sanitize '=SUM(A1:A5)'", "2. Sanitize 'Regular Coffee'"),
                        "Formula prefixed with single quote; regular text unchanged",
                        "MEDIUM",
                        () -> "'=SUM(A1:A5)".equals(ShopEaseLogicModel.csvSanitize("=SUM(A1:A5)"))
                                && "Regular Coffee".equals(ShopEaseLogicModel.csvSanitize("Regular Coffee"))
                )
        );

        int passed = 0;
        int failed = 0;

        for (TestCaseSpec spec : specs) {
            boolean ok = spec.hasValidStructure() && spec.verifier().getAsBoolean();
            if (ok) {
                passed++;
            } else {
                failed++;
                System.err.println("[FAIL] " + spec.id() + " - " + spec.title());
            }
        }

        return new int[]{passed, failed};
    }
}
