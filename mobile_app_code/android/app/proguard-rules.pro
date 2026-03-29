# Keep Flutter's classes
-keep class io.flutter.** { *; }
-keep class com.google.android.material.** { *; }

# Keep models and services
-keep class com.samvien.canteen.models.** { *; }
-keep class com.samvien.canteen.services.** { *; }

# Keep GMS
-keep class com.google.android.gms.** { *; }

# Keep Google Play Core (for split install functionality)
-keep class com.google.android.play.core.** { *; }

# Keep Firebase
-keep class com.google.firebase.** { *; }

# Keep JSON serialization/deserialization
-keepclassmembers class * {
    @com.google.gson.annotations.SerializedName <fields>;
}

# Keep enum classes
-keepclassmembers enum * {
    public static **[] values();
    public static ** valueOf(java.lang.String);
}

# Optimization settings
-optimizationpasses 5
-dontusemixedcaseclassnames
-verbose
