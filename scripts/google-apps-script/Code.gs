/**
 * KoraCart Gmail HTTP relay.
 * Deploy as a Web App: Execute as the deploying account; access: Anyone.
 * Store KORACART_MAIL_SECRET in Project Settings > Script Properties.
 */
function doGet() {
  return jsonOutput_({ success: true, service: 'KoraCart Mail Relay' });
}

function doPost(e) {
  try {
    const request = JSON.parse((e && e.postData && e.postData.contents) || '{}');
    const secret = PropertiesService.getScriptProperties().getProperty('KORACART_MAIL_SECRET');
    if (!secret || secret.length < 32) return jsonOutput_({ success: false, error: 'relay_not_configured' });

    const timestamp = String(request.timestamp || '');
    const nonce = String(request.nonce || '');
    const payload = String(request.payload || '');
    const signature = String(request.signature || '').toLowerCase();

    if (!/^\d{10}$/.test(timestamp) || !/^[a-f0-9]{32}$/.test(nonce) || !/^[A-Za-z0-9+/=]+$/.test(payload)) {
      return jsonOutput_({ success: false, error: 'invalid_request' });
    }
    if (Math.abs(Math.floor(Date.now() / 1000) - Number(timestamp)) > 300) {
      return jsonOutput_({ success: false, error: 'request_expired' });
    }

    const expected = bytesToHex_(Utilities.computeHmacSha256Signature(timestamp + '.' + nonce + '.' + payload, secret));
    if (!constantTimeEquals_(expected, signature)) {
      return jsonOutput_({ success: false, error: 'invalid_signature' });
    }

    const lock = LockService.getScriptLock();
    if (!lock.tryLock(5000)) return jsonOutput_({ success: false, error: 'relay_busy' });
    try {
      const cache = CacheService.getScriptCache();
      const cacheKey = 'koracart_nonce_' + nonce;
      if (cache.get(cacheKey)) return jsonOutput_({ success: false, error: 'replayed_request' });
      cache.put(cacheKey, '1', 600);
    } finally {
      lock.releaseLock();
    }

    const decoded = Utilities.newBlob(Utilities.base64Decode(payload)).getDataAsString('UTF-8');
    const mail = JSON.parse(decoded);
    const to = normaliseEmails_(mail.to);
    const cc = normaliseEmails_(mail.cc);
    const bcc = normaliseEmails_(mail.bcc);
    const recipientCount = to.length + cc.length + bcc.length;

    if (to.length === 0 || recipientCount > 50) {
      return jsonOutput_({ success: false, error: 'invalid_recipients' });
    }
    if (recipientCount > MailApp.getRemainingDailyQuota()) {
      return jsonOutput_({ success: false, error: 'daily_quota_exceeded' });
    }

    const subject = String(mail.subject || '').slice(0, 250);
    const textBody = String(mail.text || '').slice(0, 190000);
    const htmlBody = String(mail.html || '').slice(0, 190000);
    if (!subject || (!textBody && !htmlBody)) {
      return jsonOutput_({ success: false, error: 'empty_subject_or_body' });
    }

    const options = {
      name: String(mail.from_name || 'KoraCart').slice(0, 120)
    };
    if (cc.length) options.cc = cc.join(',');
    if (bcc.length) options.bcc = bcc.join(',');
    if (htmlBody) options.htmlBody = htmlBody;
    if (mail.reply_to && isValidEmail_(String(mail.reply_to))) options.replyTo = String(mail.reply_to);

    MailApp.sendEmail(to.join(','), subject, textBody || stripHtml_(htmlBody), options);
    return jsonOutput_({ success: true, remainingQuota: MailApp.getRemainingDailyQuota() });
  } catch (error) {
    return jsonOutput_({ success: false, error: 'relay_error', detail: String(error && error.message ? error.message : error).slice(0, 240) });
  }
}

function normaliseEmails_(items) {
  if (!Array.isArray(items)) return [];
  return items.map(function (item) { return String(item).trim().toLowerCase(); })
    .filter(function (email) { return isValidEmail_(email); });
}

function isValidEmail_(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) && email.length <= 254;
}

function stripHtml_(html) {
  return String(html).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
}

function bytesToHex_(bytes) {
  return bytes.map(function (byte) {
    const value = (byte + 256) % 256;
    return ('0' + value.toString(16)).slice(-2);
  }).join('');
}

function constantTimeEquals_(left, right) {
  if (left.length !== right.length) return false;
  let difference = 0;
  for (let index = 0; index < left.length; index++) {
    difference |= left.charCodeAt(index) ^ right.charCodeAt(index);
  }
  return difference === 0;
}

function jsonOutput_(payload) {
  return ContentService.createTextOutput(JSON.stringify(payload))
    .setMimeType(ContentService.MimeType.JSON);
}

/** Run once from the editor to authorise MailApp for this Gmail account. */
function authoriseKoraCartMail() {
  Logger.log('Remaining daily recipient quota: ' + MailApp.getRemainingDailyQuota());
}
