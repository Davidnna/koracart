/**
 * KoraCart Cloudflare edge proxy.
 *
 * Deploy as a Worker named "koracart".
 * Configure the KORACART_ORIGIN variable with the exact Render origin URL,
 * for example: https://koracart.onrender.com
 *
 * Do not put application secrets in this Worker. Laravel and Render remain
 * responsible for authentication, payment processing, database access and
 * application business logic.
 */
export default {
  async fetch(request, env, ctx) {
    if (!env.KORACART_ORIGIN) {
      return new Response("KoraCart edge proxy is not configured.", {
        status: 503,
        headers: { "content-type": "text/plain; charset=utf-8" },
      });
    }

    const incomingUrl = new URL(request.url);
    const originUrl = new URL(env.KORACART_ORIGIN);

    if (!["https:", "http:"].includes(originUrl.protocol)) {
      return new Response("Invalid KORACART_ORIGIN configuration.", { status: 500 });
    }

    const upstreamUrl = new URL(
      incomingUrl.pathname + incomingUrl.search,
      originUrl
    );

    const isBuildAsset =
      request.method === "GET" &&
      incomingUrl.pathname.startsWith("/build/assets/");

    // Only immutable Vite build assets are cached. Never cache HTML, account
    // pages, carts, checkout, payment callbacks, webhooks or dashboard data.
    const cacheKey = new Request(incomingUrl.toString(), { method: "GET" });
    if (isBuildAsset) {
      const cached = await caches.default.match(cacheKey);
      if (cached) {
        const headers = new Headers(cached.headers);
        headers.set("X-KoraCart-Edge-Cache", "HIT");
        return new Response(cached.body, {
          status: cached.status,
          statusText: cached.statusText,
          headers,
        });
      }
    }

    // Clone the incoming request so POST bodies, cookies, query strings and
    // multipart uploads are forwarded without parsing or modifying them.
    const upstreamRequest = new Request(upstreamUrl.toString(), request);
    upstreamRequest.headers.set("X-Forwarded-Host", incomingUrl.host);
    upstreamRequest.headers.set("X-Forwarded-Proto", "https");
    upstreamRequest.headers.set("X-Forwarded-Port", "443");
    upstreamRequest.headers.set("X-KoraCart-Edge", "cloudflare");
    upstreamRequest.headers.delete("host");

    let upstreamResponse;
    try {
      upstreamResponse = await fetch(upstreamRequest, { redirect: "manual" });
    } catch (_error) {
      return new Response("KoraCart is temporarily unavailable. Please try again.", {
        status: 502,
        headers: {
          "content-type": "text/plain; charset=utf-8",
          "cache-control": "no-store",
        },
      });
    }

    const responseHeaders = new Headers(upstreamResponse.headers);

    // Keep redirects on the public Worker hostname if Laravel or the origin
    // responds with an absolute redirect to the Render hostname.
    const location = responseHeaders.get("Location");
    if (location) {
      try {
        const redirectUrl = new URL(location, upstreamUrl);
        if (redirectUrl.hostname === originUrl.hostname) {
          redirectUrl.protocol = "https:";
          redirectUrl.host = incomingUrl.host;
          responseHeaders.set("Location", redirectUrl.toString());
        }
      } catch (_error) {
        // Leave non-URL Location values unchanged.
      }
    }

    // Conservative browser security headers. CSP is intentionally not forced
    // here because the Laravel app may require inline assets or third parties.
    responseHeaders.set("X-Content-Type-Options", "nosniff");
    responseHeaders.set("Referrer-Policy", "strict-origin-when-cross-origin");
    responseHeaders.set("X-Frame-Options", "SAMEORIGIN");
    responseHeaders.set("X-KoraCart-Edge", "cloudflare");

    if (isBuildAsset && upstreamResponse.ok && !responseHeaders.has("Set-Cookie")) {
      responseHeaders.set("Cache-Control", "public, max-age=31536000, immutable");
      const cacheableResponse = new Response(upstreamResponse.body, {
        status: upstreamResponse.status,
        statusText: upstreamResponse.statusText,
        headers: responseHeaders,
      });
      ctx.waitUntil(caches.default.put(cacheKey, cacheableResponse.clone()));
      return cacheableResponse;
    }

    // Dynamic and sensitive responses retain the origin's cache policy.
    return new Response(upstreamResponse.body, {
      status: upstreamResponse.status,
      statusText: upstreamResponse.statusText,
      headers: responseHeaders,
    });
  },
};
