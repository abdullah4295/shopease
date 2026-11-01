package shopease.tests;

import java.nio.charset.StandardCharsets;
import java.util.*;

/**
 * Instrumented Java model of ShopEase core business rules
 * for Statement, Decision/Condition, Data Flow, EP, BVA, and Mutation Testing.
 */
public class ShopEaseLogicModel {

    // Statement & Branch instrumentation trackers
    public static final Set<String> EXECUTED_STATEMENTS = new LinkedHashSet<>();
    public static final int TOTAL_STATEMENTS = 22;

    public static final Set<String> EXECUTED_BRANCHES = new LinkedHashSet<>();
    public static final int TOTAL_BRANCHES = 10; // 5 decisions x (T, F)

    private static void stmt(String id) {
        EXECUTED_STATEMENTS.add(id);
    }

    private static void branch(String id, boolean cond) {
        EXECUTED_BRANCHES.add(id + (cond ? ":T" : ":F"));
    }

    public static class Product {
        public final int id;
        public final String name;
        public final double sellingPrice;
        public final double costPrice;
        public final int stock;
        public final int lowStockLevel;
        public final boolean active;

        public Product(int id, String name, double sellingPrice, double costPrice, int stock, int lowStockLevel, boolean active) {
            this.id = id;
            this.name = name;
            this.sellingPrice = sellingPrice;
            this.costPrice = costPrice;
            this.stock = stock;
            this.lowStockLevel = lowStockLevel;
            this.active = active;
        }
    }

    public static class CartLine {
        public final int productId;
        public final int quantity;

        public CartLine(int productId, int quantity) {
            this.productId = productId;
            this.quantity = quantity;
        }
    }

    public static class CartResult {
        public final int itemCount;
        public final double subtotal;
        public final double discountAmount;
        public final double totalAmount;
        public final double totalCost;

        public CartResult(int itemCount, double subtotal, double discountAmount, double totalAmount, double totalCost) {
            this.itemCount = itemCount;
            this.subtotal = subtotal;
            this.discountAmount = discountAmount;
            this.totalAmount = totalAmount;
            this.totalCost = totalCost;
        }
    }

    public static double round2(double v) {
        return Math.round(v * 100.0) / 100.0;
    }

    /**
     * Instrumented mirror of PHP Cart::calculate()
     */
    public static CartResult calculateCart(List<CartLine> items, double discount, Map<Integer, Product> catalog) {
        stmt("S1:init_subtotal");
        double subtotal = 0.0;
        stmt("S2:init_cost");
        double totalCost = 0.0;
        stmt("S3:init_count");
        int itemCount = 0;

        stmt("S4:loop_items");
        for (CartLine line : items) {
            stmt("S5:read_pid");
            int pid = line.productId;
            stmt("S6:clamp_qty");
            int qty = Math.max(1, line.quantity);

            boolean invalidPid = (pid <= 0);
            branch("D1:pid<=0", invalidPid);
            if (invalidPid) {
                stmt("S7:skip_invalid_pid");
                continue;
            }

            stmt("S8:lookup_product");
            Product p = catalog.get(pid);
            boolean missingOrInactive = (p == null || !p.active);
            branch("D2:missing_or_inactive", missingOrInactive);
            if (missingOrInactive) {
                stmt("S9:skip_inactive");
                continue;
            }

            stmt("S10:line_sub");
            double lineSub = round2(p.sellingPrice * qty);
            stmt("S11:acc_subtotal");
            subtotal += lineSub;
            stmt("S12:acc_cost");
            totalCost += round2(p.costPrice * qty);
            stmt("S13:acc_count");
            itemCount += qty;
        }

        stmt("S14:cap_discount");
        double discountAmount = Math.min(Math.max(0.0, discount), subtotal);
        stmt("S15:calc_total");
        double totalAmount = Math.max(0.0, subtotal - discountAmount);
        stmt("S16:return_cart");
        return new CartResult(itemCount, round2(subtotal), round2(discountAmount), round2(totalAmount), round2(totalCost));
    }

    /**
     * Mirror of Report::csvSanitize()
     */
    public static String csvSanitize(String cell) {
        stmt("S17:csv_check");
        if (cell == null || cell.isEmpty()) {
            branch("D3:csv_empty", true);
            return "";
        }
        branch("D3:csv_empty", false);
        char first = cell.charAt(0);
        boolean dangerous = (first == '=' || first == '+' || first == '-' || first == '@' || first == '\t' || first == '\r');
        branch("D4:csv_formula", dangerous);
        if (dangerous) {
            stmt("S18:csv_prefix");
            return "'" + cell;
        }
        stmt("S19:csv_safe");
        return cell;
    }

    /**
     * Mirror of LowStockChecker threshold evaluation
     */
    public static boolean isLowStock(int stockQuantity, int lowStockLevel) {
        stmt("S20:low_stock_check");
        boolean low = stockQuantity <= lowStockLevel;
        branch("D5:low_stock", low);
        return low;
    }

    /**
     * Mirror of XSS HTML escaping e()
     */
    public static String escapeHtml(String input) {
        stmt("S21:escape_html");
        if (input == null) return "";
        return input.replace("&", "&amp;")
                    .replace("<", "&lt;")
                    .replace(">", "&gt;")
                    .replace("\"", "&quot;")
                    .replace("'", "&#039;");
    }

    /**
     * Mirror of bcrypt 72-byte password boundary check
     */
    public static boolean isPasswordWithinBcryptLimit(String password) {
        stmt("S22:bcrypt_len");
        return password != null && password.getBytes(StandardCharsets.UTF_8).length <= 72;
    }
}
