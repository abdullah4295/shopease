package shopease.tests.blackbox;

import shopease.tests.ShopEaseLogicModel;
import shopease.tests.ShopEaseLogicModel.*;
import java.util.*;

/**
 * Black-Box Testing: 3. Cause-Effect Graphing (Decision Table)
 */
public class CauseEffectGraphingTest {

    public static void main(String[] args) {
        Map<Integer, Product> catalog = new HashMap<>();
        catalog.put(1, new Product(1, "AeroSound Pro", 149.00, 95.00, 18, 5, true));

        // CE-1: Active Product + Valid Discount -> Included & Exact Discount
        CartResult ce1 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 2)), 10.0, catalog);
        assertCond(ce1.itemCount == 2 && ce1.discountAmount == 10.0, "CE-1");

        // CE-2: Active Product + Negative Discount -> Included & Disc=0
        CartResult ce2 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), -10.0, catalog);
        assertCond(ce2.itemCount == 1 && ce2.discountAmount == 0.0, "CE-2");

        // CE-3: Active Product + Over Discount -> Included & Capped
        CartResult ce3 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(1, 1)), 500.0, catalog);
        assertCond(ce3.itemCount == 1 && ce3.discountAmount == 149.0, "CE-3");

        // CE-4: Missing Product -> Excluded & Disc=0
        CartResult ce4 = ShopEaseLogicModel.calculateCart(List.of(new CartLine(999, 2)), 10.0, catalog);
        assertCond(ce4.itemCount == 0 && ce4.discountAmount == 0.0, "CE-4");

        System.out.println("[PASS] CauseEffectGraphingTest (All 4 decision-table rules verified)");
    }

    private static void assertCond(boolean c, String msg) {
        if (!c) {
            System.err.println("[FAIL] " + msg);
            System.exit(1);
        }
    }
}
