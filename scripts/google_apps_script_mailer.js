/**
 * ShopEase Zero-Cost Gmail OTP Bridge (Google Apps Script)
 *
 * Setup (takes 60 seconds, works on Render Free Tier & Localhost):
 * 1. Open https://script.google.com and click "New project".
 * 2. Paste this entire code and save.
 * 3. Click "Deploy" -> "New deployment" -> Select type: "Web app".
 *    - Execute as: "Me"
 *    - Who has access: "Anyone"
 * 4. Authorize Gmail access when prompted and copy the Web App URL (https://script.google.com/macros/s/.../exec).
 * 5. Paste that URL into MAIL_WEBHOOK_URL in your .env file and Render Environment Variables.
 */
function doPost(e) {
  try {
    var data = JSON.parse(e.postData.contents || "{}");
    if (!data.to || !data.subject) {
      return ContentService.createTextOutput(JSON.stringify({ ok: false, error: "Missing fields" }))
        .setMimeType(ContentService.MimeType.JSON);
    }

    MailApp.sendEmail({
      to: String(data.to),
      subject: String(data.subject),
      body: String(data.text || ("Your ShopEase verification code: " + (data.code || ""))),
      htmlBody: data.html ? String(data.html) : undefined,
      name: "ShopEase"
    });

    return ContentService.createTextOutput(JSON.stringify({ ok: true }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({ ok: false, error: String(err) }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}
