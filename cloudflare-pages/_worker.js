/**
 * KoraCart Cloudflare Pages Advanced Mode proxy.
 *
 * Pages project: koracart
 * Render origin service: koracart-api
 *
 * Configure the Pages production environment variable:
 *   KORACART_ORIGIN=https://koracart-api.onrender.com
 *
 * Use the exact origin URL displayed in the Render dashboard.
 *
 * This is a Pages project using Advanced Mode (_worker.js), not a separate
 * Cloudflare Workers project. Pages Functions execute on the Workers runtime.
 */
const CACHEABLE_PREFIXES = ["/build/assets/"];

function isCacheableAsset(request, pathname) {
  return request.method === "GET" &&
    CACHEABLE_PREFIXES.some((prefix) => pathname.startsWith(prefix));
}

function errorResponse(message, status) {
  return new Response(message, {
    status,
    headers: {
      "content-type": "text/plain; charset=utf-8",
      "cache-control": "no-store",
      "x-content-type-options": "nosniff",
    },
  });
}

export default {
  async fetch(request, env, ctx) {
    const configuredOrigin = env.KORACART_ORIGIN;

    if (!configuredOrigin) {
      return errorResponse(
        "KoraCart is being configured. Please try again shortly.",
        503
      );
    }

    let origin;
    try {
      origin = new URL(configuredOrigin);
    } catch {
      return errorResponse("KoraCart origin URL is invalid.", 500);
    }

    if (origin.protocol !== "https:") {
      return errorResponse("KoraCart origin must use HTTPS.", 500);
    }

    const incoming = new URL(request.url);

    // A small Pages-owned asset confirms that the Advanced Mode Function
    // correctly forwards a request to the Pages static-asset binding.
    if (incoming.pathname === "/edge-health.txt" && env.ASSETS) {
      return env.ASSETS.fetch(request);
    }

    const upstreamUrl = new URL(
      incoming.pathname + incoming.search,
      origin
    );

    // The Laravel application is the source of truth for every dynamic page,
    // form, session, checkout, payment callback, webhook and dashboard.
    // No Laravel routes are reimplemented at the Cloudflare edge.
    const cacheable = isCacheableAsset(request, incoming.pathname);
    const cacheKey = new Request(incoming.toString(), { method: "GET" });

    if (cacheable) {
      const cached = await caches.default.match(cacheKey);
      if (cached) {
        const headers = new Headers(cached.headers);
        headers.set("X-KoraCart-Page-Cache", "HIT");
        return new Response(cached.body, {
          status: cached.status,
          statusText: cached.statusText,
          headers,
        });
      }
    }

    let upstreamRequest;
    try {
      upstreamRequest = new Request(upstreamUrl.toString(), request);
      const headers = new Headers(upstreamRequest.headers);
      headers.delete("host");
      headers.set("X-Forwarded-Host", incoming.host);
      headers.set("X-Forwarded-Proto", "https");
      headers.set("X-Forwarded-Port", "443");
      headers.set("X-KoraCart-Edge", "cloudflare-pages");

      const clientIp = request.headers.get("CF-Connecting-IP");
      if (clientIp) {
        headers.set("X-Forwarded-For", clientIp);
      }

      upstreamRequest = new Request(upstreamRequest, { headers });
    } catch {
      return errorResponse("Unable to prepare the KoraCart request.", 400);
    }

    let upstreamResponse;
    try {
      upstreamResponse = await fetch(upstreamRequest, { redirect: "manual" });
    } catch {
      return errorResponse(
        "KoraCart is temporarily unavailable. Please try again.",
        502
      );
    }

    const responseHeaders = new Headers(upstreamResponse.headers);
    responseHeaders.set("X-Content-Type-Options", "nosniff");
    responseHeaders.set("Referrer-Policy", "strict-origin-when-cross-origin");
    responseHeaders.set("X-Frame-Options", "SAMEORIGIN");
    responseHeaders.set("X-KoraCart-Edge", "cloudflare-pages");

    // Redirects should normally use APP_URL (the public Pages URL). This
    // fallback rewrites an absolute redirect if Laravel returns the Render
    // origin hostname before APP_URL has been updated.
    const location = responseHeaders.get("Location");
    if (location) {
      try {
        const redirectUrl = new URL(location, upstreamUrl);
        if (redirectUrl.hostname === origin.hostname) {
          redirectUrl.protocol = "https:";
          redirectUrl.host = incoming.host;
          responseHeaders.set("Location", redirectUrl.toString());
        }
      } catch {
        // Preserve relative and non-URL Location values.
      }
    }

    // Never cache responses that set cookies. Dynamic HTML and application
    // responses are marked private/no-store to protect accounts and checkout.
    const hasSetCookie = responseHeaders.has("Set-Cookie");
    if (cacheable && upstreamResponse.ok && !hasSetCookie) {
      responseHeaders.set("Cache-Control", "public, max-age=31536000, immutable");
      const cacheableResponse = new Response(upstreamResponse.body, {
        status: upstreamResponse.status,
        statusText: upstreamResponse.statusText,
        headers: responseHeaders,
      });
      ctx.waitUntil(caches.default.put(cacheKey, cacheableResponse.clone()));
      return cacheableResponse;
    }

    if (!cacheable) {
      responseHeaders.set("Cache-Control", "private, no-store");
    }

    return new Response(upstreamResponse.body, {
      status: upstreamResponse.status,
      statusText: upstreamResponse.statusText,
      headers: responseHeaders,
    });
  },
};
