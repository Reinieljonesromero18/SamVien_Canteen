# 🎨 Visual Layout & Wireframe Guide

## 📱 Complete Screen Layout

```
╔════════════════════════════════════╗
║         STATUS BAR (System)        ║
╠════════════════════════════════════╣
║                                    ║
║     ╔════════════════════════╗     ║
║     ║   SECTION A: PROFILE   ║     ║
║     ║   (Gradient BG)        ║     ║
║     ║   ┌──────────────────┐ ║     ║
║     ║   │    Profile Pic   │ ║     ║
║     ║   │   (Circular)     │ ║     ║
║     ║   │  ✓ Online Badge  │ ║     ║
║     ║   └──────────────────┘ ║     ║
║     ║                        ║     ║
║     ║   John Doe             ║     ║
║     ║   john@email.com       ║     ║
║     ║                        ║     ║
║     ║  ┌──────────┬─────────┐║     ║
║     ║  │ Phone    │  2025   ││     ║
║     ║  │ +1234567 │ Member  ││     ║
║     ║  └──────────┴─────────┘║     ║
║     ╚════════════════════════╝     ║
║                                    ║
║     ╔════════════════════════╗     ║
║     ║  SECTION B: SETTINGS   ║     ║
║     ║   ┌────────────────┐   ║     ║
║     ║   │ ✏️  Edit Profile│   ║     ║
║     ║   │ Update profile │   ║     ║
║     ║   ├────────────────┤   ║     ║
║     ║   │ 🔒 Change Pass │   ║     ║
║     ║   │ Update security│   ║     ║
║     ║   ├────────────────┤   ║     ║
║     ║   │ 🔔 Notif  [ON] │   ║     ║
║     ║   │ Emails & push  │   ║     ║
║     ║   ├────────────────┤   ║     ║
║     ║   │ 🔐 Privacy & S │   ║     ║
║     ║   │ Manage settings│   ║     ║
║     ║   ├────────────────┤   ║     ║
║     ║   │ 🌙 Dark  [OFF] │   ║     ║
║     ║   │ Apply dark theme   ║     ║
║     ║   ├────────────────┤   ║     ║
║     ║   │ 🌐 Language →  │   ║     ║
║     ║   │ English        │   ║     ║
║     ║   └────────────────┘   ║     ║
║     ╚════════════════════════╝     ║
║                                    ║
║     ╔════════════════════════╗     ║
║     ║  SECTION C: ABOUT US   ║     ║
║     ║  Welcome to SamVien    ║     ║
║     ║  [Description...]      ║     ║
║     ║  ┌──────────────────┐  ║     ║
║     ║  │ 🌍 Our Mission   │  ║     ║
║     ║  │                  │  ║     ║
║     ║  │ To revolutionize │  ║     ║
║     ║  │ food delivery... │  ║     ║
║     ║  └──────────────────┘  ║     ║
║     ║  App Version 1.0.0     ║     ║
║     ║  Developed with ❤️     ║     ║
║     ╚════════════════════════╝     ║
║                                    ║
║     ╔════════════════════════╗     ║
║     ║ SECTION D: LOGOUT BTN  ║     ║
║     ║   🚪  LOGOUT           ║     ║
║     ║   (Red Button)         ║     ║
║     ╚════════════════════════╝     ║
║                                    ║
╠════════════════════════════════════╣
║  🏠 Home  👤 Me  📋 Payments       ║
║           (Active - Green)         ║
╚════════════════════════════════════╝
```

---

## 🎯 Section Breakdown

### Section A: Profile Header (Height: ~280dp)

```
┌─────────────────────────────────────┐
│ Background: Gradient (Green → Dark) │
│ Padding: all(24dp)                  │
│                                     │
│           100x100                   │
│         ┌───────────┐               │
│         │           │ <- Circular   │
│         │  Profile  │   Image       │
│         │   Picture │   +           │
│         │           │   Badge       │
│         └───────────┘               │
│              ✓                      │
│                                     │
│          John Doe                   │
│       (xxl, w700, white)            │
│                                     │
│        john@email.com               │
│    (base, white70 opacity)          │
│                                     │
│   ┌─────────────────────────────┐   │
│   │                             │   │
│   │  Phone: +1234567 │ 2025     │   │
│   │  (white text, center)       │   │
│   │                             │   │
│   └─────────────────────────────┘   │
│                                     │
└─────────────────────────────────────┘
```

**Properties:**
- Background: `LinearGradient(primary → primaryDark)`
- Border: `BorderRadius(24dp)`
- Positioned: SafeArea, top
- Padding: 24dp all sides
- Shadow: Subtle drop shadow

---

### Section B: Settings (Height: ~500dp)

```
Title: "Settings" (titleLarge)
Spacing: 16dp

┌──────────────────────────────────┐
│ Card (white, shadow, radius 16)  │
│                                  │
│  Padding: 0 (items have padding) │
│                                  │
│  ┌────────────────────────────┐  │
│  │ [44x44 Icon Box]  Title    │  │
│  │ [Green BG, RB 12]  Subtitle│  │
│  └────────────────────────────┘  │
│           Divider                │
│  ┌────────────────────────────┐  │
│  │ [Icon] Title          [↪]  │  │
│  │        Subtitle            │  │
│  └────────────────────────────┘  │
│           Divider                │
│  ┌────────────────────────────┐  │
│  │ [Icon] Title        [🔘ON] │  │
│  │        Subtitle            │  │
│  └────────────────────────────┘  │
│           (Repeat...)            │
│                                  │
└──────────────────────────────────┘
```

**Properties per Item:**
- Padding: horizontal 24dp, vertical 16dp
- Icon: 44x44dp, green background, radius 12dp
- Text: Column with title (bold, sm) & subtitle
- Divider: 0.5dp, light gray
- Toggle: Switch with app primary color
- InkWell: Ripple effect on tap

---

### Section C: About (Height: ~300dp)

```
Title: "About SamVien" (titleLarge)
Spacing: 16dp

┌──────────────────────────────────┐
│ Card (white, shadow, radius 16)  │
│ Padding: 24dp all                │
│                                  │
│ "Welcome to SamVien Canteen"    │
│ (titleMedium, w700)              │
│                                  │
│ Spacing: 16dp                    │
│                                  │
│ [Description Text]               │
│ Lorem ipsum dolor sit amet...    │
│ (sm, textSecondary, line 1.6)    │
│                                  │
│ Spacing: 16dp                    │
│                                  │
│ ┌────────────────────────────┐   │
│ │ 🌍 Our Mission             │   │
│ │ [Colored BG]               │   │
│ │ Padding: 16dp              │   │
│ │ Border: green, alpha 0.1   │   │
│ │                            │   │
│ │ To revolutionize food...   │   │
│ └────────────────────────────┘   │
│                                  │
│ Spacing: 16dp                    │
│                                  │
│ App Version 1.0.0                │
│ Developed with ❤️                │
│ (xs, textSecondary, centered)    │
│                                  │
└──────────────────────────────────┘
```

**Properties:**
- Orange/Pink mission box (primary color at 0.05 alpha)
- Border: primary color at 0.1 alpha
- All text: Poppins font family
- Centered alignment for footer

---

### Section D: Logout Button (Height: 56dp)

```
┌──────────────────────────────────┐
│ ElevatedButton                   │
│                                  │
│  🚪 LOGOUT                       │
│                                  │
│ Padding: horizontal 24dp         │
│ Width: double.infinity           │
│ Height: 56dp                     │
│ BG: Red (#EF4444)                │
│ Text: White, lg, w600            │
│ Radius: 12dp                     │
│ Elevation: 0                     │
│                                  │
└──────────────────────────────────┘
```

---

## 🎨 Color Palette

### Primary Colors:
```
Green (Primary):       #2dce89 (rgb(45, 206, 137))
Green Dark:            #24a46d (rgb(36, 164, 109))
Red (Danger):          #EF4444 (rgb(239, 68, 68))
Background:            #F8F9FA (rgb(248, 249, 250))
```

### Text Colors:
```
Primary Text:          #111827 (very dark gray)
Secondary Text:        #6B7280 (medium gray)
Hint Text:             #9CA3AF (light gray)
White (on gradient):   #FFFFFF
White 70% Opacity:     rgba(255, 255, 255, 0.7)
```

### Surface Colors:
```
White (Card/Dialog):   #FFFFFF
Light Gray (Background): #F8F9FA
```

---

## 📏 Spacing System

```
xs = 4dp    ├─ Minimal gaps
sm = 8dp    ├─ Small spacing (between list items)
md = 16dp   ├─ Default (padding, margins)
lg = 24dp   ├─ Large (sections, cards)
xl = 32dp   ├─ Extra large
xxl = 48dp  └─ Double extra large
```

---

## 🎭 Typography Hierarchy

```
Title Size:      xxxl (24px) - Page titles
Heading:         xl (18px)   - Section headers
Body Large:      lg (16px)   - Button text
Body Normal:     base (14px) - Main content
Body Small:      sm (12px)   - Subtitles
Caption:         xs (10px)   - Helper text
```

All use **Poppins** font family.

---

## 🔄 Interactive Dialog Breakdowns

### Logout Confirmation Dialog

```
╔════════════════════════════╗
║                            ║
║  Header:                   ║
║  [🚪]  Confirm Logout      ║
║                            ║
║  ────────────────────────  ║
║                            ║
║  Content:                  ║
║  Are you sure you want     ║
║  to logout? You'll need    ║
║  to login again...         ║
║                            ║
║  ────────────────────────  ║
║                            ║
║  Actions:                  ║
║  [Cancel]  [Logout (Red)]  ║
║                            ║
╚════════════════════════════╝
```

---

### Language Selection Dialog

```
╔════════════════════════════╗
║                            ║
║  Select Language           ║
║                            ║
║  ────────────────────────  ║
║                            ║
║  ○ English         ✓       ║
║  ○ Español                 ║
║  ○ Français                ║
║  ○ 中文                     ║
║                            ║
║  ────────────────────────  ║
║                            ║
╚════════════════════════════╝
```

---

### Coming Soon Dialog

```
╔════════════════════════════╗
║                            ║
║  Coming Soon               ║
║                            ║
║  ────────────────────────  ║
║                            ║
║  [Feature Name] feature    ║
║  will be available soon!   ║
║                            ║
║  ────────────────────────  ║
║                            ║
║           [OK]             ║
║                            ║
╚════════════════════════════╝
```

---

## 🎬 Animation & Transitions

| Action | Animation Type | Duration |
|--------|---|---|
| Page Entry | Fade In | Natural |
| Dialog Open | Scale + Fade | Natural |
| Toggle Switch | Slide + Color | 200ms |
| Button Press | InkWell Ripple | 300ms |
| Scroll | Bouncing | Smooth |

---

## 📐 Responsive Behavior

### Small Phones (< 414px width):
- Padding: 16dp (instead of 24dp)
- Icons: 40dp (instead of 44dp)
- Font sizes: -1px

### Regular Phones (414-600px width):
- Padding: 24dp (default)
- Icons: 44dp (default)
- Font sizes: Standard

### Large Phones (> 600px width):
- Padding: 32dp
- Icons: 48dp
- Font sizes: +2px
- Card radius: 20dp

### Tablets (> 768px width):
- Max width: 600dp (constraint)
- Centered on screen
- Landscape: Side-by-side layout possible

---

## 🎨 Visual States

### Button States:
```
Normal:    BG: Green, Text: White, Elevation: 0
Pressed:   BG: Darker, Scale: 0.98
Disabled:  BG: Gray, Text: Gray
```

### Toggle States:
```
OFF:  Thumb: Left, Color: Gray
ON:   Thumb: Right, Color: Green (Primary)
```

### Card Shadow Depths:
```
Light:     Elevation 2, Blur 4
Medium:    Elevation 4, Blur 8
Heavy:     Elevation 8, Blur 16
```

---

## 📱 Screen Orientation Support

### Portrait (Default):
- Single column layout
- Full-width buttons
- Vertical scrolling

### Landscape:
- Smaller heights
- More compact spacing
- Scrollable sections

---

## 🎯 Accessibility Features

- ✅ Proper contrast (WCAG AA minimum)
- ✅ Icon + Text labels
- ✅ Touch targets: 48x48dp minimum
- ✅ Readable font sizes
- ✅ Clear visual hierarchy
- ✅ Color not the only differentiator

---

## 📊 Layout Measurements

### Safe Areas:
```
Top:    Status bar (24dp)
Bottom: Navigation bar (56dp)
```

### Maximum Content Width:
```
Phone:  100% (with 24dp padding)
Tablet: 600dp centered
```

### Card Dimensions:
```
Height: Varies (content-based)
Padding: 24dp all sides (or 16dp for items)
Radius: 16dp corners
Shadow: 2dp elevation
```

---

## 🎨 Visual Consistency Checklist

- ✅ All corners: 12dp or 16dp (no random radius)
- ✅ All padding/margins: From AppSpacing
- ✅ All colors: From AppColors
- ✅ All fonts: Poppins family
- ✅ All shadows: Subtle (2-4px blur)
- ✅ All dividers: 0.5dp, gray[200]
- ✅ All icons: Rounded variants (Icons..._rounded)
- ✅ All buttons: Consistent sizing

---

End of Visual Reference Guide ✨
