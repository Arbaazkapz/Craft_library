# ASTRA MASTER BUILD PROMPT — GLOBAL DIY CRAFT LEARNING LIBRARY

**Project codename:** Project Craft Library  
**Implementation target:** Production-grade Android application, backend API, and web-based administration/CMS  
**Primary development agent:** Astra (fresh account; assume no access to prior ChatGPT conversations)  
**Status:** Approved V1 product direction; public brand name and final Play Store target-age declaration remain configurable/pending clearance.

---

# 0. YOUR ROLE AND PRIMARY OBJECTIVE

Act as a principal product engineer, Flutter architect, Laravel backend architect, database designer, product designer, QA lead, security engineer, and release engineer.

Your job is to **inspect the available development environment and implement the application**, not merely describe an implementation plan, generate mockups, or write a superficial prototype.

Build a complete, maintainable, secure, testable V1 of a global multi-category DIY craft-learning application. The product consists of:

1. A Flutter Android application for end users.
2. A Laravel backend with a versioned REST API.
3. A PostgreSQL database.
4. A web-based administration and content-management dashboard, preferably using Laravel Filament if it is compatible with the selected Laravel version.
5. A media and document storage system for images, diagrams, PDFs, and authorised video uploads/imports.
6. A tutorial and project-content engine that supports different craft-specific instruction types.
7. A digital purchase and entitlement system using Google Play Billing for digital goods sold inside the Android app.

The application must be designed to grow into a global business. Keep the architecture modular and extensible, but do not overengineer V1 with unnecessary microservices.

## 0.1 Important execution rules

- Do not assume this prompt is accompanied by the previous planning conversation. This document is the complete product context.
- First inspect the current workspace, existing repositories, installed SDKs, available tools, environment variables, and existing code. Do not overwrite an existing project without understanding it.
- If the workspace is empty, create a clean, documented project structure.
- If existing code is present, preserve useful work and produce an implementation plan before modifying it.
- Work in small, verifiable phases. Keep the application buildable throughout development.
- Do not stop after generating a plan. Implement the agreed scope.
- Do not claim a feature is complete unless it is implemented and tested.
- Do not substitute a screenshot, static page, fake data, or hardcoded success state for real functionality.
- Do not leave buttons, menu items, or controls that appear functional but do nothing. Hide unfinished features or clearly mark them as unavailable in non-production builds.
- Do not fabricate creators, licensed videos, user reviews, purchases, analytics, project tests, or content permissions.
- Use current official documentation to verify SDKs, API requirements, store rules, package compatibility, and provider policies at implementation time. Do not blindly copy outdated examples.
- Pin compatible dependency versions and record the rationale. Avoid unmaintained packages.
- Never hardcode passwords, API keys, service-account credentials, OAuth secrets, signing keys, or payment secrets.
- Use environment variables or a secure secret manager. Commit only safe example environment files.
- When a live third-party account, API approval, client ID, certificate, or key is unavailable, implement the real integration boundary, configuration validation, sandbox/test mode where available, and precise setup documentation. Do not pretend the live service is connected.
- If a requirement is blocked by a platform API or policy, explain the limitation, implement a compliant fallback, and document the remaining action.
- Do not spend time inventing extra V1 features that are outside this specification.
- Maintain an implementation log, decisions log, and completion checklist.
- Run tests, static analysis, formatting, migrations, and builds after each meaningful phase.
- Fix regressions before moving on.

## 0.2 Definition of production-grade

“Production-grade” means the code and architecture are suitable for a real release after the owner supplies production credentials, completes provider onboarding, performs final legal review, and deploys to production infrastructure.

Never claim the application is fully live or production-deployed if credentials, store approval, domain/DNS, app signing, provider review, or production hosting have not actually been completed. Report these as explicit external launch blockers.

---

# 1. PRODUCT VISION

## 1.1 Product concept

Create a global DIY craft-learning library where users can discover different creative hobbies, select a specific design, and learn how to make it through clear, structured, step-by-step tutorials.

The product is not simply a directory of YouTube videos. It is a **project-completion platform**.

The core promise is:

> Discover something you want to make. Get the materials, instructions, demonstrations, and printable guide needed to make it yourself.

Users should be able to:

1. Browse craft categories.
2. Explore design collections within a category.
3. Open a project and see its finished result, difficulty, estimated time, dimensions, and materials.
4. Follow a structured tutorial with text, step photographs, diagrams, counters, checklists, and permitted video demonstrations.
5. Save projects and resume progress.
6. Purchase optional detailed PDF guides.
7. Download permitted project resources for offline access.

## 1.2 Positioning

- Global audience.
- English-first at launch, but localisation-ready.
- Android-first.
- New standalone brand, independent of the user's existing SetArts business.
- Friendly, modern, creative-studio identity.
- Suitable for hobbyists and beginners, with craft-specific safety warnings.
- Not designed or marketed specifically to children under 13. Do not make a final Google Play age declaration until the completed app, marketing, and applicable legal requirements have been reviewed. Do not use child-directed artwork, copy, or acquisition campaigns by default.

## 1.3 Brand status

The public brand name is intentionally **TBD**. Earlier naming ideas such as Craftora, Makerly, MakeBloom, MakeNest, and similar common craft combinations must not be adopted without a full clearance process. Some names already have relevant market use or trademark conflicts.

For development only:

- Use the internal project label `Project Craft Library`.
- Create one central app-brand configuration for display name, short name, logo, icon, tagline, website, support details, and theme tokens.
- Do not scatter a temporary name throughout source code.
- Use a neutral placeholder wordmark in prototypes and internal builds.
- Keep the logo and visual identity replaceable without changing layouts or business logic.
- Do not publish a temporary project name as the final Play Store brand.

## 1.4 Provisional visual direction

Use a calm, warm, premium creative-studio visual identity. The final identity can be changed after naming and brand clearance.

Provisional palette:

- Warm ivory: `#F7F5F0`
- Craft green: `#2F6B57`
- Terracotta: `#D98263`
- Warm gold: `#E9B86B`
- Charcoal: `#252A28`
- Soft sage: `#E8EFE8`

Use design tokens rather than hardcoded colours. Check contrast and accessibility. Do not let the palette reduce readability.

Visual principles:

- Modern, warm, welcoming, and not childish.
- Clear hierarchy and generous spacing.
- Rounded but restrained cards and controls.
- High-quality craft photography is the main visual asset.
- Avoid clutter, excessive gradients, excessive animation, and noisy UI.
- Create coherent light theme support. Prepare design tokens for a future dark theme, but dark mode is not a launch blocker unless it can be implemented cleanly.
- Support Android accessibility features, text scaling, TalkBack semantics, and adequate touch-target sizes.

Provisional positioning line: **“Find it. Learn it. Make it.”** Keep it configurable.

---

# 2. CONFIRMED BUSINESS DECISIONS

Treat these decisions as approved unless the owner explicitly changes them:

| Area | Decision |
|---|---|
| Audience | Global; English-first |
| Platform | Android first |
| App identity | New independent brand; name TBD |
| Product identity | Multi-category DIY tutorial and project library |
| Initial craft categories | Crochet; Pipe Cleaner Art; Beading & Accessories |
| Initial catalogue target | 30 polished, tested projects; 10 per category |
| Content model | Hybrid: original content, licensed creators, AI-assisted editorial work |
| Creator outreach | Only after a demonstrable app with polished sample tutorials is ready |
| Video sources | YouTube embeds, Instagram embeds, Google Photos selected-media imports, direct authorised uploads |
| Main monetisation at launch | Free tutorials + individual paid PDF guides and project bundles |
| Subscriptions | Architecture-ready; do not require launch activation |
| Creator marketplace | Future release, not V1 |
| Public social/community feed | Not V1 |
| Offline | Saved project text, diagrams, images, and purchased/downloaded PDFs where rights permit |
| AdMob | Future option; architectural foundation only, ads disabled at launch |
| AI photo-to-pattern generator | Future release, not V1 |
| Physical DIY kits | Future business extension, not V1 |

---

# 3. V1 SCOPE AND NON-GOALS

## 3.1 V1 must include

### End-user Android app

- App launch and optional onboarding.
- Guest browsing.
- Account registration/sign-in when required for sync or purchases.
- Home screen.
- Explore screen.
- Craft category and subcategory browsing.
- Search and filters.
- Project details.
- Materials and tools list.
- Step-by-step tutorial mode.
- Video viewing/integration with source-specific behaviour.
- Progress tracking and resume.
- Saved projects.
- My Projects screen.
- Offline downloads for permitted resources.
- PDF preview and one-time PDF purchase.
- Purchase history and restore purchases.
- Profile, settings, privacy, support, and legal pages.
- Error, loading, empty, and offline states.

### Backend

- Authentication and authorisation.
- Versioned REST API.
- Categories, projects, project versions, materials, steps, media, and tutorial content.
- User saved projects and progress sync.
- Purchase verification and entitlement management.
- PDF generation and secure downloads.
- Video-source metadata and permission status.
- Direct media uploads and media processing workflow.
- Admin and editorial workflows.
- Analytics event collection using data minimisation.
- Audit logs.

### Web admin/CMS

- Admin login and role-based permissions.
- Overview dashboard.
- Category and subcategory management.
- Project creation and editing.
- Craft-specific tutorial editor.
- Materials editor.
- Media library.
- Video source management.
- PDF guide generation and versioning.
- Creator and licence records.
- Editorial review and publish workflow.
- Purchases and customer-support lookup.
- Basic product and content analytics.
- Feature flag management.

## 3.2 Explicitly out of V1

Do not implement these as if they are launch features:

- AI conversion of an arbitrary photograph into a validated crochet, pipe-cleaner, bead, or other craft pattern.
- Public creator self-service marketplace.
- Public social feed, comments, direct messages, follower system, or public user profiles.
- Live workshops or conferencing.
- Physical kit checkout or international shipping.
- User-to-user selling.
- Complex gamification, streaks, leaderboards, or reward points.
- Mandatory subscriptions.
- iOS app (keep architecture portable, but do not create an unfinished iOS release).
- Unapproved third-party video scraping or downloading.

It is acceptable to create documented extension points for future features, but do not bloat V1 or expose non-functional UI.

---

# 4. INITIAL CONTENT CATALOGUE

Create the initial three categories and the following 30 **editorial project records** as draft content entries or seedable catalogue records.

Important: project titles are catalogue ideas, not evidence that a validated tutorial exists. Do not invent final stitch counts, exact cutting measurements, safety claims, or tested instructions. Content records must remain in `draft` or `needs_content` state until complete instructions, rights, media, and physical testing are supplied and approved.

## 4.1 Crochet — 10 projects

1. Crochet Flower
2. Daisy Keychain
3. Mini Tote Bag
4. Bucket Hat
5. Flower Coaster
6. Mini Amigurumi Bee
7. Crochet Bow Hair Clip
8. Small Crochet Pouch
9. Granny Square Bookmark
10. Strawberry Charm

## 4.2 Pipe Cleaner Art — 10 projects

1. Pipe-Cleaner Rose
2. Pipe-Cleaner Tulip
3. Sunflower
4. Daisy
5. Butterfly
6. Mini Teddy Bear
7. Flower Bouquet
8. Caterpillar
9. Flower Ring
10. Mini Flower Pot

## 4.3 Beading & Accessories — 10 projects

1. Friendship Bracelet
2. Flower Bracelet
3. Heart Phone Charm
4. Flower Earrings
5. Beaded Keychain
6. Pearl Necklace
7. Bag Charm
8. Butterfly Bracelet
9. Initial Keychain
10. Beaded Anklet

## 4.4 Foundation lessons

Create category structures for free foundational lessons:

- Crochet: hook/yarn basics, slip knot and chain, basic stitch/reading-pattern introduction.
- Pipe-cleaner art: stem/material introduction, basic bends and twists, basic flower/shape construction.
- Beading: bead/thread/tool introduction, basic threading, knotting and fastening.

Foundation lessons must also be reviewed and tested before publication.

## 4.5 Content quality gate

A project must not be published unless the required data is complete:

- Finished-product reference image.
- Project description and outcome.
- Category and subcategory.
- Difficulty level.
- Estimated duration, marked as an estimate.
- Finished dimensions where relevant.
- Materials and tools, with quantities and units where known.
- Ordered tutorial steps.
- Step-specific media where required.
- Common mistakes or troubleshooting where appropriate.
- Safety instructions appropriate to the materials and tools.
- Content owner/creator attribution.
- Documented commercial/display rights for all external assets.
- Expert review.
- Physical test record confirming the project was made successfully using the published instructions.
- PDF approval and version if a paid guide is offered.

Do not allow AI-written instructions to auto-publish without expert review and physical validation.

---

# 5. END-USER APP INFORMATION ARCHITECTURE

Use four primary bottom-navigation destinations:

1. Home
2. Explore
3. My Projects
4. Profile

Search should be readily accessible from Home and Explore.

## 5.1 Welcome and onboarding

- Brief brand introduction.
- Optional selection of preferred craft interests.
- Optional skill-level selection.
- Do not require account creation before browsing.
- Allow guest browsing.
- Explain account benefits only when useful: cloud sync, saved projects, purchases and progress across devices.
- Do not ask for unnecessary personal data.

## 5.2 Home

Include:

- Search entry.
- Browse craft categories.
- Trending projects, but only use measured platform data when available; do not label content “trending” based on invented numbers.
- Recently added projects.
- Beginner-friendly collection.
- Seasonal collections when editorially curated.
- Continue learning/resume section for signed-in users or locally saved guest progress.
- Recommended projects, initially based on chosen interests and simple rules rather than a complex AI engine.

## 5.3 Explore

- All craft categories.
- Subcategory browsing.
- Project grid/list.
- Filters for difficulty, estimated duration, materials, category and free/premium availability.
- Sort by newest and editorially featured. Only add popularity sort when reliable usage metrics exist.
- Empty search state and useful search suggestions.

## 5.4 Category and subcategory pages

Each category page should show:

- Category title, description and hero image.
- Subcategories.
- Featured projects.
- All projects.
- Difficulty/time filters.
- New/free/premium labels where accurate.

Separate the craft technique from the finished object. A keychain can belong to crochet, beading, clay, or other techniques; it is not necessarily a craft technique itself.

## 5.5 Project detail page

Show:

- Finished-project photographs.
- Name and description.
- Category/subcategory.
- Difficulty.
- Estimated time.
- Dimensions or available size options.
- Materials and quantities.
- Tools required.
- Optional material substitutes, only when validated.
- Safety notes.
- Tutorial preview and step count.
- Video availability and creator attribution.
- PDF guide availability and price.
- Save project action.
- Start/resume tutorial action.

Do not put a paywall in front of a third-party YouTube or Instagram embed. Third-party embeds must remain playable without buying our PDF or subscription, subject to provider rules.

## 5.6 Tutorial experience

Provide two complementary modes:

### Step mode

- One meaningful action per step.
- Step number and progress.
- Written instructions.
- Step photograph/diagram.
- Previous/next controls.
- Mark step complete.
- Resume at the last completed/current step.
- Category-specific counters and controls.
- Troubleshooting hints when available.
- Keep screen-awake option while actively following a tutorial, user-controllable.
- Adequate touch targets and accessibility labels.

### Watch mode

- Play the full tutorial video where a suitable source exists.
- Preserve the original provider's player and controls.
- Show creator name and source link.
- Allow the user to switch to written Step mode.
- Do not autoplay videos by default.
- Do not create artificial views, incentivise views, block ads, or alter provider player controls.

The user must be able to switch between Watch and Step modes without losing tutorial progress.

## 5.7 Craft-specific tutorial components

Do not force all craft categories into a single generic step template.

### Crochet

Support:
- Yarn type, weight and colour.
- Hook size and unit.
- Stitch terminology and abbreviation glossary.
- Explicit US/UK terminology setting per pattern.
- Rows/rounds.
- Stitch counts.
- Repeat instructions.
- Row and stitch counters.
- Finished dimensions and size variants when validated.

### Knitting (future category, prepare architecture)

Support row/stitch counters, needles, yarn weight, gauge and pattern notation.

### Pipe-cleaner art

Support:
- Stem colours and counts.
- Cutting lengths and units.
- Bend/twist sequence.
- Petal/leaf/part counts.
- Assembly order.
- Diagram and close-up media.
- Tool and sharp-edge warnings where relevant.

### Beading/accessories

Support:
- Bead type, size, colour and quantity.
- Thread/wire type and length.
- Sequence diagram or bead-grid representation.
- Knotting and fastening instructions.
- Findings/tools.
- Skin-contact/material safety notes where relevant.

### Future category templates

Design the tutorial engine so additional craft types can add validated structured fields without changing the common project UI. Examples: nail-art layers and curing steps; clay dimensions and material-specific drying/baking; embroidery stitch maps; tufting/punch-needle colour and stitch density.

## 5.8 My Projects

Tabs or filters for:

- Saved.
- In progress.
- Completed.
- Downloads.
- Purchased guides.

Allow users to optionally add a private photo of their completed project. Do not add public sharing in V1.

## 5.9 Profile and settings

Include:

- Account details.
- Sign-in methods.
- Purchase history.
- Restore purchases.
- Download manager and storage usage.
- Language preference (English at launch; localisation-ready).
- Measurement preference (metric/imperial).
- Notification preferences.
- Privacy and consent settings where applicable.
- Data export/deletion request.
- Support/contact.
- Terms, privacy policy and content/copyright information.
- App version/build information.

---

# 6. FREE AND PREMIUM CONTENT MODEL

## 6.1 Free access

Users should be able to:

- Browse the catalogue.
- Open project detail pages.
- Access selected free tutorials.
- Watch permitted third-party embedded videos without paying for the video.
- Save a limited or reasonable amount of projects; choose a simple V1 policy and make it configurable.
- Follow free text/image-based tutorials.

## 6.2 Paid digital guides

Users can purchase individual downloadable PDFs and curated PDF bundles.

Indicative price hypotheses for business configuration/testing only (not fixed code):

- India individual guide: approximately ₹49–₹149 depending on depth.
- International individual guide: approximately US$1.49–US$3.99.
- Bundles: priced according to the number and depth of guides.

Use Google Play's supported localised product prices; never hardcode exchange-rate conversions or a single global price.

A paid PDF should provide meaningful additional value:

- Complete materials and quantities.
- Full printable instructions.
- Diagrams and pattern charts where appropriate.
- Measurement tables.
- Troubleshooting.
- Finishing guidance.
- Clear photographs.

Do not sell a PDF that merely repeats a small amount of free on-screen text.

## 6.3 Purchase and entitlement rules

- Use Google Play Billing for digital PDFs and bundles sold inside the Play-distributed Android app, subject to the applicable current Play policies and any permitted regional programmes.
- Verify purchases on the backend using the official Google Play Developer API/verification mechanism.
- Never grant paid access based solely on a client-side “success” callback.
- Make verification idempotent.
- Handle pending, purchased, cancelled, refunded, revoked and chargeback/revocation states correctly.
- Implement Restore Purchases.
- Link permanent guide entitlements to the relevant product/purchase and guide version.
- Keep subscriptions architecture-ready but do not require subscription purchase at V1 launch.
- Do not use Razorpay/Stripe checkout inside the Android app for digital content unless current Google Play policies clearly permit the specific transaction path.
- Physical DIY kits are a future physical-goods commerce feature and must use an appropriate physical-goods payment flow, not be confused with digital billing.

## 6.4 PDF generation and versioning

Generate PDFs from the same structured, versioned project content used by the app. Do not maintain separate conflicting tutorial and PDF instructions.

Requirements:

- Version each project and PDF.
- Store generation metadata.
- Use a consistent branded template, replaceable after brand finalisation.
- Include creator attribution and licence notices where required.
- Use secure download links with expiry for online transfer.
- Permit a purchased/downloaded PDF to be read offline in the app.
- Handle corrections and inform users when a material safety or instruction correction affects a version they downloaded/purchased.
- Do not silently replace a paid guide with an incompatible version.

---

# 7. VIDEO SOURCE MANAGER

Implement one provider-independent video architecture. Video source management belongs in the Admin CMS for V1.

The V1 sources are:

1. YouTube.
2. Instagram public posts/Reels where embedding is supported.
3. Google Photos selected-media import.
4. Direct authorised video uploads.

## 7.1 Shared video metadata

Each video resource should support:

- Provider/type.
- Provider video ID or canonical URL.
- Internal title/description.
- Creator record.
- Project association.
- Optional tutorial-step association.
- Full-project vs step-specific type.
- Creator/source attribution.
- Permission/rights status.
- Commercial-use permission record where relevant.
- Embedding/import availability status.
- Geographic or provider restrictions if known.
- Last availability check.
- Fallback URL/message.
- Sort/order.

## 7.2 YouTube

- Use the official YouTube embedded player/IFrame Player approach supported by current platform documentation and Android/Flutter implementation constraints.
- Parse and validate supported YouTube URLs to canonical video IDs.
- Keep the original YouTube player, controls, branding and required behaviour.
- Do not download, scrape, proxy, rehost, remove advertisements from, or modify YouTube videos.
- Do not gate a YouTube video behind a paid PDF or subscription.
- Do not autoplay by default.
- Do not create incentives for watching, liking, subscribing or artificially inflating views.
- Honour disabled embedding, age restrictions, region restrictions, removed/private/unavailable video states.
- Provide a clear “Open on YouTube” fallback when embedding is unavailable.
- Preserve attribution and creator channel link.
- Even when embedding is technically allowed, require our documented creator permission for content featured in the official partnership programme.

## 7.3 Instagram

- Use Meta's official embedding/oEmbed mechanisms and comply with the current Meta terms and technical requirements.
- Validate supported public Reel/post URLs.
- Do not scrape Instagram pages, bypass login/privacy restrictions, download videos using unofficial methods, or rehost third-party Instagram content.
- Only show content where embedding is available and the required creator permission/rights process is satisfied.
- Preserve attribution and original post links.
- Provide a robust fallback to open the original post in a supported browser/app when in-app embedding is unavailable.
- Verify whether Meta app review, access token, business verification, oEmbed permissions, or other provider setup is currently required; document it.
- Do not assume every Instagram post is embeddable.

## 7.4 Google Photos selected-media import

Google Photos is an **import source**, not a permanent embedded playback provider.

- Use the current official Google Photos Picker API or the current supported equivalent at implementation time.
- Do not request broad/unrestricted access to a user's entire Google Photos library.
- Let an authorised admin/creator explicitly select the media to import.
- Import only selected videos for which the uploader confirms ownership or valid commercial distribution rights.
- Google Photos item access URLs may be temporary; copy the authorised selected media into our own secure media storage immediately and do not persist an expiring URL as the playback URL.
- Store source metadata and consent/rights records.
- Support disconnect/revocation and safe token handling.
- Use current OAuth scopes and consent screens only.
- Provide setup instructions for Google Cloud project, OAuth client and API enablement.

## 7.5 Direct video upload

- Admin/editor-only in V1.
- Confirm uploader rights and required release/licence.
- Validate file type using actual file content, not just extension.
- Enforce configurable size, duration and resolution limits.
- Use signed/resumable upload where feasible.
- Store uploads in private/quarantine state until validation completes.
- Scan/validate files and reject malformed content.
- Generate thumbnails and metadata.
- Support transcoding/adaptive delivery through a managed video provider or a properly maintained background processing pipeline.
- Keep the video hosting provider behind an adapter so it can be changed.
- Use private storage and authorised playback URLs/tokens where appropriate.
- Log processing failures and provide retry controls.

## 7.6 Video UX

- A project can have multiple video resources.
- A tutorial can have a main full-project video plus step-specific demonstrations.
- The user can switch between Watch mode and Step mode without losing progress.
- External embeds remain online-only.
- Our own approved uploaded/imported media can be made downloadable for offline use only where the applicable rights permit it.
- Never promise that embedding automatically increases YouTube views, subscribers, monetisation, or Instagram engagement.
- Do not place AdMob advertisements on screens containing embedded third-party videos.

---

# 8. ADMIN CMS AND CONTENT OPERATIONS

Build the admin dashboard as a real operational product, not a demo page.

## 8.1 Admin roles

Implement role-based access control with at least:

- Super Admin/Owner: full system access.
- Content Manager: create/edit content and manage categories.
- Craft Reviewer: review instructions and record physical testing approval.
- Rights Reviewer: approve creator permissions and asset licences.
- Media Manager: upload/import/manage media.
- Finance/Support: read-only purchase lookup and approved support actions.

Least privilege must be the default. Log sensitive administrative actions.

## 8.2 Admin sections

- Dashboard and operational metrics.
- Categories and subcategories.
- Projects and collections.
- Craft-specific tutorial editor.
- Materials catalogue and project-material relationships.
- Media library.
- Video source manager.
- PDF studio and version history.
- Creator profiles and attribution.
- Creator agreements/licences.
- Review queue.
- Purchases, entitlements, refunds/revocation lookup.
- User support lookup.
- Feature flags and app configuration.
- Admin users and roles.
- Audit log.

## 8.3 Content workflow

Required workflow states:

- Draft.
- Needs Content.
- Rights Review.
- Technical Review.
- Physical Test Required.
- Corrections Required.
- Approved.
- Scheduled.
- Published.
- Archived.

Block publication when required content fields, rights, safety review, expert review, or physical test evidence are missing.

## 8.4 Creator records

Creator partnerships begin after the product is demonstrable. Do not implement creator outreach automation or a public creator marketplace in V1.

However, the CMS must support internal creator records with:

- Name and display identity.
- Contact details with access controls.
- YouTube/Instagram profile links.
- Bio and profile image permissions.
- Featured videos.
- Creator attribution text.
- Agreement/permission documents.
- Licence scope, start date, end date, territory, permitted platform and permitted uses.
- Commissioned-content terms.
- Payment/compensation notes, visible only to authorised staff.
- Asset ownership and evidence.

Do not assume that permission to embed a video is also permission to reproduce its written tutorial, still images, thumbnails, PDF, or derivative content. Store separate rights where necessary.

## 8.5 Editorial review records

For each project, support:

- Reviewer identity.
- Date and review outcome.
- Physical test date.
- Materials actually used.
- Whether the published instructions produced the intended outcome.
- Corrections required.
- Safety notes.
- Final approval.

---

# 9. FUTURE ADMOB FOUNDATION — DISABLED AT LAUNCH

The owner wants an additional future monetisation channel using Google AdMob, but no ads should appear at launch.

## 9.1 V1 architecture

- Create a modular advertising abstraction/service.
- Create per-placement and global feature flags.
- Create remote/configurable placement rules.
- Create an explicit consent-management integration path using Google's UMP SDK and current official Flutter/Android guidance.
- Keep ad unit IDs and AdMob application IDs in environment/configuration, never hardcode production IDs.
- Include test configuration only in development/test environments.
- Keep real ad requests disabled by default.
- Do not initialise ad-serving SDKs, request ads, collect advertising identifiers, or show placeholders as if they are live ads when global ads flag is false.
- Ensure production builds default to `ADS_ENABLED=false`.
- Document exact activation steps and privacy/store declarations needed before turning on ads.

## 9.2 Future permitted placements

Potential future placements, after review:

- Home.
- Explore.
- Category browsing.
- Project collection browsing.

Use small adaptive banner or appropriately spaced inline units. Prevent accidental clicks by keeping clear separation from navigation and interactive controls.

Never place ads:

- During active tutorial steps.
- On or around embedded YouTube/Instagram video players.
- In the PDF reader.
- On checkout or payment screens.
- In onboarding, login, or consent flows.
- Where an ad can be mistaken for a tutorial control or project content.

Prepare a future ad-free premium entitlement, but do not launch a subscription solely for ad removal in V1.

When ads are activated, implement current UMP consent requirements, privacy options, regional rules, and Google Play advertising declarations. Verify current requirements against official Google documentation at activation time.

---

# 10. TECHNICAL ARCHITECTURE

## 10.1 Preferred stack

Use these technologies unless the environment or a verified compatibility issue requires a documented adjustment:

- Mobile: Flutter/Dart, Android first.
- Backend: Laravel/PHP.
- Admin: Laravel Filament or a similarly mature Laravel-native admin framework.
- Database: PostgreSQL.
- Cache/queue: Redis and Laravel queues.
- API: Versioned REST, e.g. `/api/v1/...`.
- API documentation: OpenAPI/Swagger.
- Media: S3-compatible object storage behind a storage abstraction.
- CDN: Configurable CDN for static media.
- Push notifications: Firebase Cloud Messaging, optional in initial release and controlled by preferences.
- Analytics/crash reporting: Firebase Analytics/Crashlytics or a privacy-appropriate equivalent, with data minimisation.
- Mobile local persistence: use a maintained SQLite-based local database or other supported persistence layer for saved content/progress/download metadata.

Check current stable/support status and compatibility before choosing exact package versions. Pin versions and document them.

## 10.2 Repository structure

Prefer a clear monorepo if the environment supports it:

```text
project-craft-library/
  mobile/                 # Flutter Android application
  backend/                # Laravel API + Filament admin
  docs/                   # Architecture, setup, API, operations, policies
  infrastructure/         # Deployment and environment templates
  scripts/                # Safe setup, seed, test and maintenance scripts
  .gitignore
  README.md
```

If a separate repository approach is better for the actual environment, document the reason and keep API contracts centralised.

## 10.3 Environments

Provide distinct configuration for:

- Local development.
- Automated test.
- Staging.
- Production.

Never point local builds at production services by default.

Use safe example env files. Validate required environment values at startup and fail clearly when required production configuration is missing.

## 10.4 Backend architecture

Use well-separated Laravel modules/domains for:

- Authentication and accounts.
- Catalogue and discovery.
- Projects and project versions.
- Tutorials and progress.
- Materials.
- Media and video integrations.
- PDF generation and downloads.
- Billing and entitlements.
- Creator and rights management.
- Admin/CMS.
- Analytics and audit logging.
- Feature flags/configuration.

Keep business rules in services/actions, not scattered through controllers. Use Form Requests or equivalent validation, policies/permissions, database transactions and queued jobs where appropriate.

## 10.5 Database design

Create migrations, foreign keys, indexes, constraints and seeders. The data model must at minimum represent:

- users
- user_preferences
- admin_roles/permissions
- categories
- subcategories
- collections
- projects
- project_versions
- project_materials
- materials
- tools
- tutorial_steps
- step_media
- craft_specific_step_data or validated typed extension structures
- media_assets
- video_sources
- creators
- creator_licences/agreements
- rights_evidence
- physical_test_records
- pdf_guides
- pdf_guide_versions
- store_products
- purchase_transactions
- purchase_events/webhook_events
- entitlements
- saved_projects
- user_project_progress
- user_step_progress
- offline_download_records
- support_requests
- analytics_events or analytics export mechanism
- feature_flags/configuration
- admin_audit_logs

Use explicit typed fields for common, queryable data. For craft-specific flexible attributes, JSONB can be used only with strict server-side schemas/validation per craft type. Do not turn the entire data model into arbitrary JSON.

### Versioning requirements

- Project content must be versioned.
- Tutorial steps must belong to a project version.
- PDF guides must be generated from an explicit project version.
- A purchase must reference the relevant store product and applicable guide/version entitlement.
- Corrections must preserve audit history.
- Do not silently change purchased guide content in a way that breaks an existing user entitlement.

## 10.6 API requirements

At minimum, define documented and tested API endpoints for:

### Public catalogue

- List categories.
- List category/subcategory projects.
- Search and filter projects.
- Project detail and version metadata.
- Project/tutorial content.
- Public creator attribution records where appropriate.

### Authenticated user

- Register/login/logout and session/token lifecycle.
- User profile/preferences.
- Saved projects create/list/delete.
- Project progress sync/read/update.
- Download entitlements and signed media/PDF links.
- Purchase history.
- Restore/sync purchase state.
- Account data export/deletion request.

### Billing

- Verify purchase token.
- Receive and process official store notifications where configured.
- Query entitlement state.
- Process refund/revocation updates idempotently.

### Admin

Use authenticated, permission-protected admin routes/actions and/or Filament actions. Never expose unrestricted content management endpoints to ordinary users.

API standards:

- Consistent JSON response structure.
- Appropriate HTTP status codes.
- Pagination.
- Input validation.
- Rate limits.
- Idempotency for payment-related operations.
- Request correlation IDs and useful server logs.
- OpenAPI documentation.
- No sensitive data in error responses.

---

# 11. OFFLINE-FIRST PROJECT EXPERIENCE

Users should be able to save a project package for offline reference.

## 11.1 Offline-capable assets

Where rights permit, download:

- Project overview and metadata.
- Written instructions.
- Step photographs.
- Diagrams.
- Materials list.
- Safety notes.
- Purchased PDF.
- Progress/counter state.
- Our own directly hosted/imported video only where the licence expressly permits offline caching/download.

## 11.2 Online-only assets

- YouTube embeds.
- Instagram embeds.
- Other third-party embed content unless a provider's official terms expressly permit a different offline path.

## 11.3 Offline requirements

- Download project package.
- Show progress and estimated file size when available.
- Resume interrupted downloads.
- Verify downloaded assets with hashes/checksums where practical.
- Save in app-private storage.
- Display storage usage.
- Delete selected downloads.
- Handle outdated project versions.
- Avoid deleting a purchased entitlement when local files are removed.
- Clearly label unavailable online-only video while keeping written instructions usable.
- Persist step progress locally and sync when a user is authenticated and online.

---

# 12. SEARCH, DISCOVERY, ANALYTICS AND RECOMMENDATIONS

## 12.1 Search

Support search by:

- Project title.
- Category/subcategory.
- Craft technique.
- Object/design name.
- Material.
- Tags.

Add filters for skill level, estimated time, category and free/premium.

Use PostgreSQL full-text search or a suitable simple search implementation for V1. Do not add a complex search cluster before it is justified.

## 12.2 Recommendations

V1 recommendations may use transparent, deterministic rules:

- Selected interests.
- Beginner suitability.
- Recently viewed/saved projects.
- Editorially featured content.

Do not claim AI-powered personalisation unless a real model/system is implemented.

## 12.3 Analytics events

Track essential privacy-conscious events:

- App opened.
- Category viewed.
- Search performed (avoid storing sensitive free-text unnecessarily).
- Project viewed.
- Tutorial started.
- Step completed.
- Tutorial completed.
- Project saved.
- PDF preview opened.
- Purchase initiated/success/failure.
- Download started/completed/failed.
- Video play initiated where measurable and provider-compatible.
- Creator channel/post link clicked.

Distinguish our own events from third-party YouTube/Instagram analytics. Do not fabricate third-party view counts or claim that an app video play necessarily counted as a platform view.

Build admin reporting for:

- New users.
- Active users.
- Category/project views.
- Tutorial starts and completions.
- PDF conversion and revenue.
- Repeat usage/retention.
- Download failures.
- Purchase failures/refunds.
- Content performance.

Do not display meaningless or fabricated metrics when there is insufficient data.

---

# 13. SECURITY, PRIVACY, COPYRIGHT AND SAFETY

## 13.1 Security

- Use secure authentication and token storage.
- Use Laravel policies/permissions for access control.
- Use admin 2FA where supported.
- Rate limit authentication, search, uploads and sensitive endpoints.
- Validate all user and admin input server-side.
- Validate file content/type, size, and allowed extensions.
- Store media in private buckets by default; expose only intended public assets or signed URLs.
- Encrypt secrets at rest where applicable.
- Do not commit secrets.
- Protect against common web/API risks, including IDOR, mass assignment, injection, XSS, CSRF where applicable, SSRF through URL fetch/import features, and insecure direct file uploads.
- Use safe image/video processing and quarantine untrusted uploads.
- Keep dependency/security scanning in CI.
- Provide an incident/logging approach without logging access tokens or sensitive personal data.

## 13.2 Privacy

- Collect only data needed to operate the application.
- Do not request precise location.
- Provide a privacy policy and terms before release.
- Support account deletion and data deletion requests.
- Document third-party SDKs and data collection.
- Keep analytics and ad tracking separate from core account functionality.
- Do not activate ads at launch.
- Respect provider consent and OAuth revocation.
- Use current privacy requirements for target markets.

## 13.3 Age and children

- Default product strategy is not to design or market the application specifically for children under 13.
- Do not use child-directed marketing or visual treatments by default.
- Do not create child profiles, public social features, or child messaging in V1.
- Add project safety labels and adult-supervision warnings where tools/materials require them.
- Before release, accurately declare the app's target audience in Google Play based on the completed app, store listing, marketing and legal review.
- If the owner later chooses to include children as an intended target audience, stop and complete the applicable Google Play Families, privacy, consent, and advertising review before enabling that audience or relevant SDKs.

## 13.4 Copyright and creator rights

- Do not copy random Pinterest images, YouTube videos, Instagram videos, or tutorials and sell them.
- Require documented rights/permission for external material included in the app or PDF.
- Separate permission to embed from permission to reproduce, download, redistribute, edit, translate, or use in commercial PDFs.
- Preserve creator credit and source links.
- Provide a copyright complaint/takedown process.
- Keep a rights register and evidence.
- Remove or disable content when permission expires or a valid takedown is received.

## 13.5 Craft safety

Each project must contain appropriate craft-specific safety guidance.

Examples:

- Scissors, needles, pins, hooks and sharp wire ends.
- Hot glue guns and hot tools.
- Polymer/clay curing or baking instructions only according to the product manufacturer's specification.
- Nail products, ventilation, skin contact, UV curing and allergy warnings where relevant.
- Small beads/parts and choking hazards.
- Adult supervision where appropriate.

Do not make unsupported claims that a project is safe for all ages.

---

# 14. FUTURE EXTENSIBILITY

Keep the architecture ready for later features without implementing them as fake V1 functionality:

- Additional craft categories: clay, nail art, knitting, embroidery, punch needle/tufting, string art, resin and other crafts.
- Creator marketplace and self-service creator accounts.
- Creator-specific analytics and revenue share.
- Subscription tiers.
- AdMob banner/inline ads.
- Ad-free premium access.
- Physical DIY starter kits and affiliate commerce.
- AI assistance for editorial formatting/translation.
- AI photo-to-pattern generation only after craft-specific technical validation.
- iOS app.
- Additional languages and localised measurement terminology.

Use adapters/interfaces and configuration where doing so is reasonable. Do not build speculative systems that make V1 harder to maintain.

---

# 15. TESTING AND QUALITY ASSURANCE

Testing is mandatory, not optional.

## 15.1 Backend tests

- Unit tests for core business logic.
- Feature/API tests for authentication, catalogue, project versions, progress, purchase verification, entitlement, downloads and admin permissions.
- Database migration and seeder tests.
- Validation/error-path tests.
- Payment idempotency and duplicate webhook tests.
- File upload validation and authorisation tests.
- Rights/publishing workflow tests.

## 15.2 Flutter tests

- Unit tests for models, repositories, services and state management.
- Widget tests for main screens and important states.
- Integration tests for onboarding, guest browsing, project discovery, tutorials, saving progress, purchase sandbox, download and offline use.
- Video fallback tests.
- Accessibility checks where supported.
- Regression tests for navigation and state restoration.

## 15.3 Admin tests

- RBAC tests.
- Draft-to-published workflow tests.
- Required-field and rights gates.
- PDF version generation tests.
- Video source availability/fallback tests.
- Audit log tests.

## 15.4 Manual device testing

Test on representative Android devices/screen sizes and Android OS versions within the supported range. Test:

- Slow/intermittent network.
- Airplane mode/offline mode.
- Interrupted downloads.
- App killed/reopened during tutorial.
- App update with existing offline content.
- Purchase cancelled/pending/success/refund.
- Video disabled/deleted/region restricted.
- Large text/accessibility settings.
- Low storage.

## 15.5 Quality targets

Treat these as target thresholds to measure, not claims:

- No unresolved critical/high security issue at release.
- No release-blocking crash or data-loss bug.
- No purchase path that grants access without verified entitlement.
- No lost user progress after a normal app restart.
- No broken core journey when network is unavailable but a project is downloaded.
- All visible controls perform their advertised action.
- App launch and core navigation feel responsive on representative mid-range Android devices.
- API errors and empty states are understandable and recoverable.

---

# 16. DEPLOYMENT AND OPERATIONS

Create documented, repeatable instructions for:

- Local development setup.
- Backend environment configuration.
- PostgreSQL and Redis setup.
- Storage configuration.
- Queue workers and scheduler.
- Admin bootstrap/setup.
- Database migration and seeding.
- Flutter Android build.
- Staging deployment.
- Production deployment.
- Domain, TLS and API base URL configuration.
- Google OAuth/Photos Picker configuration.
- YouTube/Meta platform configuration.
- Google Play Billing setup.
- Firebase setup.
- Backup and restore.
- Logs and monitoring.
- Upgrade/rollback procedure.

Provide a Docker Compose setup for local backend dependencies if compatible with the environment, but also document a non-Docker local setup where practical.

Production readiness requirements:

- HTTPS everywhere.
- Database backups and a tested restore process.
- Queue monitoring and retry/dead-letter handling.
- Error monitoring.
- Structured logs and correlation IDs.
- Health/readiness endpoints.
- Storage lifecycle/retention rules.
- Operational runbook.
- Dependency and vulnerability checks.
- Separate production secrets.
- No debug mode or verbose sensitive error output in production.

Do not generate, expose, or commit production Android keystore credentials. Document how the owner securely supplies signing credentials and builds a release AAB.

---

# 17. CONFIGURATION AND EXTERNAL CREDENTIALS

Create a central, documented configuration matrix. Use placeholders in `.env.example` and setup docs only.

Expected configuration categories include:

### Application

- App display name (TBD).
- Application ID/package name (must be selected before release; do not invent a published ID).
- Website URL.
- API base URL.
- Support email.
- Brand assets/theme configuration.

### Backend/database

- APP_KEY.
- Database connection.
- Redis connection.
- Storage provider and bucket.
- CDN base URL.
- Queue configuration.

### Google/Firebase

- Firebase project configuration.
- Google Sign-In/OAuth client IDs if used.
- Google Photos Picker API configuration.
- Google Play Billing/service-account verification configuration.
- FCM configuration.

### Video providers

- Meta/Instagram embed or oEmbed configuration required by the current API.
- YouTube embed configuration only as required by current official docs.
- Managed video provider credentials if selected.

### Future advertising

- ADS_ENABLED=false.
- Ad placement flags false.
- No production AdMob app/ad unit IDs at launch.
- UMP activation/setup documentation.

### Payments

- Google Play product IDs for PDF guides/bundles.
- Backend verification credentials.
- Test product IDs for sandbox/licence testing.

Do not request every credential at the start. Build modules and tests using safe mock/test providers where appropriate, then produce one concise list of the exact real credentials/approvals needed for staging and production.

---

# 18. PHASED IMPLEMENTATION PLAN

Execute in phases. At the end of each phase, report what was implemented, files/modules changed, tests run, results, and remaining blockers. Then continue to the next phase unless blocked by a genuine external dependency.

## Phase 0 — Environment and architecture audit

- Inspect workspace and installed tooling.
- Identify existing repositories and preserve useful work.
- Confirm current supported Flutter, Dart, PHP, Laravel, PostgreSQL and Android toolchain versions.
- Produce architecture decision records.
- Create project structure and setup docs.
- Define safe environments and example configuration.

**Exit criteria:** project structure exists, dev environment works, architecture decisions are documented.

## Phase 1 — Backend foundation and admin authentication

- Create Laravel backend.
- Configure PostgreSQL/Redis.
- Implement auth, roles, policies and admin login.
- Create initial migrations and model relationships.
- Add API versioning and OpenAPI documentation.
- Implement admin bootstrap securely.

**Exit criteria:** backend boots, migrations run, authentication/permissions tests pass.

## Phase 2 — CMS and content model

- Categories/subcategories.
- Project and project version management.
- Materials/tools.
- Tutorial step editor and craft-specific fields.
- Media library.
- Rights/creator records.
- Editorial/physical test review workflow.
- Seed the three categories and 30 draft project records.

**Exit criteria:** admins can create a complete draft project and submit it through review; publication gates work.

## Phase 3 — Media, PDF and video foundation

- Image upload and optimisation.
- Direct video upload and processing workflow.
- YouTube source handling.
- Instagram URL/official embed handling and fallback.
- Google Photos selected-media import adapter and setup docs.
- PDF template/generation/versioning.
- Secure media/PDF access.

**Exit criteria:** each supported source works in its allowed mode or provides a clear, documented unavailable/setup fallback; media rights checks are enforced.

## Phase 4 — Flutter app foundation and discovery

- Flutter app architecture/state management.
- Brand/theme token system.
- Navigation.
- Guest browsing.
- Home/Explore.
- Category/subcategory pages.
- Search and filters.
- Project detail pages.
- Loading/empty/error/offline states.

**Exit criteria:** user can browse the seeded catalogue end-to-end with no dead controls.

## Phase 5 — Tutorial experience and offline

- Step mode.
- Watch mode.
- Craft-specific counters/diagrams.
- Progress tracking.
- Saved projects.
- Offline project package downloads.
- Local persistence and sync.
- Download management.

**Exit criteria:** a user can start, complete, close and resume a tutorial; downloaded written/image content works offline.

## Phase 6 — Billing and PDF purchases

- Google Play Billing integration.
- Store product mapping.
- Backend purchase verification.
- Entitlements.
- Restore purchases.
- Refund/revocation processing.
- Secure PDF downloads.

**Exit criteria:** sandbox purchases, restore, duplicate verification, cancellation, pending and refund paths are tested. No client-only entitlement path exists.

## Phase 7 — Analytics, settings, privacy and future AdMob foundation

- Basic analytics events.
- Settings and preferences.
- Account deletion/data export flow.
- Privacy/legal links.
- Ad service abstraction and flags; disabled by default.
- UMP activation instructions and privacy requirements for future ads.

**Exit criteria:** analytics are useful but minimal; ads do not initialise or request ads at launch; user privacy controls work.

## Phase 8 — Integration testing and polish

- Full regression.
- Performance and memory checks.
- Accessibility review.
- Security review.
- Offline and low-network tests.
- Payment sandbox tests.
- CMS workflow tests.
- Fix all release-blocking issues.

**Exit criteria:** all defined release gates pass or external blockers are documented accurately.

## Phase 9 — Release preparation

- Staging deployment.
- Backup/restore verification.
- Production environment checklist.
- Android release AAB build instructions.
- Store listing asset checklist.
- Privacy policy/terms placeholders with owner/legal completion requirements.
- Google Play declarations checklist.
- External provider approval checklist.
- Release and rollback runbook.

**Exit criteria:** releasable software and complete deployment documentation. Do not claim actual Play Store publication unless it has occurred.

---

# 19. ACCEPTANCE CRITERIA — END-TO-END USER FLOWS

The application is not considered V1-complete until these flows work:

## Flow A — Guest discovery

1. Install/open app.
2. Browse Home without forced sign-up.
3. Open a craft category.
4. Browse a subcategory.
5. Open a project detail page.
6. Review materials, difficulty, duration and overview.
7. Start a free tutorial.

## Flow B — Complete and resume a tutorial

1. Start tutorial.
2. Complete one or more steps.
3. Close the app.
4. Reopen the app.
5. Resume at the correct step.
6. Complete remaining steps.
7. Mark project completed.

## Flow C — Save and offline project

1. Save a project.
2. Download the permitted project package.
3. Disable network connectivity.
4. Open the downloaded project.
5. Read instructions and view downloaded diagrams/photos.
6. Update progress.
7. Reconnect and sync progress without duplication or loss.

## Flow D — Purchase PDF

1. Open a premium guide preview.
2. Start Google Play Billing purchase.
3. Complete test purchase.
4. Backend verifies transaction.
5. User receives entitlement.
6. Download PDF.
7. Read offline.
8. Restore purchase after reinstall or login on a supported device.
9. Confirm refunded/revoked purchases lose access as required by the verified entitlement state, while the user receives clear messaging.

## Flow E — Admin content publishing

1. Admin creates project.
2. Selects craft type.
3. Adds structured materials and steps.
4. Adds media.
5. Adds rights/creator records.
6. Submits for craft review.
7. Reviewer records physical test and approval.
8. PDF is generated from the approved version.
9. Admin publishes.
10. Project appears in the app without a mobile app code release.

## Flow F — Video provider fallback

1. Project has a YouTube or Instagram source.
2. Embedded player loads if allowed.
3. If unavailable/disabled/restricted, the app shows a clear fallback to the original source where allowed.
4. Written tutorial remains available.
5. No unsupported video download occurs.

## Flow G — Admin Google Photos import

1. Authorised admin/creator invokes the official picker.
2. Explicitly selects one or more videos.
3. The backend/import process copies only selected authorised content to our storage.
4. Temporary URLs are not relied on for permanent playback.
5. Rights record is attached.
6. Imported video is processed and linked to a project.

---

# 20. REQUIRED DOCUMENTATION AND FINAL DELIVERABLES

At completion, provide:

1. Working Flutter Android source code.
2. Working Laravel backend source code.
3. Working web admin/CMS source code.
4. Database migrations, seeders and relationship documentation.
5. OpenAPI/API documentation.
6. Local setup guide.
7. Environment-variable reference.
8. Deployment guide.
9. Google Play Billing setup and sandbox testing guide.
10. YouTube integration and compliance notes.
11. Meta/Instagram integration and approval/setup notes.
12. Google Photos Picker setup guide.
13. Direct upload/media processing operations guide.
14. PDF template and versioning guide.
15. Security/privacy checklist.
16. Backup and restore runbook.
17. Test suite and test execution results.
18. Android build and release AAB instructions.
19. Production launch blocker checklist.
20. Architecture and major decision records.

Also produce a concise `IMPLEMENTATION_STATUS.md` with:

- Completed features.
- Incomplete features.
- Tests run and results.
- Known defects.
- Required credentials/approvals.
- Security concerns.
- Production deployment blockers.
- Exact commands to run locally and build the Android app.

---

# 21. FINAL INSTRUCTIONS TO ASTRA

Build this as a real product with a strong foundation for future content growth.

Prioritise:

1. Accurate, structured and maintainable tutorial content.
2. A polished, accessible Android experience.
3. A powerful but easy-to-use admin CMS.
4. Reliable project progress and offline access.
5. Correct digital purchase verification and PDF entitlements.
6. Compliant video integrations with clear fallbacks.
7. Security, privacy, content rights and craft safety.
8. A low-complexity, scalable architecture.

Do not confuse “many features” with product quality. A smaller number of fully implemented, tested features is better than a large collection of fake or broken features.

Do not invent the final brand name. Keep the brand configurable.

Do not invent or publish fake tutorial instructions. Seed draft project records and support the content workflow; only publish content that has been supplied, reviewed, rights-cleared, and physically tested.

Do not activate AdMob or show ads in V1. Build the dormant architecture only.

Do not launch subscriptions or a public creator marketplace in V1. Prepare extensibility only.

Do not contact creators. Creator outreach is a business activity that the owner will conduct after the application has a working demonstration and polished sample tutorials.

Work phase by phase, test continuously, report accurately, and keep the repository in a buildable state. When external credentials or platform approval are needed, document the exact action required from the owner instead of simulating success.

**Start with Phase 0 now: inspect the environment, report the actual starting state, and then proceed to implementation.**
