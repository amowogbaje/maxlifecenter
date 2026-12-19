import { useEffect } from "react";

const INJECT_ID = "botpress-inject";
const CONFIG_ID = "botpress-config";

/** Loads the Botpress chat widget once (safe under React StrictMode / remounts). */
const ChatScript = () => {
  useEffect(() => {
    // Already loaded (or loading): never inject a second bot.
    if (document.getElementById(INJECT_ID)) return;

    const injectScript = document.createElement("script");
    injectScript.id = INJECT_ID;
    injectScript.src = "https://cdn.botpress.cloud/webchat/v3.6/inject.js";
    injectScript.async = true;

    // The config script must run after the engine has loaded.
    injectScript.onload = () => {
      if (document.getElementById(CONFIG_ID)) return;

      const configScript = document.createElement("script");
      configScript.id = CONFIG_ID;
      configScript.src = "https://files.bpcontent.cloud/2026/02/19/21/20260219211712-B7H8GKU1.js";
      configScript.async = true;
      configScript.defer = true;
      document.body.appendChild(configScript);
    };

    document.body.appendChild(injectScript);
    // No cleanup on purpose: the widget is global and should survive route changes.
  }, []);

  return null;
};

export default ChatScript;
