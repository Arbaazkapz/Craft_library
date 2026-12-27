# Provider validation · 0.3.1

Rechecked for 0.3.1 on 27 December 2026. Nothing has changed: no real provider was contacted.

**Provider-validated** requires successful use of an actual approved account or sandbox. There were zero such interactions. Documentation was reviewed separately from execution.

| Integration | Verified locally | Blocked evidence |
|---|---|---|
| YouTube | Canonical parser, synthetic watch HTML, player selection and URL policy | Public example, physical WebView playback, actual Referer, controls, cookies and restrictions |
| Instagram | Canonical link, opt-in gate, fake oEmbed success and denial, origin tests | Approved post, configured Meta app/version and real script playback |
| Photos | Fake OAuth and Picker, cancellation, expiry, replay, redirect rejection, selected MP4, disconnect and retry | Real consent, grant revocation, remote session and selected video |
| Native media | Local FFmpeg/FFprobe, SQLite upload smoke and generated poster | Staging scanner, isolated worker, device playback, crash recovery |
| Play | Fake Publisher HTTP, mocked AccessToken verifier and Flutter stream callbacks | Internal track, test accounts, real signatures, acknowledgement timing and refunds |
| Mail | In-memory test transport | Authenticated SMTP delivery, inbox, bounces and erasure confirmation |

## Playback boundaries

Use the exact app-origin watch path and matching version and media query. Navigation delegates admit the corresponding www.youtube.com or www.instagram.com HTTPS provider frame. Permitted provider main-frame links open externally. Other navigation is denied. The watch page also limits frames and script origins. Cross-origin player internals and WebView subresources are controlled by the providers. This is not a network sandbox. Keep provider branding, ads, attribution and controls. The YouTube iframe has a minimum 200 by 200 CSS pixels and no autoplay. Preserve the HTTPS referring origin. Verify the effective identity and possible error 153 on Android. A timeout or resume can recreate the WebView. The official link remains separate from playback. A nested restriction may only appear inside the player. Test deleted, region/age-restricted and cookie-dependent cases without bypassing restrictions. No provider download or synthetic view is supported.

The Meta reference exposed v27.0 during review. The server now requires an explicitly selected supported META_GRAPH_VERSION, opt-in and a server-only token as a conservative application policy. It uses the response for eligibility and the official script for presentation. Verify actual endpoint access, review status where applicable, rate limits, branding and terms with the owner's app. Keep disabled until approved.

## Picker and import

Use a dedicated test project, canonical APP_URL plus /photos/callback and only photospicker.mediaitems.readonly. Check single-use ten-minute state, cancel and reconnect. No refresh token is requested. Encrypted session use ends at the earliest of 15 minutes, OAuth expiry and Picker expireTime. Complete selection before manual import. Check one to five distinct READY videos, fresh authenticated =dv download and quarantine. Test unready, expired, oversized, fake MIME and interrupted responses. Local selection is cleared on disconnect or successful import, with best-effort session deletion and revocation. Confirm remaining grants in Google Account, including after an abandoned browser session. The digest prevents reimport of the same Picker session. A fresh selection can reference the same source.

## Play state and offline policy

Only a server-verified active row with current guide permission may open a new download. A completing row reserves client completion for two minutes under a receipt lock. A client reporting successful completion waits for fresh store acknowledgement. An interrupted confirmation is retried through restore and scheduled reconciliation. A network timeout cannot prove exactly-once behaviour across process death. In sandbox count store and client operations, including failures just before and just after completion. Exercise wrong account, package, SKU, pending, cancellation, token replay, single-quantity restrictions, user switch and restored purchase.

The signed push endpoint checks the configured audience, issuer, verified email, subscription and package. Duplicate message IDs are ignored. Known one-time notifications re-read the store. Signed voids retain a blocking digest even before receipt registration. Unmatched ordinary events require a client restore. Reconcile missing notifications and voided purchase history separately before launch. The offline PDF uses the last successful account snapshot. Reconnect, refresh purchases and confirm removal after withdrawal, digest change or revocation. No instant remote deletion is possible offline. A previously opened page can remain visible. No DRM is claimed.

## Official references reviewed

- [YouTube required minimum functionality](https://developers.google.com/youtube/terms/required-minimum-functionality)
- [Meta Instagram oEmbed](https://developers.facebook.com/docs/graph-api/reference/instagram-oembed/)
- [Picker sessions](https://developers.google.com/photos/picker/reference/rest/v1/sessions) and [media retrieval](https://developers.google.com/photos/picker/guides/media-items)
- [Play Billing integration](https://developer.android.com/google/play/billing/integrate) and [ProductPurchaseV2](https://developers.google.com/android-publisher/api-ref/rest/v3/purchases.productsv2)
- [Authenticated Pub/Sub push](https://cloud.google.com/pubsub/docs/authenticate-push-subscriptions)
