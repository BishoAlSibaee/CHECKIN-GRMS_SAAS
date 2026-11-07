// The Firebase project of the installation: one for every hotel (each hotel has its own node in the database, config.json names it).
// These are web app settings, they are not secret; the database is closed by its rules and the app signs in with a token the server makes.
export const environment = {
  production: true,
  firebase: {
    apiKey: "AIzaSyBzvFc7kxBa7nsY2zrZg2IGm3QvHWY9nWY",
    authDomain: "checkingrms-1dd04.firebaseapp.com",
    databaseURL: "https://checkingrms-1dd04-default-rtdb.asia-southeast1.firebasedatabase.app",
    projectId: "checkingrms-1dd04",
    storageBucket: "checkingrms-1dd04.firebasestorage.app",
    messagingSenderId: "81722983371",
    appId: "1:81722983371:web:14569ab9e28b532b306c4e",
    measurementId: "G-WYPLE26R5B"
  }
};
