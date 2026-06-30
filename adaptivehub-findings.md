# Adaptive Library Design Findings

We analyzed the target website `https://adaptive-library.lovable.app/dashboard` and extracted the design system, styling patterns, and asset structure. Below is the detailed breakdown:

## 1. Typography
* **Primary / Sans-Serif Font:** `Inter` (weights: 400, 500, 600, 700). Used for general UI text, lists, form elements, buttons, and navigation.
* **Serif Font:** `Fraunces` (weights: 500, 600, 700). Used for prominent headings, card numbers, and landing pages to add a premium editorial feel.
* **Hosting:** Loaded from Google Fonts.

## 2. Color Palette (Design System Tokens)
The site uses custom CSS properties (variables) defined using OKLCH color spaces. These align with Shadcn/UI and modern Tailwind CSS conventions:

### Light Mode (`:root`)
* **Background:** `oklch(98.5% .005 250)` (very soft bluish-gray, approx. `#f8fafc`)
* **Foreground:** `oklch(18% .04 260)` (dark slate text)
* **Card / Popover:** `oklch(100% 0 0)` (pure white)
* **Primary:** `oklch(26% .08 262)` (deep navy/slate blue primary color, approx. `#1e293b`)
* **Primary Foreground:** `oklch(98.5% .005 250)` (soft light gray)
* **Secondary:** `oklch(95.5% .012 255)` (subtle slate gray border/button backing)
* **Secondary Foreground:** `oklch(26% .08 262)` (deep navy)
* **Muted:** `oklch(96% .008 250)`
* **Muted Foreground:** `oklch(50% .03 258)` (mid-tone gray for subtitles)
* **Accent:** `oklch(94% .025 255)`
* **Accent Foreground:** `oklch(26% .08 262)`
* **Destructive:** `oklch(58% .22 27)` (rose-red)
* **Border / Input:** `oklch(92% .012 255)` (light border line)
* **Ring:** `oklch(55% .12 262)`
* **Radius:** `.625rem` (10px - standard rounded-xl / rounded-lg elements)

### Dark Mode (`.dark`)
* **Background:** `oklch(12.9% .042 264.695)` (rich dark navy background)
* **Foreground:** `oklch(98.4% .003 247.858)` (off-white text)
* **Card / Popover:** `oklch(20.8% .042 265.755)` (dark slate gray card)
* **Primary:** `oklch(92.9% .013 255.508)` (bright silver-white primary)
* **Primary Foreground:** `oklch(20.8% .042 265.755)` (dark navy text)
* **Secondary / Accent:** `oklch(27.9% .041 260.031)`
* **Border:** `oklch(100% 0 0 / 0.1)` (semi-transparent white border)
* **Input:** `oklch(100% 0 0 / 0.15)`

### Sidebar Elements
* **Background:** `oklch(21% .05 262)` (deep charcoal-blue sidebar in light/dark mode)
* **Foreground:** `oklch(92% .01 255)` (light gray text)
* **Border:** `oklch(32% .05 262)`
* **Accent (Hover/Active):** `oklch(28% .06 262)` (selected item bg)

## 3. Implementation Strategy
To duplicate this layout and styling system across our local Laravel 11 application:
1. **Layout Update (`app.blade.php`):**
   * Define the OKLCH CSS variables in the `<style>` block.
   * Inject variables into Tailwind's configuration (`tailwind.config`) so that color utility classes (`bg-background`, `text-foreground`, `bg-card`, `bg-primary`, `border-border`, etc.) refer to these variables dynamically.
   * Replace layout wrapper hardcoded colors (`bg-[#f8fafc]`, `bg-[#0f172a]`, `bg-white`) with dynamic Tailwind theme classes (`bg-background`, `bg-sidebar`, `bg-card`, etc.).
2. **Page Refactoring:**
   * Refactor dashboards (`admin.blade.php`, `librarian.blade.php`, `member.blade.php`) to use the variables via standard Tailwind utility names (e.g. replacing `border-slate-100 bg-white` with `border-border bg-card text-card-foreground`).
   * Refactor book catalog lists, details views, and modals to use the semantic style tokens.
