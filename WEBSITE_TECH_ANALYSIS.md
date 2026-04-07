# Website Technical Analysis - The Wedding House

Date: 2026-04-06

## Project Summary

This codebase is a multi-page PHP cinematic wedding website with:

- Shared layout shell via includes/layout.php
- Dynamic data model via includes/data.php
- Frontend interactions via assets/js/main.js
- Styling and motion layers via assets/css/styles.css

The latest refactor moved all media rendering to couple-based dynamic folders under assets/custom.

## Current Architecture

### Core Files

- includes/layout.php
  - render_page_start(title, activePage, preloadImages = [])
  - render_page_end()
  - Shared loader, transition overlay, navbar, footer, scripts
  - Tailwind runtime config with deep/mint/cloud + gold/pearl palette tokens

- includes/data.php
  - generate_csrf_token()
  - verify_csrf_token(token)
  - scan_couple_media()
  - build_featured_stories(couples)
  - build_moments(couples)
  - build_testimonials(couples)
  - get_site_data()
  - process_contact_form()

### Route Files

- index.php
  - Uses dynamic heroImages, featuredStories, moments, testimonials
  - Preloads top hero assets only

- info.php
  - Primary contact system (active)
  - Services + testimonials + contact form

- contact.php
  - Redirect route to info.php#contact-section

- films.php
  - Dynamic cards from couple stories
  - Uses reel video when available; image fallback otherwise

- gallery.php
  - JS auto-rendered gallery from JSON payload
  - Couple filter chips + testimonial slider

- about.php
  - Static brand narrative and CTA to info.php contact section

## Dynamic Media System

### Source Folder Pattern

New media source is normalized into:

- assets/custom/Dishant_And_Mahek
- assets/custom/Hitendrasinh_Chandniba
- assets/custom/Jalpesh_Apurva
- assets/custom/Subham_Rushita

### Runtime Rules

scan_couple_media() performs:

- Directory scan of assets/custom/*
- Auto-detection of image extensions: jpg, jpeg, png, webp
- Auto-detection of video extensions: mp4, webm, mov
- Cover image assignment from first image
- Primary reel assignment from first video
- Gallery item generation with caption + layout variant

get_site_data() then builds:

- heroImages
- featuredStories
- moments
- testimonials
- services
- couples

No old hardcoded assets/images or assets/videos references remain in runtime PHP/JS/CSS files.

## Gallery Auto-Loading

Implemented in gallery.php + main.js:

1. PHP emits JSON payload in script#gallery-data
2. main.js parses payload
3. main.js renders gallery cards into #dynamic-gallery-grid
4. Filters in #gallery-filters switch couple view without duplicating HTML blocks

This removes manual gallery duplication from templates.

## Animation and Motion Refactor

### main.js Modules

- initLoader
- initHeader
- initMobileMenu
- initCursor
- initLenis
- splitText
- initHeroSlider
- initFloatingLanes
- initPageTransition
- initTestimonialSlider
- initGSAP
- initDynamicGallery

### Improvements Applied

- Lenis and ScrollTrigger synchronization
- Graceful reduced-motion fallback
- Clean reveal animation pipeline
- Page transition overlay between route changes
- Lightweight custom cursor on non-touch devices
- Navbar blur/scrolled state handling

## Performance Notes

### Applied

- loading="lazy" on gallery and content images
- decoding="async" on image elements
- Hero preloading limited to first two hero assets
- Legacy heavy media directories removed
- Unused pretext hero script removed

### Current Media Direction

- Images are consumed directly from couple folders
- Video reels are mapped per couple
- WebP conversion can be layered later if source pipeline exports WebP

## Contact System Consolidation

The project now has one contact flow:

- Active form handler: info.php
- Legacy route kept for compatibility: contact.php redirect

This removes duplicate form maintenance while preserving old links.

## Removed/Deprecated Components

- assets/js/pretext-hero.js deleted
- @chenglou/pretext removed from package.json and lockfile
- node_modules removed
- Legacy directories removed:
  - assets/images
  - assets/videos

## Verified Outcomes

- Dynamic folder-based image/video mapping is active
- Films and gallery reflect couple folders automatically
- Navigation and CTA links route to the unified contact flow
- No stale runtime references to old media paths remain

## Remaining Optional Enhancements

- Add generated thumbnail variants for even lighter gallery payloads
- Add server-side cache for directory scan results if media grows substantially
- Add automated sanity checks for missing cover images per couple
