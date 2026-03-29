# 📚 Code Reference Guide - Me Screen Implementation

## 🎯 Overview
This guide provides detailed code examples from the redesigned Profile (Me) screen implementation.

---

## 📌 Part 1: Bottom Navigation Bar Update

### File: `lib/widgets/custom_bottom_nav.dart`

#### Change Made:
```dart
// BEFORE:
BottomNavigationBarItem(
  icon: Icon(Icons.account_circle_outlined),
  activeIcon: Icon(Icons.account_circle),
  label: 'Profile',  // ❌ OLD
),

// AFTER:
BottomNavigationBarItem(
  icon: Icon(Icons.account_circle_outlined),
  activeIcon: Icon(Icons.account_circle),
  label: 'Me',  // ✅ NEW
),
```

---

## 📌 Part 2: Profile Screen Structure

### File: `lib/screens/customer/profile_screen.dart`

### **Class Declaration**
```dart
class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  // State variables
  bool _isDarkMode = false;
  String _selectedLanguage = 'English';
  bool _notificationsEnabled = true;
  
  // ... build method and helper widgets
}
```

Why **StatefulWidget**? Because we need to manage:
- Dark mode toggle state
- Language selection state  
- Notifications toggle state

---

## 📌 Part 3: Main Build Method

### Code Structure:
```dart
@override
Widget build(BuildContext context) {
  return Scaffold(
    backgroundColor: const Color(0xFFF8F9FA),  // Light gray background
    body: Consumer<AuthProvider>(
      builder: (context, authProvider, _) {
        // Check if user is logged in
        if (authProvider.user == null) {
          // Show login prompt
        }

        return SingleChildScrollView(
          physics: const BouncingScrollPhysics(),  // Nice scroll effect
          child: Column(
            children: [
              _buildProfileHeader(context, authProvider),      // Section A
              const SizedBox(height: AppSpacing.lg),
              _buildSettingsSection(context, authProvider),    // Section B
              const SizedBox(height: AppSpacing.lg),
              _buildAboutSection(context),                     // Section C
              const SizedBox(height: AppSpacing.lg),
              /* Logout Button */                              // Section D
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg),
                child: SizedBox(
                  width: double.infinity,
                  height: 56,
                  child: ElevatedButton.icon(
                    onPressed: () => _showLogoutDialog(context, authProvider),
                    icon: const Icon(Icons.logout_rounded, size: 20),
                    label: const Text('Logout'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.danger,
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(AppRadius.md),
                      ),
                      elevation: 0,
                    ),
                  ),
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
            ],
          ),
        );
      },
    ),
  );
}
```

---

## 📌 Part 4: Section A - Profile Header

### Code Example:
```dart
Widget _buildProfileHeader(BuildContext context, AuthProvider authProvider) {
  return Container(
    decoration: const BoxDecoration(
      gradient: LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [AppColors.primary, AppColors.primaryDark],
      ),
      borderRadius: BorderRadius.only(
        bottomLeft: Radius.circular(AppRadius.lg),
        bottomRight: Radius.circular(AppRadius.lg),
      ),
    ),
    padding: const EdgeInsets.all(AppSpacing.lg),
    child: SafeArea(
      bottom: false,
      child: Column(
        children: [
          // Profile Picture Stack
          Stack(
            children: [
              // Circular profile picture container
              Container(
                width: 100,
                height: 100,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white,
                  border: Border.all(color: Colors.white, width: 4),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.2),
                      blurRadius: 12,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: ClipOval(child: _buildProfileImage(authProvider)),
              ),
              // Online badge
              Positioned(
                bottom: 0,
                right: 0,
                child: Container(
                  width: 32,
                  height: 32,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: const Color(0xFF4CAF50),
                    border: Border.all(color: Colors.white, width: 3),
                  ),
                  child: const Icon(
                    Icons.check,
                    color: Colors.white,
                    size: 16,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.lg),
          
          // User Information
          Text(
            authProvider.user!.name,
            style: const TextStyle(
              fontFamily: 'Poppins',
              fontSize: AppFontSizes.xxxl,
              fontWeight: FontWeight.w700,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: AppSpacing.sm),
          Text(
            authProvider.user!.email,
            style: const TextStyle(
              fontFamily: 'Poppins',
              fontSize: AppFontSizes.base,
              color: Colors.white70,
              letterSpacing: 0.2,
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          
          // Profile Stats Grid
          Container(
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(AppRadius.md),
            ),
            padding: const EdgeInsets.all(AppSpacing.md),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _buildProfileStatItem('Phone', authProvider.user!.phone),
                _buildProfileStatItem('Member Since', '${authProvider.user!.createdAt.year}'),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}

// Helper for stats display
Widget _buildProfileStatItem(String label, String value) {
  return Column(
    children: [
      Text(
        value,
        style: const TextStyle(
          fontFamily: 'Poppins',
          fontSize: AppFontSizes.lg,
          fontWeight: FontWeight.w600,
          color: Colors.white,
        ),
      ),
      const SizedBox(height: AppSpacing.xs),
      Text(
        label,
        style: const TextStyle(
          fontFamily: 'Poppins',
          fontSize: AppFontSizes.sm,
          color: Colors.white70,
        ),
      ),
    ],
  );
}
```

**Key Concepts:**
- `Stack` for layering profile picture + badge
- `LinearGradient` for modern gradient background
- `SafeArea` for notch safety
- `withValues(alpha: 0.15)` for semi-transparent background

---

## 📌 Part 5: Section B - Settings Section

### Main Settings Container:
```dart
Widget _buildSettingsSection(BuildContext context, AuthProvider authProvider) {
  return Padding(
    padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Settings Title
        Text(
          'Settings',
          style: Theme.of(context).textTheme.titleLarge?.copyWith(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w700,
            color: AppColors.textPrimary,
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        
        // Settings Card Container
        Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(AppRadius.lg),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.05),
                blurRadius: 10,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            children: [
              // 6 Setting Items
              _buildSettingItem(
                icon: Icons.edit_rounded,
                title: 'Edit Profile',
                subtitle: 'Update your profile information',
                onTap: () { /* Navigate to edit */ },
                showDivider: true,
              ),
              _buildSettingItem(
                icon: Icons.lock_rounded,
                title: 'Change Password',
                subtitle: 'Update your security password',
                onTap: () { /* Show dialog */ },
                showDivider: true,
              ),
              _buildSettingItemWithToggle(
                icon: Icons.notifications_rounded,
                title: 'Notifications',
                subtitle: 'Push and email notifications',
                value: _notificationsEnabled,
                onChanged: (value) => setState(() => _notificationsEnabled = value),
                showDivider: true,
              ),
              _buildSettingItem(
                icon: Icons.security_rounded,
                title: 'Privacy & Security',
                subtitle: 'Manage your privacy settings',
                onTap: () { /* Show dialog */ },
                showDivider: true,
              ),
              _buildSettingItemWithToggle(
                icon: Icons.dark_mode_rounded,
                title: 'Dark Mode',
                subtitle: 'Apply dark theme to the app',
                value: _isDarkMode,
                onChanged: (value) => setState(() => _isDarkMode = value),
                showDivider: true,
              ),
              _buildSettingItem(
                icon: Icons.language_rounded,
                title: 'Language',
                subtitle: _selectedLanguage,
                trailing: true,
                onTap: () => _showLanguageDialog(),
                showDivider: false,
              ),
            ],
          ),
        ),
      ],
    ),
  );
}
```

### Reusable Setting Item Widget:
```dart
Widget _buildSettingItem({
  required IconData icon,
  required String title,
  required String subtitle,
  required VoidCallback onTap,
  bool showDivider = true,
  bool trailing = false,
}) {
  return Column(
    children: [
      Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(
              horizontal: AppSpacing.lg,
              vertical: AppSpacing.md,
            ),
            child: Row(
              children: [
                // Icon Container
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: AppColors.primary.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(AppRadius.md),
                  ),
                  child: Icon(icon, color: AppColors.primary, size: 22),
                ),
                const SizedBox(width: AppSpacing.md),
                
                // Text Content
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: const TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: AppFontSizes.base,
                          fontWeight: FontWeight.w600,
                          color: AppColors.textPrimary,
                        ),
                      ),
                      const SizedBox(height: AppSpacing.xs),
                      Text(
                        subtitle,
                        style: const TextStyle(
                          fontFamily: 'Poppins',
                          fontSize: AppFontSizes.sm,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                
                // Trailing Icon
                if (trailing)
                  const Icon(
                    Icons.chevron_right_rounded,
                    color: AppColors.textSecondary,
                  ),
              ],
            ),
          ),
        ),
      ),
      if (showDivider)
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg),
          child: Divider(
            color: Colors.grey[200],
            height: 1,
            thickness: 0.5,
          ),
        ),
    ],
  );
}
```

### Setting Item with Toggle:
```dart
Widget _buildSettingItemWithToggle({
  required IconData icon,
  required String title,
  required String subtitle,
  required bool value,
  required ValueChanged<bool> onChanged,
  bool showDivider = true,
}) {
  return Column(
    children: [
      Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.lg,
          vertical: AppSpacing.md,
        ),
        child: Row(
          children: [
            // Icon Container (same as above)
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: AppColors.primary.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(AppRadius.md),
              ),
              child: Icon(icon, color: AppColors.primary, size: 22),
            ),
            const SizedBox(width: AppSpacing.md),
            
            // Text Content
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, /* styles */),
                  const SizedBox(height: AppSpacing.xs),
                  Text(subtitle, /* styles */),
                ],
              ),
            ),
            
            // Toggle Switch
            Switch(
              value: value,
              onChanged: onChanged,
              activeColor: AppColors.primary,
            ),
          ],
        ),
      ),
      if (showDivider)
        Divider(/* divider styles */),
    ],
  );
}
```

**Key Features:**
- **InkWell** for ripple effect on tap
- **Flexible Icon/Text/Action** layout
- **Reusable pattern** for DRY code
- **Dividers** for visual separation

---

## 📌 Part 6: Section C - About Us

### Code Example:
```dart
Widget _buildAboutSection(BuildContext context) {
  return Padding(
    padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'About SamVien',
          style: Theme.of(context).textTheme.titleLarge?.copyWith(
            fontFamily: 'Poppins',
            fontWeight: FontWeight.w700,
            color: AppColors.textPrimary,
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        
        Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(AppRadius.lg),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.05),
                blurRadius: 10,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Title
              Text(
                'Welcome to SamVien Canteen',
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  fontFamily: 'Poppins',
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              
              // Description
              const Text(
                'SamVien Canteen is a modern food delivery platform designed to bring delicious meals right to your doorstep. We connect you with the best local eateries and ensure quick, reliable service.',
                style: TextStyle(
                  fontFamily: 'Poppins',
                  fontSize: AppFontSizes.sm,
                  color: AppColors.textSecondary,
                  height: 1.6,
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              
              // Mission Card
              Container(
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.05),
                  borderRadius: BorderRadius.circular(AppRadius.md),
                  border: Border.all(
                    color: AppColors.primary.withValues(alpha: 0.1),
                  ),
                ),
                padding: const EdgeInsets.all(AppSpacing.md),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Icon(
                          Icons.public_rounded,
                          color: AppColors.primary,
                          size: 20,
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        const Text(
                          'Our Mission',
                          style: TextStyle(
                            fontFamily: 'Poppins',
                            fontWeight: FontWeight.w600,
                            color: AppColors.primary,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: AppSpacing.md),
                    const Text(
                      'To revolutionize food delivery by providing a seamless, affordable, and reliable service that brings quality food and exceptional service to everyone.',
                      style: TextStyle(
                        fontFamily: 'Poppins',
                        fontSize: AppFontSizes.sm,
                        color: AppColors.textSecondary,
                        height: 1.5,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              
              // Version Info
              Align(
                alignment: Alignment.center,
                child: Column(
                  children: const [
                    Text(
                      'App Version 1.0.0',
                      style: TextStyle(
                        fontFamily: 'Poppins',
                        fontSize: AppFontSizes.xs,
                        color: AppColors.textSecondary,
                      ),
                    ),
                    SizedBox(height: AppSpacing.xs),
                    Text(
                      'Developed with ❤️',
                      style: TextStyle(
                        fontFamily: 'Poppins',
                        fontSize: AppFontSizes.xs,
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}
```

**Key Concepts:**
- **Colored containers** with transparent backgrounds
- **Border styling** for visual distinction
- **Row/Column layouts** for text organization
- **Centered alignment** for footer

---

## 📌 Part 7: Dialog Implementations

### Logout Dialog:
```dart
void _showLogoutDialog(BuildContext context, AuthProvider authProvider) {
  showDialog(
    context: context,
    builder: (dialogContext) => AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppRadius.lg)),
      title: Row(
        children: [
          Icon(Icons.logout_rounded, color: AppColors.danger),
          const SizedBox(width: AppSpacing.md),
          const Text('Confirm Logout'),
        ],
      ),
      content: const Text(
        'Are you sure you want to logout? You\'ll need to login again to access your account.',
        style: TextStyle(
          fontFamily: 'Poppins',
          color: AppColors.textSecondary,
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(dialogContext),
          child: const Text('Cancel'),
        ),
        ElevatedButton(
          onPressed: () async {
            Navigator.pop(dialogContext);
            await authProvider.logout();
            if (context.mounted) {
              Navigator.of(context).pushReplacement(
                MaterialPageRoute(builder: (_) => const LoginScreen()),
              );
            }
          },
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.danger,
            foregroundColor: Colors.white,
          ),
          child: const Text('Logout'),
        ),
      ],
    ),
  );
}
```

### Language Dialog:
```dart
void _showLanguageDialog() {
  showDialog(
    context: context,
    builder: (dialogContext) => AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppRadius.lg)),
      title: const Text('Select Language'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          _buildLanguageOption('English', () {
            setState(() => _selectedLanguage = 'English');
            Navigator.pop(dialogContext);
          }),
          _buildLanguageOption('Español', () {
            setState(() => _selectedLanguage = 'Español');
            Navigator.pop(dialogContext);
          }),
          _buildLanguageOption('Français', () {
            setState(() => _selectedLanguage = 'Français');
            Navigator.pop(dialogContext);
          }),
          _buildLanguageOption('中文', () {
            setState(() => _selectedLanguage = '中文');
            Navigator.pop(dialogContext);
          }),
        ],
      ),
    ),
  );
}

Widget _buildLanguageOption(String language, VoidCallback onTap) {
  return ListTile(
    title: Text(language),
    trailing: _selectedLanguage == language
        ? const Icon(Icons.check, color: AppColors.primary)
        : null,
    onTap: onTap,
  );
}
```

### Coming Soon Dialog:
```dart
void _showComingSoonDialog(String feature) {
  showDialog(
    context: context,
    builder: (dialogContext) => AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppRadius.lg)),
      title: const Text('Coming Soon'),
      content: Text('$feature feature will be available soon!'),
      actions: [
        ElevatedButton(
          onPressed: () => Navigator.pop(dialogContext),
          child: const Text('OK'),
        ),
      ],
    ),
  );
}
```

---

## 📌 Part 8: Profile Image Helper

```dart
Widget _buildProfileImage(AuthProvider authProvider) {
  final imageUrl = authProvider.user?.profilePictureUrl;
  
  if (imageUrl != null && imageUrl.isNotEmpty) {
    String fullUrl = imageUrl;
    if (!imageUrl.startsWith('http')) {
      fullUrl = '${AppConfig.apiBaseUrl}$imageUrl';
    }
    
    return CachedNetworkImage(
      imageUrl: fullUrl,
      fit: BoxFit.cover,
      placeholder: (context, url) => Container(
        color: Colors.grey[200],
        child: const Center(
          child: CircularProgressIndicator(
            valueColor: AlwaysStoppedAnimation<Color>(AppColors.primary),
          ),
        ),
      ),
      errorWidget: (context, url, error) => const Icon(
        Icons.account_circle,
        color: Colors.grey,
        size: 50,
      ),
    );
  }
  
  return const Icon(
    Icons.account_circle,
    color: Colors.grey,
    size: 50,
  );
}
```

**Features:**
- Caches images for performance
- Handles loading state
- Handles error state
- Supports both remote URLs and relative paths

---

## 🎓 Design Patterns Used

| Pattern | Location | Purpose |
|---------|----------|---------|
| **Builder** | `_buildProfileHeader()`, etc. | Compose complex UIs |
| **Consumer** | `Consumer<AuthProvider>` | Access auth state |
| **StatefulWidget** | `ProfileScreen` | Manage local state |
| **Stack** | Profile picture + badge | Layer widgets |
| **Column/Row** | Throughout | Layout alignment |
| **Material/InkWell** | Setting items | Ripple effects |

---

## 🎨 Styling Reference

### Typography:
```dart
// Headlines
fontSize: AppFontSizes.xxxl,      // 24px
fontWeight: FontWeight.w700,       // Bold

// Body Text
fontSize: AppFontSizes.base,       // 14px
fontSize: AppFontSizes.sm,         // 12px

// Captions
fontSize: AppFontSizes.xs,         // 10px
```

### Spacing:
```dart
xs = 4.0dp        // Minimal spacing
sm = 8.0dp        // Small spacing
md = 16.0dp       // Medium spacing (default)
lg = 24.0dp       // Large spacing
xl = 32.0dp       // Extra large
xxl = 48.0dp      // Double extra large
```

### Colors:
```dart
primary = #2dce89           // Green
primaryDark = #24a46d       // Dark green
danger = #EF4444            // Red
textPrimary = #111827       // Dark text
textSecondary = #6B7280     // Gray text
```

---

## ✅ Testing Checklist

```
[ ] Profile header displays correctly
[ ] Settings items are clickable
[ ] Toggle switches work
[ ] Language dialog opens/closes
[ ] Logout dialog shows confirmation
[ ] Edit profile navigates correctly
[ ] Page is scrollable
[ ] Responsive on different screen sizes
[ ] No console errors
[ ] Profile image loads correctly
```

---

End of Code Reference Guide ✨
