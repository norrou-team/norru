const fs = require('fs');
const path = require('path');
const { withSentry } = require('@sentry/react-native/expo');

function hasSecretFile(relativePath, envKey) {
  const absolutePath = path.join(__dirname, relativePath);
  return (
    fs.existsSync(absolutePath) ||
    String(process.env[envKey] || '').trim() !== ''
  );
}

const config = {
  expo: {
    name: 'Nouru',
    slug: 'nouru',
    scheme: 'nouru',
    version: '1.0.0',
    orientation: 'portrait',
    icon: './assets/icon.png',
    userInterfaceStyle: 'automatic',
    newArchEnabled: true,

    splash: {
      image: './assets/splash-icon.png',
      resizeMode: 'contain',
      backgroundColor: '#070B14',
    },

    ios: {
      supportsTablet: true,
      bundleIdentifier: 'com.kimrah.nouru',
      buildNumber: '1',
      infoPlist: {
        NSCameraUsageDescription:
          'Nouru utilise votre caméra pour les lives commerce et les interventions vidéo.',
        NSMicrophoneUsageDescription:
          'Nouru utilise votre micro pour parler pendant les lives commerce.',
        NSFaceIDUsageDescription:
          'Nouru utilise Face ID pour déverrouiller votre session après votre première connexion.',
      },
    },

    android: {
      package: 'com.kimrah.nouru',
      versionCode: 1,
      edgeToEdgeEnabled: true,
      predictiveBackGestureEnabled: false,
      softwareKeyboardLayoutMode: 'resize',

      permissions: [
        'android.permission.CAMERA',
        'android.permission.READ_EXTERNAL_STORAGE',
        'android.permission.WRITE_EXTERNAL_STORAGE',
        'android.permission.ACCESS_FINE_LOCATION',
        'android.permission.ACCESS_COARSE_LOCATION',
        'android.permission.RECORD_AUDIO',
        'android.permission.USE_BIOMETRIC',
        'android.permission.VIBRATE',
      ],

      adaptiveIcon: {
        foregroundImage: './assets/adaptive-icon.png',
        backgroundColor: '#070B14',
      },
    },

    web: {
      favicon: './assets/favicon.png',
    },

    plugins: [
      '@livekit/react-native-expo-plugin',
      'expo-notifications',
      'expo-secure-store',

      [
        'expo-location',
        {
          locationAlwaysAndWhenInUsePermission:
            'Nouru utilise votre position pour afficher les boutiques proches de vous.',
        },
      ],

      [
        'expo-image-picker',
        {
          photosPermission:
            'Nouru accède à vos photos pour publier des produits et personnaliser votre profil.',
          cameraPermission:
            'Nouru utilise votre caméra pour prendre des photos de produits et faire des lives.',
        },
      ],

      'expo-web-browser',
    ],

    extra: {
      eas: {
        projectId: '1c22dd63-6888-4497-adfc-7c3984c4d180',
      },
    },
  },
};

if (hasSecretFile('GoogleService-Info.plist', 'GOOGLE_SERVICE_INFO_PLIST_BASE64')) {
  config.expo.ios.googleServicesFile = './GoogleService-Info.plist';
}

if (hasSecretFile('google-services.json', 'GOOGLE_SERVICES_JSON_BASE64')) {
  config.expo.android.googleServicesFile = './google-services.json';
}

const sentryProject = String(process.env.SENTRY_PROJECT || '').trim();
const sentryOrganization = String(process.env.SENTRY_ORG || '').trim();

module.exports =
  sentryProject && sentryOrganization
    ? withSentry(config, {
        url: 'https://sentry.io/',
        project: sentryProject,
        organization: sentryOrganization,
      })
    : config;