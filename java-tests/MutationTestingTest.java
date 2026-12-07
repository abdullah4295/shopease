package shopease.tests;

/**
 * Mutation Testing Runner
 * Delegates to MutationTests (8 fault-injection mutants on Cart logic).
 */
public class MutationTestingTest {

    public static void main(String[] args) {
        MutationTests mt = new MutationTests();
        int[] res = mt.runAll();
        if (res[1] > 0) {
            System.exit(1);
        }
        System.out.println("[PASS] MutationTestingTest");
    }
}
