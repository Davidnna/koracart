/**
 * KoraCart HTTPS mail relay.
 * Deploy as a Web App executing as the KoraCart Gmail account.
 * Store the shared HMAC secret in Script Properties as KORACART_MAIL_SECRET.
 */
function doPost(e) {
  try {
    if (!e || !e.postData || !e.postData.contents) {
      throw new Error('missing_request_body');
    }

    var envelope = JSON.parse(e.postData.contents);
    var timestamp = String(envelope.timestamp || '');
    var nonce = String(envelope.nonce || '');
    var encodedPayload = String(envelope.payload || '');
    var receivedSignature = String(envelope.signature || '').toLowerCase();
    var secret = PropertiesService.getScriptProperties().getProperty('KORACART_MAIL_SECRET') || '';

    if (secret.length < 32) throw new Error('relay_secret_not_configured');
    if (!/^\d{10}$/.test(timestamp) || Math.abs(Math.floor(Date.now() / 1000) - Number(timestamp)) > 300) {
      throw new Error('request_timestamp_invalid');
    }
    if (!/^[a-f0-9]{32}$/.test(nonce)) throw new Error('request_nonce_invalid');
    if (!/^[A-Za-z0-9+/]+={0,2}$/.test(encodedPayload) || encodedPayload.length > 300000) {
      throw new Error('request_payload_invalid');
    }
    if (!/^[a-f0-9]{64}$/.test(receivedSignature)) throw new Error('request_signature_invalid');

    var signedValue = timestamp + '.' + nonce + '.' + encodedPayload;
    var signatureBytes = Utilities.computeHmacSha256Signature(signedValue, secret);
    var expectedSignature = signatureBytes.map(function (byteValue) {
      return ('0' + ((byteValue + 256) % 256).toString(16)).slice(-2);
    }).join('');
    if (!constantTimeEquals_(expectedSignature, receivedSignature)) throw new Error('request_signature_invalid');

    var payloadText = Utilities.newBlob(Utilities.base64Decode(encodedPayload)).getDataAsString('UTF-8');
    var mail = JSON.parse(payloadText);
    var to = normaliseAddresses_(mail.to);
    var cc = normaliseAddresses_(mail.cc);
    var bcc = normaliseAddresses_(mail.bcc);
    var recipientCount = to.length + cc.length + bcc.length;

    if (to.length < 1 || recipientCount > 50) throw new Error('recipient_count_invalid');
    if (recipientCount > MailApp.getRemainingDailyQuota()) throw new Error('daily_quota_exceeded');
    if (String(mail.subject || '').length > 998) throw new Error('subject_too_long');

    var html = typeof mail.html === 'string' ? mail.html : '';
    var text = typeof mail.text === 'string' ? mail.text : '';
    if (!text && !html) throw new Error('email_body_missing');

    // Serialize nonce consumption to prevent two concurrent requests reusing it.
    var lock = LockService.getScriptLock();
    if (!lock.tryLock(5000)) throw new Error('relay_busy');
    try {
      var cache = CacheService.getScriptCache();
      var cacheKey = 'koracart_nonce_' + nonce;
      if (cache.get(cacheKey)) throw new Error('request_replayed');
      cache.put(cacheKey, '1', 600);
    } finally {
      lock.releaseLock();
    }

    var options = {
      to: to.join(','),
      subject: String(mail.subject || ''),
      body: text || stripHtml_(html),
      name: String(mail.from_name || 'KoraCart').slice(0, 120)
    };
    if (html) options.htmlBody = html;
    if (cc.length) options.cc = cc.join(',');
    if (bcc.length) options.bcc = bcc.join(',');
    if (mail.reply_to && isEmail_(String(mail.reply_to))) options.replyTo = String(mail.reply_to);

    // MailApp sends as the Google account that owns/deploys this Web App.
    MailApp.sendEmail(options);
    return jsonResponse_({ success: true });
  } catch (error) {
    return jsonResponse_({
      success: false,
      error: safeError_(error)
    });
  }
}

/** Run once in the Apps Script editor to request the MailApp permission. */
function authoriseKoraCartMail() {
  MailApp.getRemainingDailyQuota();
}

function normaliseAddresses_(value) {
  if (!Array.isArray(value)) return [];
  return value.map(function (address) {
    return String(address || '').trim();
  }).filter(function (address) {
    return isEmail_(address);
  });
}

function isEmail_(value) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) && value.length <= 254;
}

function constantTimeEquals_(left, right) {
  if (left.length !== right.length) return false;
  var difference = 0;
  for (var index = 0; index < left.length; index++) {
    difference |= left.charCodeAt(index) ^ right.charCodeAt(index);
  }
  return difference === 0;
}

function stripHtml_(value) {
  return String(value || '')
    .replace(/<\s*br\s*\/?\s*>/gi, '\n')
    .replace(/<\s*\/\s*p\s*>/gi, '\n\n')
    .replace(/<[^>]*>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/&lt;/gi, '<')
    .replace(/&gt;/gi, '>')
    .replace(/&quot;/gi, '"')
    .replace(/&#39;/gi, "'")
    .replace(/[ \t]+/g, ' ')
    .trim();
}

function safeError_(error) {
  var message = error && error.message ? String(error.message) : 'relay_error';
  return message.replace(/[\r\n]/g, ' ').slice(0, 180);
}

function jsonResponse_(value) {
  return ContentService.createTextOutput(JSON.stringify(value))
    .setMimeType(ContentService.MimeType.JSON);
}
