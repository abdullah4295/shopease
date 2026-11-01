package shopease.tests;

import java.io.*;
import java.net.*;
import java.net.http.*;
import java.nio.charset.StandardCharsets;
import java.nio.file.*;
import java.time.Duration;
import java.util.*;
import java.util.regex.*;

/**
 * Covers:
 *  9. Integration Testing (DB + API + Sandboxed PHP Regression Runner)
 * 10. System Testing (End-to-End Live HTTP Routes & Auth Workflow)
 * 11. Acceptance Testing (UAT: Mobile POS, Thermal Print, Multi-Branch, PWA)
 */
public class LiveSystemIntegrationTests {

    private static final String BASE_URL = "http://127.0.0.1:8000";
    private final Map<String, int[]> counts = new LinkedHashMap<>();

    private void check(String category, boolean cond, String name) {
        counts.computeIfAbsent(category, k -> new int[2]);
        if (cond) {
            counts.get(category)[0]++;
            System.out.println("  [PASS] " + name);
        } else {
            counts.get(category)[1]++;
            System.out.println("  [FAIL] " + name);
        }
    }

    public Map<String, int[]> runAll() {
        CookieManager cookieManager = new CookieManager();
        cookieManager.setCookiePolicy(CookiePolicy.ACCEPT_ALL);
        HttpClient client = HttpClient.newBuilder()
                .cookieHandler(cookieManager)
                .followRedirects(HttpClient.Redirect.ALWAYS)
                .connectTimeout(Duration.ofSeconds(10))
                .build();

        // 9. INTEGRATION TESTING
        System.out.println("\n--- 9. INTEGRATION TESTING (API Security + Sandboxed DB Suite) ---");
        try {
            HttpRequest unauthApi = HttpRequest.newBuilder(URI.create(BASE_URL + "/api/products.php")).GET().build();
            HttpResponse<String> unauthRes = client.send(unauthApi, HttpResponse.BodyHandlers.ofString());
            check("Integration Testing", unauthRes.statusCode() == 401, "Unauthenticated /api/products.php returns HTTP 401");
        } catch (Exception e) {
            check("Integration Testing", false, "Unauthenticated API check failed: " + e.getMessage());
        }

        // Run isolated PHP DB integration suite via ProcessBuilder
        try {
            ProcessBuilder pb = new ProcessBuilder("C:\\xampp\\php\\php.exe", "tests\\test_suite.php");
            pb.directory(new File("C:\\Users\\Abdullah\\Documents\\shopease"));
            pb.redirectErrorStream(true);
            Process p = pb.start();
            String output = new String(p.getInputStream().readAllBytes(), StandardCharsets.UTF_8);
            int exitCode = p.waitFor();
            boolean has65Pass = output.contains("Total Passed: 65") && output.contains("Total Failed: 0");
            check("Integration Testing", exitCode == 0 && has65Pass, "Isolated MySQL Sandbox Integration Suite (65/65 PASS)");
        } catch (Exception e) {
            check("Integration Testing", false, "PHP integration suite error: " + e.getMessage());
        }

        // 10. SYSTEM TESTING (End-to-End Live HTTP Workflow)
        System.out.println("\n--- 10. SYSTEM TESTING (End-to-End Live HTTP Pages & APIs) ---");
        try {
            HttpResponse<String> loginPage = client.send(
                HttpRequest.newBuilder(URI.create(BASE_URL + "/login.php")).GET().build(),
                HttpResponse.BodyHandlers.ofString()
            );
            Matcher m = Pattern.compile("name=\"csrf_token\"\\s+value=\"([^\"]+)\"").matcher(loginPage.body());
            String csrf = m.find() ? m.group(1) : "";
            check("System Testing", loginPage.statusCode() == 200 && !csrf.isEmpty(), "Login page serves HTTP 200 & CSRF token");

            String form = "csrf_token=" + URLEncoder.encode(csrf, StandardCharsets.UTF_8)
                    + "&email=" + URLEncoder.encode("admin@shopease.local", StandardCharsets.UTF_8)
                    + "&password=" + URLEncoder.encode("Admin123!", StandardCharsets.UTF_8);

            HttpRequest loginPost = HttpRequest.newBuilder(URI.create(BASE_URL + "/login.php"))
                    .header("Content-Type", "application/x-www-form-urlencoded")
                    .POST(HttpRequest.BodyPublishers.ofString(form))
                    .build();
            HttpResponse<String> dashRes = client.send(loginPost, HttpResponse.BodyHandlers.ofString());
            check("System Testing", dashRes.statusCode() == 200 && dashRes.body().contains("Executive Dashboard"), "Admin login workflow reaches Executive Dashboard");

            String[] routes = {
                "/pages/dashboard.php", "/pages/pos.php", "/pages/products.php",
                "/pages/categories.php", "/pages/suppliers.php", "/pages/sales.php",
                "/pages/expenses.php", "/pages/daily_closing.php", "/pages/showroom.php",
                "/pages/profile.php", "/pages/audit_logs.php", "/pages/backups.php",
                "/pages/barcode_labels.php", "/pages/branches.php", "/pages/customers.php",
                "/pages/forecast.php", "/pages/profit_loss.php", "/pages/purchases.php",
                "/pages/returns.php", "/api/products.php", "/api/customers.php", "/api/notifications.php"
            };

            Pattern phpErr = Pattern.compile("(Fatal error:|Parse error:|Uncaught |SQLSTATE\\[|<b>(Warning|Notice|Fatal error)</b>)");
            for (String r : routes) {
                HttpResponse<String> res = client.send(
                    HttpRequest.newBuilder(URI.create(BASE_URL + r)).GET().build(),
                    HttpResponse.BodyHandlers.ofString()
                );
                boolean clean = res.statusCode() == 200 && !phpErr.matcher(res.body()).find();
                check("System Testing", clean, "Live Route " + r + " -> HTTP " + res.statusCode());
            }
        } catch (Exception e) {
            check("System Testing", false, "Live system test exception: " + e.getMessage());
        }

        // 11. ACCEPTANCE TESTING (UAT)
        System.out.println("\n--- 11. ACCEPTANCE TESTING (UAT Business Criteria) ---");
        try {
            String posPhp = Files.readString(Path.of("C:\\Users\\Abdullah\\Documents\\shopease\\pages\\pos.php"));
            String invPhp = Files.readString(Path.of("C:\\Users\\Abdullah\\Documents\\shopease\\pages\\invoice.php"));
            check("Acceptance Testing", posPhp.contains("pos-catalog") && posPhp.contains("pos-bill-dock"), "UAT-1: Mobile POS shows products above sticky bottom bill dock");
            check("Acceptance Testing", invPhp.contains("80mm") && invPhp.contains("58mm"), "UAT-2: Thermal receipt supports 80mm & 58mm printers");
            check("Acceptance Testing", Files.exists(Path.of("C:\\Users\\Abdullah\\Documents\\shopease\\manifest.json"))
                    && Files.exists(Path.of("C:\\Users\\Abdullah\\Documents\\shopease\\sw.js")), "UAT-3: PWA manifest.json & sw.js present");
            check("Acceptance Testing", Files.exists(Path.of("C:\\Users\\Abdullah\\Documents\\shopease\\includes\\lang.php")), "UAT-4: Bilingual EN/BN i18n support present");
            check("Acceptance Testing", Files.exists(Path.of("C:\\Users\\Abdullah\\Documents\\shopease\\classes\\Branch.php"))
                    && Files.exists(Path.of("C:\\Users\\Abdullah\\Documents\\shopease\\classes\\Forecast.php")), "UAT-5: Multi-Branch & AI Forecast modules present");
        } catch (Exception e) {
            check("Acceptance Testing", false, "UAT check error: " + e.getMessage());
        }

        return counts;
    }
}
