import { registerRootComponent } from 'expo';
import Constants from 'expo-constants';
import { Platform } from 'react-native';
import { initSentry, Sentry } from './src/monitoring/sentry';

const globalScope = globalThis as any;

if (typeof globalScope.DOMException === 'undefined') {
  globalScope.DOMException = class DOMException extends Error {
    code = 0;

    constructor(message = '', name = 'Error') {
      super(message);
      this.name = name;
    }
  };
}

const isExpoGo = Constants.appOwnership === 'expo';

initSentry();

if (Platform.OS !== 'web' && !isExpoGo) {
  try {
    const livekit = require('@livekit/react-native');
    livekit.registerGlobals?.();
  } catch {
    // Expo Go/web do not include the native WebRTC module. The live UI falls back safely.
  }
}

const App = require('./App').default;

// registerRootComponent calls AppRegistry.registerComponent('main', () => App);
// It also ensures that whether you load the app in Expo Go or in a native build,
// the environment is set up appropriately
registerRootComponent(Sentry.wrap(App));
